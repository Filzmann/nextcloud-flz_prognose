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

  const client = new window.OCA.FlzPrognose.Shared.api.ApiClient({ appId: 'flz_prognose' })

  async function load() {
    status.textContent = window.FlzPrognose.l10n.t('Laden …')
    try {
      const params = new URLSearchParams({ from: fromInput.value, to: toInput.value })
      const data = await client.request(`/api/prognose?${params}`, { headers: { 'OCS-APIRequest': 'true' } })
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
      status.textContent = error?.data?.error || window.FlzPrognose.l10n.t('Fehler beim Laden der Prognose.')
      table.hidden = true
      empty.hidden = true
    }
  }

  if (form) form.addEventListener('submit', (event) => { event.preventDefault(); load() })
  load()

  // Demo-Pack (Admin-Bereich, DC-01): serverseitig auf Admins begrenzt, hier nur Verdrahtung.
  const demoSection = document.getElementById('flz-prognose-demo-section')
  if (demoSection) {
    const demoStatus = document.getElementById('flz-prognose-demo-status')
    const demoNotice = document.getElementById('flz-prognose-demo-notice')
    const confirmInstall = document.getElementById('flz-prognose-demo-confirm')
    const installBtn = document.getElementById('flz-prognose-demo-install')
    const confirmCleanup = document.getElementById('flz-prognose-demo-cleanup-confirm')
    const cleanupBtn = document.getElementById('flz-prognose-demo-cleanup')

    const syncButtons = () => {
      installBtn.disabled = !confirmInstall.checked
      cleanupBtn.disabled = !confirmCleanup.checked
    }
    confirmInstall.addEventListener('change', syncButtons)
    confirmCleanup.addEventListener('change', syncButtons)

    async function runDemo(path, busyText, doneText) {
      demoNotice.hidden = false
      demoNotice.textContent = window.FlzPrognose.l10n.t(busyText)
      try {
        await client.request(path, { method: 'POST', body: JSON.stringify({ confirmed: true }) })
        demoStatus.textContent = window.FlzPrognose.l10n.t(doneText)
        demoNotice.textContent = ''
      } catch (error) {
        demoNotice.textContent = error?.message || window.FlzPrognose.l10n.t('Fehler beim Demo-Pack.')
      }
    }
    installBtn.addEventListener('click', () => { runDemo('/api/admin/demo-pack/install', 'Demo-Pack wird installiert …', 'Demo-Pack ist aktiv.') })
    cleanupBtn.addEventListener('click', () => { runDemo('/api/admin/demo-pack/cleanup', 'Demo-Pack wird entfernt …', 'Demo-Pack ist nicht aktiv.') })
  }
}
