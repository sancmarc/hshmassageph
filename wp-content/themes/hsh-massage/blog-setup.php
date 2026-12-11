<?php
if(!defined('ABSPATH'))exit;
function hsh_blog_url(){ $id=(int)get_option('page_for_posts');return $id?get_permalink($id):home_url('/blog/'); }
add_action('admin_menu',function(){add_management_page('HSH Blog Setup','HSH Blog Setup','manage_options','hsh-blog','hsh_blog_screen');});
function hsh_blog_screen(){
 if(!current_user_can('manage_options'))return;
 if(isset($_POST['hsh_blog_setup'])){
  check_admin_referer('hsh_blog_setup');
  if(!get_option('page_for_posts')){
   $existing=get_page_by_path('blog');$id=$existing?$existing->ID:wp_insert_post(['post_type'=>'page','post_title'=>'Blog','post_name'=>'blog','post_status'=>'publish'],true);
   if(!is_wp_error($id))update_option('page_for_posts',$id);else echo '<p>'.esc_html($id->get_error_message()).'</p>';
  }
  if(!get_option('hsh_blog_draft_id')){
   $content='<!-- wp:paragraph --><p>A home or hotel massage gives you a chance to pause without travelling to a spa. A few simple preparations can help your appointment go smoothly.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Confirm your booking details</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Tell the team your address or hotel name, preferred treatment and requested time. Ask them to confirm availability, the total price, any travel charge and the expected arrival time.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Check access with your hotel</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>If you are staying in a hotel, check its visitor policy before booking. Arrange any reception approval or entry instructions in advance.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Prepare a comfortable space</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Choose a quiet area with enough room for the agreed service. Ask the booking team what equipment they bring and what you need to provide.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Discuss your preferences</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Tell your therapist your preferred pressure and any areas you want them to avoid. Mention relevant health conditions, recent injuries or discomfort before the session. Ask a qualified healthcare professional if you are unsure whether massage is suitable for you.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Speak up during the session</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Your comfort matters. Ask for a pressure adjustment or pause whenever you need one.</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2} --><h2 class="wp-block-heading">Arrange your visit</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>Home Sweet Home Massage serves homes and hotels in Angeles City, Clark and nearby Pampanga areas, subject to booking availability. Call <a href="tel:+639289493590">0928 949 3590</a> to confirm the details of your visit.</p><!-- /wp:paragraph -->';
   $id=wp_insert_post(['post_type'=>'post','post_status'=>'draft','post_title'=>'How to prepare for a home or hotel massage in Angeles City and Clark','post_name'=>'prepare-home-hotel-massage-angeles-clark','post_content'=>wp_slash($content),'post_excerpt'=>'A simple checklist for booking details, hotel access, a comfortable space and communication with your therapist.'],true);
   if(!is_wp_error($id))update_option('hsh_blog_draft_id',$id);
  }
  echo '<div class="notice notice-success"><p>Blog setup completed. Review the starter article in Posts before publishing.</p></div>';
 }
 echo '<div class="wrap"><h1>HSH Blog Setup</h1><p>Create a Blog listing page and one draft article. Existing posts and an existing posts-page setting are preserved. Your static homepage must remain selected in Settings → Reading.</p><form method="post">';wp_nonce_field('hsh_blog_setup');submit_button('Set up blog and draft article','primary','hsh_blog_setup');echo '</form></div>';
}
