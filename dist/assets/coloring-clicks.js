(function () {
  'use strict';
  const endpoint = '/freebies/coloring-click.php';
  function record(event) {
    if (!event.isTrusted || (event.type === 'auxclick' && event.button !== 1)) return;
    const link = event.target instanceof Element
      ? event.target.closest('a[data-coloring-action][data-coloring-post][data-coloring-image]') : null;
    if (!link) return;
    const data = new URLSearchParams({
      action: link.dataset.coloringAction,
      post: link.dataset.coloringPost,
      image: link.dataset.coloringImage
    });
    // Do not delay or change the download/navigation if analytics are unavailable.
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(endpoint, data)) return;
    } catch (_) {}
    fetch(endpoint, {method:'POST',body:data,credentials:'same-origin',keepalive:true}).catch(() => {});
  }
  document.addEventListener('click',record);
  document.addEventListener('auxclick',record);
})();
