import { expect, test, type Browser, type BrowserContext, type Page } from '@playwright/test';

/**
 * E2E de los 21 CU + CU-A01 del corpus docs/rewrite.
 *
 * La suite es serial: reproduce el recorrido institucional real
 * (registro → gobierno de cuentas → catálogo → donación → lectura →
 * inspección → incidencia → sanción → reportes → historial).
 *
 * Desde F9 usa las rutas, campos y textos en español de la aplicación.
 */

const CORREO_DIRECTOR = 'e2e.director@example.com';
const CLAVE_DIRECTOR = 'E2e-Password-2026!';
const CORREO_BIBLIOTECARIO = 'e2e.bibliotecario@example.com';
const CLAVE_BIBLIOTECARIO = 'E2e-Password-2026!';
const CORREO_LECTOR = 'e2e.lector@example.com';
const CLAVE_LECTOR = 'E2e-Password-2026!';
const CORREO_TEMPORAL = 'e2e.temporal@example.com';
const MARCA = Date.now();
const TITULO_LIBRO = `E2E Obra ${MARCA}`;
const ISBN_LIBRO = `978${String(MARCA).slice(-10)}`;
const CODIGO_EJEMPLAR = `E2E-COPY-${MARCA}`;
const CODIGO_EJEMPLAR_DONADO = `E2E-DON-${MARCA}`;
const CODIGO_EJEMPLAR_RESTRINGIDO = `E2E-RES-${MARCA}`;
const CODIGO_EJEMPLAR_SOLICITUD = `E2E-SOL-${MARCA}`;
const CONDUCTA_REGLA = `E2E Conducta ${MARCA}`;
const NOMBRE_DONANTE = `E2E Donante ${MARCA}`;
const DESCRIPCION_INCIDENCIA = `E2E Incidencia ${MARCA}`;
const DESCRIPCION_DESCARTE = `E2E Incidencia sin sanción ${MARCA}`;
// PNG transparente de 1×1 píxel para probar la subida de la foto de perfil.
const PNG_1X1 = Buffer.from(
  'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
  'base64',
);

let contextoDirector: BrowserContext;
let contextoBibliotecario: BrowserContext;
let contextoLector: BrowserContext;
let paginaDirector: Page;
let paginaBibliotecario: Page;
let paginaLector: Page;
let donanteId = '';
let donacionId = '';
let lecturaId = '';
let ejemplarId = '';
let lectorId = '';
let incidenciaId = '';
let sancionId = '';

test.describe.configure({ mode: 'serial' });

async function iniciarSesion(pagina: Page, correo: string, clave: string): Promise<void> {
  await pagina.goto('/login');
  await pagina.locator('input[name="email"]').fill(correo);
  await pagina.locator('input[name="password"]').fill(clave);
  await Promise.all([
    pagina.waitForURL(/\/inicio$/),
    pagina.locator('button[type="submit"]').click(),
  ]);
  await expect(pagina).toHaveURL(/\/inicio$/);
}

async function cerrarSesion(pagina: Page): Promise<void> {
  if (!pagina.url().endsWith('/inicio')) {
    await pagina.goto('/inicio');
  }

  // La tarjeta del pie del sidebar es ahora un desplegable: primero se abre.
  await pagina.locator('button[aria-label^="Menú del usuario"]').click();

  await Promise.all([
    pagina.waitForURL((url) => url.pathname === '/' || url.pathname === '/login'),
    pagina.getByRole('button', { name: /cerrar sesión/i }).click(),
  ]);
}

async function seleccionarPorTexto(pagina: Page, selector: string, texto: string): Promise<void> {
  const opcion = pagina.locator(`${selector} option`).filter({ hasText: texto }).first();
  await expect(opcion).toHaveCount(1);
  const valor = await opcion.getAttribute('value');
  expect(valor).toBeTruthy();
  await pagina.locator(selector).selectOption(valor as string);
}

async function enviarYEsperar(pagina: Page, textoBoton: string | RegExp, patronUrl: RegExp): Promise<void> {
  await Promise.all([
    pagina.waitForURL(patronUrl),
    pagina.getByRole('button', { name: textoBoton }).click(),
  ]);
}

async function abrirFila(pagina: Page, textoFila: string, nombreEnlace = 'Ver'): Promise<void> {
  const fila = pagina.locator('tr', { hasText: textoFila }).first();
  await expect(fila).toBeVisible();
  await fila.getByRole('link', { name: nombreEnlace, exact: false }).first().click();
  await pagina.waitForLoadState('networkidle');
}

test.beforeAll(async ({ browser }: { browser: Browser }) => {
  contextoDirector = await browser.newContext({ acceptDownloads: true });
  contextoLector = await browser.newContext({ acceptDownloads: true });
  paginaDirector = await contextoDirector.newPage();
  paginaLector = await contextoLector.newPage();
});

test.afterAll(async () => {
  await contextoDirector?.close();
  await contextoBibliotecario?.close();
  await contextoLector?.close();
});

test('CU-01 · Un visitante se registra y recibe el rol Lector', async () => {
  await paginaLector.goto('/');
  await expect(paginaLector.getByRole('link', { name: 'Regístrate' })).toBeVisible();
  await paginaLector.getByRole('link', { name: 'Crear cuenta', exact: true }).click();
  await expect(paginaLector).toHaveURL(/\/register$/);

  await paginaLector.locator('input[name="primer_nombre"]').fill('Elena');
  await paginaLector.locator('input[name="segundo_nombre"]').fill('Lector');
  await paginaLector.locator('input[name="primer_apellido"]').fill('Prueba');
  await paginaLector.locator('input[name="segundo_apellido"]').fill('Integral');
  await paginaLector.locator('input[name="cedula"]').fill(`V-9${String(MARCA).slice(-7)}`);
  await paginaLector.locator('input[name="email"]').fill(CORREO_LECTOR);
  await paginaLector.locator('input[name="password"]').fill(CLAVE_LECTOR);
  await paginaLector.locator('input[name="password_confirmation"]').fill(CLAVE_LECTOR);

  await enviarYEsperar(paginaLector, /^registrar$/i, /\/inicio$/);

  await expect(paginaLector.locator('#app-sidebar')).toContainText(/lector/i);
  await expect(paginaLector.locator('#app-sidebar')).not.toContainText('Usuarios');
});

test('CU-06 · La información institucional es pública', async () => {
  await paginaLector.goto('/');
  await expect(paginaLector.getByText('Casa Ramos Sucre', { exact: false }).first()).toBeVisible();
  await expect(paginaLector.getByText('Calle Sucre', { exact: false }).first()).toBeVisible();
});

test('CU-03 · El Lector cierra sesión', async () => {
  await cerrarSesion(paginaLector);
  await expect(paginaLector).toHaveURL(/\/$|\/iniciarSesion$/);
});

test('CU-02 · El Director inicia sesión y ve su panel', async () => {
  await iniciarSesion(paginaDirector, CORREO_DIRECTOR, CLAVE_DIRECTOR);
  await expect(paginaDirector.locator('#app-sidebar')).toContainText('Usuarios');
  await expect(paginaDirector.locator('#app-sidebar')).not.toContainText('Infraestructura');

  await expect(paginaDirector.getByRole('link', { name: 'Consultar catálogo', exact: true })).toBeVisible();

  const tarjetaCuenta = paginaDirector.getByTestId('tarjeta-su-cuenta');
  await expect(tarjetaCuenta).toBeVisible();
  await expect(tarjetaCuenta.getByRole('link', { name: 'Su cuenta' })).toHaveAttribute('href', /\/mi-estado$/);
  await expect(tarjetaCuenta.getByRole('link', { name: 'Ver mi estado' })).toHaveAttribute('href', /\/mi-estado$/);
  await expect(tarjetaCuenta).toContainText(/sin sanciones/i);

  await tarjetaCuenta.getByRole('button', { name: /ver procesos/i }).click();
  await expect(tarjetaCuenta.getByText('Por módulo')).toBeVisible();
  await expect(tarjetaCuenta).toContainText('Solicitudes');
});

test('CU-25 · Inicio ofrece catálogo y solicitud, y la foto de perfil se sube', async () => {
  await expect(paginaDirector.getByRole('link', { name: 'Consultar catálogo', exact: true })).toBeVisible();
  await expect(paginaDirector.getByRole('link', { name: 'Solicitar lectura en sala', exact: true })).toBeVisible();

  await paginaDirector.goto('/perfil');
  await expect(paginaDirector.locator('input[name="foto"]')).toHaveCount(1);

  await paginaDirector.locator('input[name="foto"]').setInputFiles({
    name: 'foto-e2e.png',
    mimeType: 'image/png',
    buffer: PNG_1X1,
  });

  await expect(paginaDirector.getByText('Foto de perfil actualizada.')).toBeVisible();
  await expect(paginaDirector.locator('img[alt^="Foto de"]').first()).toBeVisible();
});

test('CU-15 · El Director crea el Bibliotecario', async () => {
  await paginaDirector.goto('/usuarios/crear');
  await paginaDirector.locator('input[name="primer_nombre"]').fill('Eva');
  await paginaDirector.locator('input[name="segundo_nombre"]').fill('Bibliotecario');
  await paginaDirector.locator('input[name="primer_apellido"]').fill('Prueba');
  await paginaDirector.locator('input[name="segundo_apellido"]').fill('Integral');
  await paginaDirector.locator('input[name="cedula"]').fill(`V-8${String(MARCA).slice(-7)}`);
  await paginaDirector.locator('input[name="email"]').fill(CORREO_BIBLIOTECARIO);
  await paginaDirector.locator('input[name="password"]').fill(CLAVE_BIBLIOTECARIO);
  await paginaDirector.locator('input[name="password_confirmation"]').fill(CLAVE_BIBLIOTECARIO);
  await seleccionarPorTexto(paginaDirector, 'select[name="rol_id"]', 'bibliotecario');

  await enviarYEsperar(paginaDirector, 'Guardar Usuario', /\/usuarios$/);
  await expect(paginaDirector.locator('table')).toContainText(CORREO_BIBLIOTECARIO);
  await expect(paginaDirector.locator('table')).toContainText('bibliotecario');

  // CU-15 también cubre edición y baja lógica de una cuenta.
  await paginaDirector.goto('/usuarios/crear');
  await paginaDirector.locator('input[name="primer_nombre"]').fill('Elio');
  await paginaDirector.locator('input[name="segundo_nombre"]').fill('Temporal');
  await paginaDirector.locator('input[name="primer_apellido"]').fill('Prueba');
  await paginaDirector.locator('input[name="segundo_apellido"]').fill('Baja');
  await paginaDirector.locator('input[name="cedula"]').fill(`V-7${String(MARCA).slice(-7)}`);
  await paginaDirector.locator('input[name="email"]').fill(CORREO_TEMPORAL);
  await paginaDirector.locator('input[name="password"]').fill(CLAVE_BIBLIOTECARIO);
  await paginaDirector.locator('input[name="password_confirmation"]').fill(CLAVE_BIBLIOTECARIO);
  await seleccionarPorTexto(paginaDirector, 'select[name="rol_id"]', 'lector');
  await enviarYEsperar(paginaDirector, 'Guardar Usuario', /\/usuarios$/);
  await expect(paginaDirector.locator('table')).toContainText(CORREO_TEMPORAL);

  await abrirFila(paginaDirector, CORREO_TEMPORAL, 'Editar');
  await paginaDirector.locator('input[name="segundo_nombre"]').fill('Temporal Editado');
  await enviarYEsperar(paginaDirector, 'Actualizar Usuario', /\/usuarios$/);
  await expect(paginaDirector.locator('table')).toContainText(CORREO_TEMPORAL);

  paginaDirector.once('dialog', (dialog) => dialog.accept());
  const filaTemporal = paginaDirector.locator('tr', { hasText: CORREO_TEMPORAL }).first();
  await filaTemporal.getByRole('button', { name: 'Eliminar' }).click();
  await paginaDirector.waitForLoadState('networkidle');
  await expect(paginaDirector.locator('table')).not.toContainText(CORREO_TEMPORAL);
});

test('CU-16 · El Director actualiza la descripción de un rol', async () => {
  await paginaDirector.goto('/roles');
  await expect(paginaDirector.locator('table')).toContainText('lector');
  await abrirFila(paginaDirector, 'lector', 'Editar permisos');

  const campoDescripcion = paginaDirector.locator('input[name="descripcion"]');
  const original = await campoDescripcion.inputValue();
  await campoDescripcion.fill(`${original} · Verificado E2E`);
  await enviarYEsperar(paginaDirector, /actualizar rol/i, /\/roles$/);
  await expect(paginaDirector.locator('table')).toContainText('Verificado E2E');
});

test('CU-17 · El catálogo de permisos es fijo y tiene 19 códigos', async () => {
  await paginaDirector.goto('/permisos');
  await expect(paginaDirector.locator('table tbody tr')).toHaveCount(15);
  await expect(paginaDirector.locator('table')).toContainText('Consultar catálogo');
  await expect(paginaDirector.locator('table')).toContainText('Gestionar incidencias y sanciones');

  await paginaDirector.goto('/permisos?page=2');
  await expect(paginaDirector.locator('table tbody tr')).toHaveCount(4);
});

test('CU-13 · El Bibliotecario crea autor, categoría y colección', async () => {
  contextoBibliotecario = await (paginaDirector.context().browser() as Browser).newContext({ acceptDownloads: true });
  paginaBibliotecario = await contextoBibliotecario.newPage();
  await iniciarSesion(paginaBibliotecario, CORREO_BIBLIOTECARIO, CLAVE_BIBLIOTECARIO);

  await paginaBibliotecario.goto('/autores/crear');
  await paginaBibliotecario.locator('input[name="nombre"]').fill(`E2E Autora ${MARCA}`);
  await enviarYEsperar(paginaBibliotecario, 'Guardar autor', /\/autores$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(`E2E Autora ${MARCA}`);

  await paginaBibliotecario.goto('/categorias-libro/crear');
  const botonExplorar = paginaBibliotecario.getByRole('button', { name: 'Explorar categorías' });
  await expect(botonExplorar).toBeVisible();
  await botonExplorar.click();
  await expect(paginaBibliotecario.getByRole('dialog')).toContainText('Categorías sugeridas');
  await paginaBibliotecario.keyboard.press('Escape');
  await paginaBibliotecario.locator('input[name="nombre"]').fill(`E2E Categoría ${MARCA}`);
  await paginaBibliotecario.locator('textarea[name="descripcion"]').fill('Categoría creada por la suite E2E.');
  await enviarYEsperar(paginaBibliotecario, 'Guardar Categoría', /\/categorias-libro$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(`E2E Categoría ${MARCA}`);

  await paginaBibliotecario.goto('/colecciones-libro/crear');
  await paginaBibliotecario.locator('input[name="nombre"]').fill(`E2E Colección ${MARCA}`);
  await paginaBibliotecario.locator('textarea[name="descripcion"]').fill('Colección creada por la suite E2E.');
  await enviarYEsperar(paginaBibliotecario, 'Guardar Colección', /\/colecciones-libro$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(`E2E Colección ${MARCA}`);
});

test('CU-11 · El Bibliotecario registra y edita una obra', async () => {
  await paginaBibliotecario.goto('/libros/crear');
  await expect(paginaBibliotecario.getByPlaceholder('Buscar autores…')).toBeVisible();
  await expect(paginaBibliotecario.getByPlaceholder('Buscar categorías…')).toBeVisible();
  await expect(paginaBibliotecario.getByPlaceholder('Buscar colecciones…')).toBeVisible();
  await paginaBibliotecario.locator('input[name="titulo"]').fill(TITULO_LIBRO);
  await paginaBibliotecario.locator('input[name="isbn"]').fill(ISBN_LIBRO);
  await paginaBibliotecario.locator('input[name="edicion"]').fill('1a edición E2E');
  await paginaBibliotecario.locator('input[name="ciudad_publicacion"]').fill('Cumaná');
  await paginaBibliotecario.locator('input[name="editorial"]').fill('Editorial E2E');
  await paginaBibliotecario.locator('input[name="anio_publicacion"]').fill('2026');
  await paginaBibliotecario.locator('input[name="numero_paginas"]').fill('120');
  await paginaBibliotecario.locator('input[name="codigo_dewey_cutter"]').fill('863.6 E22');
  await paginaBibliotecario.locator('select[name="autores[]"]').selectOption({ label: `E2E Autora ${MARCA}` });
  await paginaBibliotecario.locator('select[name="categorias[]"]').selectOption({ label: `E2E Categoría ${MARCA}` });
  await paginaBibliotecario.locator('select[name="colecciones[]"]').selectOption({ label: `E2E Colección ${MARCA}` });

  await enviarYEsperar(paginaBibliotecario, 'Guardar libro', /\/libros$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(TITULO_LIBRO);

  await paginaBibliotecario.goto('/libros');
  await abrirFila(paginaBibliotecario, TITULO_LIBRO, 'Editar');
  await paginaBibliotecario.locator('textarea[name="observaciones"]').fill('Obra verificada en E2E.');
  await enviarYEsperar(paginaBibliotecario, 'Actualizar libro', /\/libros$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(TITULO_LIBRO);
});

test('CU-12 · El Bibliotecario registra un ejemplar operativo', async () => {
  await paginaBibliotecario.goto('/ejemplares/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="libro_id"]', TITULO_LIBRO);
  await paginaBibliotecario.locator('input[name="cota"]').fill(CODIGO_EJEMPLAR);
  await paginaBibliotecario.locator('select[name="estado_operativo"]').selectOption('ACTIVO');
  await enviarYEsperar(paginaBibliotecario, 'Guardar ejemplar', /\/ejemplares$/);

  await expect(paginaBibliotecario.locator('table')).toContainText(CODIGO_EJEMPLAR);
  await abrirFila(paginaBibliotecario, CODIGO_EJEMPLAR);
  ejemplarId = paginaBibliotecario.url().split('/').pop() as string;
  await expect(paginaBibliotecario.locator('body')).toContainText(TITULO_LIBRO);
  await expect(paginaBibliotecario.locator('body')).toContainText(CODIGO_EJEMPLAR);
  await expect(paginaBibliotecario.locator('body')).toContainText('ACTIVO');
});

test('CU-14 · Donación: Bibliotecario registra, Director decide y se vincula el ejemplar', async () => {
  await paginaBibliotecario.goto('/donantes/crear');
  await paginaBibliotecario.locator('select[name="tipo_donante"]').selectOption('PERSONA_NATURAL');
  await paginaBibliotecario.locator('input[name="nombre"]').fill(NOMBRE_DONANTE);
  await paginaBibliotecario.locator('input[name="correo"]').fill(`e2e.donante.${MARCA}@example.com`);
  await enviarYEsperar(paginaBibliotecario, 'Guardar Donante', /\/donantes$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(NOMBRE_DONANTE);

  await paginaBibliotecario.goto('/donaciones/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="donante_id"]', NOMBRE_DONANTE);
  await paginaBibliotecario.locator('input[name="recibida_en"]').fill(new Date().toISOString().slice(0, 10));
  await paginaBibliotecario.locator('select[name="renglones[0][tipo]"]').selectOption('BIBLIOGRAFICA');
  await paginaBibliotecario.locator('input[name="renglones[0][descripcion]"]').fill(`Lote E2E ${MARCA}`);
  await paginaBibliotecario.locator('input[name="renglones[0][autor]"]').fill('Autora E2E');
  await paginaBibliotecario.locator('input[name="renglones[0][cantidad]"]').fill('3');
  await enviarYEsperar(paginaBibliotecario, 'Registrar donación', /\/donaciones\/\d+$/);

  donacionId = paginaBibliotecario.url().split('/').pop() as string;
  await expect(paginaBibliotecario.locator('body')).toContainText(/recibida/i);

  await paginaDirector.goto(`/donaciones/${donacionId}`);
  await expect(paginaDirector.locator('body')).toContainText('Registrar decisión');
  await paginaDirector.locator('select[name="decision"]').selectOption('ACEPTADA');
  await Promise.all([
    paginaDirector.waitForURL(new RegExp(`/donaciones/${donacionId}$`)),
    paginaDirector.getByRole('button', { name: 'Registrar decisión' }).click(),
  ]);
  await expect(paginaDirector.locator('body')).toContainText(/aceptada/i);

  await paginaBibliotecario.goto('/ejemplares/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="libro_id"]', TITULO_LIBRO);
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="donacion_id"]', `#${donacionId}`);
  await paginaBibliotecario.locator('input[name="cota"]').fill(CODIGO_EJEMPLAR_DONADO);
  await paginaBibliotecario.locator('select[name="estado_operativo"]').selectOption('ACTIVO');
  await enviarYEsperar(paginaBibliotecario, 'Guardar ejemplar', /\/ejemplares$/);
  await expect(paginaBibliotecario.locator('table')).toContainText(CODIGO_EJEMPLAR_DONADO);

  await paginaBibliotecario.goto('/donaciones');
  await abrirFila(paginaBibliotecario, `#${donacionId}`);
  await expect(paginaBibliotecario.locator('body')).toContainText(TITULO_LIBRO);
  await expect(paginaBibliotecario.locator('body')).toContainText('ACTIVO');
});

test('CU-04/CU-05 · El Lector consulta catálogo y disponibilidad', async () => {
  await iniciarSesion(paginaLector, CORREO_LECTOR, CLAVE_LECTOR);
  await paginaLector.goto('/catalogo');
  await expect(paginaLector.locator('body')).toContainText(TITULO_LIBRO);
  await expect(paginaLector.locator('#app-sidebar')).not.toContainText('Ejemplares');
  await expect(paginaLector.locator('body')).not.toContainText('Editar');

  await abrirFila(paginaLector, TITULO_LIBRO, 'Ver ficha');
  await expect(paginaLector.locator('body')).toContainText(`#${ejemplarId}`);
  await expect(paginaLector.locator('body')).toContainText('Disponible');
  await expect(paginaLector.locator('body')).toContainText('Consulta ordinaria');
});

test('CU-08/CU-A01 · El Bibliotecario registra una lectura y el ejemplar deja de estar disponible', async () => {
  await paginaBibliotecario.goto('/lecturas/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="lector_id"]', 'Elena Lector');
  lectorId = (await paginaBibliotecario
    .locator('select[name="lector_id"] option')
    .filter({ hasText: 'Elena Lector' })
    .first()
    .getAttribute('value')) ?? '';
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="ejemplar_id"]', CODIGO_EJEMPLAR);
  await enviarYEsperar(paginaBibliotecario, 'Registrar lectura', /\/lecturas\/\d+$/);

  lecturaId = paginaBibliotecario.url().split('/').pop() as string;
  await expect(paginaBibliotecario.locator('body')).toContainText('Activa');

  await paginaBibliotecario.goto('/lecturas/crear');
  const opcion = paginaBibliotecario.locator('select[name="ejemplar_id"] option').filter({ hasText: CODIGO_EJEMPLAR });
  await expect(opcion).toHaveCount(0);
});

test('RN-02 · Un Lector puede tener 3 lecturas activas y la cuarta se bloquea', async () => {
  const cotasLimite = [`E2E-LIM1-${MARCA}`, `E2E-LIM2-${MARCA}`];

  // Dos ejemplares nuevos para completar las tres lecturas activas del Lector
  // (la primera es la registrada en CU-08).
  for (const cota of cotasLimite) {
    await paginaBibliotecario.goto('/ejemplares/crear');
    await seleccionarPorTexto(paginaBibliotecario, 'select[name="libro_id"]', TITULO_LIBRO);
    await paginaBibliotecario.locator('input[name="cota"]').fill(cota);
    await paginaBibliotecario.locator('select[name="estado_operativo"]').selectOption('ACTIVO');
    await enviarYEsperar(paginaBibliotecario, 'Guardar ejemplar', /\/ejemplares$/);
  }

  const lecturasDelLimite: string[] = [lecturaId];

  for (const cota of cotasLimite) {
    await paginaBibliotecario.goto('/lecturas/crear');
    await seleccionarPorTexto(paginaBibliotecario, 'select[name="lector_id"]', 'Elena Lector');
    await seleccionarPorTexto(paginaBibliotecario, 'select[name="ejemplar_id"]', cota);
    await enviarYEsperar(paginaBibliotecario, 'Registrar lectura', /\/lecturas\/\d+$/);
    lecturasDelLimite.push(paginaBibliotecario.url().split('/').pop() as string);
  }

  // La cuarta lectura activa se rechaza con la alerta del Frente 5.
  await paginaBibliotecario.goto('/lecturas/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="lector_id"]', 'Elena Lector');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="ejemplar_id"]', CODIGO_EJEMPLAR_DONADO);
  await Promise.all([
    paginaBibliotecario.waitForResponse((respuesta) => respuesta.url().endsWith('/lecturas') && respuesta.request().method() === 'POST'),
    paginaBibliotecario.getByRole('button', { name: 'Registrar lectura' }).click(),
  ]);
  await expect(paginaBibliotecario.locator('body')).toContainText(
    'Estimado lector, ha alcanzado el máximo de 3 lecturas activas. Para solicitar otro libro, debe devolver al menos uno.'
  );

  // Limpieza: se finalizan las dos lecturas nuevas para dejar solo la de CU-08
  // activa, que CU-09 cerrará a continuación.
  for (const id of lecturasDelLimite.slice(1)) {
    await paginaBibliotecario.goto(`/lecturas/${id}`);
    await paginaBibliotecario.locator('select[name="resultado"]').selectOption('BUENAS_CONDICIONES');
    await Promise.all([
      paginaBibliotecario.waitForURL(new RegExp(`/lecturas/${id}$`)),
      paginaBibliotecario.getByRole('button', { name: 'Finalizar con inspección' }).click(),
    ]);
    await expect(paginaBibliotecario.locator('body')).toContainText('Finalizada');
  }
});

test('CU-09/CU-10 · La devolución exige inspección y libera el ejemplar', async () => {
  await paginaBibliotecario.goto(`/lecturas/${lecturaId}`);
  await paginaBibliotecario.locator('select[name="resultado"]').selectOption('BUENAS_CONDICIONES');
  await paginaBibliotecario.locator('textarea[name="observaciones"]').fill('Inspección E2E: sin daños.');
  await Promise.all([
    paginaBibliotecario.waitForURL(new RegExp(`/lecturas/${lecturaId}$`)),
    paginaBibliotecario.getByRole('button', { name: 'Finalizar con inspección' }).click(),
  ]);

  await expect(paginaBibliotecario.locator('body')).toContainText('Finalizada');
  await expect(paginaBibliotecario.locator('body')).toContainText(/buenas condiciones/i);

  await paginaBibliotecario.goto('/lecturas/crear');
  const opcion = paginaBibliotecario.locator('select[name="ejemplar_id"] option').filter({ hasText: CODIGO_EJEMPLAR });
  await expect(opcion).toHaveCount(1);

  // CU-10 también admite una corrección única de la inspección.
  await paginaBibliotecario.goto(`/lecturas/${lecturaId}`);
  await paginaBibliotecario.locator('#resultado_correccion').selectOption('CON_DAÑOS');
  await paginaBibliotecario.locator('#observaciones_correccion').fill('Corrección E2E: daño detectado.');
  await Promise.all([
    paginaBibliotecario.waitForURL(new RegExp(`/lecturas/${lecturaId}$`)),
    paginaBibliotecario.getByRole('button', { name: 'Registrar corrección' }).click(),
  ]);
  await expect(paginaBibliotecario.locator('body')).toContainText(/con daños/i);
  await expect(paginaBibliotecario.locator('body')).toContainText('No disponible');
});

test('CU-12/RN-06 · Solo el Director opera un ejemplar restringido', async () => {
  await paginaDirector.goto('/ejemplares/crear');
  await seleccionarPorTexto(paginaDirector, 'select[name="libro_id"]', TITULO_LIBRO);
  await paginaDirector.locator('input[name="cota"]').fill(CODIGO_EJEMPLAR_RESTRINGIDO);
  await paginaDirector.locator('select[name="estado_operativo"]').selectOption('ACTIVO');
  await paginaDirector.locator('input[name="es_restringido"]').check();
  await enviarYEsperar(paginaDirector, 'Guardar ejemplar', /\/ejemplares$/);
  await expect(paginaDirector.locator('table')).toContainText(CODIGO_EJEMPLAR_RESTRINGIDO);

  await paginaBibliotecario.goto('/lecturas/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="lector_id"]', 'Elena Lector');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="ejemplar_id"]', CODIGO_EJEMPLAR_RESTRINGIDO);
  const [forbidden] = await Promise.all([
    paginaBibliotecario.waitForResponse((respuesta) => respuesta.url().endsWith('/lecturas') && respuesta.request().method() === 'POST'),
    paginaBibliotecario.getByRole('button', { name: 'Registrar lectura' }).click(),
  ]);
  expect(forbidden.status()).toBe(403);
  await expect(paginaBibliotecario.locator('body')).toContainText(/solo el director/i);

  await paginaDirector.goto('/lecturas/crear');
  await seleccionarPorTexto(paginaDirector, 'select[name="lector_id"]', 'Elena Lector');
  await seleccionarPorTexto(paginaDirector, 'select[name="ejemplar_id"]', CODIGO_EJEMPLAR_RESTRINGIDO);
  await enviarYEsperar(paginaDirector, 'Registrar lectura', /\/lecturas\/\d+$/);
  const lecturaRestringidaId = paginaDirector.url().split('/').pop() as string;
  await expect(paginaDirector.locator('body')).toContainText('Activa');

  await paginaDirector.locator('select[name="resultado"]').selectOption('BUENAS_CONDICIONES');
  await Promise.all([
    paginaDirector.waitForURL(new RegExp(`/lecturas/${lecturaRestringidaId}$`)),
    paginaDirector.getByRole('button', { name: 'Finalizar con inspección' }).click(),
  ]);
  await expect(paginaDirector.locator('body')).toContainText('Finalizada');
});

test('CU-21 · El Director crea una regla que restringe lectura en sala', async () => {
  await paginaDirector.goto('/reglas-sancion/crear');
  await paginaDirector.locator('input[name="conducta"]').fill(CONDUCTA_REGLA);
  await paginaDirector.locator('select[name="gravedad"]').selectOption('ALTO');
  await paginaDirector.locator('select[name="tipo_medida"]').selectOption('SUSPENSION_TEMPORAL');
  await expect(paginaDirector.locator('#dias_duracion')).toBeVisible();
  await paginaDirector.locator('input[name="dias_duracion"]').fill('30');
  await paginaDirector.locator('label', { hasText: 'Lectura en sala' }).locator('input[type="checkbox"]').check();
  await enviarYEsperar(paginaDirector, 'Registrar regla', /\/reglas-sancion$/);
  await expect(paginaDirector.locator('table')).toContainText(CONDUCTA_REGLA);
});

test('RN-11 · Una incidencia no genera sanción automática', async () => {
  await paginaDirector.goto('/incidencias/crear');
  await seleccionarPorTexto(paginaDirector, 'select[name="lector_id"]', 'Elena Lector');
  await paginaDirector.locator('textarea[name="descripcion"]').fill(DESCRIPCION_INCIDENCIA);
  await enviarYEsperar(paginaDirector, 'Registrar incidencia', /\/incidencias\/\d+$/);

  incidenciaId = paginaDirector.url().split('/').pop() as string;
  await expect(paginaDirector.locator('body')).toContainText(/pendiente/i);
  await expect(paginaDirector.locator('body')).toContainText('Aplicar sanción');
});

test('RN-11 · Una incidencia puede cerrarse SIN_SANCION sin crear sanción', async () => {
  await paginaDirector.goto('/incidencias/crear');
  await seleccionarPorTexto(paginaDirector, 'select[name="lector_id"]', 'Elena Lector');
  await paginaDirector.locator('textarea[name="descripcion"]').fill(DESCRIPCION_DESCARTE);
  await enviarYEsperar(paginaDirector, 'Registrar incidencia', /\/incidencias\/\d+$/);

  const idDescarte = paginaDirector.url().split('/').pop() as string;
  paginaDirector.once('dialog', (dialog) => dialog.accept());
  await Promise.all([
    paginaDirector.waitForURL(new RegExp(`/incidencias/${idDescarte}$`)),
    paginaDirector.getByRole('button', { name: 'Cerrar sin sanción' }).click(),
  ]);

  await expect(paginaDirector.locator('body')).toContainText(/sin sanción/i);
  await expect(paginaDirector.locator('body')).not.toContainText('Aplicar sanción');
});

test('CU-20/RN-10 · Solo el Director sanciona y la restricción surte efecto', async () => {
  await paginaDirector.goto(`/incidencias/${incidenciaId}`);
  await seleccionarPorTexto(paginaDirector, 'select[name="regla_sancion_id"]', CONDUCTA_REGLA);
  await enviarYEsperar(paginaDirector, 'Aplicar sanción', /\/sanciones\/\d+$/);

  sancionId = paginaDirector.url().split('/').pop() as string;
  await expect(paginaDirector.locator('body')).toContainText(/vigente/i);
  await expect(paginaDirector.locator('body')).toContainText(CONDUCTA_REGLA);
  await expect(paginaDirector.locator('body')).toContainText('Lectura en sala');

  await paginaLector.goto('/inicio');
  await expect(paginaLector.getByTestId('tarjeta-su-cuenta')).toContainText('Suspendido por 30 días');

  await paginaLector.goto('/mi-estado');
  await expect(paginaLector.locator('body')).toContainText('Vigente');
  await expect(paginaLector.locator('body')).toContainText(CONDUCTA_REGLA);
  await expect(paginaLector.locator('body')).toContainText('lectura en sala');

  await paginaBibliotecario.goto('/lecturas/crear');
  const lectorBloqueado = paginaBibliotecario.locator('select[name="lector_id"] option').filter({ hasText: 'Elena Lector' });
  await expect(lectorBloqueado).toHaveAttribute('disabled', '');
  await expect(lectorBloqueado).toContainText('RESTRINGIDO');
});

test('CU-20 · El Director levanta la sanción y el Lector recupera el permiso', async () => {
  await paginaDirector.goto(`/sanciones/${sancionId}`);
  await Promise.all([
    paginaDirector.waitForURL(new RegExp(`/sanciones/${sancionId}$`)),
    paginaDirector.getByRole('button', { name: 'Levantar sanción' }).click(),
  ]);
  await expect(paginaDirector.locator('body')).toContainText(/levantada/i);

  await paginaLector.goto('/mi-estado');
  await expect(paginaLector.locator('body')).toContainText('Sin sanciones vigentes');

  await paginaBibliotecario.goto('/lecturas/crear');
  const opcionLector = paginaBibliotecario.locator('select[name="lector_id"] option').filter({ hasText: 'Elena Lector' });
  await expect(opcionLector).not.toHaveAttribute('disabled', '');
});

test('CU-07 · El Lector consulta su estado y el personal consulta la ficha', async () => {
  await paginaLector.goto('/mi-estado');
  await expect(paginaLector.locator('body')).toContainText('Cuenta ACTIVA');
  await expect(paginaLector.locator('body')).toContainText('Sin lectura activa en sala');
  await expect(paginaLector.locator('body')).toContainText(TITULO_LIBRO);

  await paginaDirector.goto(`/lectores/${lectorId}/estado`);
  await expect(paginaDirector.locator('body')).toContainText('Elena Lector');
  await expect(paginaDirector.locator('body')).toContainText('Cuenta ACTIVA');
  await expect(paginaDirector.locator('body')).toContainText(TITULO_LIBRO);
});

test('CU-18 · El Director descarga los 4 reportes en PDF y Excel', async () => {
  for (const tipo of ['lecturas', 'inventario', 'donaciones', 'sanciones']) {
    for (const formato of ['pdf', 'excel']) {
      await paginaDirector.goto('/reportes');
      await paginaDirector.locator('select[name="tipo"]').selectOption(tipo);
      await paginaDirector.locator(`input[name="formato"][value="${formato}"]`).check();

      const [descarga] = await Promise.all([
        paginaDirector.waitForEvent('download'),
        paginaDirector.getByRole('button', { name: /generar y descargar/i }).click(),
      ]);

      expect(descarga.suggestedFilename(), `${tipo} ${formato}`).toMatch(
        formato === 'pdf' ? /\.pdf$/i : /\.xlsx$/i
      );
    }
  }
});

test('CU-19 · El Director consulta y exporta el historial', async () => {
  await paginaDirector.goto('/historial');
  await expect(paginaDirector.locator('body')).toContainText('Historial');
  await expect(paginaDirector.locator('body')).toContainText(/rol|usuario|lectura|donación|sanción/i);

  const [descarga] = await Promise.all([
    paginaDirector.waitForEvent('download'),
    paginaDirector.getByRole('button', { name: /descargar excel/i }).click(),
  ]);
  expect(descarga.suggestedFilename()).toMatch(/\.xlsx$/i);
});

test('RN-12 · Matriz de actores: Lector y Bibliotecario no acceden a módulos del Director', async () => {
  const rutasProhibidasLector = ['/usuarios', '/roles', '/permisos', '/ejemplares', '/donaciones', '/incidencias', '/sanciones', '/reportes', '/historial'];
  for (const ruta of rutasProhibidasLector) {
    const respuesta = await paginaLector.goto(ruta);
    expect(respuesta?.status(), `Lector ${ruta}`).toBe(403);
  }

  // El Bibliotecario registra incidencias y sanciones (plan Frente 3), pero no
  // administra reglas ni módulos exclusivos del Director.
  const rutasProhibidasBibliotecario = ['/usuarios', '/roles', '/permisos', '/reglas-sancion', '/reportes', '/historial'];
  for (const ruta of rutasProhibidasBibliotecario) {
    const respuesta = await paginaBibliotecario.goto(ruta);
    expect(respuesta?.status(), `Bibliotecario ${ruta}`).toBe(403);
  }

  for (const ruta of ['/incidencias', '/sanciones']) {
    const respuesta = await paginaBibliotecario.goto(ruta);
    expect(respuesta?.status(), `Bibliotecario ${ruta}`).toBe(200);
  }

  for (const ruta of ['/usuarios', '/roles', '/permisos', '/incidencias', '/reglas-sancion', '/sanciones', '/reportes', '/historial']) {
    const respuesta = await paginaDirector.goto(ruta);
    expect(respuesta?.status(), `Director ${ruta}`).toBe(200);
  }
});

test('RN-01 · No existe UI ni rutas de préstamo circulante', async () => {
  for (const ruta of ['/prestamos', '/reservas', '/transacciones', '/multas', '/ubicaciones', '/estantes']) {
    const respuesta = await paginaDirector.goto(ruta);
    expect(respuesta?.status(), ruta).toBe(404);
  }

  await paginaDirector.goto('/inicio');
  await expect(paginaDirector.locator('#app-sidebar')).not.toContainText(/préstamo|reserva|multa/i);
});

test('CU-22 · Solicitud de lectura en sala: Lector solicita, Bibliotecario aprueba y entrega', async () => {
  // El Lector solicita desde la ficha del catálogo el ejemplar donado (disponible
  // y no restringido en este punto de la suite).
  await paginaLector.goto('/catalogo');
  await abrirFila(paginaLector, TITULO_LIBRO, 'Ver ficha');

  const filaSolicitada = paginaLector.locator('tr', { hasText: CODIGO_EJEMPLAR_DONADO }).first();
  await expect(filaSolicitada).toBeVisible();
  await filaSolicitada.getByRole('button', { name: 'Solicitar' }).click();
  await paginaLector.waitForURL(/\/mis-solicitudes$/);
  await expect(paginaLector.locator('body')).toContainText('Solicitud de lectura en sala enviada');
  await expect(paginaLector.locator('body')).toContainText('En revisión');
  await expect(paginaLector.locator('body')).not.toContainText(CORREO_LECTOR);

  // El Bibliotecario la ve en el listado y la aprueba.
  await paginaBibliotecario.goto('/solicitudes');
  const filaEnRevision = paginaBibliotecario.locator('tr', { hasText: CODIGO_EJEMPLAR_DONADO }).first();
  await expect(filaEnRevision).toBeVisible();
  await filaEnRevision.getByRole('link', { name: 'Ver' }).click();
  await paginaBibliotecario.waitForLoadState('networkidle');

  await paginaBibliotecario.getByRole('button', { name: 'Aprobar' }).click();
  await expect(paginaBibliotecario.locator('body')).toContainText('Solicitud aprobada');
  await expect(paginaBibliotecario.locator('body')).toContainText('Aprobada');

  // La entrega crea la lectura en sala.
  await paginaBibliotecario.getByRole('button', { name: 'Entregado', exact: true }).click();
  await expect(paginaBibliotecario.locator('body')).toContainText('Ejemplar entregado');
  await expect(paginaBibliotecario.locator('body')).toContainText(/lectura en sala #\d+/i);
  await expect(paginaBibliotecario.locator('body')).toContainText('Entregada');

  await paginaLector.goto('/mis-solicitudes');
  await expect(paginaLector.locator('body')).toContainText(CODIGO_EJEMPLAR_DONADO);
  await expect(paginaLector.locator('body')).toContainText('Entregada');

  // Segundo ejemplar para probar el rechazo con motivo visible al Lector.
  await paginaBibliotecario.goto('/ejemplares/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="libro_id"]', TITULO_LIBRO);
  await paginaBibliotecario.locator('input[name="cota"]').fill(CODIGO_EJEMPLAR_SOLICITUD);
  await paginaBibliotecario.locator('select[name="estado_operativo"]').selectOption('ACTIVO');
  await enviarYEsperar(paginaBibliotecario, 'Guardar ejemplar', /\/ejemplares$/);

  await paginaLector.goto('/catalogo');
  await abrirFila(paginaLector, TITULO_LIBRO, 'Ver ficha');

  const filaRechazo = paginaLector.locator('tr', { hasText: CODIGO_EJEMPLAR_SOLICITUD }).first();
  await expect(filaRechazo).toBeVisible();
  await filaRechazo.getByRole('button', { name: 'Solicitar' }).click();
  await paginaLector.waitForURL(/\/mis-solicitudes$/);

  await paginaBibliotecario.goto('/solicitudes');
  await abrirFila(paginaBibliotecario, CODIGO_EJEMPLAR_SOLICITUD);
  await paginaBibliotecario.getByRole('button', { name: 'Rechazar' }).click();

  const dialogoRechazo = paginaBibliotecario.getByRole('dialog');
  await expect(dialogoRechazo).toBeVisible();
  const motivoRechazo = 'El ejemplar requiere revisión técnica antes de la entrega.';
  await dialogoRechazo.locator('textarea[name="motivo_rechazo"]').fill(motivoRechazo);
  await dialogoRechazo.getByRole('button', { name: 'Confirmar rechazo' }).click();
  await expect(paginaBibliotecario.locator('body')).toContainText('Solicitud rechazada');
  await expect(paginaBibliotecario.locator('body')).toContainText('Rechazada');

  // El Lector recibe el motivo en la aplicación (sin correo).
  await paginaLector.goto('/mis-solicitudes');
  await expect(paginaLector.locator('body')).toContainText(motivoRechazo);
  await expect(paginaLector.locator('body')).toContainText('Rechazada');
  await expect(paginaLector.locator('body')).not.toContainText(CORREO_LECTOR);

  const filaRechazada = paginaLector.locator('tr', { hasText: CODIGO_EJEMPLAR_SOLICITUD }).first();
  await filaRechazada.getByRole('link', { name: 'Ver' }).click();
  await paginaLector.waitForLoadState('networkidle');
  await expect(paginaLector.locator('body')).toContainText('Motivo del rechazo');
  await expect(paginaLector.locator('body')).toContainText(motivoRechazo);
});

test('CU-23 · Mis lecturas: pausa con reserva, reanudación y devolución confirmada por el Bibliotecario', async () => {
  // La lectura entregada en CU-22 aparece en Mis lecturas del Lector.
  await paginaLector.goto('/mis-lecturas');
  await expect(paginaLector.locator('body')).toContainText(CODIGO_EJEMPLAR_DONADO);
  await expect(paginaLector.locator('body')).toContainText('Activa');
  await expect(paginaLector.locator('body')).not.toContainText(CORREO_LECTOR);

  // Pausa con «Continuaré mañana»: el ejemplar queda reservado.
  await paginaLector.getByRole('button', { name: 'Pausar lectura' }).click();
  const dialogoPausa = paginaLector.getByRole('dialog');
  await expect(dialogoPausa).toBeVisible();
  await dialogoPausa.locator('input[name="motivo_pausa"][value="CONTINUARE_MANANA"]').check();
  await Promise.all([
    paginaLector.waitForURL(/\/mis-lecturas$/),
    dialogoPausa.getByRole('button', { name: 'Confirmar pausa' }).click(),
  ]);
  await expect(paginaLector.locator('body')).toContainText('Lectura pausada');
  await expect(paginaLector.locator('body')).toContainText('Reserva hasta el');

  // Reanuda antes del vencimiento de la reserva.
  await Promise.all([
    paginaLector.waitForURL(/\/mis-lecturas$/),
    paginaLector.getByRole('button', { name: 'Reanudar lectura' }).click(),
  ]);
  await expect(paginaLector.locator('body')).toContainText('Lectura reanudada');
  await expect(paginaLector.locator('body')).toContainText('Activa');

  // Devuelve el libro: queda pendiente de la inspección del Bibliotecario.
  await paginaLector.getByRole('button', { name: 'Devolver libro' }).click();
  const dialogoDevolver = paginaLector.getByRole('dialog');
  await expect(dialogoDevolver).toBeVisible();
  await Promise.all([
    paginaLector.waitForURL(/\/mis-lecturas$/),
    dialogoDevolver.getByRole('button', { name: 'Confirmar devolución' }).click(),
  ]);
  await expect(paginaLector.locator('body')).toContainText('Devolución pendiente');
  await expect(paginaLector.locator('body')).toContainText(/inspección física obligatoria/i);

  // El Bibliotecario abre la lectura y la finaliza con inspección.
  await paginaBibliotecario.goto('/lecturas');
  await abrirFila(paginaBibliotecario, CODIGO_EJEMPLAR_DONADO);
  await expect(paginaBibliotecario.locator('body')).toContainText('Devolución pendiente');
  await paginaBibliotecario.locator('select[name="resultado"]').selectOption('BUENAS_CONDICIONES');
  await Promise.all([
    paginaBibliotecario.waitForURL(/\/lecturas\/\d+$/),
    paginaBibliotecario.getByRole('button', { name: 'Finalizar con inspección' }).click(),
  ]);
  await expect(paginaBibliotecario.locator('body')).toContainText('Finalizada');

  // El Lector ve la lectura finalizada y no queda ninguna lectura activa.
  await paginaLector.goto('/mis-lecturas');
  await expect(paginaLector.locator('body')).toContainText('Finalizada');
  await expect(paginaLector.locator('body')).not.toContainText('Pausar lectura');
  await expect(paginaLector.locator('body')).not.toContainText('Reanudar lectura');
  await expect(paginaLector.locator('body')).not.toContainText('Devolver libro');
});

test('CU-24 · Donación con varios renglones: Bibliotecario registra (bibliográfica, artículos y monetaria), Director acepta', async () => {
  const tituloBibliografico = `E2E Fondo Bibliográfico ${MARCA}`;
  const nombreArticulos = `E2E Artículos ${MARCA}`;
  const conceptoMonetario = `E2E Aporte monetario ${MARCA}`;

  await paginaBibliotecario.goto('/donaciones/crear');
  await seleccionarPorTexto(paginaBibliotecario, 'select[name="donante_id"]', NOMBRE_DONANTE);
  await paginaBibliotecario.locator('input[name="recibida_en"]').fill(new Date().toISOString().slice(0, 10));

  // Renglón 1: bibliográfico.
  await paginaBibliotecario.locator('select[name="renglones[0][tipo]"]').selectOption('BIBLIOGRAFICA');
  await paginaBibliotecario.locator('input[name="renglones[0][descripcion]"]').fill(tituloBibliografico);
  await paginaBibliotecario.locator('input[name="renglones[0][autor]"]').fill('José Antonio Ramos Sucre');
  await paginaBibliotecario.locator('input[name="renglones[0][cantidad]"]').fill('1');

  // Renglón 2: artículos.
  await paginaBibliotecario.getByRole('button', { name: 'Agregar renglón' }).click();
  await paginaBibliotecario.locator('select[name="renglones[1][tipo]"]').selectOption('ARTICULOS');
  await paginaBibliotecario.locator('input[name="renglones[1][descripcion]"]').fill(nombreArticulos);
  await paginaBibliotecario.locator('input[name="renglones[1][cantidad]"]').fill('1000');

  // Renglón 3: monetario con dos decimales.
  await paginaBibliotecario.getByRole('button', { name: 'Agregar renglón' }).click();
  await paginaBibliotecario.locator('select[name="renglones[2][tipo]"]').selectOption('MONETARIA');
  await paginaBibliotecario.locator('input[name="renglones[2][descripcion]"]').fill(conceptoMonetario);
  await paginaBibliotecario.locator('input[name="renglones[2][monto]"]').fill('1250.50');
  await paginaBibliotecario.locator('select[name="renglones[2][moneda]"]').selectOption('DOLARES');

  await enviarYEsperar(paginaBibliotecario, 'Registrar donación', /\/donaciones\/\d+$/);

  const donacionMultipleId = paginaBibliotecario.url().split('/').pop() as string;
  await expect(paginaBibliotecario.locator('body')).toContainText(tituloBibliografico);
  await expect(paginaBibliotecario.locator('body')).toContainText('José Antonio Ramos Sucre');
  await expect(paginaBibliotecario.locator('body')).toContainText(nombreArticulos);
  await expect(paginaBibliotecario.locator('tr', { hasText: nombreArticulos })).toContainText('1000');
  await expect(paginaBibliotecario.locator('body')).toContainText(conceptoMonetario);
  await expect(paginaBibliotecario.locator('body')).toContainText('1.250,50');
  await expect(paginaBibliotecario.locator('body')).toContainText('Dólares');
  await expect(paginaBibliotecario.locator('body')).toContainText(/recibida/i);

  // El Director acepta la donación completa; queda decidida y sin pendientes.
  await paginaDirector.goto(`/donaciones/${donacionMultipleId}`);
  await expect(paginaDirector.locator('body')).toContainText('Registrar decisión');
  await paginaDirector.locator('select[name="decision"]').selectOption('ACEPTADA');
  await Promise.all([
    paginaDirector.waitForURL(new RegExp(`/donaciones/${donacionMultipleId}$`)),
    paginaDirector.getByRole('button', { name: 'Registrar decisión' }).click(),
  ]);
  await expect(paginaDirector.locator('body')).toContainText(/aceptada/i);
  await expect(paginaDirector.locator('body')).not.toContainText('Registrar decisión');

  // Estado limpio: el Bibliotecario vuelve al listado general de donaciones.
  await paginaBibliotecario.goto('/donaciones');
  await expect(paginaBibliotecario.locator('body')).toContainText(`#${donacionMultipleId}`);
});
