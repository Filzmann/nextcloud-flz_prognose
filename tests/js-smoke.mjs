import fs from 'node:fs'
const js=fs.readFileSync(new URL('../js/app.js',import.meta.url),'utf8')
const l10n=fs.readFileSync(new URL('../js/l10n.js',import.meta.url),'utf8')
const composedTemplate=()=>{const index=fs.readFileSync(new URL("../templates/index.php",import.meta.url),"utf8");return index.replace(/require __DIR__ \. .(\/partials\/[^\x27]+\.php).;/g,(_,p)=>fs.readFileSync(new URL("../templates"+p,import.meta.url),"utf8"));}
const template=composedTemplate()
const routes=fs.readFileSync(new URL('../appinfo/routes.php',import.meta.url),'utf8')
const css=fs.readFileSync(new URL('../css/app.css',import.meta.url),'utf8')
const en=JSON.parse(fs.readFileSync(new URL('../l10n/en.json',import.meta.url),'utf8')).translations
for(const contract of ['flz-prognose-app','flz-prognose-status','ZM-03'])if(!js.includes(contract)&&!template.includes(contract))throw new Error(`UI-Vertrag fehlt: ${contract}`)
if(!js.includes('window.FlzPrognose.l10n.t('))throw new Error('app.js nutzt nicht den l10n-Adapter.')
if(!l10n.includes("'flz_prognose'")||!l10n.includes('window.t'))throw new Error('l10n-Adapter fehlt oder registriert nicht die App-ID/Domain.')
if(!template.includes("p($l->t("))throw new Error('Template nutzt nicht $l->t().')
if(!template.includes("script('flz_prognose','l10n')"))throw new Error('js/l10n.js wird nicht geladen.')
for(const key of [...js.matchAll(/l10n\.t\('([^']+)'/g)].map(m=>m[1]))if(!(key in en))throw new Error(`en-Katalog fehlt JS-Schlüssel: ${key}`)
if(js.includes('prompt(')||js.includes('alert(')||/\bconfirm\s*\(/.test(js))throw new Error('UI-Vertrag verletzt: Browser-Prompts sind nicht erlaubt.')
if(!routes.includes("'/'"))throw new Error('Route / fehlt.')
if(!css.includes('#flz-prognose-app'))throw new Error('CSS-Vertrag fehlt.')
console.log('js-smoke: OK')
