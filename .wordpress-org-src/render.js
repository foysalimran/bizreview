#!/usr/bin/env node
/**
 * Render this plugin's WordPress.org icon and banner.
 *
 *   npm install --no-save puppeteer-core   (once; uses your installed Google Chrome)
 *   node .wordpress-org-src/render.js      (writes ../.wordpress-org and ./static)
 *   node .wordpress-org-src/render.js --preview 0,4.5,7   (PNG stills only, into ./preview)
 *
 * Requires ffmpeg on the PATH. Set CHROME_PATH if Chrome is not in /Applications.
 *
 * Frames are captured from scene.html in headless Chrome, one per 1/fps
 * second of its deterministic timeline, then encoded with ffmpeg:
 *   banner-1544x500.gif, banner-772x250.gif   (10 s loop, 15 fps)
 *   icon-256x256.gif,    icon-128x128.gif     (9 s loop, 20 fps)
 * plus static PNG stills of the same artwork.
 */
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const puppeteer = require('puppeteer-core');

const CHROME = process.env.CHROME_PATH || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const [flag, list] = process.argv.slice(2);
const cfg = require('./config.js');
const outDir = flag === '--preview' ? path.join(__dirname, 'preview') : path.join(__dirname, '..', '.wordpress-org');
const stillDir = path.join(__dirname, 'static');

const JOBS = {
  banner: { w: 1544, h: 500, L: 10, fps: 15, still: 5.4 },
  icon: { w: 256, h: 256, L: 9, fps: 20, still: 0.0 },
};

const ff = (args) => execFileSync('ffmpeg', ['-v', 'error', '-y', ...args], { stdio: 'inherit' });

(async () => {
  fs.mkdirSync(outDir, { recursive: true });
  const browser = await puppeteer.launch({ executablePath: CHROME, headless: true, args: ['--force-color-profile=srgb', '--hide-scrollbars'] });
  for (const [kind, job] of Object.entries(JOBS)) {
    const page = await browser.newPage();
    await page.setViewport({ width: job.w, height: job.h, deviceScaleFactor: 1 });
    await page.evaluateOnNewDocument((c) => { window.ASSET_CONFIG = c; }, cfg);
    await page.goto('file://' + path.join(__dirname, 'scene.html') + '?kind=' + kind, { waitUntil: 'networkidle0' });
    await page.evaluate(() => document.fonts.ready);
    const el = await page.$('#' + kind);

    if (flag === '--preview') {
      for (const t of list.split(',').map(Number)) {
        await page.evaluate((x) => window.renderFrame(x), t);
        await el.screenshot({ path: path.join(outDir, `${kind}-t${t}.png`) });
      }
      await page.close();
      continue;
    }

    const tmp = fs.mkdtempSync(path.join(require('os').tmpdir(), `wporg-${kind}-`));
    const n = Math.round(job.L * job.fps);
    for (let i = 0; i < n; i++) {
      await page.evaluate((x) => window.renderFrame(x), i / job.fps);
      await el.screenshot({ path: path.join(tmp, `f${String(i).padStart(4, '0')}.png`) });
    }
    await page.evaluate((x) => window.renderFrame(x), job.still);
    await el.screenshot({ path: path.join(tmp, 'still.png') });
    await page.close();

    const sizes = kind === 'banner' ? [[1544, 500], [772, 250]] : [[256, 256], [128, 128]];
    for (const [w, h] of sizes) {
      const name = `${kind}-${w}x${h}`;
      const scale = w === job.w ? 'null' : `scale=${w}:${h}:flags=lanczos`;
      // Palette built from the whole loop; "diff" weights the parts that move.
      ff(['-framerate', String(job.fps), '-i', path.join(tmp, 'f%04d.png'),
        '-filter_complex', `[0:v]${scale},split[a][b];[a]palettegen=max_colors=256:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=4:diff_mode=rectangle`,
        '-loop', '0', path.join(outDir, `${name}.gif`)]);
      fs.mkdirSync(stillDir, { recursive: true });
      ff(['-i', path.join(tmp, 'still.png'), '-vf', scale, path.join(stillDir, `${name}.png`)]);
    }
    fs.rmSync(tmp, { recursive: true, force: true });
  }
  await browser.close();
})().catch((e) => { console.error(e); process.exit(1); });
