import { expect, test, type Browser, type BrowserContext, type Page } from '@playwright/test';

/**
 * E2E de los 21 CU + CU-A01 del corpus docs/rewrite.
 *
 * La suite es serial: reproduce el recorrido institucional real
 * (registro → gobierno de cuentas → catálogo → donación → lectura →
 * inspección → incidencia → sanción → reportes → historial).
 */

const DIRECTOR_EMAIL = 'e2e.director@example.com';
const DIRECTOR_PASSWORD = 'E2e-Password-2026!';
const LIBRARIAN_EMAIL = 'e2e.bibliotecario@example.com';
const LIBRARIAN_PASSWORD = 'E2e-Password-2026!';
const READER_EMAIL = 'e2e.lector@example.com';
const READER_PASSWORD = 'E2e-Password-2026!';
const TEMP_EMAIL = 'e2e.temporal@example.com';
const STAMP = Date.now();
const BOOK_TITLE = `E2E Obra ${STAMP}`;
const BOOK_ISBN = `978${String(STAMP).slice(-10)}`;
const COPY_BARCODE = `E2E-COPY-${STAMP}`;
const DONATED_COPY_BARCODE = `E2E-DON-${STAMP}`;
const RESTRICTED_COPY_BARCODE = `E2E-RES-${STAMP}`;
const RULE_CONDUCT = `E2E Conducta ${STAMP}`;
const DONOR_NAME = `E2E Donante ${STAMP}`;
const INCIDENT_DESCRIPTION = `E2E Incidencia ${STAMP}`;
const DISMISS_DESCRIPTION = `E2E Incidencia sin sanción ${STAMP}`;

let directorContext: BrowserContext;
let librarianContext: BrowserContext;
let readerContext: BrowserContext;
let directorPage: Page;
let librarianPage: Page;
let readerPage: Page;
let donorId = '';
let donationId = '';
let readingId = '';
let copyId = '';
let readerUserId = '';
let incidentId = '';
let sanctionId = '';

test.describe.configure({ mode: 'serial' });

async function login(page: Page, email: string, password: string): Promise<void> {
  await page.goto('/login');
  await page.locator('input[name="email"]').fill(email);
  await page.locator('input[name="password"]').fill(password);
  await Promise.all([
    page.waitForURL(/\/dashboard$/),
    page.locator('button[type="submit"]').click(),
  ]);
  await expect(page).toHaveURL(/\/dashboard$/);
}

async function logout(page: Page): Promise<void> {
  if (!page.url().endsWith('/dashboard')) {
    await page.goto('/dashboard');
  }

  await Promise.all([
    page.waitForURL((url) => url.pathname === '/' || url.pathname === '/login'),
    page.getByRole('button', { name: /cerrar sesión/i }).click(),
  ]);
}

async function selectByText(page: Page, selector: string, text: string): Promise<void> {
  const option = page.locator(`${selector} option`).filter({ hasText: text }).first();
  await expect(option).toHaveCount(1);
  const value = await option.getAttribute('value');
  expect(value).toBeTruthy();
  await page.locator(selector).selectOption(value as string);
}

async function submitAndWait(page: Page, buttonText: string | RegExp, urlPattern: RegExp): Promise<void> {
  await Promise.all([
    page.waitForURL(urlPattern),
    page.getByRole('button', { name: buttonText }).click(),
  ]);
}

async function openRow(page: Page, rowText: string, linkName = 'Ver'): Promise<void> {
  const row = page.locator('tr', { hasText: rowText }).first();
  await expect(row).toBeVisible();
  await row.getByRole('link', { name: linkName, exact: false }).first().click();
  await page.waitForLoadState('networkidle');
}

test.beforeAll(async ({ browser }: { browser: Browser }) => {
  directorContext = await browser.newContext({ acceptDownloads: true });
  readerContext = await browser.newContext({ acceptDownloads: true });
  directorPage = await directorContext.newPage();
  readerPage = await readerContext.newPage();
});

test.afterAll(async () => {
  await directorContext?.close();
  await librarianContext?.close();
  await readerContext?.close();
});

test('CU-01 · Un visitante se registra y recibe el rol Lector', async () => {
  await readerPage.goto('/register');
  await readerPage.locator('input[name="name"]').fill('E2E');
  await readerPage.locator('input[name="second_name"]').fill('Lector');
  await readerPage.locator('input[name="last_name"]').fill('Prueba');
  await readerPage.locator('input[name="second_last_name"]').fill('Integral');
  await readerPage.locator('input[name="cedula"]').fill(`V-9${String(STAMP).slice(-7)}`);
  await readerPage.locator('input[name="email"]').fill(READER_EMAIL);
  await readerPage.locator('input[name="password"]').fill(READER_PASSWORD);
  await readerPage.locator('input[name="password_confirmation"]').fill(READER_PASSWORD);

  await submitAndWait(readerPage, /registrarme|registrar/i, /\/dashboard$/);

  await expect(readerPage.locator('#app-sidebar')).toContainText(/lector/i);
  await expect(readerPage.locator('#app-sidebar')).not.toContainText('Usuarios');
});

test('CU-06 · La información institucional es pública', async () => {
  await readerPage.goto('/');
  await expect(readerPage.getByText('Casa Ramos Sucre', { exact: false }).first()).toBeVisible();
  await expect(readerPage.getByText('Calle Sucre', { exact: false }).first()).toBeVisible();
});

test('CU-03 · El Lector cierra sesión', async () => {
  await logout(readerPage);
  await expect(readerPage).toHaveURL(/\/$|\/login$/);
});

test('CU-02 · El Director inicia sesión y ve su panel', async () => {
  await login(directorPage, DIRECTOR_EMAIL, DIRECTOR_PASSWORD);
  await expect(directorPage.locator('#app-sidebar')).toContainText('Usuarios');
  await expect(directorPage.locator('#app-sidebar')).not.toContainText('Infraestructura');
});

test('CU-15 · El Director crea el Bibliotecario', async () => {
  await directorPage.goto('/users/create');
  await directorPage.locator('input[name="name"]').fill('E2E');
  await directorPage.locator('input[name="second_name"]').fill('Bibliotecario');
  await directorPage.locator('input[name="last_name"]').fill('Prueba');
  await directorPage.locator('input[name="second_last_name"]').fill('Integral');
  await directorPage.locator('input[name="cedula"]').fill(`V-8${String(STAMP).slice(-7)}`);
  await directorPage.locator('input[name="email"]').fill(LIBRARIAN_EMAIL);
  await directorPage.locator('input[name="password"]').fill(LIBRARIAN_PASSWORD);
  await directorPage.locator('input[name="password_confirmation"]').fill(LIBRARIAN_PASSWORD);
  await selectByText(directorPage, 'select[name="role_id"]', 'bibliotecario');

  await submitAndWait(directorPage, 'Guardar Usuario', /\/users$/);
  await expect(directorPage.locator('table')).toContainText(LIBRARIAN_EMAIL);
  await expect(directorPage.locator('table')).toContainText('bibliotecario');

  // CU-15 también cubre edición y baja lógica de una cuenta.
  await directorPage.goto('/users/create');
  await directorPage.locator('input[name="name"]').fill('E2E');
  await directorPage.locator('input[name="second_name"]').fill('Temporal');
  await directorPage.locator('input[name="last_name"]').fill('Prueba');
  await directorPage.locator('input[name="second_last_name"]').fill('Baja');
  await directorPage.locator('input[name="cedula"]').fill(`V-7${String(STAMP).slice(-7)}`);
  await directorPage.locator('input[name="email"]').fill(TEMP_EMAIL);
  await directorPage.locator('input[name="password"]').fill(LIBRARIAN_PASSWORD);
  await directorPage.locator('input[name="password_confirmation"]').fill(LIBRARIAN_PASSWORD);
  await selectByText(directorPage, 'select[name="role_id"]', 'lector');
  await submitAndWait(directorPage, 'Guardar Usuario', /\/users$/);
  await expect(directorPage.locator('table')).toContainText(TEMP_EMAIL);

  await openRow(directorPage, TEMP_EMAIL, 'Editar');
  await directorPage.locator('input[name="second_name"]').fill('Temporal Editado');
  await submitAndWait(directorPage, 'Actualizar Usuario', /\/users$/);
  await expect(directorPage.locator('table')).toContainText(TEMP_EMAIL);

  directorPage.once('dialog', (dialog) => dialog.accept());
  const tempRow = directorPage.locator('tr', { hasText: TEMP_EMAIL }).first();
  await tempRow.getByRole('button', { name: 'Eliminar' }).click();
  await directorPage.waitForLoadState('networkidle');
  await expect(directorPage.locator('table')).not.toContainText(TEMP_EMAIL);
});

test('CU-16 · El Director actualiza la descripción de un rol', async () => {
  await directorPage.goto('/roles');
  await expect(directorPage.locator('table')).toContainText('lector');
  await openRow(directorPage, 'lector', 'Editar');

  const description = directorPage.locator('input[name="description"]');
  const original = await description.inputValue();
  await description.fill(`${original} · Verificado E2E`);
  await submitAndWait(directorPage, /actualizar rol/i, /\/roles$/);
  await expect(directorPage.locator('table')).toContainText('Verificado E2E');
});

test('CU-17 · El catálogo de permisos es fijo y tiene 19 códigos', async () => {
  await directorPage.goto('/permissions');
  await expect(directorPage.locator('table tbody tr')).toHaveCount(15);
  await expect(directorPage.locator('table')).toContainText('Consultar catálogo');
  await expect(directorPage.locator('table')).toContainText('Gestionar incidencias y sanciones');

  await directorPage.goto('/permissions?page=2');
  await expect(directorPage.locator('table tbody tr')).toHaveCount(4);
});

test('CU-13 · El Bibliotecario crea autor, categoría y colección', async () => {
  librarianContext = await (directorPage.context().browser() as Browser).newContext({ acceptDownloads: true });
  librarianPage = await librarianContext.newPage();
  await login(librarianPage, LIBRARIAN_EMAIL, LIBRARIAN_PASSWORD);

  await librarianPage.goto('/authors/create');
  await librarianPage.locator('input[name="name"]').fill(`E2E Autora ${STAMP}`);
  await submitAndWait(librarianPage, 'Guardar autor', /\/authors$/);
  await expect(librarianPage.locator('table')).toContainText(`E2E Autora ${STAMP}`);

  await librarianPage.goto('/book-categories/create');
  await librarianPage.locator('input[name="name"]').fill(`E2E Categoría ${STAMP}`);
  await librarianPage.locator('textarea[name="description"]').fill('Categoría creada por la suite E2E.');
  await submitAndWait(librarianPage, 'Guardar Categoría', /\/book-categories$/);
  await expect(librarianPage.locator('table')).toContainText(`E2E Categoría ${STAMP}`);

  await librarianPage.goto('/book-collections/create');
  await librarianPage.locator('input[name="name"]').fill(`E2E Colección ${STAMP}`);
  await librarianPage.locator('textarea[name="description"]').fill('Colección creada por la suite E2E.');
  await submitAndWait(librarianPage, 'Guardar Colección', /\/book-collections$/);
  await expect(librarianPage.locator('table')).toContainText(`E2E Colección ${STAMP}`);
});

test('CU-11 · El Bibliotecario registra y edita una obra', async () => {
  await librarianPage.goto('/books/create');
  await librarianPage.locator('input[name="title"]').fill(BOOK_TITLE);
  await librarianPage.locator('input[name="isbn"]').fill(BOOK_ISBN);
  await librarianPage.locator('input[name="edition"]').fill('1a edición E2E');
  await librarianPage.locator('input[name="publication_city"]').fill('Cumaná');
  await librarianPage.locator('input[name="publisher"]').fill('Editorial E2E');
  await librarianPage.locator('input[name="publication_year"]').fill('2026');
  await librarianPage.locator('input[name="page_count"]').fill('120');
  await librarianPage.locator('input[name="dewey_cutter"]').fill('863.6 E22');
  await librarianPage.locator('select[name="authors[]"]').selectOption({ label: `E2E Autora ${STAMP}` });
  await librarianPage.locator('select[name="categories[]"]').selectOption({ label: `E2E Categoría ${STAMP}` });
  await librarianPage.locator('select[name="collections[]"]').selectOption({ label: `E2E Colección ${STAMP}` });

  await submitAndWait(librarianPage, 'Guardar libro', /\/books$/);
  await expect(librarianPage.locator('table')).toContainText(BOOK_TITLE);

  await librarianPage.goto('/books');
  await openRow(librarianPage, BOOK_TITLE, 'Editar');
  await librarianPage.locator('textarea[name="observations"]').fill('Obra verificada en E2E.');
  await submitAndWait(librarianPage, 'Actualizar libro', /\/books$/);
  await expect(librarianPage.locator('table')).toContainText(BOOK_TITLE);
});

test('CU-12 · El Bibliotecario registra un ejemplar operativo', async () => {
  await librarianPage.goto('/book-copies/create');
  await selectByText(librarianPage, 'select[name="book_id"]', BOOK_TITLE);
  await librarianPage.locator('input[name="barcode"]').fill(COPY_BARCODE);
  await librarianPage.locator('select[name="operational_status"]').selectOption('ACTIVO');
  await submitAndWait(librarianPage, 'Guardar ejemplar', /\/book-copies$/);

  await expect(librarianPage.locator('table')).toContainText(COPY_BARCODE);
  await openRow(librarianPage, COPY_BARCODE);
  copyId = librarianPage.url().split('/').pop() as string;
  await expect(librarianPage.locator('body')).toContainText(BOOK_TITLE);
  await expect(librarianPage.locator('body')).toContainText(COPY_BARCODE);
  await expect(librarianPage.locator('body')).toContainText('ACTIVO');
});

test('CU-14 · Donación: Bibliotecario registra, Director decide y se vincula el ejemplar', async () => {
  await librarianPage.goto('/donors/create');
  await librarianPage.locator('select[name="donor_type"]').selectOption('PERSONA_NATURAL');
  await librarianPage.locator('input[name="name"]').fill(DONOR_NAME);
  await librarianPage.locator('input[name="email"]').fill(`e2e.donante.${STAMP}@example.com`);
  await submitAndWait(librarianPage, 'Guardar Donante', /\/donors$/);
  await expect(librarianPage.locator('table')).toContainText(DONOR_NAME);

  await librarianPage.goto('/donations/create');
  await selectByText(librarianPage, 'select[name="donor_id"]', DONOR_NAME);
  await librarianPage.locator('select[name="donation_type"]').selectOption('BIBLIOGRAFICA');
  await librarianPage.locator('input[name="received_at"]').fill(new Date().toISOString().slice(0, 10));
  await librarianPage.locator('textarea[name="description"]').fill(`Lote E2E ${STAMP}`);
  await submitAndWait(librarianPage, 'Registrar donación', /\/donations\/\d+$/);

  donationId = librarianPage.url().split('/').pop() as string;
  await expect(librarianPage.locator('body')).toContainText(/recibida/i);

  await directorPage.goto(`/donations/${donationId}`);
  await expect(directorPage.locator('body')).toContainText('Registrar decisión');
  await directorPage.locator('select[name="decision"]').selectOption('ACEPTADA');
  await Promise.all([
    directorPage.waitForURL(new RegExp(`/donations/${donationId}$`)),
    directorPage.getByRole('button', { name: 'Registrar decisión' }).click(),
  ]);
  await expect(directorPage.locator('body')).toContainText(/aceptada/i);

  await librarianPage.goto('/book-copies/create');
  await selectByText(librarianPage, 'select[name="book_id"]', BOOK_TITLE);
  await selectByText(librarianPage, 'select[name="donation_id"]', `#${donationId}`);
  await librarianPage.locator('input[name="barcode"]').fill(DONATED_COPY_BARCODE);
  await librarianPage.locator('select[name="operational_status"]').selectOption('ACTIVO');
  await submitAndWait(librarianPage, 'Guardar ejemplar', /\/book-copies$/);
  await expect(librarianPage.locator('table')).toContainText(DONATED_COPY_BARCODE);

  await librarianPage.goto('/donations');
  await openRow(librarianPage, `#${donationId}`);
  await expect(librarianPage.locator('body')).toContainText(BOOK_TITLE);
  await expect(librarianPage.locator('body')).toContainText('ACTIVO');
});

test('CU-04/CU-05 · El Lector consulta catálogo y disponibilidad', async () => {
  await login(readerPage, READER_EMAIL, READER_PASSWORD);
  await readerPage.goto('/catalog');
  await expect(readerPage.locator('body')).toContainText(BOOK_TITLE);
  await expect(readerPage.locator('#app-sidebar')).not.toContainText('Ejemplares');
  await expect(readerPage.locator('body')).not.toContainText('Editar');

  await openRow(readerPage, BOOK_TITLE);
  await expect(readerPage.locator('body')).toContainText(`#${copyId}`);
  await expect(readerPage.locator('body')).toContainText('Disponible');
  await expect(readerPage.locator('body')).toContainText('Consulta ordinaria');
});

test('CU-08/CU-A01 · El Bibliotecario registra una lectura y el ejemplar deja de estar disponible', async () => {
  await librarianPage.goto('/readings/create');
  await selectByText(librarianPage, 'select[name="reader_user_id"]', 'E2E Lector');
  readerUserId = (await librarianPage
    .locator('select[name="reader_user_id"] option')
    .filter({ hasText: 'E2E Lector' })
    .first()
    .getAttribute('value')) ?? '';
  await selectByText(librarianPage, 'select[name="book_copy_id"]', COPY_BARCODE);
  await submitAndWait(librarianPage, 'Registrar lectura', /\/readings\/\d+$/);

  readingId = librarianPage.url().split('/').pop() as string;
  await expect(librarianPage.locator('body')).toContainText('Activa');

  await librarianPage.goto('/readings/create');
  const option = librarianPage.locator('select[name="book_copy_id"] option').filter({ hasText: COPY_BARCODE });
  await expect(option).toHaveCount(0);
});

test('RN-02 · Un Lector no puede tener dos lecturas activas', async () => {
  await librarianPage.goto('/readings/create');
  const readerOption = librarianPage.locator('select[name="reader_user_id"] option').filter({ hasText: 'E2E Lector' });
  await expect(readerOption).toHaveCount(1);

  await selectByText(librarianPage, 'select[name="reader_user_id"]', 'E2E Lector');
  await selectByText(librarianPage, 'select[name="book_copy_id"]', DONATED_COPY_BARCODE);
  await librarianPage.getByRole('button', { name: 'Registrar lectura' }).click();
  await expect(librarianPage.locator('body')).toContainText(/ya tiene una lectura|segunda lectura|activa/i);
});

test('CU-09/CU-10 · La devolución exige inspección y libera el ejemplar', async () => {
  await librarianPage.goto(`/readings/${readingId}`);
  await librarianPage.locator('select[name="result"]').selectOption('BUENAS_CONDICIONES');
  await librarianPage.locator('textarea[name="observations"]').fill('Inspección E2E: sin daños.');
  await Promise.all([
    librarianPage.waitForURL(new RegExp(`/readings/${readingId}$`)),
    librarianPage.getByRole('button', { name: 'Finalizar con inspección' }).click(),
  ]);

  await expect(librarianPage.locator('body')).toContainText('Finalizada');
  await expect(librarianPage.locator('body')).toContainText(/buenas condiciones/i);

  await librarianPage.goto('/readings/create');
  const option = librarianPage.locator('select[name="book_copy_id"] option').filter({ hasText: COPY_BARCODE });
  await expect(option).toHaveCount(1);

  // CU-10 también admite una corrección única de la inspección.
  await librarianPage.goto(`/readings/${readingId}`);
  await librarianPage.locator('#correction_result').selectOption('CON_DAÑOS');
  await librarianPage.locator('textarea[name="observations"]').fill('Corrección E2E: daño detectado.');
  await Promise.all([
    librarianPage.waitForURL(new RegExp(`/readings/${readingId}$`)),
    librarianPage.getByRole('button', { name: 'Registrar corrección' }).click(),
  ]);
  await expect(librarianPage.locator('body')).toContainText(/con daños/i);
  await expect(librarianPage.locator('body')).toContainText('No disponible');
});

test('CU-12/RN-06 · Solo el Director opera un ejemplar restringido', async () => {
  await librarianPage.goto('/book-copies/create');
  await selectByText(librarianPage, 'select[name="book_id"]', BOOK_TITLE);
  await librarianPage.locator('input[name="barcode"]').fill(RESTRICTED_COPY_BARCODE);
  await librarianPage.locator('select[name="operational_status"]').selectOption('ACTIVO');
  await librarianPage.locator('input[name="is_restricted"]').check();
  await submitAndWait(librarianPage, 'Guardar ejemplar', /\/book-copies$/);
  await expect(librarianPage.locator('table')).toContainText(RESTRICTED_COPY_BARCODE);

  await librarianPage.goto('/readings/create');
  await selectByText(librarianPage, 'select[name="reader_user_id"]', 'E2E Lector');
  await selectByText(librarianPage, 'select[name="book_copy_id"]', RESTRICTED_COPY_BARCODE);
  const [forbidden] = await Promise.all([
    librarianPage.waitForResponse((response) => response.url().endsWith('/readings') && response.request().method() === 'POST'),
    librarianPage.getByRole('button', { name: 'Registrar lectura' }).click(),
  ]);
  expect(forbidden.status()).toBe(403);
  await expect(librarianPage.locator('body')).toContainText(/solo el director/i);

  await directorPage.goto('/readings/create');
  await selectByText(directorPage, 'select[name="reader_user_id"]', 'E2E Lector');
  await selectByText(directorPage, 'select[name="book_copy_id"]', RESTRICTED_COPY_BARCODE);
  await submitAndWait(directorPage, 'Registrar lectura', /\/readings\/\d+$/);
  const restrictedReadingId = directorPage.url().split('/').pop() as string;
  await expect(directorPage.locator('body')).toContainText('Activa');

  await directorPage.locator('select[name="result"]').selectOption('BUENAS_CONDICIONES');
  await Promise.all([
    directorPage.waitForURL(new RegExp(`/readings/${restrictedReadingId}$`)),
    directorPage.getByRole('button', { name: 'Finalizar con inspección' }).click(),
  ]);
  await expect(directorPage.locator('body')).toContainText('Finalizada');
});

test('CU-21 · El Director crea una regla que restringe lectura en sala', async () => {
  await directorPage.goto('/sanction-rules/create');
  await directorPage.locator('input[name="conduct"]').fill(RULE_CONDUCT);
  await directorPage.locator('select[name="severity"]').selectOption('ALTO');
  await directorPage.locator('select[name="measure_type"]').selectOption('SUSPENSION_TEMPORAL');
  await directorPage.locator('input[name="duration_days"]').fill('30');
  await directorPage.locator('label', { hasText: 'Lectura en sala' }).locator('input[type="checkbox"]').check();
  await submitAndWait(directorPage, 'Registrar regla', /\/sanction-rules$/);
  await expect(directorPage.locator('table')).toContainText(RULE_CONDUCT);
});

test('RN-11 · Una incidencia no genera sanción automática', async () => {
  await directorPage.goto('/incidents/create');
  await selectByText(directorPage, 'select[name="reader_user_id"]', 'E2E Lector');
  await directorPage.locator('textarea[name="description"]').fill(INCIDENT_DESCRIPTION);
  await submitAndWait(directorPage, 'Registrar incidencia', /\/incidents\/\d+$/);

  incidentId = directorPage.url().split('/').pop() as string;
  await expect(directorPage.locator('body')).toContainText(/pendiente/i);
  await expect(directorPage.locator('body')).toContainText('Aplicar sanción');
});

test('RN-11 · Una incidencia puede cerrarse SIN_SANCION sin crear sanción', async () => {
  await directorPage.goto('/incidents/create');
  await selectByText(directorPage, 'select[name="reader_user_id"]', 'E2E Lector');
  await directorPage.locator('textarea[name="description"]').fill(DISMISS_DESCRIPTION);
  await submitAndWait(directorPage, 'Registrar incidencia', /\/incidents\/\d+$/);

  const dismissId = directorPage.url().split('/').pop() as string;
  directorPage.once('dialog', (dialog) => dialog.accept());
  await Promise.all([
    directorPage.waitForURL(new RegExp(`/incidents/${dismissId}$`)),
    directorPage.getByRole('button', { name: 'Cerrar sin sanción' }).click(),
  ]);

  await expect(directorPage.locator('body')).toContainText(/sin sanción/i);
  await expect(directorPage.locator('body')).not.toContainText('Aplicar sanción');
});

test('CU-20/RN-10 · Solo el Director sanciona y la restricción surte efecto', async () => {
  await directorPage.goto(`/incidents/${incidentId}`);
  await selectByText(directorPage, 'select[name="sanction_rule_id"]', RULE_CONDUCT);
  await submitAndWait(directorPage, 'Aplicar sanción', /\/sanctions\/\d+$/);

  sanctionId = directorPage.url().split('/').pop() as string;
  await expect(directorPage.locator('body')).toContainText(/vigente/i);
  await expect(directorPage.locator('body')).toContainText(RULE_CONDUCT);
  await expect(directorPage.locator('body')).toContainText('Lectura en sala');

  await readerPage.goto('/my-status');
  await expect(readerPage.locator('body')).toContainText('Vigente');
  await expect(readerPage.locator('body')).toContainText(RULE_CONDUCT);
  await expect(readerPage.locator('body')).toContainText('lectura en sala');

  await librarianPage.goto('/readings/create');
  const blockedReader = librarianPage.locator('select[name="reader_user_id"] option').filter({ hasText: 'E2E Lector' });
  await expect(blockedReader).toHaveAttribute('disabled', '');
  await expect(blockedReader).toContainText('RESTRINGIDO');
});

test('CU-20 · El Director levanta la sanción y el Lector recupera el permiso', async () => {
  await directorPage.goto(`/sanctions/${sanctionId}`);
  await Promise.all([
    directorPage.waitForURL(new RegExp(`/sanctions/${sanctionId}$`)),
    directorPage.getByRole('button', { name: 'Levantar sanción' }).click(),
  ]);
  await expect(directorPage.locator('body')).toContainText(/levantada/i);

  await readerPage.goto('/my-status');
  await expect(readerPage.locator('body')).toContainText('Sin sanciones vigentes');

  await librarianPage.goto('/readings/create');
  const readerOption = librarianPage.locator('select[name="reader_user_id"] option').filter({ hasText: 'E2E Lector' });
  await expect(readerOption).not.toHaveAttribute('disabled', '');
});

test('CU-07 · El Lector consulta su estado y el personal consulta la ficha', async () => {
  await readerPage.goto('/my-status');
  await expect(readerPage.locator('body')).toContainText('Cuenta ACTIVA');
  await expect(readerPage.locator('body')).toContainText('Sin lectura activa en sala');
  await expect(readerPage.locator('body')).toContainText(BOOK_TITLE);

  await directorPage.goto(`/readers/${readerUserId}/status`);
  await expect(directorPage.locator('body')).toContainText('E2E Lector');
  await expect(directorPage.locator('body')).toContainText('Cuenta ACTIVA');
  await expect(directorPage.locator('body')).toContainText(BOOK_TITLE);
});

test('CU-18 · El Director descarga los 4 reportes en PDF y Excel', async () => {
  for (const tipo of ['readings', 'inventory', 'donations', 'sanctions']) {
    for (const formato of ['pdf', 'excel']) {
      await directorPage.goto('/reports');
      await directorPage.locator('select[name="tipo"]').selectOption(tipo);
      await directorPage.locator(`input[name="formato"][value="${formato}"]`).check();

      const [download] = await Promise.all([
        directorPage.waitForEvent('download'),
        directorPage.getByRole('button', { name: /generar y descargar/i }).click(),
      ]);

      expect(download.suggestedFilename(), `${tipo} ${formato}`).toMatch(
        formato === 'pdf' ? /\.pdf$/i : /\.xlsx$/i
      );
    }
  }
});

test('CU-19 · El Director consulta y exporta el historial', async () => {
  await directorPage.goto('/history');
  await expect(directorPage.locator('body')).toContainText('Historial');
  await expect(directorPage.locator('body')).toContainText(/rol|usuario|lectura|donación|sanción/i);

  const [download] = await Promise.all([
    directorPage.waitForEvent('download'),
    directorPage.getByRole('button', { name: /excel/i }).click(),
  ]);
  expect(download.suggestedFilename()).toMatch(/\.xlsx$/i);
});

test('RN-12 · Matriz de actores: Lector y Bibliotecario no acceden a módulos del Director', async () => {
  const lectorForbidden = ['/users', '/roles', '/permissions', '/book-copies', '/donations', '/incidents', '/sanctions', '/reports', '/history'];
  for (const route of lectorForbidden) {
    const response = await readerPage.goto(route);
    expect(response?.status(), `Lector ${route}`).toBe(403);
  }

  const librarianForbidden = ['/users', '/roles', '/permissions', '/incidents', '/sanction-rules', '/sanctions', '/reports', '/history'];
  for (const route of librarianForbidden) {
    const response = await librarianPage.goto(route);
    expect(response?.status(), `Bibliotecario ${route}`).toBe(403);
  }

  for (const route of ['/users', '/roles', '/permissions', '/incidents', '/sanction-rules', '/sanctions', '/reports', '/history']) {
    const response = await directorPage.goto(route);
    expect(response?.status(), `Director ${route}`).toBe(200);
  }
});

test('RN-01 · No existe UI ni rutas de préstamo circulante', async () => {
  for (const route of ['/loans', '/reservations', '/transactions', '/fines', '/locations', '/book-cases']) {
    const response = await directorPage.goto(route);
    expect(response?.status(), route).toBe(404);
  }

  await directorPage.goto('/dashboard');
  await expect(directorPage.locator('#app-sidebar')).not.toContainText(/préstamo|reserva|multa/i);
});
