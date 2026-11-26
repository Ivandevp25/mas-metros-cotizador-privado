
(function(){
function initialise(root){
if(root.dataset.mmcReady) return;
root.dataset.mmcReady = "true";
  "use strict";

  /* =======================================================
     Catálogo visual del diseño original. Las tarifas se calculan por separado.
     ======================================================= */
  var CONFIG = {
    items: [
      { id:'sofa',     nombre:'Sofá / sala',          desc:'2 o 3 puestos',            m3:0.80 },
      { id:'cama',     nombre:'Cama',                 desc:'Sencilla, doble o king',   m3:0.60 },
      { id:'closet',   nombre:'Closet / armario',     desc:'De madera o modular',      m3:0.90 },
      { id:'nevera',   nombre:'Nevera',               desc:'Una o dos puertas',        m3:0.40 },
      { id:'lavadora', nombre:'Lavadora',             desc:'Carga frontal o superior', m3:0.35 },
      { id:'comedor',  nombre:'Comedor',              desc:'Mesa y sillas',            m3:1.00 },
      { id:'tv',       nombre:'TV / entretenimiento', desc:'Con base o mueble',        m3:0.30 },
      { id:'cajas',    nombre:'Cajas',                desc:'Tamaño estándar',          m3:0.12 }
    ],
    categorias: [
      { id:'sala',       nombre:'Sala y comedor',      m3:0.55 },
      { id:'habitacion', nombre:'Habitación',          m3:0.50 },
      { id:'cocina',     nombre:'Cocina',              m3:0.35 },
      { id:'electro',    nombre:'Electrodomésticos',   m3:0.45 },
      { id:'oficina',    nombre:'Oficina / estudio',   m3:0.40 },
      { id:'cajas',      nombre:'Cajas y misceláneos', m3:0.15 }
    ],
    notasServicio: {
      local:         '¡Ok! Cotizaremos tu mudanza local. Un asesor especializado en ese tipo de servicio revisará tu caso.',
      nacional:      '¡Ok! Cotizaremos tu mudanza nacional. Un asesor especializado en rutas entre ciudades revisará tu caso.',
      internacional: '¡Ok! Cotizaremos tu mudanza internacional. Un asesor de comercio exterior revisará tu caso y los documentos.',
      bodega:        '¡Ok! Cotizaremos el espacio de bodega. Un asesor te mostrará las opciones de minibodega por m³.'
    },
    notasDelicado: {
      si: '¡Perfecto! Lo anotamos para asignar embalaje reforzado. Seguimos con el inventario.',
      no: '¡Genial! Seguimos con el inventario, así calculamos el tamaño del camión correcto.'
    },
    whatsapp: '573102585050'
  };



  var state = {
    nombre:'', apellido:'', fecha:'', fechaFlexible:false,
    servicio:null, email:'', celular:'',
    origen:{ direccion:'', barrio:'', tipo:'house', apto:'', piso:'', ascensor:'si' },
    destino:{ direccion:'', barrio:'', tipo:'house', apto:'', piso:'', ascensor:'si' },
    delicado:null,
    modo:null, items:{}, categorias:{}, fotos:{}, notas:'',
    bodega:null
  };

  var ORDEN_MUDANZA = ['nombre','fecha','servicio','contacto','origen','destino','delicado','inventario','revision','bodega','cotizacion'];
  var ORDEN_BODEGA = ['nombre','fecha','servicio','contacto','origen','inventario','revision','cotizacion'];
  var PASO  = { nombre:1,fecha:1,servicio:1,contacto:1, origen:2,destino:2,delicado:2, inventario:3,revision:3,bodega:3, cotizacion:4 };
  var idx = 0;

  var $  = function(s){ return root.querySelector(s.replace(/#(mmc\w+)/g, '[data-ref="$1"]')); };
  var $$ = function(s){ return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var next = $('#mmcNext'), prev = $('#mmcPrev'), footer = $('#mmcFooter');

  function cop(n){ return '$' + Math.round(n).toLocaleString('es-CO'); }
  function m3txt(n){ return (Math.round(n*10)/10).toString(); }
  function emailOk(v){ return /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(v.trim()); }
  function fechaTxt(){
    if(state.fechaFlexible || !state.fecha) return 'Por definir';
    var p = state.fecha.split('-');
    return p[2] + '/' + p[1] + '/' + p[0];
  }
  function sumar(obj, catalogo){
    var items = 0, m3 = 0;
    catalogo.forEach(function(c){ var q = obj[c.id] || 0; items += q; m3 += q * c.m3; });
    return { items:items, m3:m3 };
  }
  function totales(){
    if(state.modo === 'manual')    return sumar(state.items, CONFIG.items);
    if(state.modo === 'categoria') return sumar(state.categorias, CONFIG.categorias);
    return { items:0, m3:0 };
  }

  function orden(){ return state.servicio === 'bodega' ? ORDEN_BODEGA : ORDEN_MUDANZA; }
  function pantalla(){ return orden()[idx]; }
  /* IDs públicos para medir el avance del cotizador con GTM/Analytics. */
  var NEXT_IDS = {
    nombre: 'next-empecemos',
    fecha: 'next-planeacion',
    servicio: 'next-servicio',
    contacto: 'next-contacto',
    origen: 'next-origen',
    destino: 'next-destino',
    delicado: 'next-cuidado',
    inventario: 'next-inventario',
    revision: 'next-revision',
    bodega: 'next-bodega'
  };
  var PREV_IDS = {
    fecha: 'anterior-planeacion',
    servicio: 'anterior-servicio',
    contacto: 'anterior-contacto',
    origen: 'anterior-origen',
    destino: 'anterior-destino',
    delicado: 'anterior-cuidado',
    inventario: 'anterior-inventario',
    revision: 'anterior-revision',
    bodega: 'anterior-bodega'
  };
  function ciudadValida(ref){
    var select = $(ref), option = select.selectedOptions[0];
    return !!(select.value && option && !option.disabled);
  }
  function direccionValida(value){
    var address = String(value || '').trim().replace(/\s+/g, ' ');
    if(address.length < 8 || address.length > 160 || !/[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/.test(address) || !/\d/.test(address)) return false;
    var compact = address.replace(/\s+/g, '');
    if(/^(.)\1{5,}$/i.test(compact)) return false;
    return /(?:^|\s)(calle|cll?|carrera|cra|kr|avenida|av|diagonal|diag|transversal|tv|autopista|kil[oó]metro|km|circular|vereda|manzana|mz|v[ií]a|ruta|street|st|road|rd|avenue|ave)(?:\.?\s|\s|$)/i.test(address) || /\d\s*[#-]\s*\d/.test(address);
  }
  function barrioValido(value){
    var barrio = String(value || '').trim().replace(/\s+/g, ' ');
    return barrio.length >= 2 && barrio.length <= 80 && /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/.test(barrio);
  }
  function ubicacionValida(location, cityRef){
    if(!ciudadValida(cityRef) || !direccionValida(location.direccion) || !barrioValido(location.barrio)) return false;
    if(location.tipo === 'apartment') return location.apto.trim().length > 0 && location.piso !== '' && Number(location.piso) >= 0 && Number(location.piso) <= 200;
    return location.tipo === 'house';
  }

  function pintarSteps(){
    var actual = PASO[pantalla()];
    $$('.mmc__step').forEach(function(el){
      var n = +el.getAttribute('data-step');
      el.classList.toggle('is-current', n === actual);
      el.classList.toggle('is-done', n < actual || pantalla() === 'cotizacion');
      el.querySelector('.mmc__dot').innerHTML = (n < actual || pantalla() === 'cotizacion') ? '&#10003;' : n;
    });
    $$('.mmc__line').forEach(function(el){
      el.classList.toggle('is-done', +el.getAttribute('data-line') < actual);
    });
  }

  function ir(n){
    idx = Math.max(0, Math.min(orden().length - 1, n));
    $$('.mmc__screen').forEach(function(s){
      s.classList.toggle('is-active', s.getAttribute('data-screen') === pantalla());
    });
    if(NEXT_IDS[pantalla()]) next.id = NEXT_IDS[pantalla()];
    else next.removeAttribute('id');
    if(PREV_IDS[pantalla()]) prev.id = PREV_IDS[pantalla()];
    else prev.removeAttribute('id');
    pintarSteps();
    prev.classList.toggle('is-hidden', idx === 0);
    footer.classList.toggle('is-hidden', pantalla() === 'cotizacion');
    if(pantalla() === 'contacto')   $('#mmcHola').textContent = state.nombre || 'Hola';
    if(pantalla() === 'revision') { pintarRevision(); bridge.refreshExtras(); }
    if(pantalla() === 'cotizacion') calcular();
    validar();
    if(root.getBoundingClientRect().top < 0) root.scrollIntoView({ behavior:'smooth', block:'start' });
  }

  function puedeSeguir(){
    var t;
    switch(pantalla()){
      case 'nombre':     return state.nombre.trim().length > 1 && state.apellido.trim().length > 1;
      case 'fecha':      return state.fechaFlexible || (!!state.fecha && $('#mmcFecha').checkValidity());
      case 'servicio':   return !!state.servicio;
      case 'contacto':   return emailOk(state.email) && bridge.validPhone() && $('#mmcPrivacy').checked;
      case 'origen':     return ubicacionValida(state.origen, '#mmcCiudadOrigen');
      case 'destino':    return state.servicio === 'bodega' ? true : ubicacionValida(state.destino, '#mmcCiudadDestino');
      case 'delicado':   return state.delicado !== null;
      case 'inventario': t = totales(); return t.items > 0 || state.notas.trim().length > 10;
      case 'revision': return Array.prototype.every.call(root.querySelectorAll('[data-screen="revision"] input[type="number"]'),function(input){return input.checkValidity();});
      case 'bodega':     return !!state.bodega;
      default:           return true;
    }
  }
  function validar(){ next.disabled = !puedeSeguir(); }
  root.querySelector('[data-screen="revision"]').addEventListener('input',validar);

  next.addEventListener('click', function(){ if(puedeSeguir()) ir(idx + 1); });
  prev.addEventListener('click', function(){ ir(idx - 1); });
  root.addEventListener('keydown', function(e){
    if(e.key === 'Enter' && e.target.tagName === 'INPUT' && !e.target.closest('.iti__dropdown-content')){ e.preventDefault(); if(puedeSeguir()) ir(idx + 1); }
  });

  function bind(sel, fn){
    var el = $(sel);
    el.addEventListener('input', function(){ fn(el.value); validar(); });
    return el;
  }
  bind('#mmcNombre',   function(v){ state.nombre = v; });
  bind('#mmcApellido', function(v){ state.apellido = v; });
  bind('#mmcEmail',    function(v){ state.email = v; });
  bind('#mmcTel',      function(v){ state.celular = v; });
  bind('#mmcNotas',    function(v){ state.notas = v; });
  bind('#mmcDirOrigen',   function(v){ state.origen.direccion = v; });
  bind('#mmcBarrioOrigen',function(v){ state.origen.barrio = v; });
  bind('#mmcAptoOrigen',  function(v){ state.origen.apto = v; });
  bind('#mmcPisoOrigen',  function(v){ state.origen.piso = v; });
  bind('#mmcDirDestino',  function(v){ state.destino.direccion = v; });
  bind('#mmcBarrioDestino',function(v){ state.destino.barrio = v; });
  bind('#mmcAptoDestino', function(v){ state.destino.apto = v; });
  bind('#mmcPisoDestino', function(v){ state.destino.piso = v; });
  $('#mmcAscOrigen').addEventListener('change',  function(e){ state.origen.ascensor  = e.target.value; });
  $('#mmcAscDestino').addEventListener('change', function(e){ state.destino.ascensor = e.target.value; });
  function cambiarTipoUbicacion(side){
    var suffix = side === 'origen' ? 'Origen' : 'Destino';
    var select = $('#mmcTipo' + suffix);
    var panel = $('#mmcApartamento' + suffix);
    var apto = $('#mmcApto' + suffix);
    var piso = $('#mmcPiso' + suffix);
    var location = state[side];
    location.tipo = select.value;
    var apartment = select.value === 'apartment';
    panel.hidden = !apartment;
    apto.required = apartment;
    piso.required = apartment;
    if(!apartment){
      location.apto = '';
      location.piso = '';
      apto.value = '';
      piso.value = '';
    }
    validar();
  }
  $('#mmcTipoOrigen').addEventListener('change', function(){ cambiarTipoUbicacion('origen'); });
  $('#mmcTipoDestino').addEventListener('change', function(){ cambiarTipoUbicacion('destino'); });

  var elFecha = $('#mmcFecha'), btnFlex = $('#mmcFechaFlex');
  elFecha.addEventListener('change', function(){
    state.fecha = elFecha.value;
    if(state.fecha){ state.fechaFlexible = false; btnFlex.classList.remove('is-on'); }
    validar();
  });
  btnFlex.addEventListener('click', function(){
    state.fechaFlexible = !state.fechaFlexible;
    btnFlex.classList.toggle('is-on', state.fechaFlexible);
    if(state.fechaFlexible){ state.fecha = ''; elFecha.value = ''; }
    validar();
  });

  function grupo(sel, clase, onPick){
    $(sel).addEventListener('click', function(e){
      var btn = e.target.closest(clase);
      if(!btn) return;
      $(sel).querySelectorAll(clase).forEach(function(b){ b.classList.toggle('is-on', b === btn); });
      onPick(btn.getAttribute('data-value'));
      validar();
    });
  }
  grupo('#mmcServicios', '.mmc__opt', function(v){
    state.servicio = v;
    if(v === 'bodega'){
      state.delicado = null;
      state.bodega = 'solo-bodega';
    } else if(state.bodega === 'solo-bodega') {
      state.bodega = null;
    }
    bridge.refreshCities();
    $('#mmcServicioNota').style.display = 'flex';
    $('#mmcServicioTxt').textContent = CONFIG.notasServicio[v];
  });
  grupo('#mmcDelicado', '.mmc__choice', function(v){
    state.delicado = (v === 'si');
    $('#mmcDelicadoNota').style.display = 'flex';
    $('#mmcDelicadoTxt').textContent = CONFIG.notasDelicado[v];
  });
  grupo('#mmcBodega', '.mmc__choice', function(v){ state.bodega = v; });

  /* Inventario · modo 01 */
  var lista = $('#mmcListaItems');
  CONFIG.items.forEach(function(it){
    state.items[it.id] = 0;
    var row = document.createElement('div');
    row.className = 'mmc__row';
    row.innerHTML =
      '<div class="mmc__row-info"><div class="mmc__row-name">' + it.nombre + '</div>' +
      '<div class="mmc__row-desc">' + it.desc + '</div></div>' +
      '<div class="mmc__count">' +
        '<button type="button" class="mmc__step-btn" data-d="-1" aria-label="Quitar ' + it.nombre + '">&minus;</button>' +
        '<span class="mmc__qty">0</span>' +
        '<button type="button" class="mmc__step-btn mmc__step-btn--plus" data-d="1" aria-label="Agregar ' + it.nombre + '">+</button>' +
      '</div>';
    row.addEventListener('click', function(e){
      var b = e.target.closest('[data-d]'); if(!b) return;
      state.items[it.id] = Math.max(0, state.items[it.id] + (+b.getAttribute('data-d')));
      row.querySelector('.mmc__qty').textContent = state.items[it.id];
      pintarStatsManual(); validar();
    });
    lista.appendChild(row);
  });
  function pintarStatsManual(){
    var t = sumar(state.items, CONFIG.items);
    $('#mmcItemsManual').textContent = t.items;
    $('#mmcM3Manual').innerHTML = m3txt(t.m3) + ' m<sup>3</sup>';
  }

  /* Inventario · modo 02 */
  var listaCats = $('#mmcListaCats');
  CONFIG.categorias.forEach(function(c){
    state.categorias[c.id] = 0;
    var row = document.createElement('div');
    row.className = 'mmc__row';
    row.innerHTML =
      '<div class="mmc__thumb" data-thumb>Foto</div>' +
      '<div class="mmc__count">' +
        '<button type="button" class="mmc__step-btn" data-d="-1" aria-label="Quitar en ' + c.nombre + '">&minus;</button>' +
        '<span class="mmc__qty">0</span>' +
        '<button type="button" class="mmc__step-btn mmc__step-btn--plus" data-d="1" aria-label="Agregar en ' + c.nombre + '">+</button>' +
      '</div>' +
      '<div class="mmc__row-info"><div class="mmc__row-name">' + c.nombre + '</div>' +
      '<div class="mmc__row-desc">artículos en esta categoría</div></div>' +
      '<button type="button" class="mmc__photo-btn" data-foto>Agregar foto</button>' +
      '<input type="file" accept="image/jpeg,image/png,image/webp" hidden>';
    var file = row.querySelector('input[type=file]');
    var previewUrl = '';
    row.addEventListener('click', function(e){
      var b = e.target.closest('[data-d]');
      if(b){
        state.categorias[c.id] = Math.max(0, state.categorias[c.id] + (+b.getAttribute('data-d')));
        row.querySelector('.mmc__qty').textContent = state.categorias[c.id];
        validar(); return;
      }
      if(e.target.closest('[data-foto]')) file.click();
    });
    file.addEventListener('change', function(){
      if(!file.files || !file.files[0]) return;
      var photo = file.files[0];
      var totalSize = photo.size;
      Object.keys(state.fotos).forEach(function(id){ if(id !== c.id) totalSize += state.fotos[id].size; });
      if(!/^image\/(jpeg|png|webp)$/.test(photo.type) || photo.size > 3*1024*1024 || totalSize > 8*1024*1024){
        $('#mmcError').hidden = false;
        $('#mmcError').textContent = 'Usa fotos JPG, PNG o WebP de hasta 3 MB cada una y 8 MB en total.';
        file.value = '';
        return;
      }
      $('#mmcError').hidden = true;
      state.fotos[c.id] = photo;
      var th = row.querySelector('[data-thumb]');
      if(previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(photo);
      th.style.backgroundImage = 'url(' + previewUrl + ')';
      th.textContent = '';
      row.querySelector('[data-foto]').textContent = 'Cambiar foto';
    });
    listaCats.appendChild(row);
  });

  grupo('#mmcModos', '.mmc__mode', function(v){
    state.modo = v;
    $('#mmcPanelManual').style.display    = (v === 'manual')    ? 'block' : 'none';
    $('#mmcPanelCategoria').style.display = (v === 'categoria') ? 'block' : 'none';
    if(v === 'manual') pintarStatsManual();
  });

  function pintarRevision(){
    var box = $('#mmcReview'), filas = [];
    if(state.modo === 'manual'){
      CONFIG.items.forEach(function(i){ if(state.items[i.id] > 0) filas.push([i.nombre, state.items[i.id]]); });
      if(state.notas.trim()) filas.push(['Descripción libre', '1']);
    } else if(state.modo === 'categoria'){
      CONFIG.categorias.forEach(function(c){ if(state.categorias[c.id] > 0) filas.push([c.nombre, state.categorias[c.id]]); });
    }
    box.innerHTML = filas.length
      ? filas.map(function(f){ return '<div class="mmc__review-row"><span>' + f[0] + '</span><b>' + f[1] + '</b></div>'; }).join('')
      : '<p class="mmc__review-empty">Aún no agregaste ítems.</p>';
  }

  function calcular(){ bridge.preview(); }

  var bridge = window.MMCBridge(root, state, totales, CONFIG, validar);
  $('#mmcPagar').addEventListener('click', function(){ bridge.pay(); });
  $('#mmcGuardar').addEventListener('click', function(){ bridge.submit('quote'); });
  $('#mmcEditar').addEventListener('click', function(){ ir(orden().indexOf('revision')); });
  $('#mmcAsesor').addEventListener('click', function(){ bridge.whatsapp(); });
  if($('#mmcEnviar')) $('#mmcEnviar').addEventListener('click', function(){ bridge.sendCapture(); });
  ir(0);
}
function mount(scope){ scope.querySelectorAll('[data-mmc-root]').forEach(initialise); }
if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function(){mount(document);});
else mount(document);
if(window.jQuery) window.jQuery(window).on('elementor/frontend/init', function(){
  window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function(scope){ mount(scope[0]); });
});
})();
