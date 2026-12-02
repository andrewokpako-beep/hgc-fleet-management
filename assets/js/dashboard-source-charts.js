(() => {
  const chartIds = [
    'dashboardTankerStatusChart',
    'dashboardFlatbedReadinessChart',
    'dashboardTopGeofencesChart'
  ];
  const showError = message => chartIds.forEach(id => {
    const host = document.getElementById(id);
    if (host) host.innerHTML = `<div class="empty">${esc(message)}</div>`;
  });

  api('api/source-operations.php?dashboard_charts=1').then(data => {
    const tanker = data.tanker_status || [];
    const flatbed = data.flatbed_status || [];
    renderDonut(['dashboardTankerStatusChart'], tanker, data.tanker_status_total, 'tankers');
    renderDonut(['dashboardFlatbedReadinessChart'], flatbed, data.flatbed_status_total, 'flatbeds');
    renderBars(['dashboardTopGeofencesChart'], data.top_geofences || [], 'location', 'count', 'percent');

  }).catch(error => {
    showError(error.message || 'Source charts could not be loaded.');
    console.error('Dashboard source charts:', error);
  });

  api('api/dashboard.php').then(data => {
    const stats = data.stats || {};
    const total = Number(stats.assets || 0);
    const rows = [
      { label: 'Horse', count: Number(stats.horses || 0) },
      { label: 'Tanker', count: Number(stats.tankers || 0) },
      { label: 'Flatbed', count: Number(stats.flatbeds || 0) }
    ].map(row => ({ ...row, percent: total ? (100 * row.count / total) : 0 }));
    renderDonut(['dashboardConfirmedFleetChart'], rows, total, 'app assets');
    const meta = document.getElementById('dashboardConfirmedFleetMeta');
    if (meta) meta.textContent = `${total.toLocaleString()} confirmed app-register records`;
  }).catch(error => {
    const host = document.getElementById('dashboardConfirmedFleetChart');
    if (host) host.innerHTML = `<div class="empty">${esc(error.message || 'Confirmed fleet totals could not be loaded.')}</div>`;
    console.error('Confirmed fleet chart:', error);
  });
})();
