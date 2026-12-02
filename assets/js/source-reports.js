document.addEventListener('DOMContentLoaded', () => {
  if (window.FLEET_PAGE !== 'source-reports') return;
  loadSourceOperations();
  document.getElementById('sourceReportsRefresh')?.addEventListener('click', loadSourceOperations);
});
