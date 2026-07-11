(function(){
  document.documentElement.dataset.brand='vertex-group';
  document.querySelectorAll('img[alt="AliCore"],img[src*="alilogo"]').forEach(function(img){var mark=document.createElement('span');mark.className='vg-wordmark';mark.textContent='Vertex Group';img.replaceWith(mark)});
  document.querySelectorAll('[data-copy]').forEach(function(button){button.addEventListener('click',function(){var value=document.querySelector(button.dataset.copy);if(value&&navigator.clipboard)navigator.clipboard.writeText(value.value||value.textContent)})});
})();
