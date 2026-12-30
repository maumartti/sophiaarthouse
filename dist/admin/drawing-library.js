(() => {
  const form=document.querySelector('#draw-draft-form');
  if (!form) return;
  const boxes=Array.from(form.querySelectorAll('input[name="drawings[]"]'));
  const status=document.getElementById('draw-selection-count');
  const all=document.getElementById('draw-select-all');
  const refresh=()=>{
    const n=boxes.filter(box=>box.checked).length;
    status.textContent=n+' selected';
    all.textContent=n===boxes.length?'Clear selection':'Select this page';
  };
  boxes.forEach(box=>box.addEventListener('change',refresh));
  all.addEventListener('click',()=>{const select=boxes.some(box=>!box.checked);boxes.forEach(box=>{box.checked=select;});refresh();});
  refresh();
  form.querySelectorAll('.draw-copy').forEach(button=>button.addEventListener('click',async()=>{
    try {
      await navigator.clipboard.writeText(button.dataset.snippet);
      button.textContent='Copied';
      setTimeout(()=>{button.textContent='Copy to post';},1500);
    } catch {
      const details=button.closest('.draw-card').querySelector('details:last-child');
      details.open=true;
      const field=details.querySelector('textarea');
      field.focus();field.select();
      button.textContent='Copy selected code';
    }
  }));
})();
