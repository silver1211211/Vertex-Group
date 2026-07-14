(function(){
  'use strict';
  const root=document.documentElement,body=document.body,sidebar=document.getElementById('sidebar');
  const overlay=document.getElementById('drawerOverlay'),notificationPanel=document.getElementById('notificationPanel');
  const commandOverlay=document.getElementById('commandOverlay'),commandSearch=document.getElementById('commandSearch');
  const commandResults=document.getElementById('commandResults');
  const savedTheme=localStorage.getItem('vertex-admin-theme')||'system';
  function resolvedTheme(value){return value==='system'?(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'):value;}
  function applyTheme(value){root.dataset.theme=resolvedTheme(value);root.dataset.themePreference=value;localStorage.setItem('vertex-admin-theme',value);}
  applyTheme(savedTheme);
  matchMedia('(prefers-color-scheme: dark)').addEventListener('change',()=>{if(root.dataset.themePreference==='system')applyTheme('system');});
  document.getElementById('themeToggle')?.addEventListener('click',()=>{const order=['light','dark','system'];applyTheme(order[(order.indexOf(root.dataset.themePreference)+1)%order.length]);});
  document.getElementById('sidebarCollapse')?.addEventListener('click',()=>{body.classList.toggle('sidebar-collapsed');localStorage.setItem('vertex-admin-sidebar',body.classList.contains('sidebar-collapsed')?'collapsed':'open');});
  if(localStorage.getItem('vertex-admin-sidebar')==='collapsed'&&innerWidth>820)body.classList.add('sidebar-collapsed');
  function openSidebar(){sidebar?.classList.add('open');overlay?.classList.add('open');}
  function closeSidebar(){sidebar?.classList.remove('open');overlay?.classList.remove('open');}
  window.openSidebar=openSidebar;window.closeSidebar=closeSidebar;
  document.getElementById('sidebarOpen')?.addEventListener('click',openSidebar);overlay?.addEventListener('click',closeSidebar);
  sidebar?.querySelectorAll('a').forEach(a=>a.addEventListener('click',closeSidebar));
  document.querySelectorAll('[data-nav-group]>.nav-group-toggle').forEach(btn=>btn.addEventListener('click',()=>{const group=btn.parentElement;group.classList.toggle('open');btn.setAttribute('aria-expanded',group.classList.contains('open')?'true':'false');}));
  function toggleNotifications(force){const open=force??!notificationPanel.classList.contains('open');notificationPanel.classList.toggle('open',open);notificationPanel.setAttribute('aria-hidden',open?'false':'true');document.getElementById('notificationTrigger')?.setAttribute('aria-expanded',open?'true':'false');}
  document.getElementById('notificationTrigger')?.addEventListener('click',()=>toggleNotifications());
  document.querySelector('[data-close-notifications]')?.addEventListener('click',()=>toggleNotifications(false));
  function navItems(query=''){const q=query.trim().toLowerCase();return (window.VERTEX_ADMIN_NAV||[]).filter(i=>!q||i.label.toLowerCase().includes(q));}
  function renderCommands(query=''){const items=navItems(query);commandResults.innerHTML=items.length?items.map((i,n)=>`<a class="command-result${n===0?' active':''}" href="${i.url}"><i class="fa-solid ${i.icon}"></i><span>${i.label}</span></a>`).join(''):'<div class="empty-state compact"><strong>No matching admin page</strong><span>Try users, withdrawals, security, or messages.</span></div>';}
  function openCommand(){renderCommands();commandOverlay.classList.add('open');commandOverlay.setAttribute('aria-hidden','false');setTimeout(()=>commandSearch.focus(),0);}
  function closeCommand(){commandOverlay.classList.remove('open');commandOverlay.setAttribute('aria-hidden','true');commandSearch.value='';}
  document.getElementById('globalSearchTrigger')?.addEventListener('click',openCommand);commandOverlay?.addEventListener('click',e=>{if(e.target===commandOverlay)closeCommand();});commandSearch?.addEventListener('input',()=>renderCommands(commandSearch.value));
  document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();openCommand();}if(e.key==='Escape'){closeCommand();closeSidebar();toggleNotifications(false);}if(e.key==='Enter'&&commandOverlay.classList.contains('open')){const active=commandResults.querySelector('.command-result.active')||commandResults.querySelector('.command-result');if(active)location.href=active.href;}});
  const profileTrigger=document.getElementById('profileTrigger'),profileMenu=document.getElementById('profileMenu');
  function toggleProfile(force){if(!profileMenu)return;const open=force??profileMenu.hidden;profileMenu.hidden=!open;profileTrigger?.setAttribute('aria-expanded',open?'true':'false');}
  profileTrigger?.addEventListener('click',event=>{event.stopPropagation();toggleProfile();});document.addEventListener('click',()=>toggleProfile(false));profileMenu?.addEventListener('click',event=>event.stopPropagation());
  const clock=document.querySelector('#adminClock span');function updateClock(){if(clock)clock.textContent=new Intl.DateTimeFormat(undefined,{hour:'2-digit',minute:'2-digit'}).format(new Date());}updateClock();setInterval(updateClock,30000);
  window.showToast=function(msg,type='green'){const t=document.getElementById('__toast');if(!t)return;t.className=`toast toast-${type} show`;t.textContent=msg;clearTimeout(t._timer);t._timer=setTimeout(()=>t.classList.remove('show'),3200);};
  document.querySelectorAll('.table-wrap table').forEach(table=>{table.setAttribute('role','table');table.querySelectorAll('thead th').forEach(th=>th.setAttribute('scope','col'));});
})();
