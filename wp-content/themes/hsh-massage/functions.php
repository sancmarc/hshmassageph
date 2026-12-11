<?php
if(!defined('ABSPATH'))exit;
add_action('after_setup_theme',function(){add_theme_support('title-tag');add_theme_support('post-thumbnails');add_theme_support('custom-logo');add_theme_support('html5',['search-form','gallery','caption','style','script']);add_theme_support('responsive-embeds');});
add_action('wp_enqueue_scripts',function(){wp_enqueue_style('hsh-style',get_stylesheet_uri(),[], '4.2.5');wp_enqueue_script('hsh-site',get_theme_file_uri('/assets/site.js'),[], '4.2.5',true);});
function hsh_lang(){ $value=get_post_meta(get_queried_object_id(),'_hsh_lang',true);return in_array($value,['en','ko','zh'],true)?$value:'en'; }
function hsh_labels(){return ['en'=>['Treatments','About us','Reviews','Service areas','Book a session'],'ko'=>['프로그램','소개','후기','서비스 지역','예약 문의'],'zh'=>['按摩项目','关于我们','客户评价','服务地区','预约按摩']][hsh_lang()];}
function hsh_urls(){ $ids=get_option('hsh_page_ids',[]);$urls=[];foreach(['en','ko','zh'] as $lang){if(!empty($ids[$lang])&&get_post_status($ids[$lang])==='publish')$urls[$lang]=get_permalink($ids[$lang]);}return $urls;}
add_filter('language_attributes',function($output){if(get_post_meta(get_queried_object_id(),'_hsh_lang',true))return 'lang="'.esc_attr(hsh_lang()==='zh'?'zh-Hans':hsh_lang()).'"';return $output;});

add_action('wp_head', function() {

    $groups = [
        'home' => [
            'en'      => home_url('/'),
            'ja'      => home_url('/ja/'),
            'ko'      => home_url('/ko/'),
            'zh-Hans' => home_url('/zh/')
        ],
        'hotel' => [
            'en'      => home_url('/hotel-massage-angeles-city/'),
            'ja'      => home_url('/ja/hotel-massage-angeles-city/'),
            'ko'      => home_url('/ko/hotel-massage-angeles-city/'),
            'zh-Hans' => home_url('/zh/hotel-massage-angeles-city/')
        ]
    ];

    $page_id = get_queried_object_id();

    $home_ids = [21, 128, 22, 23];
    $hotel_ids = [151, 166, 189, 185];

    if (in_array($page_id, $home_ids, true)) {
        $urls = $groups['home'];
    } elseif (in_array($page_id, $hotel_ids, true)) {
        $urls = $groups['hotel'];
    } else {
        return;
    }

    $urls = array_filter($urls, static function($url) {
        $id = url_to_postid($url);
        return $id && get_post_status($id) === 'publish';
    });
    if (!isset($urls['en'])) return;
    foreach ($urls as $lang => $url) {
        echo '<link rel="alternate" hreflang="' .
             esc_attr($lang) .
             '" href="' .
             esc_url($url) .
             '">' . "\n";
    }

    echo '<link rel="alternate" hreflang="x-default" href="' .
         esc_url($urls['en']) .
         '">' . "\n";

}, 5);

add_filter('the_content',function($content){return str_replace('HSH_THEME_URL',esc_url(get_stylesheet_directory_uri()),$content);});
add_filter('document_title_parts',function($parts){if($title=get_post_meta(get_queried_object_id(),'_hsh_title',true))$parts['title']=$title;return $parts;});
add_action('wp_head',function(){if(defined('WPSEO_VERSION')||defined('RANK_MATH_VERSION')||defined('AIOSEO_VERSION'))return;$description=get_post_meta(get_queried_object_id(),'_hsh_description',true);if($description)echo '<meta name="description" content="'.esc_attr($description).'">';});
add_action('admin_menu',function(){add_management_page('HSH Starter Pages','HSH Starter Pages','manage_options','hsh-starter','hsh_import_screen');});
function hsh_import_screen(){
 if(!current_user_can('manage_options'))return;
 if(isset($_POST['hsh_import'])){
  check_admin_referer('hsh_import');$saved=get_option('hsh_page_ids',[]);$data=json_decode(file_get_contents(get_theme_file_path('/starter-content.json')),true);$errors=[];
  foreach($data as $lang=>$page){if(!empty($saved[$lang])&&get_post($saved[$lang]))continue;
   $id=wp_insert_post(['post_type'=>'page','post_status'=>'publish','post_title'=>['en'=>'Home','ko'=>'한국어','zh'=>'中文'][$lang],'post_name'=>['en'=>'home','ko'=>'ko','zh'=>'zh'][$lang],'post_content'=>wp_slash($page['content'])],true);
   if(is_wp_error($id)){$errors[]=$id->get_error_message();continue;}$saved[$lang]=$id;update_post_meta($id,'_hsh_lang',$lang);update_post_meta($id,'_hsh_title',$page['title']);update_post_meta($id,'_hsh_description',$page['description']);
  }
  update_option('hsh_page_ids',$saved);echo '<div class="notice notice-success"><p>Starter pages created. Existing imported pages were kept. Select Home under Settings → Reading when ready.</p></div>';
  foreach($errors as $message)echo '<div class="notice notice-error"><p>'.esc_html($message).'</p></div>';
 }
 echo '<div class="wrap"><h1>Home Sweet Home starter pages</h1><p>Create English, Korean and Simplified Chinese pages. This does not overwrite your existing content or change the homepage. Back up your site first.</p><form method="post">';wp_nonce_field('hsh_import');submit_button('Create starter pages','primary','hsh_import');echo '</form><h2>Edit content</h2><p>Go to Pages and edit Home, 한국어 or 中文. Each section is a labelled Gutenberg Custom HTML block. Edit its text, prices, team specialties, FAQ answers and review excerpts while retaining the HTML tags. Preview before updating. Translations are edited separately.</p></div>';
}

require_once get_theme_file_path("/visual-blocks.php");

require_once get_theme_file_path("/blog-setup.php");

// Section links remain local only on pages that contain the landing sections.
function hsh_section_base(){
 return (is_front_page() || (is_page() && get_post_meta(get_queried_object_id(),'_hsh_lang',true))) ? '' : home_url('/');
}

require_once get_theme_file_path('/native-blocks.php');

// Full Site Editor: native header pattern with install-aware initial links.
add_action('init',function(){
 $urls=hsh_urls();
 $markup=file_get_contents(get_theme_file_path('/header-pattern.html'));
 $markup=str_replace(['HSH_HOME_URL','HSH_BLOG_URL','HSH_EN_URL','HSH_KO_URL','HSH_ZH_URL'],[esc_url(home_url('/')),esc_url(hsh_blog_url()),esc_url($urls['en']??home_url('/')),esc_url($urls['ko']??home_url('/ko/')),esc_url($urls['zh']??home_url('/zh/'))],$markup);
 register_block_pattern('hsh/editable-header',['title'=>'HSH editable header','description'=>'Editable logo, business name, navigation, language links and booking button.','content'=>$markup,'inserter'=>false]);
});
add_action('admin_notices',function(){
 if(!current_user_can('edit_theme_options'))return;
 $screen=get_current_screen();if(!$screen||$screen->id!=='themes')return;
 echo '<div class="notice notice-info"><p>HSH now supports full site editing. Open Appearance → Editor to edit Header, Footer and Templates. Page content is edited in Pages → Home — Native Blocks.</p></div>';
});

add_action('after_switch_theme',function(){
 foreach(['hsh_page_ids','hsh_visual_page_ids','hsh_native_page_ids'] as $option){
  foreach(get_option($option,[]) as $id)if(get_post($id))update_post_meta($id,'_wp_page_template','landing');
 }
});

function hsh_initialize_block_logo(){
 if(has_custom_logo())return;
 $file=get_theme_file_path('/assets/logo.png');
 if(!is_readable($file))return;
 $uploaded=wp_upload_bits('hsh-logo.png',null,file_get_contents($file));
 if(!empty($uploaded['error']))return;
 $id=wp_insert_attachment(['post_mime_type'=>'image/png','post_title'=>'Home Sweet Home Massage logo','post_status'=>'inherit'],$uploaded['file'],0,true);
 if(is_wp_error($id))return;
 require_once ABSPATH.'wp-admin/includes/image.php';
 wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$uploaded['file']));
 update_post_meta($id,'_wp_attachment_image_alt','Home Sweet Home Massage');
 set_theme_mod('custom_logo',$id);
}

add_action('wp_enqueue_scripts',function(){
 wp_add_inline_script('hsh-site','window.hshNavigation='.wp_json_encode(['homeUrl'=>home_url('/'),'lang'=>hsh_lang()]).';','before');
});
// Retire the two import menus from the earlier HTML/custom-section versions.
add_action('admin_menu',function(){
 remove_submenu_page('tools.php','hsh-starter');
 remove_submenu_page('tools.php','hsh-visual');
},999);

// Editable contacts, including sites with a previously saved template override.
add_filter('render_block_core/template-part',function($content,$block){
 if(($block['attrs']['slug']??'')==='contact-buttons')$GLOBALS['hsh_contacts_rendered']=true;
 return $content;
},10,2);
add_action('wp_footer',function(){
 if(!empty($GLOBALS['hsh_contacts_rendered']))return;
 $part=get_block_template(get_stylesheet().'//contact-buttons','wp_template_part');
 if($part)echo do_blocks($part->content);
});
// Use the configured WordPress Site Icon; provide theme icons until one is set.
add_action('wp_head',function(){
 if(has_site_icon())return;
 echo '<link rel="icon" type="image/x-icon" href="'.esc_url(get_theme_file_uri('/assets/favicon.ico')).'">';
 echo '<link rel="icon" type="image/png" sizes="32x32" href="'.esc_url(get_theme_file_uri('/assets/favicon-32.png')).'">';
 echo '<link rel="apple-touch-icon" sizes="180x180" href="'.esc_url(get_theme_file_uri('/assets/apple-touch-icon.png')).'">';
});

// Preserve real 404 responses; redirect only moved URLs through explicit rules.
// Add the editable shared contact section to already-saved native landing pages.
add_filter('render_block_core/group',function($content,$block){
 if(($block['attrs']['anchor']??'')!=='booking')return $content;
 foreach(($block['innerBlocks']??[]) as $child){
  if(($child['blockName']??'')==='core/template-part'&&($child['attrs']['slug']??'')==='contact-section')return $content;
 }
 if(strpos($content,'hsh-section-contacts')!==false)return $content;
 $part=get_block_template(get_stylesheet().'//contact-section','wp_template_part');
 if(!$part)return $content;
 $tag=$block['attrs']['tagName']??'div';$closing='</'.$tag.'>';$position=strrpos($content,$closing);
 if($position===false)return $content;
 return substr($content,0,$position).do_blocks($part->content).substr($content,$position);
},10,2);

require_once get_theme_file_path('/contact-update.php');
// Phase 1: booking conversion enhancements. No booking details are collected by this theme.
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('hsh-conversion', get_theme_file_uri('/assets/conversion.css'), ['hsh-style'], '4.2.0');
    wp_enqueue_script('hsh-conversion', get_theme_file_uri('/assets/conversion.js'), ['hsh-site'], '4.2.0', true);
});
add_action('wp_footer', function() {
    if (is_admin() || is_404() || is_page([482, 602, 603, 604])) return;
    $booking = is_front_page() ? '#booking' : home_url('/#booking');
    echo '<nav class="hsh-mobile-booking" aria-label="Quick booking"><a href="'.esc_url($booking).'">'.esc_html__('Arrange your massage','hsh-massage').'</a></nav>';
}, 30);
