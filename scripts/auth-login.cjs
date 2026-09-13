#!/usr/bin/env node

/**
 * Script: auth-login.cjs
 * Descripción: Inicia sesión en la aplicación y guarda el estado de
 * autenticación (cookies/sesión) para reutilizarlo en scripts autenticados.
 * Uso: AUDIT_EMAIL=... AUDIT_PASSWORD=... node scripts/auth-login.cjs
 *      (por defecto usa el usuario auditor temporal de desarrollo)
 * Salida: scripts/.auth-state.json (NO versionar: añadido a .gitignore)
 */

const fs = require('fs');
const path = require('path');

function resolvePlaywright() {
  const local = path.join(process.cwd(), 'node_modules', 'playwright', 'index.js');
  if (fs.existsSync(local)) return path.join(process.cwd(), 'node_modules', 'playwright');
  const { execSync } = require('child_process');
  const globalRoot = execSync('npm root -g').toString().trim();
  const global = path.join(globalRoot, 'playwright', 'index.js');
  if (fs.existsSync(global)) return path.join(globalRoot, 'playwright');
  console.error('❌ Playwright no encontrado. Instálalo con: npm install playwright');
  process.exit(1);
}

const { chromium } = require(resolvePlaywright());

const BASE_URL = process.env.BASE_URL || 'http://127.0.0.1:8000';
const EMAIL = process.env.AUDIT_EMAIL || 'auditor.playwright@example.com';
const PASSWORD = process.env.AUDIT_PASSWORD || 'Temp-Audit-2026!';
const STATE_PATH = path.join(process.cwd(), 'scripts', '.auth-state.json');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();

  try {
    await page.goto(`${BASE_URL}/login`, { waitUntil: 'networkidle', timeout: 15000 });
    await page.fill("input[name='email']", EMAIL);
    await page.fill("input[name='password']", PASSWORD);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle', timeout: 15000 }),
      page.click("button[type='submit']"),
    ]);

    const url = page.url();
    if (url.includes('/login')) {
      console.error('❌ Login fallido: sigue en /login. Revisa credenciales.');
      process.exit(1);
    }

    await page.context().storageState({ path: STATE_PATH });
    console.log(`✅ Sesión guardada en ${STATE_PATH} (URL: ${url})`);
  } catch (err) {
    console.error('❌ ERROR:', err.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
