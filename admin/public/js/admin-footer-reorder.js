(() => {
  const postJson = async (url, csrf, body) => {
    const response = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-Token': csrf,
      },
      body: JSON.stringify(body),
    });
    return response.json().catch(() => ({}));
  };

  const columnsEl = document.getElementById('admin-footer-columns');
  if (columnsEl && typeof Sortable !== 'undefined') {
    Sortable.create(columnsEl, {
      handle: '.admin-nav-tree__handle',
      animation: 150,
      onEnd: async () => {
        const columnIds = [...columnsEl.querySelectorAll(':scope > .admin-footer-column')].map(
          (el) => el.dataset.id,
        );
        await postJson(columnsEl.dataset.reorderUrl, columnsEl.dataset.csrf, { columnIds });
      },
    });
  }

  const collectLinks = (listEl, columnId) => {
    const items = [];
    const walk = (ul) => {
      const parentId = ul.dataset.parentId || null;
      const rows = [...ul.children].filter((el) => el.matches('[data-id]'));
      rows.forEach((el, index) => {
        items.push({
          id: el.dataset.id,
          parentId: parentId || null,
          columnId,
          sortOrder: index * 10,
        });
        const nested = el.querySelector(':scope > ul.admin-nav-tree__list--nested');
        if (nested) {
          walk(nested);
        }
      });
    };
    walk(listEl);
    return items;
  };

  const initLinkList = (listEl) => {
    const columnId = listEl.dataset.columnId;
    const save = async () => {
      const root = listEl.closest('.admin-footer-column')?.querySelector('.admin-footer-links');
      if (!root) {
        return;
      }
      const items = collectLinks(root, columnId);
      await postJson(root.dataset.reorderUrl, root.dataset.csrf, { items });
    };

    Sortable.create(listEl, {
      group: `footer-links-${columnId}`,
      handle: '.admin-nav-tree__handle',
      animation: 150,
      fallbackOnBody: true,
      onEnd: save,
    });
    listEl.querySelectorAll(':scope > li .admin-nav-tree__list--nested').forEach((nested) => {
      initLinkList(nested);
    });
  };

  document.querySelectorAll('.admin-footer-links').forEach((listEl) => initLinkList(listEl));

  const socialEl = document.getElementById('admin-footer-social');
  if (socialEl && typeof Sortable !== 'undefined') {
    Sortable.create(socialEl, {
      handle: '.admin-nav-tree__handle',
      animation: 150,
      onEnd: async () => {
        const ids = [...socialEl.querySelectorAll(':scope > li')].map((el) => el.dataset.id);
        await postJson(socialEl.dataset.reorderUrl, socialEl.dataset.csrf, { ids });
      },
    });
  }
})();