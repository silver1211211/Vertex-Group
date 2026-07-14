function openAccountMenu(){var el=document.getElementById('accountMenuOverlay');if(!el)return;el.hidden=false;el.style.display='';el.classList.add('open');document.body.style.overflow='hidden';}
function closeAccountMenu(){var el=document.getElementById('accountMenuOverlay');if(!el)return;el.classList.remove('open');el.hidden=true;el.style.display='none';document.body.style.overflow='';}
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeAccountMenu();});
