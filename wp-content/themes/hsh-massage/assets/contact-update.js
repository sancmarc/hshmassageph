(function(wp){
 const form=document.getElementById('hsh-contact-update-form');if(!form)return;
 const status=document.getElementById('hsh-contact-update-status');
 function clean(block){
  block.innerBlocks=(block.innerBlocks||[]).filter(child=>!(child.name==='core/buttons'&&child.innerBlocks.some(button=>(button.attributes.className||'').split(' ').includes('hsh-section-phone'))));
  block.innerBlocks.forEach(clean);return block;
 }
 function validate(blocks){for(const b of blocks){if(!b.isValid)throw Error('Invalid block '+b.name+'. Resolve it in the page editor first.');validate(b.innerBlocks||[]);}}
 form.addEventListener('submit',event=>{
  try{
   if(!wp.blocks.getBlockType('core/group'))wp.blockLibrary.registerCoreBlocks();
   const changes=[];
   for(const record of window.hshContactUpdate.pages){
    const blocks=wp.blocks.parse(record.content);let changed=false;
    function visit(list){for(const block of list){
     if(block.name==='core/group'&&block.attributes.anchor==='booking'){
      validate([block]);let found=false;
      block.innerBlocks=block.innerBlocks.flatMap(child=>{
       if(child.name==='core/template-part'&&child.attributes.slug==='contact-section'){found=true;return wp.blocks.parse(window.hshContactUpdate.contacts).map(clean);}
       if((child.attributes.className||'').split(' ').includes('hsh-section-contacts')){found=true;return [clean(child)];}
       return [child];
      });
      if(!found)block.innerBlocks.push(...wp.blocks.parse(window.hshContactUpdate.contacts).map(clean));
      changed=true;
     }else visit(block.innerBlocks||[]);
    }}visit(blocks);
    if(changed){validate(blocks);const content=wp.blocks.serialize(blocks);validate(wp.blocks.parse(content));changes.push({id:record.id,hash:record.hash,content});}
   }
   if(!changes.length)throw Error('No native Booking sections found in your registered pages.');
   document.getElementById('hsh-contact-update-payload').value=JSON.stringify(changes);status.textContent='Saving editable contact icons…';
  }catch(error){event.preventDefault();status.textContent=error.message;}
 });
})(window.wp);
