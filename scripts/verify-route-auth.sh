#!/bin/bash

# Script: verify-route-auth.sh
# Descripción: Verifica una ruta protegida con sesión autenticada (storageState
# generado por scripts/auth-login.cjs) y reporta errores JS de consola.
# Uso: ./scripts/verify-route-auth.sh /ruta/a/verificar
# Ejemplo: ./scripts/verify-route-auth.sh /books

set -e

ROUTE=${1:-"/dashboard"}
BASE_URL="http://127.0.0.1:8000"
STATE_FILE="$(pwd)/scripts/.auth-state.json"

if [ ! -f "$STATE_FILE" ]; then
  echo "❌ No existe $STATE_FILE. Ejecuta primero: node scripts/auth-login.cjs"
  exit 1
fi

# Detectar playwright: local node_modules o global
PLAYWRIGHT_PATH=""
if [ -f "node_modules/playwright/index.js" ]; then
  PLAYWRIGHT_PATH="$(pwd)/node_modules/playwright"
elif [ -f "$(npm root -g)/playwright/index.js" ]; then
  PLAYWRIGHT_PATH="$(npm root -g)/playwright"
else
  echo "❌ Playwright no encontrado. Instálalo con: npm install playwright"
  exit 1
fi

export TARGET_ROUTE="$ROUTE"
export BASE_URL
export STATE_FILE
export PLAYWRIGHT_PATH

echo "🔍 Verificando ruta autenticada: ${BASE_URL}${ROUTE}"

node -e '
const { chromium } = require(process.env.PLAYWRIGHT_PATH);
(async () => {
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ storageState: process.env.STATE_FILE });
  const page = await context.newPage();
  const errors = [];

  page.on("pageerror", err => errors.push(err.message));
  page.on("console", msg => {
    if (msg.type() === "error") errors.push(msg.text());
  });

  try {
    const response = await page.goto(process.env.BASE_URL + (process.env.TARGET_ROUTE || "/dashboard"), {
      waitUntil: "networkidle",
      timeout: 15000
    });

    console.log("📊 STATUS:", response.status());
    console.log("📄 TÍTULO:", await page.title());
    console.log("🔗 URL Final:", page.url());

    if (errors.length) {
      console.error("❌ ERRORES JS:");
      errors.forEach(e => console.error("  -", e));
      process.exit(1);
    }

    console.log("✅ OK - Sin errores detectados");
  } catch (err) {
    console.error("❌ ERROR DE NAVEGACIÓN:", err.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
'

echo "✨ Verificación completada para ${ROUTE}"
