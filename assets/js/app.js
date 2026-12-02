'use strict';
const menu=document.querySelector('.menu-toggle'),nav=document.querySelector('.nav');
menu?.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});
nav?.querySelectorAll('a').forEach(a=>a.addEventListener('click',()=>{nav.classList.remove('open');menu?.setAttribute('aria-expanded','false')}));
const langMenu=document.querySelector('.lang-switch');
document.querySelectorAll('.lang-menu a').forEach(a=>a.addEventListener('click',()=>{if(location.hash){const url=new URL(a.href);url.hash=location.hash;a.href=url.href;}}));
document.addEventListener('click',e=>{if(langMenu?.open&&!langMenu.contains(e.target))langMenu.open=false;});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(langMenu?.open){langMenu.open=false;langMenu.querySelector('summary')?.focus();}if(nav?.classList.contains('open')){nav.classList.remove('open');menu?.setAttribute('aria-expanded','false');menu?.focus();}}});
document.querySelectorAll('.filter').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.filter').forEach(x=>{x.classList.remove('selected');x.setAttribute('aria-pressed','false')});b.classList.add('selected');b.setAttribute('aria-pressed','true');let visible=0;document.querySelectorAll('.project-card').forEach(card=>{card.hidden=b.dataset.filter!=='all'&&card.dataset.group!==b.dataset.filter;if(!card.hidden)visible++});const count=document.querySelector('[data-project-count]');if(count)count.textContent=visible;}));
const form=document.querySelector('.contact-form');form?.addEventListener('submit',e=>{const b=e.currentTarget.querySelector('[type=submit]');b.disabled=true;b.textContent=b.dataset.sending});
window.addEventListener('pageshow',()=>{const b=form?.querySelector('[type=submit]');if(b){b.disabled=false;if(b.dataset.original)b.textContent=b.dataset.original}});
if(!matchMedia('(prefers-reduced-motion: reduce)').matches){if(window.gsap)gsap.from('.hero-content > *',{opacity:0,y:18,duration:.8,stagger:.09,ease:'power2.out'});if(document.getElementById('orb')&&!matchMedia('(max-width: 700px)').matches)import('./orb.js').catch(()=>{});}
if('IntersectionObserver'in window){const observer=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting)document.querySelectorAll('.nav a').forEach(a=>a.classList.toggle('active',a.getAttribute('href')==='#'+e.target.id))}),{rootMargin:'-20% 0px -65% 0px'});document.querySelectorAll('main section[id]').forEach(s=>observer.observe(s))}
// Automatically rotate published projects. Reduced-motion users get manual navigation only.
const carousel=document.querySelector('.feature-carousel');
if(carousel){
 const slides=[...carousel.querySelectorAll('.feature-slide')],controls=carousel.querySelector('.feature-controls'),progress=carousel.querySelector('.feature-progress'),counter=carousel.querySelector('[data-current]'),segments=[...carousel.querySelectorAll('[data-slide]')];
 if(slides.length>1){
  controls.hidden=false;progress.hidden=false;
  let current=0,elapsed=0,last=0,inView=!('IntersectionObserver'in window);const duration=6500;const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const paint=()=>{segments.forEach((segment,i)=>{segment.querySelector('span').style.width=i<current?'100%':i===current?Math.min(elapsed/duration*100,100)+'%':'0%';if(i===current)segment.setAttribute('aria-current','true');else segment.removeAttribute('aria-current');});};
  const show=i=>{slides[current].hidden=true;current=(i+slides.length)%slides.length;slides[current].hidden=false;slides[current].classList.remove('slide-enter');void slides[current].offsetWidth;slides[current].classList.add('slide-enter');counter.textContent=String(current+1).padStart(2,'0');elapsed=0;last=0;paint();};
  carousel.querySelector('[data-prev]').addEventListener('click',()=>show(current-1));carousel.querySelector('[data-next]').addEventListener('click',()=>show(current+1));segments.forEach((button,i)=>button.addEventListener('click',()=>show(i)));
  if('IntersectionObserver'in window)new IntersectionObserver(entries=>{inView=entries[0].isIntersecting;last=0;},{threshold:.1}).observe(carousel);
  const tick=now=>{if(!reduced.matches&&inView&&!document.hidden&&!(matchMedia('(hover: hover)').matches&&carousel.matches(':hover'))&&!carousel.querySelector(':focus-visible')){if(last)elapsed+=Math.min(now-last,100);if(elapsed>=duration)show(current+1);paint();last=now;}else last=0;requestAnimationFrame(tick);};
  paint();requestAnimationFrame(tick);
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
