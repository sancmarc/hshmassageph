(function(wp){
 'use strict';
 const form=document.getElementById('hsh-native-form');
 if(!form)return;
 const status=document.getElementById('hsh-native-status');
 function make(node){
  if(!wp.blocks.getBlockType(node.name))throw new Error('Missing native block: '+node.name+'. Please update WordPress.');
  return wp.blocks.createBlock(node.name,node.attributes,(node.innerBlocks||[]).map(make));
 }
 form.addEventListener('submit',function(event){
  try{
   if(!wp.blocks.getBlockType('core/group'))wp.blockLibrary.registerCoreBlocks();
   const payload={};
   for(const [lang,page] of Object.entries(window.hshNativeData)){
    const content=wp.blocks.serialize(page.blocks.map(make));
    const parsed=wp.blocks.parse(content);
    function validate(blocks){for(const b of blocks){if(!b.isValid)throw new Error('Gutenberg validation failed for '+b.name);validate(b.innerBlocks||[]);}}
    validate(parsed);payload[lang]=content;
   }
   document.getElementById('hsh-native-payload').value=JSON.stringify(payload);
   status.textContent='Saving native drafts…';
  }catch(error){event.preventDefault();status.textContent=error.message;}
 });
})(window.wp);
