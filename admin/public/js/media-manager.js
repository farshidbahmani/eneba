/**
 * Cloudflare R2 media library + reusable picker modal for admin forms.
 */
(function () {
  const csrf = () => document.querySelector('meta[name="csrf-media"]')?.content || '';

  const state = {
    modal: null,
    grid: null,
    mode: 'browse', // browse | pick | pickUrl
    multiple: false,
    selected: new Map(),
    targetSelect: null,
    targetUrlInput: null,
    onConfirm: null,
    page: 1,
    filters: {},
  };

  function apiUrl(path) {
    const base = (document.body.dataset.mediaApiBase || '/media/api').replace(/\/$/, '');
    if (path.startsWith('?')) {
      return base + path;
    }
    if (path.startsWith('/')) {
      return base + path;
    }
    return base + '/' + path;
  }

  async function fetchJson(url, options = {}) {
    const headers = { Accept: 'application/json', ...(options.headers || {}) };
    if (options.method && options.method !== 'GET') {
      headers['X-CSRF-Token'] = csrf();
    }
    const res = await fetch(url, { ...options, headers, credentials: 'same-origin' });
    if (!res.ok) {
      let err = 'Request failed';
      try {
        const body = await res.json();
        err = body.error || err;
      } catch (e) {
        /* ignore */
      }
      throw new Error(err);
    }
    if (res.status === 204) return null;
    return res.json();
  }

  function formatBytes(n) {
    if (n < 1024) return n + ' B';
    if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
    return (n / 1048576).toFixed(1) + ' MB';
  }

  function renderCard(item, opts = {}) {
    const card = document.createElement('article');
    card.className = 'admin-media-card';
    card.dataset.id = item.id;
    if (opts.selectable) {
      card.setAttribute('tabindex', '0');
      card.setAttribute('role', 'button');
    }
    const preview = item.isImage
      ? `<img src="${escapeHtml(item.publicUrl)}" alt="" class="admin-media-card__img" loading="lazy">`
      : `<div class="admin-media-card__file">${escapeHtml(item.mimeType)}</div>`;
    card.innerHTML = `
      ${preview}
      <div class="admin-media-card__meta">
        <span class="admin-media-card__name" title="${escapeHtml(item.filename)}">${escapeHtml(item.filename)}</span>
        <span class="admin-media-card__size">${formatBytes(item.sizeBytes)}</span>
      </div>`;
    if (state.selected.has(item.id)) {
      card.classList.add('admin-media-card--selected');
    }
    return card;
  }

  function escapeHtml(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/"/g, '&quot;');
  }

  function renderDetail(item, container) {
    const preview = item.isImage
      ? `<img src="${escapeHtml(item.publicUrl)}" alt="" class="admin-media-detail__preview">`
      : '';
    container.innerHTML = `
      ${preview}
      <dl class="admin-media-detail__dl">
        <dt>Name</dt><dd data-detail-filename>${escapeHtml(item.filename)}</dd>
        <dt>Type</dt><dd>${escapeHtml(item.mimeType)}</dd>
        <dt>Size</dt><dd>${formatBytes(item.sizeBytes)}</dd>
        <dt>Dimensions</dt><dd>${item.width && item.height ? item.width + '×' + item.height : '—'}</dd>
        <dt>Uploaded</dt><dd>${escapeHtml(item.createdAt)}</dd>
        <dt>CDN URL</dt><dd><code class="admin-code">${escapeHtml(item.publicUrl || '')}</code></dd>
        <dt>Storage key</dt><dd><code class="admin-code">${escapeHtml(item.storageKey)}</code></dd>
      </dl>
      <label class="admin-field__label" for="media-rename-${item.id}">Rename</label>
      <input id="media-rename-${item.id}" class="admin-field__control" type="text" value="${escapeHtml(item.filename)}" data-media-rename-input>
      <button type="button" class="admin-btn admin-btn--secondary" data-media-rename-save>Save name</button>
      <button type="button" class="admin-btn admin-btn--danger" data-media-delete>Delete</button>
      <a class="admin-btn admin-btn--secondary" href="${escapeHtml(item.publicUrl || '#')}" target="_blank" rel="noopener">Open CDN</a>`;
    container.querySelector('[data-media-rename-save]')?.addEventListener('click', () => renameItem(item.id, container));
    container.querySelector('[data-media-delete]')?.addEventListener('click', () => deleteItem(item.id));
  }

  async function loadGrid(targetGrid, paginationEl, emptyEl) {
    const params = new URLSearchParams({ page: String(state.page), limit: '24' });
    if (state.filters.q) params.set('q', state.filters.q);
    if (state.filters.type) params.set('type', state.filters.type);
    if (state.filters.from) params.set('from', state.filters.from);
    if (state.filters.to) params.set('to', state.filters.to);

    const data = await fetchJson(apiUrl('?' + params.toString()));
    targetGrid.innerHTML = '';
    if (!data.items.length) {
      emptyEl?.removeAttribute('hidden');
    } else {
      emptyEl?.setAttribute('hidden', '');
    }
    data.items.forEach((item) => {
      const selectable = state.mode === 'pick' || state.mode === 'pickUrl';
      const card = renderCard(item, { selectable });
      card.addEventListener('click', () => onCardClick(item, card, targetGrid));
      targetGrid.appendChild(card);
    });
    if (paginationEl) {
      renderPagination(data.pagination, paginationEl);
    }
  }

  function renderPagination(p, el) {
    if (p.pages <= 1) {
      el.setAttribute('hidden', '');
      return;
    }
    el.removeAttribute('hidden');
    el.innerHTML = '';
    for (let i = 1; i <= p.pages; i++) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'admin-btn admin-btn--secondary' + (i === p.page ? ' is-active' : '');
      btn.textContent = String(i);
      btn.addEventListener('click', () => {
        state.page = i;
        refresh();
      });
      el.appendChild(btn);
    }
  }

  function onCardClick(item, card, grid) {
    if (state.mode === 'browse') {
      showDetail(item);
      return;
    }
    if (state.multiple) {
      if (state.selected.has(item.id)) {
        state.selected.delete(item.id);
        card.classList.remove('admin-media-card--selected');
      } else {
        state.selected.set(item.id, item);
        card.classList.add('admin-media-card--selected');
      }
    } else {
      state.selected.clear();
      grid.querySelectorAll('.admin-media-card--selected').forEach((el) => el.classList.remove('admin-media-card--selected'));
      state.selected.set(item.id, item);
      card.classList.add('admin-media-card--selected');
    }
    updateSelectionLabel();
  }

  function updateSelectionLabel() {
    const label = document.querySelector('[data-media-selection-label]');
    const confirm = document.querySelector('[data-media-modal-confirm]');
    if (!label || !confirm) return;
    const n = state.selected.size;
    label.textContent = n === 0 ? 'Select one or more files' : `${n} selected`;
    confirm.disabled = n === 0;
  }

  function showDetail(item) {
    const modal = document.getElementById('admin-media-modal');
    const modalOpen = modal && !modal.hidden;
    const pageContent = document.querySelector('[data-media-detail-content]');
    const modalAside = modal?.querySelector('[data-media-detail]');
    const modalContent = modalAside?.querySelector('[data-media-detail-content]') || modalAside;

    if (modalOpen && state.mode === 'browse' && modalAside && modalContent) {
      modalAside.removeAttribute('hidden');
      renderDetail(item, modalContent);
      return;
    }

    const panel = document.querySelector('[data-media-detail-panel]');
    const target = pageContent || modalAside;
    if (!target) return;
    panel?.removeAttribute('hidden');
    if (modalAside) {
      modalAside.removeAttribute('hidden');
    }
    renderDetail(item, target.querySelector('[data-media-detail-content]') || target);
  }

  async function renameItem(id, container) {
    const input = container.querySelector('[data-media-rename-input]');
    const filename = input?.value?.trim();
    if (!filename) return;
    const data = await fetchJson(apiUrl('/' + id), {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ filename }),
    });
    container.querySelector('[data-detail-filename]').textContent = data.item.filename;
    refresh();
  }

  async function deleteItem(id) {
    if (!confirm('Delete this file from R2?')) return;
    await fetchJson(apiUrl('/' + id), { method: 'DELETE' });
    state.selected.delete(id);
    refresh();
    document.querySelector('[data-media-detail-panel]')?.setAttribute('hidden', '');
    document.getElementById('admin-media-modal')?.querySelector('[data-media-detail]')?.setAttribute('hidden', '');
  }

  async function uploadFiles(files) {
    for (const file of files) {
      const fd = new FormData();
      fd.append('file', file);
      await fetchJson(apiUrl('/upload'), { method: 'POST', body: fd });
    }
    state.page = 1;
    refresh();
  }

  function bindFilters(root) {
    const q = root.querySelector('[data-media-filter-q]');
    const type = root.querySelector('[data-media-filter-type]');
    const from = root.querySelector('[data-media-filter-from]');
    const to = root.querySelector('[data-media-filter-to]');
    const run = () => {
      state.filters = {
        q: q?.value?.trim() || '',
        type: type?.value || '',
        from: from?.value || '',
        to: to?.value || '',
      };
      state.page = 1;
      refresh();
    };
    q?.addEventListener('input', debounce(run, 250));
    type?.addEventListener('change', run);
    from?.addEventListener('change', run);
    to?.addEventListener('change', run);
    root.querySelector('[data-media-upload-input]')?.addEventListener('change', (e) => {
      const input = e.target;
      if (input.files?.length) {
        uploadFiles([...input.files]).catch((err) => alert(err.message));
        input.value = '';
      }
    });
  }

  function debounce(fn, ms) {
    let t;
    return () => {
      clearTimeout(t);
      t = setTimeout(fn, ms);
    };
  }

  function activeModalRoot() {
    const modal = document.getElementById('admin-media-modal');
    return modal && !modal.hidden ? modal : null;
  }

  function refresh() {
    const modal = activeModalRoot();
    const page = document.querySelector('[data-media-manager-page]');
    const root = modal || page;
    if (!root) return;
    const grid = root.querySelector('[data-media-grid]');
    const pagination = root.querySelector('[data-media-pagination]');
    const empty = root.querySelector('[data-media-empty]');
    if (grid) loadGrid(grid, pagination, empty).catch((e) => alert(e.message));
  }

  function setModalChrome(mode) {
    const modal = document.getElementById('admin-media-modal');
    if (!modal) return;
    const pickerFooter = modal.querySelector('[data-media-modal-footer-picker]');
    const browseFooter = modal.querySelector('[data-media-modal-footer-browse]');
    const title = modal.querySelector('#admin-media-modal-title');
  const detail = modal.querySelector('[data-media-detail]');

    if (mode === 'browse') {
      modal.classList.add('admin-media-modal--browse');
      pickerFooter?.setAttribute('hidden', '');
      browseFooter?.removeAttribute('hidden');
      if (title) title.textContent = 'Media library (Cloudflare R2)';
    } else {
      modal.classList.remove('admin-media-modal--browse');
      browseFooter?.setAttribute('hidden', '');
      pickerFooter?.removeAttribute('hidden');
      if (title) title.textContent = 'Choose media';
      detail?.setAttribute('hidden', '');
    }
  }

  function openModal(options = {}) {
    const modal = document.getElementById('admin-media-modal');
    if (!modal) return;
    state.mode = options.mode || 'pick';
    state.multiple = !!options.multiple;
    state.targetSelect = options.select || null;
    state.targetUrlInput = options.urlInput || null;
    state.selected.clear();
    state.page = 1;
    setModalChrome(state.mode);
    modal.hidden = false;
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('admin-media-modal-open');
    updateSelectionLabel();
    refresh();
  }

  function openBrowseModal() {
    openModal({ mode: 'browse' });
  }

  function closeModal() {
    const modal = document.getElementById('admin-media-modal');
    if (!modal) return;
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('admin-media-modal-open');
    modal.querySelector('[data-media-detail]')?.setAttribute('hidden', '');
    state.selected.clear();
    state.targetSelect = null;
    state.targetUrlInput = null;
  }

  function applyPickerSelection() {
    const items = [...state.selected.values()];
    if (!items.length) return;

    if (state.targetUrlInput) {
      state.targetUrlInput.value = items[0].publicUrl || '';
      state.targetUrlInput.dispatchEvent(new Event('change', { bubbles: true }));
      closeModal();
      return;
    }

    const select = state.targetSelect;
    if (!select) {
      closeModal();
      return;
    }

    const chosen = state.multiple ? items : [items[0]];
    chosen.forEach((item) => {
      let opt = [...select.options].find((o) => o.value === item.id);
      if (!opt) {
        opt = document.createElement('option');
        opt.value = item.id;
        opt.textContent = item.filename;
        select.appendChild(opt);
      }
    });

    if (state.multiple) {
      [...select.options].forEach((o) => {
        o.selected = state.selected.has(o.value);
      });
    } else {
      select.value = chosen[0].id;
    }
    select.dispatchEvent(new Event('change', { bubbles: true }));
    updatePickerPreview(select.closest('[data-media-picker]'));
    closeModal();
  }

  function updatePickerPreview(root) {
    if (!root) return;
    const select = root.querySelector('select');
    const preview = root.querySelector('[data-media-picker-preview]');
    if (!select || !preview) return;
    const opt = select.options[select.selectedIndex];
    if (!select.value || !opt) {
      preview.innerHTML = '<span class="admin-text-muted">No file selected</span>';
      return;
    }
    const label = opt.textContent;
    preview.innerHTML = `<span class="admin-media-picker__name">${escapeHtml(label)}</span>`;
    fetchJson(apiUrl('/' + select.value))
      .then((data) => {
        if (data.item.isImage && data.item.publicUrl) {
          preview.innerHTML = `<img src="${escapeHtml(data.item.publicUrl)}" alt="" class="admin-media-picker__thumb"><span class="admin-media-picker__name">${escapeHtml(data.item.filename)}</span>`;
        }
      })
      .catch(() => {});
  }

  function bindPickers() {
    document.querySelectorAll('[data-media-picker]').forEach((root) => {
      const select = root.querySelector('select');
      updatePickerPreview(root);
      root.querySelector('[data-media-picker-open]')?.addEventListener('click', () => {
        openModal({
          mode: 'pick',
          multiple: root.dataset.multiple === '1',
          select,
        });
      });
      root.querySelector('[data-media-picker-clear]')?.addEventListener('click', () => {
        if (!select) return;
        select.value = '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        updatePickerPreview(root);
      });
      select?.addEventListener('change', () => updatePickerPreview(root));
    });

    document.querySelectorAll('[data-media-url-picker]').forEach((input) => {
      const wrap = document.createElement('div');
      wrap.className = 'admin-media-url-picker';
      input.parentElement?.insertBefore(wrap, input);
      wrap.appendChild(input);
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'admin-btn admin-btn--secondary admin-media-url-picker__btn';
      btn.textContent = 'Pick from library';
      btn.addEventListener('click', () => {
        openModal({ mode: 'pickUrl', urlInput: input });
      });
      wrap.appendChild(btn);
    });
  }

  function init() {
    document.body.dataset.mediaApiBase = document.body.dataset.mediaApiBase || '/media/api';

    const page = document.querySelector('[data-media-manager-page]');
    if (page) {
      state.mode = 'browse';
      bindFilters(page);
      refresh();
    }

    const modal = document.getElementById('admin-media-modal');
    if (modal) {
      bindFilters(modal);
      modal.querySelectorAll('[data-media-modal-close]').forEach((el) => {
        el.addEventListener('click', closeModal);
      });
      modal.querySelector('[data-media-modal-confirm]')?.addEventListener('click', applyPickerSelection);
    }

    document.querySelectorAll('[data-media-open-library]').forEach((el) => {
      el.addEventListener('click', (e) => {
        e.preventDefault();
        openBrowseModal();
      });
    });

    bindPickers();

    const params = new URLSearchParams(window.location.search);
    if (params.get('media') === '1') {
      openBrowseModal();
      params.delete('media');
      const next = params.toString();
      const url = window.location.pathname + (next ? '?' + next : '') + window.location.hash;
      window.history.replaceState({}, '', url);
    }

    window.AdminMedia = { openBrowse: openBrowseModal, openPicker: openModal, close: closeModal };
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();