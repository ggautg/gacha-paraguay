import { chromium } from 'playwright';
import fs from 'node:fs';

const base = 'http://127.0.0.1:8099';
const outDir = 'qa/screenshots';
fs.mkdirSync(outDir, { recursive: true });

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({ viewport: { width: 1366, height: 768 } });
const page = await context.newPage();

const consoleErrors = [];
page.on('pageerror', e => consoleErrors.push(`pageerror:${e.message}`));
page.on('console', msg => { if (['error'].includes(msg.type())) consoleErrors.push(`console:${msg.text()}`); });

await page.goto(base, { waitUntil: 'networkidle', timeout: 30000 });
await page.screenshot({ path: `${outDir}/home-1366.png`, fullPage: true });
await page.setViewportSize({ width: 375, height: 812 });
await page.screenshot({ path: `${outDir}/home-375.png`, fullPage: true });
await page.setViewportSize({ width: 768, height: 1024 });
await page.screenshot({ path: `${outDir}/home-768.png`, fullPage: true });
await page.setViewportSize({ width: 1920, height: 1080 });
await page.screenshot({ path: `${outDir}/home-1920.png`, fullPage: true });

await page.setViewportSize({ width: 1366, height: 768 });
await page.goto(`${base}/coleccion`, { waitUntil: 'networkidle', timeout: 30000 });
await page.screenshot({ path: `${outDir}/album-1366.png`, fullPage: true });
await page.setViewportSize({ width: 375, height: 812 });
await page.screenshot({ path: `${outDir}/album-375.png`, fullPage: true });

console.log(JSON.stringify({ consoleErrors, ok: true }));
await browser.close();
