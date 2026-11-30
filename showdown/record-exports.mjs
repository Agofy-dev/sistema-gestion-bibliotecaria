// Anexo del showdown: muestra los reportes exportados reales.
// Requiere servir `showdown/exportados` en http://127.0.0.1:8010.
//
//   python3 -m http.server 8010 --directory showdown/exportados
//   node --import ~/.config/opencode/playwright/register.mjs showdown/record-exports.mjs

import { mkdirSync } from 'node:fs';
import { chromium } from 'playwright';

const BASE_URL = process.env.EXPORTS_URL ?? 'http://127.0.0.1:8010/gallery.html';
const OUT = process.env.OUT ?? 'showdown';
const SIZE = { width: 1440, height: 900 };

mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch();
const context = await browser.newContext({
  viewport: SIZE,
  deviceScaleFactor: 1,
  locale: 'es-VE',
  timezoneId: 'America/Caracas',
  reducedMotion: 'reduce',
  acceptDownloads: true,
});
const page = await context.newPage();
page.setDefaultTimeout(20_000);

const pause = (ms = 750) => page.waitForTimeout(ms);

await page.goto(BASE_URL, { waitUntil: 'networkidle' });
await pause(500);

await page.screencast.start({
  path: `${OUT}/exports-raw.webm`,
  size: SIZE,
  fps: 60,
  quality: 95,
});

const actions = await page.screencast.showActions({
  cursor: 'pointer',
  duration: 750,
  position: 'bottom-right',
  style: {
    point: 'width: 16px; height: 16px; border-radius: 50%; background: rgba(245,158,11,.95); box-shadow: 0 0 0 8px rgba(245,158,11,.22)',
    highlight: 'outline: 2px solid rgba(245,158,11,.9); background: rgba(245,158,11,.10); border-radius: 8px',
    title: 'display: none;',
  },
});

await page.screencast.showChapter('Anexo · Exportaciones generadas', {
  description: 'Reportes PDF/Excel e historial listos para descargar',
  duration: 2200,
});
await pause(500);

await page.getByRole('button', { name: /Donaciones/ }).click();
await pause(1400);

await page.getByRole('button', { name: /Historial/ }).click();
await pause(1400);

await page.getByRole('button', { name: /Lecturas en sala/ }).click();
await pause(1600);

await page.screencast.showChapter('Exportaciones listas', {
  description: 'Archivos reales generados por el sistema',
  duration: 1800,
});
await pause(500);

await actions.dispose();
await page.screencast.stop();
await browser.close();

console.log(`video: ${OUT}/exports-raw.webm`);
