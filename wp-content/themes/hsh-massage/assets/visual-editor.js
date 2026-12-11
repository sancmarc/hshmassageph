(function(wp){
 const el=wp.element.createElement,Fragment=wp.element.Fragment;
 const {RichText,MediaUpload,MediaUploadCheck,InspectorControls,useBlockProps}=wp.blockEditor;
 const {PanelBody,TextControl,Button}=wp.components;
 function source(value){return (value||'').replace('HSH_THEME_URL',window.hshEditor.themeUrl);}
 function getNode(tree,path){return path.reduce((n,i)=>n.children[i],tree);}
 wp.blocks.registerBlockType('hsh/section',{
  apiVersion:3,title:'HSH visual section',category:'design',icon:'layout',
  attributes:{tree:{type:'object',default:{}},label:{type:'string',default:'Section'}},supports:{html:false},
  edit:function(props){
   const [selected,setSelected]=wp.element.useState([]);
   const tree=props.attributes.tree;
   const update=function(path,values){const copy=JSON.parse(JSON.stringify(tree));Object.assign(getNode(copy,path),values);props.setAttributes({tree:copy});};
   const node=getNode(tree,selected)||tree;
   function render(n,path){
    if(typeof n==='string')return n;
    if(!n.tag)return el('p',{},'Use Tools → HSH Visual Pages to create the prefilled design.');
    const attrs=Object.assign({},n.attrs,{key:path.join('-')});
    if(n.tag==='a'){attrs.onClick=event=>{event.preventDefault();event.stopPropagation();setSelected(path);};}
    if(n.tag==='a' && n.content===undefined){delete attrs.href;attrs.role='button';attrs.tabIndex=0;attrs.onKeyDown=event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();setSelected(path);}};}
    delete attrs.hidden;
    if(n.tag==='details')attrs.open=true;
    if(n.tag==='img'){
     attrs.src=source(attrs.src);
     return el('div',{className:'hsh-image-edit',key:path.join('-')},el('img',attrs),el(MediaUploadCheck,{},el(MediaUpload,{allowedTypes:['image'],onSelect:media=>update(path,{attrs:Object.assign({},n.attrs,{src:media.url,alt:media.alt||'',width:media.width,height:media.height})}),render:({open})=>el(Button,{onClick:open,variant:'secondary'},'Replace image')})));
    }
    if(n.content!==undefined){
     if(n.tag==='a'){attrs.tagName='span';delete attrs.href;delete attrs.target;}else attrs.tagName=n.tag;
     if(n.tag==='h1')return el('h1',Object.assign({},n.attrs),n.content);
     return el(RichText,Object.assign({},attrs,{value:n.content,allowedFormats:['core/bold','core/italic','core/link'],onFocus:()=>setSelected(path),onChange:value=>update(path,{content:value})}));
    }
    return el(n.tag,attrs,(n.children||[]).map((child,i)=>render(child,path.concat(i))));
   }
   return el(Fragment,{},el(InspectorControls,{},el(PanelBody,{title:'Section settings'},el(TextControl,{label:'Section label',value:props.attributes.label,onChange:label=>props.setAttributes({label})}),node.tag==='a'&&el(TextControl,{label:'Link URL',value:(node.attrs||{}).href||'',onChange:href=>update(selected,{attrs:Object.assign({},node.attrs,{href})})}))),el('div',useBlockProps(),el('div',{className:'hsh-editor-label'},props.attributes.label+' — click text to edit'),render(tree,[])));
  },save:function(){return null;}
 });
})(window.wp);
