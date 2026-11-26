(function ($) {
  'use strict';

  var state = { matches: [], scanning: false, applying: false };

  function request(action, data) {
    data = data || {};
    data.action = action;
    data.nonce = MMCTempWAAdmin.nonce;
    return $.post(MMCTempWAAdmin.ajaxUrl, data);
  }

  function setProgress(prefix, percent, label) {
    var panel = document.getElementById('mmw-' + prefix + '-progress');
    var bar = document.getElementById('mmw-' + prefix + '-bar');
    var value = document.getElementById('mmw-' + prefix + '-percent');
    var text = document.getElementById('mmw-' + prefix + '-label');
    panel.hidden = false;
    bar.style.width = Math.max(0, Math.min(100, percent)) + '%';
    value.textContent = Math.round(percent) + '%';
    text.textContent = label || '';
  }

  function escapeHtml(value) {
    return $('<div>').text(value || '').html();
  }

  function locationLabel(location) {
    if (location.source_type === 'post') {
      return 'Contenido: ' + (location.fields || []).join(', ');
    }
    if (location.source_type === 'postmeta') {
      return 'Campo: ' + (location.meta_key || 'meta') + ' · ID ' + location.meta_id;
    }
    return 'Ajuste: ' + (location.option_name || 'option');
  }

  function renderResults() {
    var body = $('#mmw-results-body');
    body.empty();
    state.matches.forEach(function (match) {
      var locations = (match.locations || []).map(locationLabel).join('<br>');
      var title = match.title || 'Sin título';
      var url = match.url || match.edit_url || '';
      var link = url ? '<a href="' + escapeHtml(url) + '" target="_blank" rel="noopener">' + escapeHtml(title) + '</a>' : escapeHtml(title);
      var row = '<tr>' +
        '<th class="check-column"><input type="checkbox" class="mmw-row-check" value="' + escapeHtml(match.key) + '"></th>' +
        '<td>' + link + '<br><code>' + escapeHtml(match.slug || match.post_type || '') + '</code><br><small>' + escapeHtml(url) + '</small></td>' +
        '<td>' + locations + '</td>' +
        '<td><code class="mmw-snippet">' + escapeHtml(match.snippet || '') + '</code></td>' +
        '</tr>';
      body.append(row);
    });
    $('#mmw-results-wrap').prop('hidden', state.matches.length === 0);
    $('#mmw-apply').prop('disabled', state.matches.length === 0);
    $('#mmw-select-all').prop('checked', false);
  }

  function showSummary(text, isError) {
    $('#mmw-scan-summary').toggleClass('mmw-error', !!isError).text(text || '');
  }

  function communicationError(xhr) {
    var message = 'Error de comunicación con WordPress';
    if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
      return xhr.responseJSON.data.message;
    }
    if (xhr && xhr.status) {
      message += ' (HTTP ' + xhr.status + ')';
    }
    return message + '.';
  }

  function scanStep() {
    request('mmc_tempwa_scan_step').done(function (response) {
      if (!response.success) {
        state.scanning = false;
        showSummary(response.data && response.data.message ? response.data.message : 'No se pudo continuar el escaneo.', true);
        return;
      }
      var data = response.data;
      state.matches = data.matches || [];
      renderResults();
      setProgress('scan', data.percent, data.done ? 'Escaneo terminado.' : 'Analizando páginas, plantillas y ajustes…');
      showSummary(data.done ? ('Se encontraron ' + data.matchCount + ' ubicaciones reales con el número de prueba. Cada fila agrupa los campos encontrados para una misma URL, plantilla o ajuste.') : 'Analizando contenido visible y configuración activa…', false);
      if (!data.done) {
        window.setTimeout(scanStep, 80);
      } else {
        state.scanning = false;
        $('#mmw-start-scan').prop('disabled', false);
      }
    }).fail(function () {
      state.scanning = false;
      $('#mmw-start-scan').prop('disabled', false);
      showSummary('Error de comunicación con WordPress. Intenta nuevamente.', true);
    });
  }

  function startScan() {
    if (state.scanning) return;
    state.scanning = true;
    state.matches = [];
    $('#mmw-start-scan').prop('disabled', true);
    $('#mmw-apply').prop('disabled', true);
    setProgress('scan', 0, 'Preparando escaneo…');
    showSummary('Calculando las fuentes que se revisarán…', false);
    request('mmc_tempwa_scan_start').done(function (response) {
      if (!response.success) {
        state.scanning = false;
        $('#mmw-start-scan').prop('disabled', false);
        showSummary(response.data && response.data.message ? response.data.message : 'No se pudo iniciar el escaneo.', true);
        return;
      }
      scanStep();
    }).fail(function () {
      state.scanning = false;
      $('#mmw-start-scan').prop('disabled', false);
      showSummary('Error de comunicación con WordPress. Intenta nuevamente.', true);
    });
  }

  function applyStep() {
    request('mmc_tempwa_apply_step').done(function (response) {
      if (!response.success) {
        state.applying = false;
        $('#mmw-apply').prop('disabled', false);
        $('#mmw-apply-result').addClass('mmw-error').text(response.data && response.data.message ? response.data.message : 'No se pudo aplicar la corrección.');
        return;
      }
      var data = response.data;
      var percent = data.total ? (data.processed / data.total) * 100 : 100;
      setProgress('apply', percent, data.done ? 'Corrección terminada.' : 'Corrigiendo páginas y plantillas…');
      $('#mmw-apply-result').removeClass('mmw-error').text('Se han corregido ' + data.processed + ' de ' + data.total + ' ubicaciones seleccionadas.');
      if (!data.done) {
        window.setTimeout(applyStep, 100);
      } else {
        state.applying = false;
        $('#mmw-apply').prop('disabled', false);
        $('#mmw-apply-result').text('Corrección terminada. Se actualizaron ' + data.changed + ' valores. Limpia la caché de LiteSpeed y revisa las URLs.');
        if (data.errors && data.errors.length) {
          $('#mmw-apply-result').append('<br><span class="mmw-error">Avisos: ' + escapeHtml(data.errors.join(' | ')) + '</span>');
        }
      }
    }).fail(function (xhr) {
      state.applying = false;
      $('#mmw-apply').prop('disabled', false);
      $('#mmw-apply-result').addClass('mmw-error').text(communicationError(xhr));
    });
  }

  function applySelected() {
    if (state.applying) return;
    var keys = $('.mmw-row-check:checked').map(function () { return this.value; }).get();
    if (!keys.length) {
      $('#mmw-apply-result').addClass('mmw-error').text('Selecciona al menos una página o plantilla.');
      return;
    }
    if (!window.confirm('Se reemplazará únicamente el número de prueba en ' + keys.length + ' ubicaciones. ¿Continuar?')) return;
    state.applying = true;
    $('#mmw-apply').prop('disabled', true);
    setProgress('apply', 0, 'Preparando corrección…');
    $('#mmw-apply-result').removeClass('mmw-error').text('');
    request('mmc_tempwa_apply_start', { keys: JSON.stringify(keys) }).done(function (response) {
      if (!response.success) {
        state.applying = false;
        $('#mmw-apply').prop('disabled', false);
        $('#mmw-apply-result').addClass('mmw-error').text(response.data && response.data.message ? response.data.message : 'No se pudo iniciar la corrección.');
        return;
      }
      applyStep();
    }).fail(function (xhr) {
      state.applying = false;
      $('#mmw-apply').prop('disabled', false);
      $('#mmw-apply-result').addClass('mmw-error').text(communicationError(xhr));
    });
  }

  function saveSettings() {
    var enabled = $('#mmw-public-guard').is(':checked');
    var status = $('#mmw-save-status');
    status.text('Guardando…');
    request('mmc_tempwa_save_settings', { public_guard: enabled ? 'true' : 'false' }).done(function (response) {
      status.text(response.success ? 'Guardado.' : (response.data && response.data.message ? response.data.message : 'No se pudo guardar.'));
    }).fail(function () {
      status.text('Error de comunicación.');
    });
  }

  $(function () {
    $('#mmw-start-scan').on('click', startScan);
    $('#mmw-apply').on('click', applySelected);
    $('#mmw-save-settings').on('click', saveSettings);
    $('#mmw-select-all').on('change', function () {
      $('.mmw-row-check').prop('checked', this.checked);
    });
  });
}(jQuery));
