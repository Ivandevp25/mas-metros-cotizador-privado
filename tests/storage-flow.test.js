const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const wizard = fs.readFileSync(path.join(__dirname, '..', 'assets', 'wizard.js'), 'utf8');
const chrome = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';

function markup() {
  const location = side => `
    <select data-ref="mmcCiudad${side}"><option value="">Selecciona</option><option value="Bogotá" data-storage="1">Bogotá</option><option value="Cali" data-storage="1">Cali</option></select>
    <input data-ref="mmcDir${side}" type="text"><input data-ref="mmcBarrio${side}" type="text">
    <select data-ref="mmcTipo${side}"><option value="house">No</option><option value="apartment">Sí</option></select>
    <div data-ref="mmcApartamento${side}" hidden><input data-ref="mmcApto${side}"><input data-ref="mmcPiso${side}" type="number"><select data-ref="mmcAsc${side}"><option value="si">Sí</option><option value="no">No</option></select></div>`;
  return `<!doctype html><html><body>
    <div data-mmc-root>
      <div class="mmc__screen" data-screen="nombre"><input data-ref="mmcNombre"><input data-ref="mmcApellido"></div>
      <div class="mmc__screen" data-screen="fecha"><input data-ref="mmcFecha" type="date"><button type="button" data-ref="mmcFechaFlex">Flexible</button></div>
      <div class="mmc__screen" data-screen="servicio"><div data-ref="mmcServicios"><button type="button" class="mmc__opt" data-value="local">Local</button><button type="button" class="mmc__opt" data-value="bodega">Bodega</button></div><div data-ref="mmcServicioNota"><span data-ref="mmcServicioTxt"></span></div></div>
      <div class="mmc__screen" data-screen="contacto"><input data-ref="mmcEmail" type="email"><input data-ref="mmcTel" type="tel"><input data-ref="mmcPrivacy" type="checkbox"><span data-ref="mmcHola"></span></div>
      <div class="mmc__screen" data-screen="origen">${location('Origen')}</div>
      <div class="mmc__screen" data-screen="destino">${location('Destino')}</div>
      <div class="mmc__screen" data-screen="delicado"><div data-ref="mmcDelicado"><button type="button" class="mmc__choice" data-value="si">Sí</button><button type="button" class="mmc__choice" data-value="no">No</button></div><div data-ref="mmcDelicadoNota"><span data-ref="mmcDelicadoTxt"></span></div></div>
      <div class="mmc__screen" data-screen="inventario"><div data-ref="mmcModos"><button type="button" class="mmc__mode" data-value="manual">Manual</button><button type="button" class="mmc__mode" data-value="categoria">Categoría</button></div><div data-ref="mmcPanelManual"><span data-ref="mmcItemsManual"></span><span data-ref="mmcM3Manual"></span><div data-ref="mmcListaItems"></div><textarea data-ref="mmcNotas"></textarea></div><div data-ref="mmcPanelCategoria"><div data-ref="mmcListaCats"></div></div></div>
      <div class="mmc__screen" data-screen="revision"><div data-ref="mmcReview"></div><div data-ref="mmcStorageOptions"><fieldset data-ref="mmcStorageType"><input type="radio" value="private" checked></fieldset></div><fieldset data-ref="mmcTier"><input type="radio" value="standard" checked></fieldset><input data-ref="mmcVolume" type="number" min="0.1"><input data-ref="mmcPorter" type="number" min="0" value="0"><input data-ref="mmcInsured" type="number" min="0" value="0"><div data-ref="mmcExtras"></div></div>
      <div class="mmc__screen" data-screen="bodega"><div data-ref="mmcBodega"><button type="button" class="mmc__choice" data-value="interesado">Interesado</button></div></div>
      <div class="mmc__screen" data-screen="cotizacion"><button type="button" data-ref="mmcPagar"></button><button type="button" data-ref="mmcGuardar"></button><button type="button" data-ref="mmcAsesor"></button><button type="button" data-ref="mmcEditar"></button></div>
      <div data-ref="mmcFooter"><button type="button" data-ref="mmcPrev"></button><button type="button" data-ref="mmcNext" disabled></button></div>
    </div>
  </body></html>`;
}

async function setup(browser) {
  const page = await browser.newPage();
  await page.setContent(markup());
  await page.evaluate(() => {
    window.MMCBridge = (root, state, totals, config, validate) => {
      root.querySelector('[data-ref="mmcPrivacy"]').addEventListener('change', validate);
      return {
      validPhone: () => true,
      refreshCities: () => {},
      refreshExtras: () => {},
      preview: () => { window.__mmcPreviewCount = (window.__mmcPreviewCount || 0) + 1; },
      submit: () => {}, pay: () => {}, whatsapp: () => {}
      };
    };
  });
  await page.addScriptTag({ content: wizard });
  return page;
}

async function active(page) {
  return page.locator('.mmc__screen.is-active').getAttribute('data-screen');
}

async function advanceToOrigin(page, service) {
  await page.locator('[data-ref="mmcNombre"]').fill('Ana');
  await page.locator('[data-ref="mmcApellido"]').fill('Prueba');
  await page.locator('[data-ref="mmcNext"]').click();
  await page.locator('[data-ref="mmcFechaFlex"]').click();
  await page.locator('[data-ref="mmcNext"]').click();
  await page.locator('[data-ref="mmcServicios"] [data-value="' + service + '"]').click();
  await page.locator('[data-ref="mmcNext"]').click();
  await page.locator('[data-ref="mmcEmail"]').fill('ana@example.com');
  await page.locator('[data-ref="mmcTel"]').fill('3001234567');
  await page.locator('[data-ref="mmcPrivacy"]').check();
  await page.locator('[data-ref="mmcTel"]').press('End');
  await page.locator('[data-ref="mmcNext"]').click();
  if (await active(page) !== 'origen') throw new Error('No se llegó a origen para ' + service);
}

(async () => {
  const browser = await chromium.launch({ headless: true, executablePath: chrome });
  try {
    const storage = await setup(browser);
    await advanceToOrigin(storage, 'bodega');
    await storage.locator('[data-ref="mmcCiudadOrigen"]').selectOption('Bogotá');
    await storage.locator('[data-ref="mmcDirOrigen"]').fill('Calle 100 #15-20');
    await storage.locator('[data-ref="mmcBarrioOrigen"]').fill('Chicó');
    await storage.locator('[data-ref="mmcNext"]').click();
    if (await active(storage) !== 'inventario') throw new Error('Bodega no omitió la pantalla de destino.');
    await storage.locator('[data-ref="mmcModos"] [data-value="manual"]').click();
    await storage.locator('[data-ref="mmcListaItems"] [data-d="1"]').first().click();
    await storage.locator('[data-ref="mmcNext"]').click();
    if (await active(storage) !== 'revision') throw new Error('Bodega no llegó a revisión después de inventario.');
    await storage.locator('[data-ref="mmcNext"]').click();
    if (await active(storage) !== 'cotizacion') throw new Error('Bodega no omitió cuidado especial y la pregunta redundante de bodega.');
    if (await storage.evaluate(() => window.__mmcPreviewCount) !== 1) throw new Error('La cotización de bodega no se calculó exactamente una vez.');
    await storage.locator('[data-ref="mmcEditar"]').click();
    if (await active(storage) !== 'revision') throw new Error('Editar cotización de bodega no regresó a revisión.');
    await storage.close();

    const local = await setup(browser);
    await advanceToOrigin(local, 'local');
    await local.locator('[data-ref="mmcCiudadOrigen"]').selectOption('Bogotá');
    await local.locator('[data-ref="mmcDirOrigen"]').fill('Calle 100 #15-20');
    await local.locator('[data-ref="mmcBarrioOrigen"]').fill('Chicó');
    await local.locator('[data-ref="mmcNext"]').click();
    if (await active(local) !== 'destino') throw new Error('La ruta de mudanza local dejó de mostrar destino.');
    await local.close();
    console.log('PASS storage-flow: bodega omite pasos de mudanza y local conserva su ruta.');
  } finally {
    await browser.close();
  }
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
