#!/bin/bash

# Script: verify-styles.sh
# Descripción: Verifica que los estilos Tailwind se apliquen correctamente
# Uso: ./scripts/verify-styles.sh [ruta]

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

echo "🎨 Verificando estilos en ${BASE_URL}${ROUTE}"
echo "   Playwright: ${PLAYWRIGHT_PATH}"

node -e "
const { chromium } = require('${PLAYWRIGHT_PATH}');
(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  
  try {
    await page.goto('${BASE_URL}${ROUTE}', { 
      waitUntil: 'networkidle',
      timeout: 10000 
    });
    
    console.log('📄 Página cargada:', await page.title());
    
    const bodyClasses = await page.evaluate(() => document.body.className);
    console.log('🏷️  Clases del body:', bodyClasses);
    
    const sepiaCheck = await page.evaluate(() => {
      const results = {
        hasFontSerif: false,
        hasBgCover: false,
        hasAntialiased: false,
        sepiaColorElements: 0,
        coffeeBrownElements: 0
      };
      
      const body = document.body;
      results.hasFontSerif = body.classList.contains('font-serif');
      results.hasBgCover = body.classList.contains('bg-cover');
      results.hasAntialiased = body.classList.contains('antialiased');
      
      const allElements = document.querySelectorAll('*');
      for (const el of allElements) {
        const classes = el.className.toString();
        if (classes.includes('#f7f5f0') || classes.includes('#faf6ee') || classes.includes('#f3edd9')) {
          results.sepiaColorElements++;
        }
        if (classes.includes('#5c3e21') || classes.includes('#4a432e') || classes.includes('#373222')) {
          results.coffeeBrownElements++;
        }
      }
      
      return results;
    });
    
    console.log('🔍 Verificación de estilos:');
    console.log('   ✅ font-serif:', sepiaCheck.hasFontSerif);
    console.log('   ✅ bg-cover:', sepiaCheck.hasBgCover);
    console.log('   ✅ antialiased:', sepiaCheck.hasAntialiased);
    console.log('   🎨 Elementos con colores sepia:', sepiaCheck.sepiaColorElements);
    console.log('   ☕ Elementos con color café:', sepiaCheck.coffeeBrownElements);
    
    const cssLinks = await page.evaluate(() => {
      const links = document.querySelectorAll('link[rel=\"stylesheet\"]');
      return Array.from(links).map(l => l.href);
    });
    console.log('🔗 CSS Links:', cssLinks.length > 0 ? '✓' : '✗');
    
    console.log('✅ Verificación de estilos completada');
    
  } catch (err) {
    console.error('❌ ERROR:', err.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
"
