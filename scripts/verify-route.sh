#!/bin/bash

# Script: verify-route.sh
# Descripción: Verifica que una ruta específica cargue correctamente sin errores JS
# Uso: ./scripts/verify-route.sh /ruta/a/verificar

set -e

ROUTE=${1:-"/"}
BASE_URL="http://127.0.0.1:8000"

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

echo "🔍 Verificando ruta: ${BASE_URL}${ROUTE}"
echo "   Playwright: ${PLAYWRIGHT_PATH}"

node -e "
const { chromium } = require('${PLAYWRIGHT_PATH}');
(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  const errors = [];
  
  page.on('pageerror', err => errors.push(err.message));
  page.on('console', msg => {
    if (msg.type() === 'error') errors.push(msg.text());
  });
  
  try {
    const response = await page.goto('${BASE_URL}${ROUTE}', { 
      waitUntil: 'networkidle',
      timeout: 10000 
    });
    
    console.log('📊 STATUS:', response.status());
    console.log('📄 TÍTULO:', await page.title());
    
    if (errors.length) {
      console.error('❌ ERRORES JS:');
      errors.forEach(e => console.error('  -', e));
      process.exit(1);
    }
    
    console.log('✅ OK - Sin errores detectados');
  } catch (err) {
    console.error('❌ ERROR DE NAVEGACIÓN:', err.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
"

echo "✨ Verificación completada para ${ROUTE}"
