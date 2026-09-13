#!/bin/bash

# Script: test-interaction.sh
# Descripción: Simula interacciones en una página (click, fill, etc.)
# Uso: ./scripts/test-interaction.sh /ruta "selector" "acción" "valor"
# Ejemplo: ./scripts/test-interaction.sh /users/create "input[name='name']" "fill" "Juan Pérez"

set -e

ROUTE=${1:-"/"}
SELECTOR=${2:-"body"}
ACTION=${3:-"click"}
VALUE=${4:-""}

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
export TARGET_SELECTOR="$SELECTOR"
export TARGET_ACTION="$ACTION"
export TARGET_VALUE="$VALUE"
export PLAYWRIGHT_PATH

echo "🖱️  Ejecutando acción '${ACTION}' en http://127.0.0.1:8000${ROUTE}"
echo "   Selector: ${SELECTOR}"
echo "   Playwright: ${PLAYWRIGHT_PATH}"

node -e '
const { chromium } = require(process.env.PLAYWRIGHT_PATH);
(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage();
  const errors = [];
  
  page.on("pageerror", err => errors.push(err.message));
  page.on("console", msg => {
    if (msg.type() === "error") errors.push(msg.text());
  });
  
  const route = process.env.TARGET_ROUTE || "/";
  const selector = process.env.TARGET_SELECTOR || "body";
  const action = process.env.TARGET_ACTION || "click";
  const value = process.env.TARGET_VALUE || "";
  
  try {
    await page.goto("http://127.0.0.1:8000" + route, { 
      waitUntil: "networkidle",
      timeout: 10000 
    });
    
    console.log("📄 Página cargada:", await page.title());
    
    switch (action) {
      case "click":
        await page.click(selector);
        console.log("🖱️  Click ejecutado en", selector);
        break;
      case "fill":
        await page.fill(selector, value);
        console.log("✏️  Fill ejecutado:", selector, "=", value);
        break;
      case "type":
        await page.type(selector, value);
        console.log("⌨️  Type ejecutado:", selector, "=", value);
        break;
      case "select":
        await page.selectOption(selector, value);
        console.log("📋 Select ejecutado:", selector, "=", value);
        break;
      default:
        console.error("❌ Acción desconocida:", action);
        process.exit(1);
    }
    
    await page.waitForTimeout(1000);
    
    console.log("🔗 URL Final:", page.url());
    
    if (errors.length) {
      console.error("⚠️  ERRORES JS detectados:");
      errors.forEach(e => console.error("  -", e));
    } else {
      console.log("✅ Acción completada sin errores");
    }
  } catch (err) {
    console.error("❌ ERROR:", err.message);
    process.exit(1);
  } finally {
    await browser.close();
  }
})();
'
