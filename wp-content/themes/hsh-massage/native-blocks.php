<?php
if (!defined('ABSPATH')) exit;
add_action('after_setup_theme', function(){ add_theme_support('align-wide'); });
add_action('admin_menu', function(){
 add_management_page('HSH Native Gutenberg Pages','HSH Native Pages','manage_options','hsh-native','hsh_native_screen');
});
add_action('admin_enqueue_scripts', function($hook){
 if($hook !== 'tools_page_hsh-native') return;
 wp_enqueue_script('hsh-native-import',get_theme_file_uri('/assets/native-import.js'),['wp-blocks','wp-block-library'],'4.1.2',true);
 $data=json_decode(str_replace('HSH_THEME_URL',get_stylesheet_directory_uri(),file_get_contents(get_theme_file_path('/native-content.json'))),true);
 wp_add_inline_script('hsh-native-import','window.hshNativeData='.wp_json_encode($data).';','before');
});
function hsh_native_screen(){
 if(!current_user_can('manage_options'))return;
 hsh_contact_update_form();
 echo '<div class="wrap"><h1>HSH Native Gutenberg Pages</h1><p>Create drafts made entirely from native Gutenberg blocks. Each heading, paragraph, image, button, list and FAQ can be edited individually. Existing pages are kept.</p><p>The supplied design is the starting point. Copy any newer changes from your current pages before publishing. Requires WordPress 6.6 or newer.</p>';
 if(isset($_GET['created']))echo '<div class="notice notice-success"><p>Native drafts created. Open the links below to edit them.</p></div>';
 echo '<form id="hsh-native-form" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hsh_create_native"><input type="hidden" name="native_payload" id="hsh-native-payload">';
 wp_nonce_field('hsh_create_native');submit_button('Create native Gutenberg drafts','primary','create_native');echo '<p id="hsh-native-status" role="status"></p></form>';
 foreach(get_option('hsh_native_page_ids',[]) as $lang=>$id){if(get_post($id))echo '<p><a href="'.esc_url(get_edit_post_link($id)).'">Edit '.esc_html(strtoupper($lang)).' native page</a></p>';}
 echo '<h2>Publish when ready</h2><p>Review and publish all three drafts, then update language links below. Select Home — Native Blocks under Settings → Reading as your static homepage.</p><form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="hsh_use_native">';wp_nonce_field('hsh_use_native');submit_button('Use published native pages for language links','secondary');echo '</form><p>Edit the header, navigation, footer and blog layouts in Appearance → Editor. Existing drafts receive the Landing template when you click Create native Gutenberg drafts again.</p></div>';
}
add_action('admin_post_hsh_create_native',function(){
 if(!current_user_can('manage_options'))wp_die('Permission denied.');check_admin_referer('hsh_create_native');
 if(version_compare(get_bloginfo('version'),'6.6','<'))wp_die('Please update WordPress to 6.6 or newer.');
 $payload=json_decode(wp_unslash($_POST['native_payload']??''),true);
 if(!is_array($payload))wp_die('Block generation failed. Return to Tools → HSH Native Pages and retry.');
 hsh_initialize_block_logo();
 $source=json_decode(file_get_contents(get_theme_file_path('/native-content.json')),true);$saved=get_option('hsh_native_page_ids',[]);
 foreach(['en','ko','zh'] as $lang){
  if(!empty($saved[$lang])&&get_post($saved[$lang])){update_post_meta($saved[$lang],'_wp_page_template','landing');continue;}
  if(empty($payload[$lang])||!is_string($payload[$lang]))wp_die('Missing native block content.');
  $blocks=parse_blocks($payload[$lang]);if(empty($blocks[0]['blockName']))wp_die('Invalid block content.');
  $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>['en'=>'Home — Native Blocks','ko'=>'한국어 — Native Blocks','zh'=>'中文 — Native Blocks'][$lang],'post_content'=>wp_slash(wp_kses_post($payload[$lang]))],true);
  if(is_wp_error($id))wp_die(esc_html($id->get_error_message()));
  update_post_meta($id,'_wp_page_template','landing');
  $saved[$lang]=$id;update_option('hsh_native_page_ids',$saved);
  update_post_meta($id,'_hsh_lang',$lang);update_post_meta($id,'_hsh_title',$source[$lang]['title']);update_post_meta($id,'_hsh_description',$source[$lang]['description']);
 }
 wp_safe_redirect(admin_url('tools.php?page=hsh-native&created=1'));exit;
});
add_action('admin_post_hsh_use_native',function(){
 if(!current_user_can('manage_options'))wp_die('Permission denied.');check_admin_referer('hsh_use_native');$ids=get_option('hsh_native_page_ids',[]);
 foreach(['en','ko','zh'] as $lang)if(empty($ids[$lang])||get_post_status($ids[$lang])!=='publish')wp_die('Publish all three native pages first.');
 update_option('hsh_page_ids',$ids);wp_safe_redirect(admin_url('tools.php?page=hsh-native'));exit;
});
