document.addEventListener('click', function (event) {
  if (event.target.id === 'chalavita-add-tier') {
    const table = document.getElementById('chalavita-tiers-table');
    if (!table) { return; }
    const row = table.querySelector('tbody tr').cloneNode(true);
    row.querySelectorAll('input').forEach((input) => { input.value = ''; });
    table.querySelector('tbody').appendChild(row);
  }
  if (event.target.classList.contains('chalavita-remove-tier')) {
    const tbody = event.target.closest('tbody');
    if (tbody.querySelectorAll('tr').length > 1) {
      event.target.closest('tr').remove();
    }
  }
});

document.addEventListener('change', function (event) {
  if (!event.target.classList.contains('chalavita-status-select')) { return; }
  if (typeof chalavitaAdmin === 'undefined') { return; }
  const select = event.target;
  const postId = select.dataset.postId;
  const status = select.value;
  select.disabled = true;
  const body = new URLSearchParams({ action: 'chalavita_update_status', nonce: chalavitaAdmin.nonce, post_id: postId, status: status });
  fetch(chalavitaAdmin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body })
    .finally(() => { select.disabled = false; });
});
