(() => {
  const root = document.getElementById('admin-navigation-tree');
  if (!root || typeof Sortable === 'undefined') {
    return;
  }

  const statusEl = document.getElementById('admin-navigation-reorder-status');
  const reorderUrl = root.dataset.reorderUrl;
  const csrf = root.dataset.csrf;

  const showStatus = (text, isError) => {
    if (!statusEl) return;
    statusEl.hidden = false;
    statusEl.textContent = text;
    statusEl.classList.toggle('admin-flash--error', Boolean(isError));
    statusEl.classList.toggle('admin-text-muted', !isError);
  };

  const collectItems = () => {
    const items = [];

    const walkList = (listEl) => {
      const parentId = listEl.dataset.parentId || null;
      const rows = [...listEl.children].filter((el) => el.matches('[data-id]'));
      rows.forEach((el, index) => {
        items.push({
          id: el.dataset.id,
          parentId: parentId || null,
          sortOrder: index * 10,
        });
        const nested = el.querySelector(':scope > ul.admin-nav-tree__list--nested');
        if (nested) {
          walkList(nested);
        }
      });
    };

    walkList(root);
    return items;
  };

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
        showStatus('Order saved. Storefront navigation will update within a moment.', false);
      } catch {
        showStatus('Network error while saving order.', true);
      }
    }, 400);
  };

  const initList = (listEl) => {
    Sortable.create(listEl, {
      group: 'admin-navigation',
      handle: '.admin-nav-tree__handle',
      animation: 150,
      fallbackOnBody: true,
      swapThreshold: 0.65,
      onEnd: saveOrder,
    });
    listEl.querySelectorAll(':scope > li .admin-nav-tree__list--nested').forEach((nested) => {
      initList(nested);
    });
  };

  initList(root);
})();