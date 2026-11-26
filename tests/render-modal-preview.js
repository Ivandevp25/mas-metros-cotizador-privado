const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

(async () => {
  const output = path.resolve(__dirname, '..', '..', 'outputs', 'visual-check-0.4.0');
  const root = path.resolve(__dirname, '..');
  let html = fs.readFileSync(path.join(__dirname, 'modal-preview-0.4.0.html'), 'utf8');
  const styles = ['fonts.css', 'reference.css', 'quotation.css', 'integration.css']
    .map((file) => fs.readFileSync(path.join(root, 'assets', file), 'utf8'))
    .join('\n');
  html = html.replace(/\s*<link rel="stylesheet" href="\.\.\/assets\/[^\"]+">/g, '');
  html = html.replace('</head>', `<style>${styles}</style></head>`);
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  });

  for (const view of [
    { name: 'modal-desktop.png', width: 1440, height: 900 },
    { name: 'modal-mobile.png', width: 390, height: 844 },
  ]) {
    const page = await browser.newPage({ viewport: { width: view.width, height: view.height } });
    await page.setContent(html, { waitUntil: 'load' });
    await page.screenshot({ path: path.join(output, view.name), fullPage: false });
    await page.close();
  }

  await browser.close();
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
