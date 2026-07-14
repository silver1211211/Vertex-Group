(function(){
  'use strict';
  const input=document.getElementById('commandSearch'),results=document.getElementById('commandResults');
  if(!input||!results)return;
  let timer,controller;
  const escape=value=>String(value??'').replace(/[&<>'"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  function render(items){
    if(!items.length){results.innerHTML='<div class="empty-state compact"><i class="fa-solid fa-magnifying-glass"></i><strong>No results found</strong><span>Try a name, email, reference, hash, or record ID.</span></div>';return;}
    let group='';results.innerHTML=items.map((item,index)=>{let heading='';if(item.group!==group){group=item.group;heading=`<div class="command-group">${escape(group)}</div>`;}return heading+`<a class="command-result${index===0?' active':''}" href="${escape(item.url)}"><i class="fa-solid ${escape(item.icon)}"></i><span><strong>${escape(item.label)}</strong><small>${escape(item.meta)}</small></span><i class="fa-solid fa-arrow-right"></i></a>`;}).join('');
  }
  input.addEventListener('input',()=>{
    clearTimeout(timer);const query=input.value.trim();
    if(query.length<2)return;
    timer=setTimeout(async()=>{controller?.abort();controller=new AbortController();results.innerHTML='<div class="command-loading"><span></span><span></span><span></span></div>';try{const response=await fetch(window.VERTEX_ADMIN_SEARCH_URL+'?q='+encodeURIComponent(query),{credentials:'same-origin',signal:controller.signal});const payload=await response.json();render(payload.data?.results||[]);}catch(error){if(error.name!=='AbortError')results.innerHTML='<div class="empty-state compact"><strong>Search unavailable</strong><span>Please try again.</span></div>';}},220);
  });
})();
