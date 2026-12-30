// node crop.js <url> <out.png> <selector> [width=1440] [pad=32] [dpr=1] [cookieFile] [preJS]
const puppeteer = require('puppeteer-core'); const fs = require('fs');
const [url, out, sel, w = '1440', pad = '32', dpr = '1', cookieFile, pre] = process.argv.slice(2);
(async () => {
  const b = await puppeteer.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await b.newPage(); const errs = [];
  p.on('pageerror', e => errs.push(e.message));
  if (cookieFile && cookieFile !== '-') {
    const lines = fs.readFileSync(cookieFile, 'utf8').split('\n').filter(l => l && (!l.startsWith('#') || l.startsWith('#HttpOnly_')));
    await p.setCookie(...lines.map(l => { const c = l.replace('#HttpOnly_', '').split('\t'); return { name: c[5], value: c[6], domain: c[0].replace(/^\./, ''), path: c[2] }; }).filter(c => c.name));
  }
  await p.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);
  await p.setViewport({ width: +w, height: 1000, deviceScaleFactor: +dpr });
  await p.goto(url, { waitUntil: 'networkidle0', timeout: 90000 });
  await p.addStyleTag({ content: '#wpadminbar{display:none!important} html{margin-top:0!important} *{caret-color:transparent!important}' });
  if (pre) { await p.evaluate(pre); }
  await new Promise(r => setTimeout(r, 1500));
  await p.evaluate(() => document.fonts && document.fonts.ready);
  const el = await p.$(sel); if (!el) { console.log('NO ELEMENT ' + sel); await b.close(); return; }
  await el.evaluate(e => e.scrollIntoView({ block: 'start' }));
  await new Promise(r => setTimeout(r, 800));
  const box = await el.evaluate(e => { const r = e.getBoundingClientRect(); return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height }; });
  const P = +pad;
  const docW = await p.evaluate(() => document.documentElement.scrollWidth);
  const clip = { x: Math.max(0, box.x - P), y: Math.max(0, box.y - P), width: Math.min(docW, box.w + 2 * P), height: box.h + 2 * P };
  await p.screenshot({ path: out, clip, captureBeyondViewport: true });
  console.log(JSON.stringify({ out: out.split('/').pop(), w: Math.round(clip.width * dpr), h: Math.round(clip.height * dpr), errs }));
  await b.close();
})();
