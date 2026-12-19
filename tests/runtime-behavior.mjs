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
  'flz-prognose-suppressed', 'flz-prognose-provider-status',
]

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

const forecastPayload = {
  from: '2026-12-01', to: '2026-12-31', minGroupSize: 5, suppressedTeams: 1,
  providerStatus: { organization: 'AVAILABLE', flzplaner: 'AVAILABLE' },
  rows: [{ teamCode: 'team-a', month: '2026-12', members: 6, plannedShifts: 10, reportedDays: 3, gap: 7 }],
}

async function run(locale, withTranslations) {
  const elements = Object.fromEntries(IDS.map(id => [id, makeEl(id)]))
  const window = {}
  if (withTranslations) {
    window.t = (app, key) => (app === 'flz_prognose' && enCatalog[key]) ? enCatalog[key] : key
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
assert.equal(english['flz-prognose-rows'].children.length, 1, 'Eine Aggregat-Zeile muss gerendert werden.')
assert.equal(english['flz-prognose-rows'].children[0].children[0].textContent, 'team-a', 'Die erste Spalte muss den Team-Code zeigen.')
assert.equal(english['flz-prognose-table'].hidden, false, 'Die Tabelle muss bei Daten sichtbar sein.')
assert.ok(english['flz-prognose-suppressed'].textContent.includes('suppressed'), 'Unterdrückte Teams müssen ausgewiesen werden (en).')

const german = await run('de-DE', false)
assert.ok(german['flz-prognose-status'].textContent.includes('Aggregierte Kennzahlen'), `de-Render muss den deutschen Quelltext liefern, got: ${german['flz-prognose-status'].textContent}`)
assert.ok(german['flz-prognose-suppressed'].textContent.includes('unterdrückt'), 'Unterdrückte Teams müssen ausgewiesen werden (de).')
console.log('runtime-behavior: OK')
