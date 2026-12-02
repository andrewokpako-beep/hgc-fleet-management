(function () {
  const loadingText = /^(loading|searching|fetching|checking|refreshing|preparing|saving)\b/i;
  function scan(root) {
    const elements = [];
    if (root instanceof Element) elements.push(root);
    if (root && root.querySelectorAll) elements.push(...root.querySelectorAll('.empty, .cert-modal-loading, select, .stat-link strong, .cert-summary-card strong'));
    for (const element of elements) {
      if (element.matches('.empty') && loadingText.test(element.textContent.trim())) {
        element.classList.add('is-skeleton-loading');
        element.setAttribute('aria-busy', 'true');
      }
      if (element.matches('.cert-modal-loading') && loadingText.test(element.textContent.trim())) {
        element.classList.add('is-skeleton-loading');
        element.setAttribute('aria-busy', 'true');
      }
      if (element.matches('select') && loadingText.test(element.selectedOptions[0]?.textContent.trim() || '')) {
        element.classList.add('is-skeleton-control');
        element.setAttribute('aria-busy', 'true');
      }
      if (element.matches('.stat-link strong, .cert-summary-card strong') && /^(?:—|-|\.\.\.|…)$/.test(element.textContent.trim())) {
        element.classList.add('is-skeleton-stat');
        element.setAttribute('aria-label', 'Loading');
      }
    }
  }

  function clearUpdated(element) {
    if (!(element instanceof Element)) return;
    const text = element.textContent.trim();
    if (element.classList.contains('is-skeleton-loading') && !loadingText.test(text)) {
      element.classList.remove('is-skeleton-loading');
      element.removeAttribute('aria-busy');
    }
    if (element.matches('select') && element.classList.contains('is-skeleton-control') && !loadingText.test(element.selectedOptions[0]?.textContent.trim() || '')) {
      element.classList.remove('is-skeleton-control');
      element.removeAttribute('aria-busy');
    }
    if (element.classList.contains('is-skeleton-stat') && !/^(?:—|-|\.\.\.|…)$/.test(text)) {
      element.classList.remove('is-skeleton-stat');
      element.removeAttribute('aria-label');
    }
  }

  scan(document);
  const observer = new MutationObserver(records => {
    for (const record of records) {
      if (record.type === 'characterData') clearUpdated(record.target.parentElement);
      else {
        clearUpdated(record.target);
        record.addedNodes.forEach(node => {
          if (node instanceof Element) {
            scan(node);
            clearUpdated(node);
          }
        });
      }
    }
  });
  observer.observe(document.documentElement, { childList: true, characterData: true, subtree: true });
  window.setTimeout(() => {
    document.querySelectorAll('.is-skeleton-loading, .is-skeleton-stat, .is-skeleton-control').forEach(element => {
      element.classList.remove('is-skeleton-loading', 'is-skeleton-stat', 'is-skeleton-control');
      element.removeAttribute('aria-busy');
      element.removeAttribute('aria-label');
    });
    observer.disconnect();
  }, 45000);
})();
