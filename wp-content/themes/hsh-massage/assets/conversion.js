/* Analytics-ready events; sends only to an existing dataLayer, if configured. */
(function(){
  const supported=/^(https?:|mailto:|tel:)/i;
  document.addEventListener('click',function(event){
    const link=event.target.closest('a[href]'); if(!link)return;
    const href=link.getAttribute('href')||''; let channel='';
    if(/wa\.me|api\.whatsapp\.com/i.test(href))channel='whatsapp';
    else if(/m\.me|messenger\.com|facebook\.com\/messages/i.test(href))channel='messenger';
    else if(/^tel:/i.test(href))channel='phone';
    else if(/viber/i.test(href))channel='viber';
    else if(/kakao/i.test(href))channel='kakao';
    else if(link.closest('.hsh-mobile-booking'))channel='booking_section';
    if(!channel)return;
    if(Array.isArray(window.dataLayer))window.dataLayer.push({event:'hsh_booking_click',booking_channel:channel,page_path:location.pathname});
  },{passive:true});
})();
