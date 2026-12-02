(() => {
  if (window.FLEET_PAGE !== 'source-operations') return;

  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[char]));

  function getModal() {
    let modal = document.getElementById('sourceReviewModal');
    if (modal) return modal;
    modal = document.createElement('div');
    modal.id = 'sourceReviewModal';
    modal.className = 'source-review-modal';
    modal.hidden = true;
    modal.innerHTML = `
      <section class="source-review-dialog" role="dialog" aria-modal="true" aria-labelledby="sourceReviewTitle" aria-describedby="sourceReviewDescription">
        <div class="source-review-icon" aria-hidden="true">!</div>
        <div class="source-review-heading"><small>SOURCE SHEET REVIEW</small><h2 id="sourceReviewTitle"></h2></div>
        <button class="source-review-close" type="button" aria-label="Close confirmation">×</button>
        <p id="sourceReviewDescription"></p>
        <dl class="source-review-details" hidden></dl>
        <div class="source-review-result" role="status" aria-live="polite" hidden></div>
        <footer><button class="btn" type="button" data-source-review-cancel>Cancel</button><button class="btn" type="button" data-source-review-confirm></button></footer>
      </section>`;
    document.body.append(modal);
    const close = () => {
      if (modal._saved) { window.location.reload(); return; }
      modal.hidden = true;
      modal.querySelector('[data-source-review-confirm]').disabled = false;
    };
    modal.addEventListener('click', event => {
      if (event.target === modal || event.target.closest('.source-review-close, [data-source-review-cancel]')) close();
    });
    modal.addEventListener('keydown', event => {
      if (event.key === 'Escape') close();
      if (event.key === 'Tab') {
        const buttons = [...modal.querySelectorAll('button:not(:disabled)')];
        if (!buttons.length) return;
        if (event.shiftKey && document.activeElement === buttons[0]) { event.preventDefault(); buttons.at(-1).focus(); }
        else if (!event.shiftKey && document.activeElement === buttons.at(-1)) { event.preventDefault(); buttons[0].focus(); }
      }
    });
    modal._close = close;
    return modal;
  }

  function openReview(button, decision) {
    const modal = getModal();
    const approve = decision === 'APPROVE';
    const dialog = modal.querySelector('.source-review-dialog');
    const confirm = modal.querySelector('[data-source-review-confirm]');
    const row = button.closest('tr');
    const cells = row ? [...row.children] : [];
    const details = modal.querySelector('.source-review-details');
    const previous = cells[4]?.textContent.trim() || '';
    const detailsItems = [
      ['Source', cells[1]?.textContent.trim()],
      ['Sheet', cells[2]?.textContent.trim()],
      ['Row', cells[3]?.textContent.trim()],
      ['Removed values', previous]
    ].filter(([, value]) => value);

    dialog.classList.toggle('is-approve', approve);
    dialog.classList.toggle('is-decline', !approve);
    modal._saved = false;
    modal.querySelector('[data-source-review-cancel]').hidden = false;
    modal.querySelector('.source-review-close').hidden = false;
    modal.querySelector('#sourceReviewTitle').textContent = approve ? 'Approve source row deletion?' : 'Keep FleetDesk assets?';
    modal.querySelector('#sourceReviewDescription').textContent = approve
      ? 'If an identifier from this row is absent from all current source sheets, FleetDesk will archive that asset and close its active driver or trailer links. Assets still listed elsewhere will remain active.'
      : 'This records the deletion as declined. Matching FleetDesk assets and their active links will stay unchanged.';
    details.innerHTML = detailsItems.map(([label, value]) => `<div><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(value)}</dd></div>`).join('');
    details.hidden = false;
    modal.querySelector('.source-review-result').hidden = true;
    modal.querySelector('.source-review-result').textContent = '';
    confirm.textContent = approve ? 'Approve deletion' : 'Keep assets';
    confirm.className = approve ? 'btn source-review-danger' : 'btn primary';
    confirm.disabled = false;
    modal.hidden = false;
    modal.querySelector('[data-source-review-cancel]').focus();

    confirm.onclick = async () => {
      confirm.disabled = true;
      confirm.textContent = 'Saving…';
      const result = modal.querySelector('.source-review-result');
      try {
        const response = await fetch('api/source-change-review.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ id: Number(button.dataset.id), decision })
        });
        const data = await response.json();
        if (!response.ok || !data.ok) throw new Error(data.message || 'The decision could not be saved.');
        result.className = 'source-review-result is-success';
        result.textContent = data.message || 'Decision saved.';
        result.hidden = false;
        modal._saved = true;
        modal.querySelector('[data-source-review-cancel]').hidden = true;
        modal.querySelector('.source-review-close').hidden = true;
        confirm.textContent = 'Done';
        confirm.disabled = false;
        confirm.onclick = () => window.location.reload();
      } catch (error) {
        result.className = 'source-review-result is-error';
        result.textContent = error.message || 'The decision could not be saved. No change was applied.';
        result.hidden = false;
        confirm.textContent = approve ? 'Try again' : 'Try again';
        confirm.disabled = false;
      }
    };
  }

  document.addEventListener('click', event => {
    const button = event.target.closest('#sourceChangeRows .source-delete-approve, #sourceChangeRows .source-delete-decline');
    if (!button) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    openReview(button, button.classList.contains('source-delete-approve') ? 'APPROVE' : 'DECLINE');
  }, true);
})();
