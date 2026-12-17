const root = document.getElementById('flz-prognose-app')
if (root) {
  const status = document.getElementById('flz-prognose-status')
  const form = document.getElementById('flz-prognose-range')
  const fromInput = document.getElementById('flz-prognose-from')
  const toInput = document.getElementById('flz-prognose-to')
  const table = document.getElementById('flz-prognose-table')
  const rows = document.getElementById('flz-prognose-rows')
  const empty = document.getElementById('flz-prognose-empty')
  const suppressed = document.getElementById('flz-prognose-suppressed')
  const providerStatus = document.getElementById('flz-prognose-provider-status')

  const today = new Date()
  const iso = (d) => d.toISOString().slice(0, 10)
  if (!fromInput.value) fromInput.value = iso(new Date(Date.UTC(today.getUTCFullYear(), today.getUTCMonth(), 1)))
  if (!toInput.value) toInput.value = iso(new Date(Date.UTC(today.getUTCFullYear(), today.getUTCMonth() + 1, 0)))

  async function load() {
    status.textContent = window.FlzPrognose.l10n.t('Laden …')
    try {
      const params = new URLSearchParams({ from: fromInput.value, to: toInput.value })
      const response = await fetch(`${OC.generateUrl('/apps/flz_prognose/api/prognose')}?${params}`, { headers: { 'OCS-APIRequest': 'true' } })
      const data = await response.json()
      if (!response.ok) {
        status.textContent = data.error || window.FlzPrognose.l10n.t('Fehler beim Laden der Prognose.')
        table.hidden = true
        empty.hidden = true
        return
      }
      status.textContent = window.FlzPrognose.l10n.t('Aggregierte Kennzahlen — keine Individualdaten.')
      const ps = data.providerStatus || {}
      providerStatus.textContent = window.FlzPrognose.l10n.t('Provider-Status: Organisation {organization}, flzplaner {planer}.', { organization: ps.organization || '-', planer: ps.flzplaner || '-' })
      rows.textContent = ''
      const list = data.rows || []
      for (const row of list) {
        const tr = document.createElement('tr')
        for (const value of [row.teamCode, row.month, row.members, row.plannedShifts, row.reportedDays, row.gap]) {
          const td = document.createElement('td')
          td.textContent = String(value)
          tr.appendChild(td)
        }
        rows.appendChild(tr)
      }
      table.hidden = list.length === 0
      empty.hidden = list.length !== 0
      suppressed.textContent = (data.suppressedTeams > 0)
        ? window.FlzPrognose.l10n.t('Teams unter der Mindestgröße von {min} Mitgliedern wurden unterdrückt: {count}.', { min: data.minGroupSize, count: data.suppressedTeams })
        : ''
    } catch (error) {
      status.textContent = window.FlzPrognose.l10n.t('Fehler beim Laden der Prognose.')
    }
  }

  if (form) form.addEventListener('submit', (event) => { event.preventDefault(); load() })
  load()
}
