<?php
if(!defined('ABSPATH'))exit;
function hsh_contact_records(){
 $ids=array_unique(array_merge(array_values(get_option('hsh_native_page_ids',[])),array_values(get_option('hsh_page_ids',[]))));$records=[];
 foreach($ids as $id){$post=get_post($id);if(!$post||$post->post_type!=='page'||in_array($post->post_status,['trash','auto-draft'],true))continue;
  $records[]=['id'=>$post->ID,'title'=>$post->post_title,'content'=>$post->post_content,'hash'=>md5($post->post_content)];
 }return $records;
}
function hsh_contact_update_form(){
 if(isset($_GET['contacts_updated']))echo '<div class="notice notice-success"><p>Contact icons are now saved as editable page blocks. Refresh your page editor.</p></div>';
 echo '<h2>Update contact icons in existing pages</h2><p>Add WhatsApp and Facebook as actual editable blocks inside the Booking section. Removes the duplicate lower phone button and keeps your existing number above. Other page content is preserved. Back up your site first.</p><form id="hsh-contact-update-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hsh_update_contact_blocks"><input type="hidden" name="contact_payload" id="hsh-contact-update-payload">';wp_nonce_field('hsh_update_contact_blocks');submit_button('Update existing pages with editable contact icons','secondary');echo '<p id="hsh-contact-update-status" role="status"></p></form>';
}
add_action('admin_enqueue_scripts',function($hook){
 if($hook!=='tools_page_hsh-native')return;
 $part=get_block_template(get_stylesheet().'//contact-section','wp_template_part');
 wp_enqueue_script('hsh-contact-update',get_theme_file_uri('/assets/contact-update.js'),['wp-blocks','wp-block-library'],'4.1.2',true);
 wp_add_inline_script('hsh-contact-update','window.hshContactUpdate='.wp_json_encode(['pages'=>hsh_contact_records(),'contacts'=>$part?$part->content:file_get_contents(get_theme_file_path('/parts/contact-section.html'))]).';','before');
});
add_action('admin_post_hsh_update_contact_blocks',function(){
 if(!current_user_can('manage_options'))wp_die('Permission denied.');check_admin_referer('hsh_update_contact_blocks');
 $payload=json_decode(wp_unslash($_POST['contact_payload']??''),true);if(!is_array($payload))wp_die('Invalid update payload.');
 $allowed=[];foreach(hsh_contact_records() as $record)$allowed[$record['id']]=$record;
 // Verify every current version before applying any updates.
 foreach($payload as $item){$id=(int)($item['id']??0);if(!isset($allowed[$id])||!current_user_can('edit_post',$id)||!hash_equals($allowed[$id]['hash'],(string)($item['hash']??'')))wp_die('A page changed while this tool was open. Reload HSH Native Pages and retry.');if(!is_string($item['content']??null))wp_die('Missing content.');}
 foreach($payload as $item){$result=wp_update_post(['ID'=>(int)$item['id'],'post_content'=>wp_slash($item['content'])],true);if(is_wp_error($result))wp_die(esc_html($result->get_error_message()));}
 wp_safe_redirect(admin_url('tools.php?page=hsh-native&contacts_updated=1'));exit;
});
