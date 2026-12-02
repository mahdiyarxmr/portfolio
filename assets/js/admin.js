'use strict';
document.querySelectorAll('[data-confirm]').forEach(el=>el.addEventListener('submit',e=>{if(!confirm(el.dataset.confirm)||el.dataset.confirmTwice&&!confirm(el.dataset.confirmTwice))e.preventDefault()}));
document.querySelectorAll('[data-copy]').forEach(el=>el.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(el.dataset.copy);el.textContent='Copied';}catch{alert('Copy failed; please copy manually.')}}));
