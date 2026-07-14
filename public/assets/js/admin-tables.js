(function(){
  'use strict';
  document.querySelectorAll('.table-wrap table').forEach(table=>{
    if(!table.closest('.wd-table-wrap'))table.classList.add('responsive-table-ready');
    const headers=[...table.querySelectorAll('thead th')];
    headers.forEach((header,index)=>{
      if(header.matches('[data-no-sort]')||!header.textContent.trim())return;
      header.classList.add('sortable');header.tabIndex=0;header.setAttribute('aria-sort','none');
      const sort=()=>{const body=table.tBodies[0];if(!body)return;const ascending=header.getAttribute('aria-sort')!=='ascending';headers.forEach(h=>h.setAttribute('aria-sort','none'));header.setAttribute('aria-sort',ascending?'ascending':'descending');const rows=[...body.rows].filter(row=>!row.classList.contains('wd-detail-row')&&!row.classList.contains('empty-row'));rows.sort((a,b)=>{const av=a.cells[index]?.dataset.sort??a.cells[index]?.textContent.trim()??'';const bv=b.cells[index]?.dataset.sort??b.cells[index]?.textContent.trim()??'';const an=Number(av.replace(/[$,%]/g,'')),bn=Number(bv.replace(/[$,%]/g,''));const result=Number.isNaN(an)||Number.isNaN(bn)?av.localeCompare(bv,undefined,{numeric:true,sensitivity:'base'}):an-bn;return ascending?result:-result;});rows.forEach(row=>body.appendChild(row));};
      header.addEventListener('click',sort);header.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();sort();}});
    });
    table.querySelectorAll('tbody tr').forEach(row=>{[...row.cells].forEach((cell,index)=>{if(headers[index])cell.dataset.label=headers[index].textContent.trim();});});
  });
  document.addEventListener('click',event=>{const button=event.target.closest('[data-copy]');if(!button)return;if(button.hasAttribute('onclick'))return;navigator.clipboard.writeText(button.dataset.copy||'').then(()=>window.showToast?.(button.dataset.copyMessage||'Copied','green')).catch(()=>window.showToast?.('Copy failed','red'));});
})();
