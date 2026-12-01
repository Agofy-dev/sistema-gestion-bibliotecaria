// Showdown de la Biblioteca Casa Ramos Sucre.
// Graba la app real en PostgreSQL (base desechable ramo_sucre_showdown) con
// capítulos, cursor animado, resaltados y datos creados en vivo.
//
//   node --import ~/.config/opencode/playwright/register.mjs showdown/record-showdown.mjs
//
// Salida: showdown/showdown-raw.webm (luego se convierte a MP4 con ffmpeg).

import { mkdirSync } from 'node:fs';
import { chromium } from 'playwright';

const BASE_URL = process.env.BASE_URL ?? 'http://127.0.0.1:8002';
const OUT = process.env.OUT ?? 'showdown';
const SIZE = { width: 1440, height: 900 };
const FPS = 60;

const DIRECTOR_EMAIL = 'director.demo@example.com';
const DIRECTOR_PASSWORD = 'Demo-Director-2026!';
const READER_EMAIL = 'lectora.demo@example.com';
const READER_PASSWORD = 'Demo-Lector-2026!';

const AUTHOR = 'Autora Demo';
const CATEGORY = 'Novela contemporánea';
const BOOK_TITLE = 'La casa de los sueños';
const BOOK_ISBN = '9780000000001';
const COPY_BARCODE = 'DEMO-0001';
const DONATED_COPY_BARCODE = 'DEMO-0002';
const DONOR = 'Fundación Cultural Demo';
const RULE_CONDUCT = 'Uso indebido del material';
const INCIDENT_DESCRIPTION = 'Daño detectado durante la revisión del ejemplar.';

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

async function chapter(title, description) {
  await page.screencast.showChapter(title, { description, duration: 2200 });
  await pause(300);
}

async function nav(path) {
  await page.goto(BASE_URL + path, { waitUntil: 'networkidle' });
  await pause(1200);
}

async function fill(selector, value) {
  await page.locator(selector).fill(value);
  await pause(700);
}

async function click(locator, ms = 900) {
  await locator.click();
  await pause(ms);
}

async function submit(locator, urlPattern, ms = 1400) {
  await Promise.all([
    page.waitForURL(urlPattern),
    locator.click(),
  ]);
  await page.waitForLoadState('networkidle');
  await pause(ms);
}

async function selectByText(selector, text) {
  const option = page.locator(`${selector} option`).filter({ hasText: text }).first();
  const value = await option.getAttribute('value');
  if (!value) throw new Error(`No se encontró la opción "${text}" en ${selector}`);
  await page.locator(selector).selectOption(value);
  await pause(700);
}

async function okOverlay(message) {
  return page.screencast.showOverlay(
    `<div style="position: fixed; top: 18px; right: 18px; padding: 10px 16px;
       background: rgba(20,20,20,.92); color: #fff; border-radius: 12px;
       font: 600 15px -apple-system, sans-serif; box-shadow: 0 10px 30px rgba(0,0,0,.25);
       border: 1px solid rgba(255,255,255,.16);">✓ ${message}</div>`,
    { duration: 1600 }
  );
}

// ---------------------------------------------------------------------------
// Preparación visual
// ---------------------------------------------------------------------------
await page.goto(BASE_URL, { waitUntil: 'networkidle' });
await page.addStyleTag({
  content: `
    [aria-label="Saltar al contenido principal"] { display: none !important; }
    .dev-tools, [data-testid="cookie-banner"] { display: none !important; }
  `,
});

await page.screencast.start({
  path: `${OUT}/showdown-raw.webm`,
  size: SIZE,
  fps: FPS,
  quality: 95,
});

const actions = await page.screencast.showActions({
  cursor: 'pointer',
  duration: 800,
  position: 'bottom-right',
  style: {
    point: 'width: 16px; height: 16px; border-radius: 50%; background: rgba(245,158,11,.95); box-shadow: 0 0 0 8px rgba(245,158,11,.22)',
    highlight: 'outline: 2px solid rgba(245,158,11,.9); background: rgba(245,158,11,.10); border-radius: 8px',
    title: 'display: none;',
  },
});

// ---------------------------------------------------------------------------
// Portada
// ---------------------------------------------------------------------------
await chapter(
  'Sistema de Gestión Bibliotecaria',
  'Casa Ramos Sucre · recorrido por los módulos del rewrite'
);

// ---------------------------------------------------------------------------
// 1 · Acceso y registro
// ---------------------------------------------------------------------------
await chapter('Acceso y registro', 'El Lector crea su cuenta y el Director inicia sesión');
await nav('/register');

await fill('input[name="name"]', 'Lectora');
await fill('input[name="second_name"]', 'Carmen');
await fill('input[name="last_name"]', 'Pérez');
await fill('input[name="second_last_name"]', 'Suárez');
await fill('input[name="cedula"]', 'V-89000123');
await fill('input[name="email"]', READER_EMAIL);
await fill('input[name="password"]', READER_PASSWORD);
await fill('input[name="password_confirmation"]', READER_PASSWORD);

await submit(page.getByRole('button', { name: 'Registrar' }), /\/dashboard$/);
await pause(500);
const registered = await okOverlay('Cuenta de Lector creada');
await pause(900);
await registered.dispose();

await click(page.getByRole('button', { name: /cerrar sesión/i }), 900);
await pause(900);
await nav('/login');

await fill('input[name="email"]', DIRECTOR_EMAIL);
await fill('input[name="password"]', DIRECTOR_PASSWORD);
await submit(page.getByRole('button', { name: 'Iniciar sesión' }), /\/dashboard$/);
await pause(500);
const director = await okOverlay('Sesión del Director iniciada');
await pause(800);
await director.dispose();

// ---------------------------------------------------------------------------
// 2 · Acervo y catálogo
// ---------------------------------------------------------------------------
await chapter('Acervo y catálogo', 'Autor, categoría, obra, ejemplar y búsqueda');
await nav('/authors/create');
await fill('input[name="name"]', AUTHOR);
await submit(page.getByRole('button', { name: 'Guardar autor' }), /\/authors$/);

await nav('/book-categories/create');
await fill('input[name="name"]', CATEGORY);
await fill('textarea[name="description"]', 'Narrativa contemporánea de la colección institucional.');
await submit(page.getByRole('button', { name: 'Guardar Categoría' }), /\/book-categories$/);

await nav('/books/create');
await fill('input[name="title"]', BOOK_TITLE);
await fill('input[name="isbn"]', BOOK_ISBN);
await fill('input[name="edition"]', 'Primera edición');
await fill('input[name="publication_city"]', 'Cumaná');
await fill('input[name="publisher"]', 'Ediciones Demo');
await fill('input[name="publication_year"]', '2026');
await fill('input[name="page_count"]', '184');
await fill('input[name="dewey_cutter"]', '863.6 D37');
await page.locator('select[name="authors[]"]').selectOption({ label: AUTHOR });
await pause(500);
await page.locator('select[name="categories[]"]').selectOption({ label: CATEGORY });
await pause(500);
await submit(page.getByRole('button', { name: 'Guardar libro' }), /\/books$/);
await pause(400);

await fill('input[name="search"]', BOOK_TITLE);
await submit(page.getByRole('button', { name: 'Buscar' }), /\/books\?/, 900);
const bookFound = await okOverlay('Búsqueda por título');
await pause(1000);
await bookFound.dispose();

await nav('/book-copies/create');
await selectByText('select[name="book_id"]', BOOK_TITLE);
await fill('input[name="barcode"]', COPY_BARCODE);
await page.locator('select[name="operational_status"]').selectOption('ACTIVO');
await pause(600);
await submit(page.getByRole('button', { name: 'Guardar ejemplar' }), /\/book-copies$/);
const copySaved = await okOverlay('Ejemplar disponible en el acervo');
await pause(900);
await copySaved.dispose();

// ---------------------------------------------------------------------------
// 3 · Donaciones
// ---------------------------------------------------------------------------
await chapter('Donaciones', 'Registro, decisión del Director y vínculo al ejemplar');
await nav('/donors/create');
await page.locator('select[name="donor_type"]').selectOption('PERSONA_JURIDICA');
await pause(500);
await fill('input[name="name"]', DONOR);
await fill('input[name="email"]', 'donante.demo@example.com');
await submit(page.getByRole('button', { name: 'Guardar Donante' }), /\/donors$/);

await nav('/donations/create');
await selectByText('select[name="donor_id"]', DONOR);
await page.locator('select[name="donation_type"]').selectOption('BIBLIOGRAFICA');
await pause(500);
await fill('textarea[name="description"]', 'Lote de obras para la sala de lectura.');
await submit(page.getByRole('button', { name: 'Registrar donación' }), /\/donations\/\d+$/);
const donationId = page.url().split('/').pop();

await page.locator('select[name="decision"]').selectOption('ACEPTADA');
await pause(600);
await submit(page.getByRole('button', { name: 'Registrar decisión' }), new RegExp(`/donations/${donationId}$`));
const accepted = await okOverlay('Donación aceptada por el Director');
await pause(900);
await accepted.dispose();

await nav('/book-copies/create');
await selectByText('select[name="book_id"]', BOOK_TITLE);
await selectByText('select[name="donation_id"]', `#${donationId}`);
await fill('input[name="barcode"]', DONATED_COPY_BARCODE);
await page.locator('select[name="operational_status"]').selectOption('ACTIVO');
await pause(500);
await submit(page.getByRole('button', { name: 'Guardar ejemplar' }), /\/book-copies$/);
const linked = await okOverlay('Ejemplar vinculado a la donación');
await pause(900);
await linked.dispose();

// ---------------------------------------------------------------------------
// 4 · Lectura en sala
// ---------------------------------------------------------------------------
await chapter('Lectura en sala', 'Registro, disponibilidad e inspección obligatoria');
await nav('/readings/create');
await selectByText('select[name="reader_user_id"]', 'Lectora');
await selectByText('select[name="book_copy_id"]', COPY_BARCODE);
await submit(page.getByRole('button', { name: 'Registrar lectura' }), /\/readings\/\d+$/);
const readingId = page.url().split('/').pop();

await page.locator('select[name="result"]').selectOption('BUENAS_CONDICIONES');
await pause(600);
await submit(
  page.getByRole('button', { name: 'Finalizar con inspección' }),
  new RegExp(`/readings/${readingId}$`)
);
const finalized = await okOverlay('Lectura finalizada con inspección');
await pause(1000);
await finalized.dispose();

await nav('/catalog');
await fill('input[name="search"]', BOOK_TITLE);
await submit(page.getByRole('button', { name: 'Buscar' }), /\/catalog\?/, 900);
const catalog = await okOverlay('Disponibilidad derivada en el catálogo');
await pause(900);
await catalog.dispose();

// ---------------------------------------------------------------------------
// 5 · Incidencias y sanciones
// ---------------------------------------------------------------------------
await chapter('Incidencias y sanciones', 'Regla, incidencia, restricción y levantamiento');
await nav('/sanction-rules/create');
await fill('input[name="conduct"]', RULE_CONDUCT);
await page.locator('select[name="severity"]').selectOption('ALTO');
await pause(500);
await page.locator('select[name="measure_type"]').selectOption('SUSPENSION_TEMPORAL');
await pause(500);
await fill('input[name="duration_days"]', '30');
await page.locator('label', { hasText: 'read_in_room' }).locator('input[type="checkbox"]').check();
await pause(600);
await submit(page.getByRole('button', { name: 'Registrar regla' }), /\/sanction-rules$/);
const ruleSaved = await okOverlay('Regla de sanción registrada');
await pause(900);
await ruleSaved.dispose();

await nav('/incidents/create');
await selectByText('select[name="reader_user_id"]', 'Lectora');
await fill('textarea[name="description"]', INCIDENT_DESCRIPTION);
await submit(page.getByRole('button', { name: 'Registrar incidencia' }), /\/incidents\/\d+$/);
const incidentId = page.url().split('/').pop();
await pause(700);

await selectByText('select[name="sanction_rule_id"]', RULE_CONDUCT);
await submit(page.getByRole('button', { name: 'Aplicar sanción' }), /\/sanctions\/\d+$/);
const sanctionId = page.url().split('/').pop();
const sanctioned = await okOverlay('Sanción VIGENTE con snapshot');
await pause(1100);
await sanctioned.dispose();

await nav('/users');
const readerRow = page.locator('tr', { hasText: 'Lectora' }).first();
await readerRow.getByRole('link', { name: /^estado$/i }).click();
await page.waitForLoadState('networkidle');
await pause(1300);
const restriction = await okOverlay('Restricción de lectura en sala');
await pause(1100);
await restriction.dispose();

await nav(`/sanctions/${sanctionId}`);
await submit(
  page.getByRole('button', { name: 'Levantar sanción' }),
  new RegExp(`/sanctions/${sanctionId}$`)
);
const lifted = await okOverlay('Sanción levantada; permiso restablecido');
await pause(1000);
await lifted.dispose();

// ---------------------------------------------------------------------------
// 6 · Reportes e historial
// ---------------------------------------------------------------------------
await chapter('Reportes e historial', 'Exportación PDF/Excel y trazabilidad');
await nav('/reports');
await page.locator('select[name="tipo"]').selectOption('readings');
await pause(600);
const [pdf] = await Promise.all([
  page.waitForEvent('download'),
  page.getByRole('button', { name: /generar y descargar/i }).click(),
]);
const pdfOk = await okOverlay(`Reporte PDF: ${pdf.suggestedFilename()}`);
await pause(1100);
await pdfOk.dispose();

await page.locator('select[name="tipo"]').selectOption('donations');
await page.locator('input[name="formato"][value="excel"]').check();
await pause(600);
const [xlsx] = await Promise.all([
  page.waitForEvent('download'),
  page.getByRole('button', { name: /generar y descargar/i }).click(),
]);
const xlsxOk = await okOverlay(`Reporte Excel: ${xlsx.suggestedFilename()}`);
await pause(1100);
await xlsxOk.dispose();

await nav('/history');
await pause(800);
const history = await okOverlay('Historial de operaciones');
await pause(1200);
await history.dispose();

const [historyFile] = await Promise.all([
  page.waitForEvent('download'),
  page.getByRole('button', { name: /descargar excel/i }).click(),
]);
const historyOk = await okOverlay(`Historial exportado: ${historyFile.suggestedFilename()}`);
await pause(1000);
await historyOk.dispose();

// ---------------------------------------------------------------------------
// Cierre
// ---------------------------------------------------------------------------
await chapter('Fin del recorrido', '21 casos de uso · lectura en sala, integridad y trazabilidad');
await pause(700);

await actions.dispose();
await page.screencast.stop();
await browser.close();

console.log(`video: ${OUT}/showdown-raw.webm`);
console.log(`donation=${donationId} reading=${readingId} incident=${incidentId} sanction=${sanctionId}`);
