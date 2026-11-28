(() => {
  const form = document.getElementById('category-nav-item-form');
  if (!form) {
    return;
  }

  const typeInputs = form.querySelectorAll('input.js-category-nav-icon-type, input[name*="[iconType]"]');
  const panelImage = form.querySelector('.js-category-nav-icon-panel--image');
  const panelSvg = form.querySelector('.js-category-nav-icon-panel--svg');

  const selectedType = () => {
    const checked = [...typeInputs].find((input) => input.checked);
    return checked ? checked.value : 'image';
  };

  const syncPanels = () => {
    const type = selectedType();
    if (panelImage) {
      panelImage.hidden = type !== 'image';
    }
    if (panelSvg) {
      panelSvg.hidden = type !== 'svg';
    }
  };

  typeInputs.forEach((input) => {
    input.addEventListener('change', syncPanels);
  });

  syncPanels();
})();