import fs from 'node:fs'
import vm from 'node:vm'
import assert from 'node:assert/strict'
import { fileURLToPath } from 'node:url'

const l10nPath = fileURLToPath(new URL('../js/shared/l10n.js', import.meta.url))
const apiClientPath = fileURLToPath(new URL('../js/shared/api-client.js', import.meta.url))
const appPath = fileURLToPath(new URL('../js/app.js', import.meta.url))
const l10nSource = fs.readFileSync(l10nPath, 'utf8')
const apiClientSource = fs.readFileSync(apiClientPath, 'utf8')
const appSource = fs.readFileSync(appPath, 'utf8')
const enCatalog = JSON.parse(fs.readFileSync(new URL('../l10n/en.json', import.meta.url), 'utf8')).translations

const IDS = [
  'flz-prognose-app', 'flz-prognose-status', 'flz-prognose-range', 'flz-prognose-from',
  'flz-prognose-to', 'flz-prognose-table', 'flz-prognose-rows', 'flz-prognose-empty',
  'flz-prognose-suppressed', 'flz-prognose-provider-status', 'flz-prognose-disclaimer',
]

const NOTICE_KEY = 'Aggregierte Bedarfsprognose ohne Individualbezug: keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.'

function makeEl(id) {
  return {
    id, textContent: '', value: '', hidden: false, children: [],
    attrs: {},
    setAttribute(n, v) { this.attrs[n] = String(v) },
    getAttribute(n) { return n in this.attrs ? this.attrs[n] : null },
    addEventListener() {},
    appendChild(c) { this.children.push(c) },
  }
}

async function run(locale, withTranslations) {
  const elements = Object.fromEntries(IDS.map(id => [id, makeEl(id)]))
  const window = {}
  if (withTranslations) {
    window.t = (app, key) => (app === 'flz_prognose' && enCatalog[key]) ? enCatalog[key] : key
  }
  const forecastPayload = {
    from: '2026-12-01', to: '2026-12-31', timezone: 'Europe/Berlin', minGroupSize: 5, suppressedCells: 1,
    providerStatus: { organization: 'AVAILABLE', flzplaner: 'AVAILABLE', flz_kapazitaet: 'AVAILABLE' },
    interpretationNotice: withTranslations ? (enCatalog[NOTICE_KEY] || NOTICE_KEY) : NOTICE_KEY,
    rows: [
      { teamCode: 'team-a', month: '2026-12', members: 6, plannedShifts: 10, reportedDays: 3, gap: 7, coverage: 0.3 },
      // Defense-in-Depth: eine serverseitig fälschlich gelieferte Zeile unter k=5 darf nicht gerendert werden
      { teamCode: 'team-small', month: '2026-12', members: 3, plannedShifts: 9, reportedDays: 9, gap: 0, coverage: 1 },
    ],
  }
  const context = {
    window,
    document: {
      documentElement: { dataset: { locale }, lang: locale.split(/[-_]/)[0] },
      getElementById: id => elements[id] ?? null,
      createElement: () => makeEl('dynamic'),
    },
    Intl, Date, console, URLSearchParams,
    OC: { generateUrl: (path) => path, requestToken: 'test-request-token' },
  }
  window.fetch = async () => ({ ok: true, text: async () => JSON.stringify(forecastPayload) })
  vm.runInNewContext(l10nSource, context, { filename: l10nPath })
  vm.runInNewContext(apiClientSource, context, { filename: apiClientPath })
  vm.runInNewContext(appSource, context, { filename: appPath })
  await new Promise(resolve => setTimeout(resolve, 0))
  return elements
}

const english = await run('en-GB', true)
assert.ok(english['flz-prognose-status'].textContent.includes('Aggregated figures'), `en-Render muss den en-Katalogtext liefern, got: ${english['flz-prognose-status'].textContent}`)
assert.ok(english['flz-prognose-disclaimer'].textContent.includes('performance assessment'), `en-Disclaimer muss den Fehlinterpretationsschutz zeigen, got: ${english['flz-prognose-disclaimer'].textContent}`)
assert.equal(english['flz-prognose-rows'].children.length, 1, 'Nur die Zeile über k=5 darf gerendert werden (Defense-in-Depth gegen sub-k-Zeilen).')
assert.equal(english['flz-prognose-rows'].children[0].children[0].textContent, 'team-a', 'Die erste Spalte muss den Team-Code zeigen.')
assert.equal(english['flz-prognose-rows'].children[0].children.length, 7, 'Jede Zeile rendert 7 Spalten (inkl. Abdeckungsquote).')
assert.ok(english['flz-prognose-rows'].children[0].children[6].textContent.includes('30'), `Abdeckungsquote muss als Prozent gerendert werden, got: ${english['flz-prognose-rows'].children[0].children[6].textContent}`)
assert.equal(english['flz-prognose-table'].hidden, false, 'Die Tabelle muss bei Daten sichtbar sein.')
assert.ok(english['flz-prognose-suppressed'].textContent.includes('suppressed'), 'Unterdrückte Zellen müssen ausgewiesen werden (en).')
assert.ok(english['flz-prognose-provider-status'].textContent.includes('flz_kapazitaet'), 'Der Provider-Status muss auch flz_kapazitaet ausweisen.')

const german = await run('de-DE', false)
assert.ok(german['flz-prognose-status'].textContent.includes('Aggregierte Kennzahlen'), `de-Render muss den deutschen Quelltext liefern, got: ${german['flz-prognose-status'].textContent}`)
assert.ok(german['flz-prognose-disclaimer'].textContent.includes('Individualbezug'), `de-Disclaimer muss den Fehlinterpretationsschutz zeigen, got: ${german['flz-prognose-disclaimer'].textContent}`)
assert.ok(german['flz-prognose-suppressed'].textContent.includes('unterdrückt'), 'Unterdrückte Zellen müssen ausgewiesen werden (de).')
assert.ok(german['flz-prognose-rows'].children[0].children[6].textContent.includes('30'), 'Abdeckungsquote muss als Prozent gerendert werden (de).')
console.log('runtime-behavior: OK')
