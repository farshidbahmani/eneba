(() => {
  const list = document.getElementById('admin-homepage-category-nav-list');
  if (!list || typeof Sortable === 'undefined') {
    return;
  }

  const statusEl = document.getElementById('admin-homepage-category-nav-reorder-status');
  const reorderUrl = list.dataset.reorderUrl;
  const csrf = list.dataset.csrf;

  const showStatus = (text, isError) => {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.textContent = text;
    statusEl.classList.toggle('admin-flash--error', Boolean(isError));
    statusEl.classList.toggle('admin-text-muted', !isError);
  };

  const collectItems = () =>
    [...list.children]
      .filter((el) => el.matches('[data-id]'))
      .map((el, index) => ({
        id: el.dataset.id,
        sortOrder: index * 10,
      }));

  let saveTimer;

  const saveOrder = () => {
    window.clearTimeout(saveTimer);
    saveTimer = window.setTimeout(async () => {
      try {
        const response = await fetch(reorderUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-Token': csrf,
          },
          body: JSON.stringify({ items: collectItems() }),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
          showStatus(payload.error || 'Could not save order.', true);
          return;
        }
        showStatus('Display order saved.', false);
      } catch {
        showStatus('Network error while saving order.', true);
      }
    }, 400);
  };

  Sortable.create(list, {
    handle: '.admin-nav-tree__handle',
    animation: 150,
    onEnd: saveOrder,
  });
})();