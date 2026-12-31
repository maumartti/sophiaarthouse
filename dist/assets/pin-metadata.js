(() => {
  'use strict';
  async function copy(text) {
    if(navigator.clipboard?.writeText) {
      try {await navigator.clipboard.writeText(text);return true;} catch {}
    }
    const field=document.createElement('textarea');
    field.value=text;field.style.position='fixed';field.style.opacity='0';document.body.append(field);
    field.select();let ok=false;try{ok=document.execCommand('copy');}catch{}field.remove();return ok;
  }
  document.addEventListener('click',async event=>{
    const button=event.target.closest?.('button[data-pin-copy]');
    if(!button)return;
    const status=button.closest('[data-pin-actions]')?.querySelector('[data-pin-copy-status]');
    const ok=await copy(button.getAttribute('data-pin-copy')||'');
    if(status)status.textContent=ok?'Copied.':'Could not copy. Open Pin details to select the text.';
  });
})();
