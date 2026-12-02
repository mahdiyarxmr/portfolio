'use strict';
const menu=document.querySelector('.menu-toggle'),nav=document.querySelector('.nav');
menu?.addEventListener('click',()=>{if(!nav)return;const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});
nav?.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');menu?.setAttribute('aria-expanded','false')}));
const langMenu=document.querySelector('.lang-switch');
langMenu?.addEventListener('toggle',()=>document.body.classList.toggle('lang-menu-open',langMenu.open));
document.querySelectorAll('.lang-menu a').forEach(a=>a.addEventListener('click',()=>{if(location.hash){const url=new URL(a.href);url.hash=location.hash;a.href=url.href;}}));
document.addEventListener('click',e=>{if(langMenu?.open&&!langMenu.contains(e.target))langMenu.open=false;});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(langMenu?.open){langMenu.open=false;langMenu.querySelector('summary')?.focus();}if(nav?.classList.contains('open')){nav.classList.remove('open');menu?.setAttribute('aria-expanded','false');menu?.focus();}}});
document.querySelectorAll('.filter').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.filter').forEach(x=>{x.classList.remove('selected');x.setAttribute('aria-pressed','false')});b.classList.add('selected');b.setAttribute('aria-pressed','true');let visible=0;document.querySelectorAll('.project-card').forEach(card=>{card.hidden=b.dataset.filter!=='all'&&card.dataset.group!==b.dataset.filter;if(!card.hidden)visible++});const count=document.querySelector('[data-project-count]');if(count)count.textContent=visible;}));
const form=document.querySelector('.contact-form');
if(form){
 const fields=[...form.querySelectorAll('input[required],textarea[required]')];
 const validate=field=>{
  let message='';const value=field.value.trim();
  if(!value)message=form.dataset.required;
  else if(field.type==='email'&&!field.validity.valid)message=form.dataset.email;
  else if(field.name==='message'&&[...value].length<5)message=form.dataset.short;
  const target=document.getElementById('error-'+field.name);
  target.textContent=message;target.hidden=!message;
  if(message)field.setAttribute('aria-invalid','true');else field.removeAttribute('aria-invalid');
  return !message;
 };
 form.noValidate=true;
 fields.forEach(field=>field.addEventListener('input',()=>{if(field.hasAttribute('aria-invalid'))validate(field)}));
 form.addEventListener('submit',e=>{
  const invalid=fields.filter(field=>!validate(field));
  if(invalid.length){e.preventDefault();invalid[0].focus();return;}
  const b=form.querySelector('[type=submit]');b.disabled=true;b.textContent=b.dataset.sending;
 });
}
window.addEventListener('pageshow',()=>{const b=form?.querySelector('[type=submit]');if(b){b.disabled=false;if(b.dataset.original)b.textContent=b.dataset.original}});
if(!matchMedia('(prefers-reduced-motion: reduce)').matches){if(window.gsap)gsap.from('.hero-content > *',{y:18,duration:.8,stagger:.09,ease:'power2.out'});if(document.getElementById('orb')&&!matchMedia('(max-width: 700px)').matches)import('./orb.js').catch(()=>{});}
if('IntersectionObserver'in window){const observer=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting)document.querySelectorAll('.nav a').forEach(a=>a.classList.toggle('active',a.getAttribute('href')==='#'+e.target.id))}),{rootMargin:'-20% 0px -65% 0px'});document.querySelectorAll('main section[id]').forEach(s=>observer.observe(s))}
// Automatically rotate published projects. Reduced-motion users get manual navigation only.
const carousel=document.querySelector('.feature-carousel');
if(carousel){
 const slides=[...carousel.querySelectorAll('.feature-slide')],controls=carousel.querySelector('.feature-controls'),progress=carousel.querySelector('.feature-progress'),counter=carousel.querySelector('[data-current]'),segments=[...carousel.querySelectorAll('[data-slide]')];
 if(slides.length>1){
  controls.hidden=false;progress.hidden=false;
  let current=0,elapsed=0,last=0,frame=0,inView=!('IntersectionObserver'in window);const duration=6500;const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const paint=()=>{segments.forEach((segment,i)=>{segment.querySelector('span').style.width=i<current?'100%':i===current?Math.min(elapsed/duration*100,100)+'%':'0%';if(i===current)segment.setAttribute('aria-current','true');else segment.removeAttribute('aria-current');});};
  const show=i=>{slides[current].hidden=true;current=(i+slides.length)%slides.length;slides[current].hidden=false;slides[current].classList.remove('slide-enter');void slides[current].offsetWidth;slides[current].classList.add('slide-enter');counter.textContent=String(current+1).padStart(2,'0');elapsed=0;last=0;paint();};
  carousel.querySelector('[data-prev]').addEventListener('click',()=>show(current-1));carousel.querySelector('[data-next]').addEventListener('click',()=>show(current+1));segments.forEach((button,i)=>button.addEventListener('click',()=>show(i)));
  carousel.addEventListener('keydown',event=>{if(!event.target.closest('[data-prev],[data-next],[data-slide]')||!['ArrowLeft','ArrowRight'].includes(event.key))return;event.preventDefault();const rtl=getComputedStyle(carousel).direction==='rtl';const forward=(event.key==='ArrowRight')!==rtl;show(current+(forward?1:-1));});
  let touch=null;carousel.addEventListener('touchstart',event=>{if(event.touches.length===1)touch={x:event.touches[0].clientX,y:event.touches[0].clientY};},{passive:true});carousel.addEventListener('touchend',event=>{if(!touch||!event.changedTouches.length)return;const dx=event.changedTouches[0].clientX-touch.x,dy=event.changedTouches[0].clientY-touch.y;touch=null;if(Math.abs(dx)<50||Math.abs(dx)<Math.abs(dy)*1.3)return;const rtl=getComputedStyle(carousel).direction==='rtl';show(current+((dx<0)!==rtl?1:-1));},{passive:true});carousel.addEventListener('touchcancel',()=>{touch=null},{passive:true});
  if('IntersectionObserver'in window)new IntersectionObserver(entries=>{inView=entries[0].isIntersecting;last=0;},{threshold:.1}).observe(carousel);
  const tick=now=>{if(!reduced.matches&&inView&&!document.hidden&&!(matchMedia('(hover: hover)').matches&&carousel.matches(':hover'))&&!carousel.querySelector(':focus-visible')){if(last)elapsed+=Math.min(now-last,100);if(elapsed>=duration)show(current+1);paint();last=now;}else last=0;frame=0;if(!reduced.matches)frame=requestAnimationFrame(tick);};
  const motionChanged=()=>{if(reduced.matches){if(frame)cancelAnimationFrame(frame);frame=0;last=0;}else if(!frame)frame=requestAnimationFrame(tick)};
  reduced.addEventListener('change',motionChanged);paint();motionChanged();
 }
}
// Native dialog provides focus containment and Escape; links remain usable without JavaScript.
const galleryDialog=document.querySelector('.gallery-dialog');
if(galleryDialog&&typeof galleryDialog.showModal==='function'){
 let opener=null;const image=galleryDialog.querySelector('img'),caption=galleryDialog.querySelector('p');
 document.querySelectorAll('.gallery-open').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();opener=link;image.src=link.getAttribute('href');image.alt=link.querySelector('img').alt;caption.textContent=link.parentElement.querySelector('figcaption').innerText;galleryDialog.showModal();}));
 galleryDialog.querySelector('.gallery-close').addEventListener('click',()=>galleryDialog.close());
 galleryDialog.addEventListener('click',event=>{if(event.target===galleryDialog)galleryDialog.close()});
 galleryDialog.addEventListener('close',()=>{image.removeAttribute('src');opener?.focus()});
}
