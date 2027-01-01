(function () {
  'use strict';
  if (window.sophiaPageVisitLoaded) return;
  window.sophiaPageVisitLoaded = true;
  const endpoint = '/analytics/visit.php';
  let sent = false;
  function record() {
    if (sent || document.prerendering || document.visibilityState === 'hidden') return;
    const path = location.pathname;
    if (!path || path.length > 512 ||
        /^\/(?:en\/|es\/|de\/|fr\/|it\/|pt\/)?(?:admin|account|newsletter|analytics)(?:\/|$)/i.test(path)) return;
    sent = true;
    // Do not collect query strings, URL fragments or any browser identifier.
    const data = new URLSearchParams({path});
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(endpoint, data)) return;
    } catch (_) {}
    if (typeof fetch === 'function') {
      fetch(endpoint, {method:'POST',body:data,credentials:'same-origin',keepalive:true}).catch(() => {});
    }
  }
  window.addEventListener('pageshow',event => {
    if (event.persisted) {sent = false;record();}
  });
  document.addEventListener('visibilitychange',record);
  document.addEventListener('prerenderingchange',record);
  record();
})();
