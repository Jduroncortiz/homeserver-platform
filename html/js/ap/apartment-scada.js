(() => {
  document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('apartmentScada');
    if (!container) return;

    if (!window.HomeServerScada) {
      container.innerHTML = '<div class="scada-error">SCADA module unavailable.</div>';
      return;
    }

    const params = new URLSearchParams(window.location.search);
    window.areaScadaController = window.HomeServerScada.initArea({
      container,
      areaKey: params.get('area') || '',
    });
  });
})();
