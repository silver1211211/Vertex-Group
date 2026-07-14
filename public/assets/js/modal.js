(function(){
  'use strict';
  let activeModal=null,previousFocus=null;
  const focusable='button:not([disabled]),a[href],input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
  window.openModal=function(id){
    const overlay=document.getElementById(id);if(!overlay)return;
    previousFocus=document.activeElement;activeModal=overlay;overlay.classList.add('open');overlay.setAttribute('aria-hidden','false');overlay.setAttribute('role','dialog');overlay.setAttribute('aria-modal','true');document.body.style.overflow='hidden';
    requestAnimationFrame(()=>overlay.querySelector(focusable)?.focus());
  };
  window.closeModal=function(id){
    const overlay=document.getElementById(id);if(!overlay)return;
    overlay.classList.remove('open');overlay.setAttribute('aria-hidden','true');document.body.style.overflow='';if(activeModal===overlay)activeModal=null;if(previousFocus instanceof HTMLElement)previousFocus.focus();
  };
  document.addEventListener('keydown',event=>{
    if(!activeModal)return;
    if(event.key==='Escape'){event.preventDefault();closeModal(activeModal.id);return;}
    if(event.key!=='Tab')return;
    const items=[...activeModal.querySelectorAll(focusable)].filter(item=>item.offsetParent!==null);if(!items.length)return;
    const first=items[0],last=items[items.length-1];if(event.shiftKey&&document.activeElement===first){event.preventDefault();last.focus();}else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first.focus();}
  });
  document.addEventListener('DOMContentLoaded',()=>document.querySelectorAll('.modal-overlay').forEach(modal=>modal.setAttribute('aria-hidden',modal.classList.contains('open')?'false':'true')));
})();
