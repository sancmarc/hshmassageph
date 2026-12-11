const toggle=document.querySelector('.hsh-menu-toggle'),nav=document.querySelector('.hsh-nav');if(toggle&&nav){toggle.addEventListener('click',()=>{const open=toggle.getAttribute('aria-expanded')!=='true';toggle.setAttribute('aria-expanded',String(open));nav.classList.toggle('open',open);});nav.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');toggle.setAttribute('aria-expanded','false');}));}
document.querySelectorAll('.review-track').forEach(track=>{
 const controls=document.createElement('div');
 controls.className='hsh-review-controls';
 const shell=document.createElement('div');
 shell.className='hsh-review-carousel-shell';
 track.parentNode.insertBefore(shell,track);
 shell.append(track,controls);
 const cards=Array.from(track.children).filter(el=>el.classList.contains('review-card'));
 const reduced=window.matchMedia('(prefers-reduced-motion: reduce)');
 const eligible=cards.length>1;
 let paused=false,focusPaused=false,interactionUntil=0,frame=0,lastTime=0,cycleWidth=0;
 if(eligible){
   cards.forEach(card=>{
     const clone=card.cloneNode(true);
     clone.setAttribute('aria-hidden','true');
     clone.inert=true;
     clone.classList.add('hsh-review-clone');
     track.appendChild(clone);
   });
   const originals=cards.slice();
   originals.forEach(card=>{const clone=card.cloneNode(true);clone.setAttribute('aria-hidden','true');clone.inert=true;clone.classList.add('hsh-review-clone');track.insertBefore(clone,cards[0]);});
   track.classList.add('hsh-review-continuous');
   const measure=()=>{
     const first=cards[0], last=cards[cards.length-1];
     if(first&&last){const gap=parseFloat(getComputedStyle(track).columnGap)||0;cycleWidth=last.offsetLeft+last.offsetWidth-first.offsetLeft+gap;}
   };
   const normalize=()=>{
     if(cycleWidth>0&&track.scrollLeft>=cycleWidth*2)track.scrollLeft-=cycleWidth;
     if(cycleWidth>0&&track.scrollLeft<cycleWidth)track.scrollLeft+=cycleWidth;
   };
   const animate=time=>{
     if(!lastTime)lastTime=time;
     const elapsed=Math.min(time-lastTime,64);
     lastTime=time;
     if(!paused&&!focusPaused&&!reduced.matches&&document.visibilityState==='visible'&&time>interactionUntil&&cycleWidth>0){
       track.scrollLeft+=elapsed*0.025; // 25 pixels per second; continuous, no slide stops
       normalize();
     }
     frame=requestAnimationFrame(animate);
   };
   track.addEventListener('mouseenter',()=>{paused=true;});
   track.addEventListener('mouseleave',()=>{paused=false;});
   shell.addEventListener('focusin',()=>{focusPaused=true;});
   shell.addEventListener('focusout',()=>{focusPaused=shell.contains(document.activeElement);});
   track.addEventListener('touchstart',()=>{interactionUntil=performance.now()+5000;},{passive:true});
   track.addEventListener('touchend',()=>{interactionUntil=performance.now()+3000;},{passive:true});
   track.addEventListener('pointerdown',()=>{interactionUntil=performance.now()+5000;});
   track.addEventListener('scroll',()=>{if(cycleWidth)normalize();},{passive:true});
   window.addEventListener('resize',measure,{passive:true});
   if(document.fonts?.ready)document.fonts.ready.then(measure);
   requestAnimationFrame(()=>{measure();if(cycleWidth)track.scrollLeft=cycleWidth;frame=requestAnimationFrame(animate);});
   window.addEventListener('pagehide',()=>cancelAnimationFrame(frame),{once:true});
 }
 for(const [label,direction] of [['‹',-1],['›',1]]){
   const button=document.createElement('button');
   button.type='button';button.textContent=label;
   button.setAttribute('aria-label',direction<0?'Previous reviews':'Next reviews');
   button.addEventListener('click',()=>{
     interactionUntil=performance.now()+4500;
     const step=(cards[0]?.getBoundingClientRect().width||300)+20;
     if(direction<0&&cycleWidth&&track.scrollLeft<=cycleWidth+step)track.scrollLeft+=cycleWidth;
     track.scrollBy({left:direction*step,behavior:reduced.matches?'instant':'smooth'});
   });
   controls.append(button);
 }
});

// Older saved page content may still contain the former section fragments.
document.querySelectorAll('a[href]').forEach(link=>{
 const raw=link.getAttribute('href');
 try {
  const url=new URL(raw,window.location.href);
  if(url.origin!==window.location.origin)return;
  const aliases={'#treatments':'#services','#about':'#experience'};
  if(!aliases[url.hash])return;
  url.hash=aliases[url.hash];
  link.setAttribute('href',raw.startsWith('#')?url.hash:url.href);
 } catch (_) {}
});

// Shared editable header: section links stay on the displayed landing page.
(function(){
 const aliases={'#treatments':'#services','#about':'#experience'};
 const sections=new Set(['#services','#experience','#reviews','#areas','#booking']);
 const normalize=path=>path.replace(/\/+$/,'')||'/';
 const home=new URL(window.hshNavigation?.homeUrl||'/',window.location.href);
 const current=new URL(window.location.href);
 document.querySelectorAll('.hsh-header a[href]').forEach(link=>{
  try{
   const target=new URL(link.getAttribute('href'),current);
   const fragment=aliases[target.hash]||target.hash;
   if(target.origin!==current.origin||!sections.has(fragment))return;
   if(normalize(target.pathname)!==normalize(home.pathname)&&normalize(target.pathname)!==normalize(current.pathname))return;
   if(!document.getElementById(fragment.slice(1)))return;
   link.setAttribute('href',fragment);
  }catch(_){}
 });
})();

// Translate the supplied shared-header labels without replacing custom wording.
(function(){
 const lang=window.hshNavigation?.lang||'en';
 const translations={
  ko:{'Treatments':'프로그램','About us':'소개','Reviews':'후기','Service areas':'서비스 지역','Blog':'블로그','Book a session':'예약 문의'},
  zh:{'Treatments':'按摩项目','About us':'关于我们','Reviews':'客户评价','Service areas':'服务地区','Blog':'博客','Book a session':'预约按摩'}
 };
 const labels=translations[lang];if(!labels)return;
 document.querySelectorAll('.hsh-header .wp-block-navigation-item__label,.hsh-header .wp-block-button__link').forEach(element=>{
  const text=element.textContent.trim();
  if(labels[text])element.textContent=labels[text];
 });
})();
