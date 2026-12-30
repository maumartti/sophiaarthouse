(() => {
  const feedback = document.getElementById('cover-feedback');
  const resultCount = document.getElementById('cover-result-count');
  const forms = Array.from(document.querySelectorAll('.cover-status-form'));
  if (!feedback || !forms.length || !window.fetch || !window.FormData) return;
  let busy = false;
  const show = (message, error = false) => {
    feedback.hidden = false;
    feedback.classList.toggle('error', error);
    feedback.textContent = message;
  };
  const updateCount = (id, value) => {
    const element = document.getElementById(id);
    if (element) element.textContent = String(value);
  };
  for (const form of forms) {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (busy) return;
      busy = true;
      const button = form.querySelector('button[type="submit"]');
      const action = form.querySelector('input[name="action"]');
      const card = form.closest('.cover-card');
      const data = new FormData(form);
      data.set('response', 'json');
      const originalLabel = button.textContent;
      const buttons = forms.map(f => f.querySelector('button[type="submit"]')).filter(Boolean);
      buttons.forEach(b => { b.disabled = true; });
      button.textContent = 'Saving…';
      try {
        // A hidden input named action shadows HTMLFormElement.action in real browsers.
        const endpoint = form.getAttribute('action');
        if (!endpoint) throw new Error('The cover form has no submission URL.');
        const reply = await fetch(endpoint, {
          method: 'POST',
          body: data,
          credentials: 'same-origin',
          cache: 'no-store',
          headers: {'Accept': 'application/json'}
        });
        let payload;
        try { payload = await reply.json(); }
        catch { throw new Error('The server did not return a valid status. Your session may have expired.'); }
        if (!reply.ok || !payload.ok) throw new Error(payload.error || 'Could not confirm the status.');
        if (String(payload.post_id) !== data.get('post_id') ||
            payload.cover_key !== data.get('cover_key') ||
            typeof payload.used !== 'boolean' ||
            payload.used !== (data.get('action') === 'used') ||
            !payload.counts ||
            !['all', 'pending', 'used', 'recommended'].every(k => Number.isInteger(payload.counts[k]) && payload.counts[k] >= 0) ||
            payload.counts.recommended > payload.counts.pending ||
            !payload.schedule || typeof payload.schedule !== 'object' ||
            payload.counts.pending + payload.counts.used !== payload.counts.all ||
            !Number.isInteger(payload.matched)) {
          throw new Error('The returned cover status or counts could not be verified.');
        }
        updateCount('cover-count-all', payload.counts.all);
        updateCount('cover-count-pending', payload.counts.pending);
        updateCount('cover-count-used', payload.counts.used);
        updateCount('cover-count-recommended', payload.counts.recommended);
        if (resultCount) resultCount.textContent = payload.matched + ' cover' + (payload.matched === 1 ? '' : 's') + ' found.';
        const badge = card.querySelector('[data-cover-badge]');
        const date = card.querySelector('[data-cover-date]');
        if (badge) {
          badge.textContent = payload.used ? 'Used' : 'Pending';
          badge.classList.toggle('cover-used', payload.used);
          badge.classList.toggle('cover-pending', !payload.used);
        }
        if (date) {
          date.hidden = !payload.used;
          date.textContent = payload.used_label || '';
        }
        card.classList.toggle('cover-card-used', payload.used);
        action.value = payload.used ? 'pending' : 'used';
        button.textContent = payload.used ? 'Mark as pending' : 'Mark as used';
        button.classList.toggle('cover-reset', payload.used);
        button.classList.toggle('cover-mark', !payload.used);
        // A use/undo changes the recommendation for every pending cover
        // belonging to this article, not just the card that was clicked.
        for (const related of document.querySelectorAll('.cover-card[data-post-id][data-cover-key]')) {
          if (related.dataset.postId !== String(payload.post_id)) continue;
          const state = payload.schedule[related.dataset.coverKey];
          if (!state) continue;
          const relatedUsed = related.classList.contains('cover-card-used');
          const recommended = !relatedUsed && state.recommended === true;
          related.classList.toggle('cover-card-recommended', recommended);
          const relatedBadge = related.querySelector('[data-cover-badge]');
          if (relatedBadge) {
            relatedBadge.textContent = relatedUsed ? 'Used' : recommended ? 'Recommended' : 'Pending';
            relatedBadge.classList.toggle('cover-used', relatedUsed);
            relatedBadge.classList.toggle('cover-pending', !relatedUsed && !recommended);
            relatedBadge.classList.toggle('cover-recommended', recommended);
          }
          const scheduleLabel = related.querySelector('[data-cover-recommendation]');
          if (scheduleLabel) {
            scheduleLabel.textContent = state.label || '';
            scheduleLabel.hidden = relatedUsed || !state.label;
          }
        }
        show(payload.message);
        // In the All view keep the exact clicked card in place so the change is visible.
        // For a status filter remove it only when it no longer matches.
        if (payload.matches_filter === false) {
          const grid = card.closest('.cover-grid');
          card.remove();
          if (grid && payload.matched > grid.children.length) {
            window.location.reload();
            return;
          }
          if (grid && !grid.children.length) {
            const empty = document.createElement('section');
            empty.className = 'sa-card';
            const p = document.createElement('p');
            p.textContent = new URL(endpoint, window.location.href).searchParams.get('status') === 'recommended'
              ? 'No covers are recommended today for these filters. Check Pending to see upcoming dates.'
              : 'No covers match these filters.';
            empty.appendChild(p);
            grid.replaceWith(empty);
          }
        }
      } catch (error) {
        button.textContent = originalLabel;
        show((error instanceof Error ? error.message : 'Could not confirm the status.') + ' Reload the page before trying again.', true);
      } finally {
        busy = false;
        buttons.forEach(b => { b.disabled = false; });
      }
    });
  }
})();


