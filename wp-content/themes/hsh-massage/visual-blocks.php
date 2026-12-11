<?php
if(!defined('ABSPATH'))exit;
add_action('after_setup_theme',function(){add_theme_support('editor-styles');add_editor_style(['style.css','assets/editor.css']);});
add_action('init',function(){
 wp_register_script('hsh-visual-editor',get_theme_file_uri('/assets/visual-editor.js'),['wp-blocks','wp-element','wp-block-editor','wp-components'],'4.1.2',true);
 wp_add_inline_script('hsh-visual-editor','window.hshEditor='.wp_json_encode(['themeUrl'=>get_stylesheet_directory_uri()]).';','before');
 register_block_type(get_theme_file_path('/block.json'),['render_callback'=>function($attrs){return '<div class="wp-block-hsh-section">'.hsh_render_node($attrs['tree']??[]).'</div>';}]);
});
function hsh_render_node($node,$depth=0){
 if($depth>50)return '';
 if(is_string($node))return esc_html($node);
 if(!is_array($node))return '';
 $tag=$node['tag']??'div';$allowed=['section','div','article','p','h1','h2','h3','h4','span','a','ul','ol','li','img','br','em','strong','details','summary','blockquote','button'];
 if(!in_array($tag,$allowed,true))return '';
 $attributes='';
 foreach(($node['attrs']??[]) as $name=>$value){
  $name=['className'=>'class','htmlFor'=>'for','tabIndex'=>'tabindex','fetchPriority'=>'fetchpriority'][$name]??$name;
  if(!preg_match('/^(class|id|href|src|alt|width|height|target|rel|role|loading|decoding|fetchpriority|type|aria-[a-z-]+)$/',$name))continue;
  if(in_array($name,['href','src'],true))$value=esc_url(str_replace('HSH_THEME_URL',get_stylesheet_directory_uri(),(string)$value));
  $attributes.=' '.$name.'="'.esc_attr((string)$value).'"';
 }
 if(in_array($tag,['img','br'],true))return '<'.$tag.$attributes.'>';
 $inside=isset($node['content'])?wp_kses_post($node['content']):'';
 if(!isset($node['content']))foreach(($node['children']??[]) as $child)$inside.=hsh_render_node($child,$depth+1);
 return '<'.$tag.$attributes.'>'.$inside.'</'.$tag.'>';
}
add_action('admin_menu',function(){add_management_page('HSH Visual Pages','HSH Visual Pages','manage_options','hsh-visual','hsh_visual_import_screen');});
function hsh_visual_import_screen(){
 if(!current_user_can('manage_options'))return;
 if(isset($_POST['hsh_visual_import'])){
  check_admin_referer('hsh_visual_import');$data=json_decode(file_get_contents(get_theme_file_path('/visual-content.json')),true);$existing=get_option('hsh_visual_page_ids',[]);
  foreach($data as $lang=>$page){
   if(!empty($existing[$lang])&&get_post($existing[$lang]))continue;
   $content='';foreach($page['sections'] as $section)$content.=serialize_block(['blockName'=>'hsh/section','attrs'=>$section,'innerBlocks'=>[],'innerHTML'=>'','innerContent'=>[]])."\n\n";
   $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>['en'=>'Home — Visual','ko'=>'한국어 — Visual','zh'=>'中文 — Visual'][$lang],'post_name'=>['en'=>'home-visual','ko'=>'ko-visual','zh'=>'zh-visual'][$lang],'post_content'=>wp_slash($content)],true);
   if(is_wp_error($id)){echo '<p>'.esc_html($id->get_error_message()).'</p>';continue;}
   $existing[$lang]=$id;update_post_meta($id,'_hsh_lang',$lang);update_post_meta($id,'_hsh_title',$page['title']);update_post_meta($id,'_hsh_description',$page['description']);
  }
  update_option('hsh_visual_page_ids',$existing);echo '<div class="notice notice-success"><p>Visual drafts created. Your current pages and homepage were kept.</p></div>';
 }
 if(isset($_POST['hsh_use_visual'])){
  check_admin_referer('hsh_use_visual');$ids=get_option('hsh_visual_page_ids',[]);$valid=[];
  foreach($ids as $lang=>$id)if(get_post_status($id)==='publish')$valid[$lang]=$id;
  if(count($valid)===3){update_option('hsh_page_ids',$valid);echo '<div class="notice notice-success"><p>Language links now use the published visual pages. Select the English visual page as homepage in Settings → Reading.</p></div>';}else echo '<div class="notice notice-error"><p>Publish all three visual pages first.</p></div>';
 }
 echo '<div class="wrap"><h1>HSH Visual Pages</h1><p>Create prefilled visual drafts from the supplied design. This preserves existing pages and does not copy later edits from those pages. Copy any recent changes into the new drafts before publishing.</p><form method="post">';wp_nonce_field('hsh_visual_import');submit_button('Create visual drafts','primary','hsh_visual_import');echo '</form>';
 foreach(get_option('hsh_visual_page_ids',[]) as $lang=>$id)echo '<p><a href="'.esc_url(get_edit_post_link($id)).'">Edit '.esc_html(strtoupper($lang)).' visual page</a></p>';
 echo '<p>Review and publish the three pages, then update language links:</p><form method="post">';wp_nonce_field('hsh_use_visual');submit_button('Use published visual pages for language links','secondary','hsh_use_visual');echo '</form><p>Choose Home — Visual under Settings → Reading only when ready. The theme fixes the homepage H1 to the supplied business name. Other editable headings retain H2/H3/H4. Header and footer are theme templates, outside the page editor.</p></div>';
}
