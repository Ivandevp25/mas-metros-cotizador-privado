(function () {
  'use strict';
  // Only non-personal identifiers and payment totals are sent to GTM.
  // Storage limits repeated emissions on return/reload in the same browser.
  const mmcTrackedInMemory = new Set();
  function mmcTrackOnce(eventName, id, fields) {
    if (!id) return;
    const key = 'mmc_tracking_v1:' + eventName + ':' + String(id);
    try {
      if (mmcTrackedInMemory.has(key)) return;
      try { if (window.localStorage.getItem(key)) return; } catch (_) {}
      if (!window.dataLayer) window.dataLayer = [];
      if (typeof window.dataLayer.push !== 'function') return;
      window.dataLayer.push(Object.assign({ event: eventName }, fields));
      mmcTrackedInMemory.add(key);
      try { window.localStorage.setItem(key, '1'); } catch (_) {}
    } catch (_) {
      // Analytics must never interrupt the calculator or the payment flow.
    }
  }
  window.MMCBridge = function (root, state, totals, config, validate) {
    let paymentModalPortal = null;
    const get = ref => {
      const selector = '[data-ref="' + ref + '"]';
      return root.querySelector(selector) || (paymentModalPortal && (
        paymentModalPortal.matches(selector) ? paymentModalPortal : paymentModalPortal.querySelector(selector)
      ));
    };
    const options = window.MMCData.options;
    const money = value => '$' + Math.round(value).toLocaleString('es-CO');
    let ticket = '';
    let saved = null;
    let saving = null;
    let updating = false;
    let paymentEligible = false;
    let returnedPayment = null;
    let paymentPollTimer = null;
    let modalPreviousFocus = null;
    const paymentConfig = window.MMCData.payment || { enabled: false, mode: 'reserve', minimum: 1500 };
    // 0.5.27 · Modo solo captura: sin cálculos, precios, recomendaciones ni pagos en pantalla.
    const capture = !!window.MMCData.captureMode;
    let captureSentSignature = null;
    paymentModalPortal = get('mmcPaymentModal');
    if (paymentModalPortal && paymentModalPortal.parentElement !== document.body) document.body.appendChild(paymentModalPortal);
    function notice(message) {
      get('mmcError').hidden = !message;
      get('mmcError').textContent = message;
    }
    function showPaymentModal(type, title, message, detail, canRefresh, canRetry) {
      const modal = get('mmcPaymentModal');
      const dialog = get('mmcPaymentDialog');
      modal.classList.remove('is-processing','is-pending','is-success','is-error');
      modal.classList.add('is-' + type);
      get('mmcPaymentIcon').querySelector('span').textContent = type === 'success' ? '✓' : (type === 'error' ? '!' : '');
      get('mmcPaymentEyebrow').textContent = type === 'success' ? 'Pago confirmado' : (type === 'error' ? 'Pago no confirmado' : 'Pago seguro');
      get('mmcPaymentTitle').textContent = title;
      get('mmcPaymentMessage').textContent = message;
      get('mmcPaymentDetail').textContent = detail || '';
      get('mmcPaymentDetail').hidden = !detail;
      get('mmcPaymentRefresh').hidden = !canRefresh;
      get('mmcPaymentRetry').hidden = !canRetry;
      get('mmcPaymentClose').hidden = type === 'processing';
      modalPreviousFocus = document.activeElement;
      modal.hidden = false;
      document.body.classList.add('mmc-payment-modal-open');
      requestAnimationFrame(() => dialog.focus());
    }
    function closePaymentModal() {
      const modal = get('mmcPaymentModal');
      if (modal.classList.contains('is-processing')) return;
      modal.hidden = true;
      document.body.classList.remove('mmc-payment-modal-open');
      if (paymentPollTimer) clearTimeout(paymentPollTimer);
      paymentPollTimer = null;
      if (modalPreviousFocus && typeof modalPreviousFocus.focus === 'function') modalPreviousFocus.focus();
    }
    get('mmcPaymentClose').addEventListener('click', closePaymentModal);
    get('mmcPaymentBackdrop').addEventListener('click', closePaymentModal);
    get('mmcPaymentRefresh').addEventListener('click', () => {
      if (returnedPayment) checkPaymentStatus(returnedPayment.orderId, returnedPayment.token, 0);
    });
    get('mmcPaymentRetry').addEventListener('click', retryPayment);
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && !get('mmcPaymentModal').hidden) closePaymentModal();
    });
    root.querySelectorAll('input[placeholder],textarea[placeholder]').forEach(el => {
      if (!el.hasAttribute('aria-label')) el.setAttribute('aria-label', el.getAttribute('placeholder'));
    });
    const date = new Date();
    get('mmcFecha').min = [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
    const telephone = get('mmcTel');
    const phone = window.intlTelInput ? window.intlTelInput(telephone, {
      initialCountry: 'co', separateDialCode: true, strictMode: true,
      useFullscreenPopup: false, countrySearch: true,
      i18n: { searchPlaceholder: 'Buscar país', noCountrySelected: 'Seleccionar país', noResults: 'No se encontraron países' }
    }) : null;
    if (!phone) {
      telephone.placeholder = 'Celular con indicativo · +57';
      notice('El selector de país no pudo cargar. Escribe tu celular con + y el indicativo.');
    }
    function phonePadding() {
      const country = root.querySelector('.iti__selected-country');
      if (country) telephone.style.setProperty('--mmc-phone-padding', Math.ceil(country.getBoundingClientRect().width + 14) + 'px');
    }
    if (phone) {
      phone.promise.then(() => { validate(); phonePadding(); }).catch(() => notice('No fue posible cargar la validación de teléfonos. Intenta recargar la página.'));
      telephone.addEventListener('countrychange', () => { validate(); phonePadding(); });
      new ResizeObserver(phonePadding).observe(telephone);
    }
    get('mmcPrivacy').addEventListener('change', validate);
    for (const side of ['Origen', 'Destino']) {
      get('mmcCiudad' + side).addEventListener('change', validate);
      get('mmcPiso' + side).addEventListener('input', validate);
    }
    function validPhone() {
      return phone ? phone.isValidNumber() : /^\+[1-9]\d{6,14}$/.test(telephone.value.replace(/[\s()-]/g, ''));
    }
    function refreshCities() {
      const origin = get('mmcCiudadOrigen');
      const destination = get('mmcCiudadDestino');
      origin.querySelectorAll('option[value]').forEach(option => {
        if (!option.value) return;
        option.disabled = state.servicio === 'bodega' && option.dataset.storage !== '1';
        option.hidden = option.disabled;
      });
      const international = destination.querySelector('option[data-international]');
      international.disabled = state.servicio !== 'internacional';
      international.hidden = international.disabled;
      if (origin.selectedOptions[0] && origin.selectedOptions[0].disabled) origin.value = '';
      if (destination.selectedOptions[0] && destination.selectedOptions[0].disabled) destination.value = '';
      validate();
    }
    const extras = get('mmcExtras');
    for (const extra of MMCData.tariffs.extras || []) {
      const row = document.createElement('label');
      row.className = 'mmc__row';
      const text = document.createElement('span');
      text.className = 'mmc__row-info';
      text.textContent = capture ? extra.name : extra.name + ' · ' + money(extra.unit) + ' c/u';
      const input = document.createElement('input');
      Object.assign(input, { type: 'number', min: '0', max: '1000', step: '1', value: '0', className: 'mmc__input mmc__extra-qty' });
      input.dataset.extra = extra.id;
      input.setAttribute('aria-label', 'Cantidad de ' + extra.name);
      row.append(text, input); extras.append(row);
    }
    function refreshExtras() {
      get('mmcStorageOptions').hidden = state.servicio !== 'bodega';
      const city = get('mmcCiudadOrigen').value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
      const cityKey = ['bogota', 'medellin', 'cali', 'barranquilla'].find(name => city.includes(name)) || 'other';
      extras.querySelectorAll('[data-extra]').forEach(input => {
        const rate = MMCData.tariffs.extras.find(item => item.id === input.dataset.extra);
        const available = rate.city === 'all' || rate.city === cityKey || (state.servicio === 'nacional' && ['other','national'].includes(rate.city));
        input.closest('label').hidden = !available;
        if (!available) input.value = '0';
      });
    }
    function payload() {
      const count = totals();
      const q = {
        firstName: state.nombre, lastName: state.apellido, email: state.email,
        phone: phone ? phone.getNumber() : telephone.value, privacy: get('mmcPrivacy').checked ? '1' : '',
        date: state.fechaFlexible ? 'Por definir' : state.fecha,
        service: { local: 'local', nacional: 'national', internacional: 'international', bodega: 'storage' }[state.servicio],
        originAddress: state.origen.direccion, originCity: get('mmcCiudadOrigen').value,
        originPropertyType: state.origen.tipo,
        originUnit: state.origen.apto, originFloor: state.origen.piso, originLift: state.origen.ascensor === 'si' ? 'yes' : 'no',
        originNeighbourhood: state.origen.barrio,
        destinationAddress: state.destino.direccion, destinationCity: get('mmcCiudadDestino').value,
        destinationPropertyType: state.destino.tipo,
        destinationUnit: state.destino.apto, destinationFloor: state.destino.piso, destinationLift: state.destino.ascensor === 'si' ? 'yes' : 'no',
        destinationNeighbourhood: state.destino.barrio,
        latitude: '', longitude: '', destinationLatitude: '', destinationLongitude: '',
        volume: Number(get('mmcVolume').value || count.m3.toFixed(3)), tier: get('mmcTier').querySelector('input:checked').value,
        fragile: state.delicado ? 'yes' : 'no', notes: state.notas,
        inventoryMode: state.modo || '', storageInterest: state.bodega || '', storageType: get('mmcStorageType').querySelector('input:checked').value,
        insuredValue: get('mmcInsured').value, porterDistance: get('mmcPorter').value, extras: {},
        inventory: JSON.stringify({ mode: state.modo, items: state.items, categories: state.categorias }),
        returnUrl: window.location.origin + window.location.pathname
      };
      extras.querySelectorAll('[data-extra]').forEach(el => { q.extras[el.dataset.extra] = Math.max(0, Math.floor(Number(el.value) || 0)); });
      return q;
    }
    const status = text => { get('mmcQuoteStatus').textContent = text; };
    const reserveStatus = text => { const el = get('mmcReserveStatus'); el.textContent = text; el.hidden = false; };
    function setBusy(busy) {
      ['mmcPagar','mmcGuardar','mmcAsesor','mmcEditar','mmcEnviar'].forEach(ref => { const el = get(ref); if (el) el.disabled = busy; });
      if (capture && !busy && get('mmcEnviar') && captureSentSignature && captureSentSignature === signatureOf(payload())) get('mmcEnviar').disabled = true;
    }
    function signatureOf(q) {
      return JSON.stringify(q) + JSON.stringify(Object.entries(state.fotos).map(([id,f])=>[id,f.name,f.size,f.lastModified]));
    }
    /* Modo solo captura: resumen sin ningún valor calculado. */
    function renderCaptureSummary() {
      const q = payload(), count = totals();
      const sent = !!(captureSentSignature && captureSentSignature === signatureOf(q));
      get('mmcProposalTitle').textContent = sent ? '¡Recibimos tu información!' : 'Último paso: envía tu información';
      get('mmcFolio').textContent = sent && ticket ? ticket : 'Se asigna al enviar';
      get('mmcResServicio').textContent = {local:'Mudanza local',national:'Mudanza nacional',international:'Mudanza internacional',storage:'Solo bodega'}[q.service];
      get('mmcResOrigen').textContent = q.originCity || 'Por definir';
      get('mmcResDestino').textContent = q.service === 'storage' ? 'Bodega' : q.destinationCity || 'Por definir';
      get('mmcResFecha').textContent = state.fechaFlexible ? 'Por definir' : new Intl.DateTimeFormat('es-CO',{day:'numeric',month:'short',year:'numeric'}).format(new Date(state.fecha+'T12:00:00'));
      get('mmcResInv').textContent = count.items + ' ítems · ' + new Intl.NumberFormat('es-CO').format(q.volume) + ' m³';
      get('mmcQuoteEmail').value = q.email;
      get('mmcServiceDescription').textContent = q.service === 'storage'
        ? 'Solicitud de almacenamiento. Un asesor revisará el espacio que necesitas y te contactará.'
        : 'Solicitud de traslado de ' + q.originCity + ' a ' + q.destinationCity + '. Un asesor revisará tu información y te contactará.';
      get('mmcCaptureThanks').hidden = !sent;
      get('mmcCaptureIntro').hidden = sent;
      get('mmcCaptureTicket').textContent = ticket || '';
      get('mmcEnviarLabel').textContent = sent ? 'Información enviada ✓' : 'Enviar mi información';
      get('mmcEnviar').classList.toggle('is-sent', sent);
      get('mmcEnviar').disabled = sent || !!saving;
      // El asesor está disponible desde el inicio (en el modo con precios se habilitaba tras el guardado automático).
      get('mmcAsesor').disabled = !!saving || updating;
    }
    function render(result) {
      if (capture) { renderCaptureSummary(); return; }
      const q = payload(), count = totals();
      const pending = !!result.needsAdvisor;
      get('mmcProposalTitle').textContent = q.service === 'storage' ? '¡Listo! Esta es la propuesta para tu bodega' : '¡Listo! Esta es la propuesta para tu mudanza';
      get('mmcStorageTerms').hidden = !result.storage;
      if(result.storage){
        get('mmcStorageSize').textContent = result.storage.volume+' m³ / aproximadamente '+new Intl.NumberFormat('es-CO').format(result.storage.area)+' m²';
        get('mmcStorageFirst').textContent = money(result.storage.firstMonth);
        get('mmcStorageNormal').textContent = money(result.storage.monthly)+'/mes';
      }
      get('mmcFolio').textContent = ticket || 'Por generar';
      get('mmcResServicio').textContent = {local:'Mudanza local',national:'Mudanza nacional',international:'Mudanza internacional',storage:'Solo bodega'}[q.service];
      get('mmcResOrigen').textContent = q.originCity || 'Por definir';
      get('mmcResDestino').textContent = q.service === 'storage' ? 'Bodega' : q.destinationCity || 'Por definir';
      get('mmcResFecha').textContent = state.fechaFlexible ? 'Por definir' : new Intl.DateTimeFormat('es-CO',{day:'numeric',month:'short',year:'numeric'}).format(new Date(state.fecha+'T12:00:00'));
      get('mmcResInv').textContent = count.items + ' ítems · ' + new Intl.NumberFormat('es-CO').format(q.volume) + ' m³';
      get('mmcQuoteEmail').value = q.email;
      get('mmcServiceDescription').textContent = q.service === 'storage'
        ? 'Propuesta de almacenamiento según el espacio estimado para tus pertenencias. Un asesor confirmará disponibilidad y condiciones.'
        : 'Propuesta para trasladar tus pertenencias de ' + q.originCity + ' a ' + q.destinationCity + '. Calculada con tu inventario y los servicios seleccionados; sujeta a verificación por un asesor.';
      const breakdown = get('mmcBreakdown'); breakdown.replaceChildren();
      result.lines.forEach(item => {
        const row = document.createElement('div'); row.className = 'mmc-proposal__row';
        const label = document.createElement('span'); label.textContent = item.name;
        const value = document.createElement('strong'); value.textContent = item.amount === null ? 'Por confirmar' : money(item.amount);
        row.append(label,value); breakdown.append(row);
      });
      get('mmcSubtotalLabel').textContent = pending ? 'Subtotal de conceptos conocidos' : 'Subtotal';
      get('mmcSubtotal').textContent = pending && !result.subtotal ? 'Sin tarifa disponible' : money(result.subtotal);
      get('mmcDiscountLabel').textContent = 'Descuento web (' + new Intl.NumberFormat('es-CO',{style:'percent',maximumFractionDigits:1}).format(options.webDiscount) + ')';
      get('mmcDiscount').textContent = pending ? 'Por confirmar' : '−' + money(result.discount);
      if(q.service === 'storage') get('mmcDiscountLabel').textContent = 'Descuento web · bodega 10 % solo primer mes + adicionales según condiciones';
      get('mmcTotalLabel').textContent = pending ? 'Total pendiente de tarifa' : (q.service === 'storage' ? 'Primer mes + adicionales' : 'Total estimado');
      get('mmcPrecio').textContent = pending ? (result.subtotal ? money(result.subtotal)+' parcial' : 'Por confirmar') : money(result.total);
      const vehicleInfo = get('mmcVehicleInfo');
      if (result.vehicles && result.vehicles.count) {
        const loads = (result.vehicles.loads || []).map(load => new Intl.NumberFormat('es-CO',{maximumFractionDigits:1}).format(load) + ' m³').join(' + ');
        const singular = Number(result.vehicles.count) === 1;
        vehicleInfo.textContent = (singular ? 'Vehículo requerido' : 'Vehículos requeridos') + ': ' + result.vehicles.count + ' · distribución ' + loads + ' · máximo 38 m³ por vehículo.';
        vehicleInfo.hidden = false;
      } else {
        vehicleInfo.textContent = '';
        vehicleInfo.hidden = true;
      }
      const payableAmount = paymentConfig.mode === 'full' ? Number(result.total || 0) : Number(result.reserve || 0);
      paymentEligible = !!paymentConfig.enabled && !pending && payableAmount >= Number(paymentConfig.minimum || 1500);
      get('mmcPriceNote').textContent = pending
        ? 'Falta valorar: ' + result.lines.filter(line=>line.amount===null).map(line=>line.name).join(', ') + '. El subtotal conocido no es el precio completo. No se ha inventado una tarifa.'
        : (paymentEligible ? 'Valores en COP. El importe se validará nuevamente en el servidor antes de crear el pedido y se pagará de forma segura con Wompi.' : 'Valores en COP. Estimación sujeta a confirmación de inventario, acceso y disponibilidad.');
      get('mmcReserveBadge').textContent = new Intl.NumberFormat('es-CO',{style:'percent',maximumFractionDigits:1}).format(options.reserveRate)+' para reservar';
      get('mmcReserve').textContent = pending ? 'Por confirmar' : money(result.reserve);
      get('mmcBalance').textContent = pending ? 'Por confirmar' : money(result.balance);
      if (pending) {
        get('mmcReserveButtonLabel').textContent = 'Solicitar reserva con asesor';
        get('mmcReserveDescription').textContent = 'Un asesor debe completar la tarifa antes de habilitar un pago.';
        get('mmcPaymentNote').textContent = 'Esta cotización todavía no permite pagos porque contiene valores por confirmar.';
      } else if (paymentEligible) {
        const concept = paymentConfig.mode === 'full' ? 'el total' : 'la reserva';
        get('mmcReserveButtonLabel').textContent = 'Pagar ' + concept + ' de forma segura · ' + money(payableAmount);
        get('mmcReserveDescription').textContent = 'El importe se recalculará en el servidor y se registrará como pedido en WooCommerce antes de abrir Wompi.';
        get('mmcPaymentNote').textContent = 'El formulario de pago es protegido por Wompi. Más Metros no recibe ni almacena los datos de tu tarjeta.';
      } else if (paymentConfig.enabled && payableAmount < Number(paymentConfig.minimum || 1500)) {
        get('mmcReserveButtonLabel').textContent = 'Solicitar ayuda para reservar';
        get('mmcReserveDescription').textContent = 'El importe de la reserva es inferior al mínimo admitido por la pasarela.';
        get('mmcPaymentNote').textContent = 'Un asesor te ayudará a coordinar esta reserva.';
      } else {
        get('mmcReserveButtonLabel').textContent = 'Reservar tarifa por ' + money(result.reserve);
        get('mmcReserveDescription').textContent = 'Solicita tu reserva. Un asesor confirmará la tarifa y te indicará cómo pagar.';
        get('mmcPaymentNote').textContent = 'Solicitar la reserva no realiza un cobro ni confirma disponibilidad.';
      }
      if(saved && saved.intent==='reserve' && !paymentEligible) get('mmcReserveButtonLabel').textContent='Reserva solicitada · sin pago ✓';
      const includes = q.service === 'storage'
        ? ['Espacio según el volumen seleccionado','Tarifa mensual de almacenamiento','Confirmación de disponibilidad con asesor','Condiciones finales por confirmar']
        : ['Vehículo según el volumen estimado','Carga, transporte y descargue','Servicios adicionales seleccionados','Alcance y disponibilidad sujetos a confirmación'];
      if (result.lines.some(line=>line.name.startsWith('Póliza') && line.amount>0)) includes[3] = 'Póliza cotizada sobre el valor declarado';
      get('mmcIncludes').replaceChildren(...includes.map(text=>{const li=document.createElement('li');li.textContent=text;return li;}));
    }
    async function request(data) {
      const controller = new AbortController(), timer = setTimeout(()=>controller.abort(),30000);
      try {
        const response = await fetch(MMCData.ajaxUrl,{method:'POST',credentials:'same-origin',body:data,signal:controller.signal});
        const body = await response.json();
        if (!body.success) throw new Error(body.data && body.data.message || 'No fue posible guardar tu solicitud.');
        return body.data;
      } finally { clearTimeout(timer); }
    }
    function ensureSaved() {
      if (saving) return saving;
      const q = payload();
      const signature = signatureOf(q);
      if (saved && saved.signature === signature) return Promise.resolve(saved);
      setBusy(true); status(capture ? 'Enviando tu información…' : 'Guardando tu cotización y calculando la propuesta…');
      saving = (async()=>{
        const data = new FormData();
        data.append('action','mmc_submit_quote');data.append('nonce',MMCData.nonce);
        for (const [key,value] of Object.entries(q)) {
          if (key==='extras') for (const [id,qty] of Object.entries(value)) data.append('quote[extras]['+id+']',qty);
          else data.append('quote['+key+']',value);
        }
        if(state.modo==='categoria') for(const [id,file] of Object.entries(state.fotos)) data.append('mmc_photos['+id+']',file);
        const response = await request(data);
        saved = {...response,signature}; ticket=response.ticket;
        mmcTrackOnce('cotizacion_enviada', response.id, { quote_id: String(response.id) });
        if (capture) {
          captureSentSignature = signature;
          status('');
          renderCaptureSummary();
        } else {
          render(response.calculation);
          status('Tu cotización '+ticket+' quedó guardada. Puedes solicitar tu reserva o pedir asesoría.');
        }
        get('mmcGuardar').textContent='Cotización guardada ✓';
        return saved;
      })().finally(()=>{saving=null;setBusy(false);});
      return saving;
    }
    function failed(error) {
      status(error.name==='AbortError' ? 'La respuesta está tardando. No podemos confirmar el guardado. Comprueba tu conexión antes de reintentar.' : error.message || 'No fue posible guardar. Inténtalo de nuevo.');
      get('mmcGuardar').textContent='Reintentar guardado';
      if (capture && get('mmcEnviarLabel')) get('mmcEnviarLabel').textContent = 'Reintentar envío';
    }
    function preview() {
      notice('');
      if (capture) {
        // No se guarda ni se calcula al llegar: el cliente envía con el botón.
        status('');
        renderCaptureSummary();
        return;
      }
      ensureSaved().then(record=>render(record.calculation)).catch(error=>{
        get('mmcFolio').textContent='Guardado pendiente';
        get('mmcPrecio').textContent='Cálculo pendiente';
        get('mmcReserveButtonLabel').textContent='Reintentar solicitud';
        failed(error);
      });
    }
    async function submit(intent='quote') {
      if(updating) return false;
      updating=true;
      try {
        const record=await ensureSaved(); setBusy(true);
        const data=new FormData();
        data.append('action','mmc_update_intent');data.append('nonce',MMCData.nonce);
        data.append('quote_id',record.id);data.append('token',record.token);data.append('intent',intent);
        const response=await request(data);
        if (intent === 'quote') status('Tu cotización '+ticket+' ya está guardada. El envío automático por correo no está activo.');
        else if (intent === 'reserve') reserveStatus(response.message);
        else status(response.message);
        saved.intent=response.intent;
        if(response.intent==='reserve') get('mmcReserveButtonLabel').textContent='Reserva solicitada · sin pago ✓';
        return true;
      } catch(error) {failed(error);return false;}
      finally {updating=false;setBusy(false);}
    }
    function paymentDetail(data) {
      const parts = [];
      if (data.ticket) parts.push('Cotización ' + data.ticket);
      if (data.orderNumber) parts.push('Pedido #' + data.orderNumber);
      if (Number(data.amount) > 0) parts.push(money(Number(data.amount)) + ' COP');
      return parts.join(' · ');
    }
    function cleanPaymentParams() {
      const url = new URL(window.location.href);
      ['mmc_payment','mmc_order','mmc_token'].forEach(key => url.searchParams.delete(key));
      window.history.replaceState({}, document.title, url.pathname + (url.search ? url.search : '') + url.hash);
    }
    function renderPaymentResult(data) {
      const detail = paymentDetail(data);
      if (data.state === 'paid') {
        if (data.orderId && Number.isFinite(Number(data.amount)) && data.currency) {
          mmcTrackOnce('reserva_pagada', data.orderId, {
            transaction_id: String(data.orderId), value: Number(data.amount), currency: String(data.currency)
          });
        }
        showPaymentModal('success', data.title || paymentConfig.successTitle || '¡Pago aprobado!', data.message || paymentConfig.successMessage || 'Tu pago fue confirmado.', detail, false, false);
        cleanPaymentParams();
      } else if (data.state === 'failed' || data.state === 'refunded') {
        showPaymentModal('error', data.title || 'El pago no fue aprobado', data.message || 'No se confirmó ningún pago.', detail, false, data.state === 'failed' && !!data.canRetry);
        if (data.state === 'refunded') cleanPaymentParams();
      } else {
        showPaymentModal('pending', data.title || 'Estamos confirmando tu pago', data.message || 'Wompi está verificando la transacción.', detail, true, !!data.canRetry);
      }
    }
    async function checkPaymentStatus(orderId, token, attempt) {
      returnedPayment = { orderId, token };
      showPaymentModal('pending', 'Estamos confirmando tu pago', 'Consultando el estado registrado por Wompi y WooCommerce…', 'Pedido #' + orderId, false, false);
      try {
        const data = new FormData();
        data.append('action','mmc_payment_status');data.append('nonce',MMCData.nonce);
        data.append('order_id',orderId);data.append('token',token);
        const response = await request(data);
        renderPaymentResult(response);
        if (response.state === 'pending' && attempt < 12) {
          paymentPollTimer = setTimeout(() => checkPaymentStatus(orderId, token, attempt + 1), 3000);
        } else if (response.state === 'pending') {
          get('mmcPaymentRefresh').hidden = false;
        }
      } catch(error) {
        showPaymentModal('error', 'No pudimos consultar el pago', error.message || 'Intenta consultar nuevamente en unos segundos.', 'Tu pedido permanece guardado en WooCommerce.', true, true);
      }
    }
    async function retryPayment() {
      if (!returnedPayment || updating) return;
      updating = true;
      const retryButton = get('mmcPaymentRetry');
      retryButton.disabled = true;
      try {
        showPaymentModal('processing', 'Preparando un nuevo intento', 'Primero comprobaremos que el pedido no esté pagado y luego volveremos a abrir Wompi.', 'No se creará un segundo pedido.', false, false);
        const data = new FormData();
        data.append('action','mmc_retry_payment');data.append('nonce',MMCData.nonce);
        data.append('order_id',returnedPayment.orderId);data.append('token',returnedPayment.token);
        const response = await request(data);
        if (response.state === 'paid' || !response.paymentUrl) {
          renderPaymentResult(response);
          return;
        }
        const paymentUrl = new URL(response.paymentUrl, window.location.origin);
        if (paymentUrl.origin !== window.location.origin) throw new Error('WooCommerce devolvió una dirección de pago no válida.');
        window.location.assign(paymentUrl.href);
      } catch(error) {
        showPaymentModal('error', 'No pudimos reabrir el pago', error.message || 'Consulta nuevamente el estado antes de intentarlo.', 'El pedido original permanece guardado.', true, true);
      } finally {
        updating = false;
        retryButton.disabled = false;
      }
    }
    function handlePaymentReturn() {
      const params = new URLSearchParams(window.location.search);
      if (params.get('mmc_payment') !== 'return' || window.MMC_PAYMENT_RETURN_HANDLED) return;
      const orderId = Number(params.get('mmc_order') || 0);
      const token = params.get('mmc_token') || '';
      if (!orderId || !token) return;
      window.MMC_PAYMENT_RETURN_HANDLED = true;
      checkPaymentStatus(orderId, token, 0);
    }
    async function pay() {
      if (!paymentConfig.enabled || !paymentEligible) return submit('reserve');
      if (updating) return false;
      updating = true;
      try {
        const record = await ensureSaved();
        setBusy(true);
        showPaymentModal('processing', 'Preparando tu pago seguro', 'Estamos validando nuevamente la tarifa y creando un único pedido en WooCommerce.', 'No cierres esta ventana.', false, false);
        const data = new FormData();
        data.append('action','mmc_create_payment');data.append('nonce',MMCData.nonce);
        data.append('quote_id',record.id);data.append('token',record.token);
        const response = await request(data);
        if (response.state === 'paid') {
          renderPaymentResult(response);
          return true;
        }
        if (!response.paymentUrl) {
          renderPaymentResult(response);
          return response.state === 'pending';
        }
        const paymentUrl = new URL(response.paymentUrl, window.location.origin);
        if (paymentUrl.origin !== window.location.origin) throw new Error('WooCommerce devolvió una dirección de pago no válida.');
        get('mmcPaymentMessage').textContent = 'Tu pedido está listo. Abriendo la ventana protegida de Wompi…';
        window.location.assign(paymentUrl.href);
        return true;
      } catch(error) {
        reserveStatus('Tu cotización sigue guardada. ' + (error.message || 'No fue posible preparar el pago.'));
        showPaymentModal('error', 'No pudimos preparar el pago', error.message || 'Tu cotización permanece guardada. Inténtalo nuevamente o solicita ayuda de un asesor.', '', false, false);
        return false;
      } finally {
        updating = false;
        setBusy(false);
      }
    }
    function whatsapp() {
      // Register the request even when the user prefers to coordinate outside WhatsApp.
      const number=options.whatsapp.replace(/\D/g,'');
      if(number) window.open('https://wa.me/'+number+'?text='+encodeURIComponent('Hola, soy '+state.nombre+'. Necesito asesoría para mi cotización '+ticket+' de Más Metros.'),'_blank','noopener,noreferrer');
      return submit('advisor').then(ok => { if (capture && ok) renderCaptureSummary(); return ok; });
    }
    /* 0.5.27 · Botón «Enviar mi información» (id enviar-cotizacion). */
    async function sendCapture() {
      if (!capture || updating) return false;
      try {
        await ensureSaved();
        renderCaptureSummary();
        return true;
      } catch (error) {
        failed(error);
        return false;
      }
    }
    handlePaymentReturn();
    return { validPhone, refreshCities, refreshExtras, preview, submit, pay, whatsapp, sendCapture };
  };
})();
