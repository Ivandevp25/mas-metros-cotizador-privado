const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');
const { pathToFileURL } = require('url');

(async () => {
  const root = path.resolve(__dirname, '..');
  const bridge = fs.readFileSync(path.join(root, 'assets', 'bridge.js'), 'utf8');
  const browser = await chromium.launch({
    headless: true,
    executablePath: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
  });
  const page = await browser.newPage();
  const hostUrl = pathToFileURL(path.join(__dirname, 'modal-preview-0.4.2.html')).href;
  await page.goto(`${hostUrl}?mmc_payment=return&mmc_order=123&mmc_token=token-prueba`);
  await page.setContent(`
    <main data-root>
      <p data-ref="mmcError" hidden></p>
      <input data-ref="mmcFecha" type="date">
      <input data-ref="mmcTel" type="tel">
      <input data-ref="mmcPrivacy" type="checkbox">
      <select data-ref="mmcCiudadOrigen"><option value="Bogotá">Bogotá</option></select>
      <select data-ref="mmcCiudadDestino"><option value="Medellín">Medellín</option></select>
      <input data-ref="mmcPisoOrigen">
      <input data-ref="mmcPisoDestino">
      <div data-ref="mmcExtras"></div>
      <div data-ref="mmcPaymentModal" hidden>
        <div data-ref="mmcPaymentBackdrop"></div>
        <section data-ref="mmcPaymentDialog" tabindex="-1">
          <div data-ref="mmcPaymentIcon"><span></span></div>
          <p data-ref="mmcPaymentEyebrow"></p>
          <h2 data-ref="mmcPaymentTitle"></h2>
          <p data-ref="mmcPaymentMessage"></p>
          <p data-ref="mmcPaymentDetail"></p>
          <button data-ref="mmcPaymentRefresh"></button>
          <button data-ref="mmcPaymentRetry"></button>
          <button data-ref="mmcPaymentClose"></button>
        </section>
      </div>
    </main>
  `);
  await page.evaluate(() => {
    window.fetch = async () => ({
      json: async () => ({
        success: true,
        data: { state: 'pending', title: 'Pago pendiente', message: 'Prueba', orderNumber: '123' },
      }),
    });
    window.MMCData = {
      ajaxUrl: '/admin-ajax.php',
      nonce: 'nonce-prueba',
      options: { whatsapp: '', webDiscount: 0.1, reserveRate: 0.2 },
      tariffs: { extras: [] },
      payment: { enabled: true, mode: 'reserve', minimum: 1500 },
    };
  });
  await page.addScriptTag({ content: bridge });
  await page.evaluate(() => {
    window.MMCBridge(
      document.querySelector('[data-root]'),
      { fotos: {}, origen: {}, destino: {} },
      () => ({ items: 0, m3: 0 }),
      {},
      () => true
    );
  });
  await page.waitForFunction(() => {
    const modal = document.querySelector('[data-ref="mmcPaymentModal"]');
    return modal && modal.parentElement === document.body && !modal.hidden && modal.classList.contains('is-pending');
  });
  const result = await page.evaluate(() => {
    const modal = document.querySelector('[data-ref="mmcPaymentModal"]');
    return {
      parent: modal.parentElement.tagName,
      hidden: modal.hidden,
      className: modal.className,
      title: modal.querySelector('[data-ref="mmcPaymentTitle"]').textContent,
    };
  });
  if (result.parent !== 'BODY' || result.hidden || !result.className.includes('is-pending')) {
    throw new Error('El modal no sobrevivió al traslado al body: ' + JSON.stringify(result));
  }
  console.log('PASS payment-modal-portal', result);
  await browser.close();
})().catch((error) => {
  console.error(error);
  process.exitCode = 1;
});
