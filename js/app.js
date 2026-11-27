const root = document.getElementById('flz-prognose-app')
if (root) {
  const status = document.getElementById('flz-prognose-status')
  if (status) {
    status.textContent = window.FlzPrognose.l10n.t('Pilot ZM-03 – Personalbedarfsprognose: Seite betriebsbereit, fachliche Funktionen folgen.')
  }
}
