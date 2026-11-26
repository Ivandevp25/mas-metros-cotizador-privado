<?php if ( ! defined( 'ABSPATH' ) ) { exit; } $instance_id = uniqid( 'mmc-' );
// 0.5.27 · Modo solo captura (Más Metros > Ajustes): sin precios, recomendaciones ni pagos para el cliente.
$mmc_capture = method_exists( $this, 'capture_mode' ) && $this->capture_mode(); ?>
<?php
// 0.5.24 · Colores de marca vigentes. Si los ajustes guardados conservan los colores antiguos
// predeterminados, se usan los nuevos; un color personalizado en Más Metros > Ajustes sigue mandando.
$mmq_navy   = strtoupper( (string) $options['colors']['navy'] );
$mmq_orange = strtoupper( (string) $options['colors']['orange'] );
if ( in_array( $mmq_navy, array( '', '#13304C', '#213962' ), true ) ) $mmq_navy = '#122F4B';
if ( in_array( $mmq_orange, array( '', '#FF6200', '#F26A21' ), true ) ) $mmq_orange = '#E55200';
?>
<section class="mmq<?php echo $with_shell ? ' mmq--hero' : ' mmq--simple'; ?>" style="--q-navy:<?php echo esc_attr( $mmq_navy ); ?>;--mmc-brand-orange:<?php echo esc_attr( $mmq_orange ); ?>">
  <div class="mmq__in">

    <?php if ( $with_shell ) :
      // 0.5.23 · Solo presentación: si el Diseño 1 conserva los textos originales,
      // se muestran los de la nueva propuesta. Lo que se edite en Más Metros > Ajustes
      // siempre tiene prioridad. Usa "|" en el título para pasar el resto a la línea naranja.
      $mmq_badge = $profile['badge']; $mmq_title = $profile['title']; $mmq_sub = $profile['subtitle'];
      if ( 1 === (int) $profile_id ) {
        if ( 'Lo más usado' === $mmq_badge ) $mmq_badge = 'Fácil, rápido y en línea';
        if ( 'Un estimado en 30 segundos.' === $mmq_title ) $mmq_title = 'Tu bodega y mudanza,|a unos clics.';
        if ( 'Cuéntanos el origen, el destino y el tamaño. Un asesor confirma el precio final.' === $mmq_sub ) $mmq_sub = 'Cotiza tu bodega o mudanza y completa tu reserva en línea, a tu ritmo.';
        // 0.5.27 · En modo solo captura no se promete precio ni pago en línea.
        if ( $mmc_capture && 'Cotiza tu bodega o mudanza y completa tu reserva en línea, a tu ritmo.' === $mmq_sub ) $mmq_sub = 'Cotiza tu bodega o mudanza en minutos y un asesor te acompaña con una propuesta a tu medida.';
      }
      $mmq_title_parts = array_map( 'trim', explode( '|', $mmq_title, 2 ) );
      $mmq_wa = preg_replace( '/\D+/', '', (string) $options['whatsapp'] );
    ?>
    <div class="mmq__head">
      <span class="mmq__badge"><span class="mmq__badge-dot" aria-hidden="true"></span> <?php echo esc_html( $mmq_badge ); ?></span>
      <h2 class="mmq__title"><?php echo esc_html( $mmq_title_parts[0] ); ?><?php if ( ! empty( $mmq_title_parts[1] ) ) : ?> <span class="mmq__title-accent"><?php echo esc_html( $mmq_title_parts[1] ); ?></span><?php endif; ?></h2>
      <p class="mmq__sub"><?php echo esc_html( $mmq_sub ); ?></p>
    </div>

    <?php endif; ?>
    <div class="mmc<?php echo $mmc_capture ? ' mmc--capture' : ''; ?>" data-mmc-root>

      <div class="mmc__topbar">
        <span>&#10003;</span> Cotización en menos de 3 minutos <em>+ asesor real, sin robots</em>
      </div>

      <div class="mmc__body">

        <div class="mmc__brand">
          <svg width="26" height="22" viewBox="0 0 26 22" aria-hidden="true">
            <rect x="0"  y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
            <rect x="9"  y="0" width="6" height="22" rx="1.5" fill="#E55200"/>
            <rect x="18" y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
          </svg>
          <span class="mmc__brand-name">MÁS METROS</span>
        </div>

        <div class="mmc__steps" data-ref="mmcSteps">
          <div class="mmc__step" data-step="1"><div class="mmc__dot">1</div><div class="mmc__slabel">Tus datos</div></div>
          <div class="mmc__line" data-line="1"></div>
          <div class="mmc__step" data-step="2"><div class="mmc__dot">2</div><div class="mmc__slabel">Ubicación</div></div>
          <div class="mmc__line" data-line="2"></div>
          <div class="mmc__step" data-step="3"><div class="mmc__dot">3</div><div class="mmc__slabel">Inventario</div></div>
          <div class="mmc__line" data-line="3"></div>
          <div class="mmc__step" data-step="4"><div class="mmc__dot">4</div><div class="mmc__slabel">Cotización</div></div>
        </div>

        <p class="mmc__error" data-ref="mmcError" role="status" aria-live="polite" hidden></p><div class="mmc__screens">

          <!-- 1. NOMBRE -->
          <div class="mmc__screen is-active" data-screen="nombre">
            <p class="mmc__eyebrow">Empecemos</p>
            <p class="mmc__title">¡Empecemos! ¿Cómo te llamas?</p>
            <div class="mmc__grid2">
              <input class="mmc__input" data-ref="mmcNombre" placeholder="Nombre" autocomplete="given-name">
              <input class="mmc__input" data-ref="mmcApellido" placeholder="Apellido" autocomplete="family-name">
            </div>
          </div>

          <!-- 2. FECHA -->
          <div class="mmc__screen" data-screen="fecha">
            <p class="mmc__eyebrow">Planeación</p>
            <p class="mmc__title">¿Para cuándo necesitas tu servicio?</p>
            <p class="mmc__sub">Si aún no es seguro, no te preocupes.</p>
            <div class="mmc__date-field"><span>Fecha del servicio</span><input type="date" class="mmc__input mmc__input--date" data-ref="mmcFecha" aria-label="Fecha del servicio"></div>
            <button type="button" id="fecha-flexible" class="mmc__ghost-orange" data-ref="mmcFechaFlex">Aún no tengo fecha exacta</button>
          </div>

          <!-- 3. SERVICIO -->
          <div class="mmc__screen" data-screen="servicio">
            <p class="mmc__eyebrow">Tu servicio</p>
            <p class="mmc__title">¿Qué tipo de servicio necesitas?</p>
            <div class="mmc__opts" data-ref="mmcServicios">
              <button type="button" class="mmc__opt" data-value="local"><span class="mmc__box"></span>Mudanza local</button>
              <button type="button" class="mmc__opt" data-value="nacional"><span class="mmc__box"></span>Mudanza nacional</button>
              <button type="button" class="mmc__opt" data-value="internacional"><span class="mmc__box"></span>Internacional</button>
              <button type="button" class="mmc__opt" data-value="bodega"><span class="mmc__box"></span>Solo bodega</button>
            </div>
            <div class="mmc__note" data-ref="mmcServicioNota" style="display:none">
              <div>
                <p class="mmc__note-eyebrow">Sobre este servicio</p>
                <p class="mmc__note-txt" data-ref="mmcServicioTxt"></p>
              </div>
              <div class="mmc__tile">
                <svg width="18" height="15" viewBox="0 0 26 22" aria-hidden="true">
                  <rect x="0" y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
                  <rect x="9" y="0" width="6" height="22" rx="1.5" fill="#E55200"/>
                  <rect x="18" y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
                </svg>
              </div>
            </div>
          </div>

          <!-- 4. CONTACTO -->
          <div class="mmc__screen" data-screen="contacto">
            <p class="mmc__eyebrow">Contacto</p>
            <p class="mmc__title"><span data-ref="mmcHola">Hola</span>, ¿dónde te enviamos la cotización?</p>
            <p class="mmc__sub">Tu asesor te escribirá con la propuesta.</p>
            <div class="mmc__field"><input type="email" class="mmc__input" data-ref="mmcEmail" placeholder="tucorreo@correo.com" autocomplete="email"></div>
            <div class="mmc__field mmc__phone-field"><input type="tel" class="mmc__input" data-ref="mmcTel" placeholder="Celular" autocomplete="tel"></div>
            <label class="mmc__consent"><input type="checkbox" data-ref="mmcPrivacy"><span>Autorizo el tratamiento de mis datos según la <a href="<?php echo esc_url( $options['privacy_url'] ); ?>" target="_blank" rel="noopener">política de privacidad</a>.</span></label>
          </div>

          <!-- 5. ORIGEN -->
          <div class="mmc__screen" data-screen="origen">
            <p class="mmc__eyebrow">Ubicación</p>
            <p class="mmc__title">¿Cuál es la dirección de origen?</p>
            <div class="mmc__field mmc__city-field"><label for="mmc-origin-city-<?php echo esc_attr( $instance_id ); ?>">Ciudad de origen</label><select id="mmc-origin-city-<?php echo esc_attr( $instance_id ); ?>" class="mmc__input mmc__city-select" data-ref="mmcCiudadOrigen" required>
              <option value="">Selecciona una ciudad</option>
              <optgroup label="Ciudades con bodega"><?php foreach ( $city_catalog['storage'] as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>" data-storage="1"><?php echo esc_html( $city ); ?></option><?php endforeach; ?></optgroup>
              <optgroup label="Otras ciudades del tarifario"><?php foreach ( $city_catalog['routes'] as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option><?php endforeach; ?></optgroup>
            </select></div>
            <p class="mmc__location-help"><strong>Escribe una dirección completa.</strong> Incluye tipo de vía, número y placa; por ejemplo: Calle 100 #15-20. La revisaremos nuevamente antes de prestar el servicio.</p>
            <div class="mmc__field"><input class="mmc__input" data-ref="mmcDirOrigen" aria-label="Dirección de origen" placeholder="Calle 100 #15-20" autocomplete="street-address" minlength="8" maxlength="160" required></div>
            <div class="mmc__field"><input class="mmc__input" data-ref="mmcBarrioOrigen" placeholder="Barrio (obligatorio)" aria-label="Barrio de origen" autocomplete="address-level3" minlength="2" maxlength="80" required></div>
            <label class="mmc__pill"><span>¿Es un apartamento?</span>
              <select class="mmc__select" data-ref="mmcTipoOrigen"><option value="house">No</option><option value="apartment">Sí</option></select>
            </label>
            <div class="mmc__conditional-fields" data-ref="mmcApartamentoOrigen" hidden>
              <div class="mmc__grid2 mmc__field">
                <input class="mmc__input" data-ref="mmcAptoOrigen" placeholder="Apartamento" maxlength="40">
                <input class="mmc__input" data-ref="mmcPisoOrigen" placeholder="Piso" type="number" min="0" max="200" inputmode="numeric">
              </div>
              <label class="mmc__pill"><span>¿Hay ascensor disponible?</span>
                <select class="mmc__select" data-ref="mmcAscOrigen"><option value="si">Sí</option><option value="no">No</option></select>
              </label>
            </div>
          </div>

          <!-- 6. DESTINO -->
          <div class="mmc__screen" data-screen="destino">
            <p class="mmc__eyebrow">Ubicación</p>
            <p class="mmc__title">¿Y la dirección de destino?</p>
            <div class="mmc__field mmc__city-field"><label for="mmc-destination-city-<?php echo esc_attr( $instance_id ); ?>">Ciudad de destino</label><select id="mmc-destination-city-<?php echo esc_attr( $instance_id ); ?>" class="mmc__input mmc__city-select" data-ref="mmcCiudadDestino" required>
              <option value="">Selecciona una ciudad</option>
              <optgroup label="Ciudades con bodega"><?php foreach ( $city_catalog['storage'] as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option><?php endforeach; ?></optgroup>
              <optgroup label="Otras ciudades del tarifario"><?php foreach ( $city_catalog['routes'] as $city ) : ?><option value="<?php echo esc_attr( $city ); ?>"><?php echo esc_html( $city ); ?></option><?php endforeach; ?></optgroup>
              <option value="Destino internacional por confirmar" data-international="1">Otro destino internacional · requiere asesor</option>
            </select></div>
            <p class="mmc__location-help"><strong>Escribe una dirección completa.</strong> Incluye tipo de vía, número y placa. No aceptaremos textos vacíos o secuencias como “1111” como dirección.</p>
            <div class="mmc__field"><input class="mmc__input" data-ref="mmcDirDestino" aria-label="Dirección de destino" placeholder="Carrera 7 #80-10" autocomplete="street-address" minlength="8" maxlength="160" required></div>
            <div class="mmc__field"><input class="mmc__input" data-ref="mmcBarrioDestino" placeholder="Barrio (obligatorio)" aria-label="Barrio de destino" autocomplete="address-level3" minlength="2" maxlength="80" required></div>
            <label class="mmc__pill"><span>¿Es un apartamento?</span>
              <select class="mmc__select" data-ref="mmcTipoDestino"><option value="house">No</option><option value="apartment">Sí</option></select>
            </label>
            <div class="mmc__conditional-fields" data-ref="mmcApartamentoDestino" hidden>
              <div class="mmc__grid2 mmc__field">
                <input class="mmc__input" data-ref="mmcAptoDestino" placeholder="Apartamento" maxlength="40">
                <input class="mmc__input" data-ref="mmcPisoDestino" placeholder="Piso" type="number" min="0" max="200" inputmode="numeric">
              </div>
              <label class="mmc__pill"><span>¿Hay ascensor disponible?</span>
                <select class="mmc__select" data-ref="mmcAscDestino"><option value="si">Sí</option><option value="no">No</option></select>
              </label>
            </div>
          </div>

          <!-- 7. DELICADO -->
          <div class="mmc__screen" data-screen="delicado">
            <p class="mmc__eyebrow">Cuidado especial</p>
            <p class="mmc__title">¿Algún mueble muy delicado que requiera más cuidado?</p>
            <p class="mmc__sub">Por ejemplo, de cristal o madera fina.</p>
            <div class="mmc__choices" data-ref="mmcDelicado">
              <button type="button" class="mmc__choice" data-value="si">Sí, tengo algo delicado</button>
              <button type="button" class="mmc__choice" data-value="no">No, nada especial</button>
            </div>
            <div class="mmc__note" data-ref="mmcDelicadoNota" style="display:none">
              <div>
                <p class="mmc__note-eyebrow">Siguiente paso</p>
                <p class="mmc__note-txt" data-ref="mmcDelicadoTxt"></p>
              </div>
              <div class="mmc__tile">
                <svg width="18" height="15" viewBox="0 0 26 22" aria-hidden="true">
                  <rect x="0" y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
                  <rect x="9" y="0" width="6" height="22" rx="1.5" fill="#E55200"/>
                  <rect x="18" y="3" width="6" height="19" rx="1.5" fill="#E55200"/>
                </svg>
              </div>
            </div>
          </div>

          <!-- 8. INVENTARIO -->
          <div class="mmc__screen" data-screen="inventario">
            <p class="mmc__eyebrow">Inventario</p>
            <p class="mmc__title">Ahora, agreguemos tu inventario</p>
            <p class="mmc__sub">Hay dos formas de hacerlo — elige la que mejor se adapte a ti.</p>
            <div class="mmc__modes" data-ref="mmcModos">
              <button type="button" class="mmc__mode" data-value="manual">
                <div class="mmc__mode-num">01</div>
                <div class="mmc__mode-name">Detallado manual</div>
                <div class="mmc__mode-desc">Elige cada mueble y cantidad, uno por uno.</div>
              </button>
              <button type="button" class="mmc__mode" data-value="categoria">
                <div class="mmc__mode-num">02</div>
                <div class="mmc__mode-name">Por categoría + foto</div>
                <div class="mmc__mode-desc">Agrupa por espacio y sube una foto de referencia.</div>
              </button>
            </div>

            <div data-ref="mmcPanelManual" style="display:none">
              <div class="mmc__stats">
                <div class="mmc__stat"><b data-ref="mmcItemsManual">0</b><span>ítems agregados</span></div>
                <div class="mmc__stat"><b class="is-orange" data-ref="mmcM3Manual">0 m<sup>3</sup></b><span>volumen estimado</span></div>
              </div>
              <div class="mmc__rows" data-ref="mmcListaItems"></div>
              <p class="mmc__manual-label">¿Prefieres describirlo todo tú mismo?</p>
              <textarea class="mmc__textarea" data-ref="mmcNotas" placeholder="Escribe aquí el detalle de tus artículos, con dimensiones si las conoces…"></textarea>
            </div>

            <div data-ref="mmcPanelCategoria" style="display:none">
              <div class="mmc__rows" data-ref="mmcListaCats"></div>
            </div>
          </div>

          <!-- 9. REVISIÓN -->
          <div class="mmc__screen mmc-review" data-screen="revision">
            <?php $mmc_review_id = uniqid('mmc-review-'); ?>
            <p class="mmc__eyebrow">Revisión</p>
            <p class="mmc__title">¿Todo correcto?</p>
            <p class="mmc__sub">Así quedó tu inventario.</p>
            <div class="mmc__review" data-ref="mmcReview"></div>
            <div class="mmc-review__section" data-ref="mmcStorageOptions" hidden>
              <fieldset class="mmc-review__choices" data-ref="mmcStorageType">
                <legend>Tipo de bodega</legend>
                <div class="mmc-review__options">
                  <label class="mmc-review__option"><input type="radio" name="<?php echo esc_attr($mmc_review_id); ?>-storage" value="private" checked><span><strong>Individual</strong><small>Un espacio independiente</small></span></label>
                  <label class="mmc-review__option"><input type="radio" name="<?php echo esc_attr($mmc_review_id); ?>-storage" value="shared"><span><strong>Compartida</strong><small>Disponible en Bogotá</small></span></label>
                </div>
              </fieldset>
              <?php if ( ! $mmc_capture ) : ?><p class="mmc-review__info">10 % de descuento web solo el primer mes. Desde el segundo mes se paga la tarifa mensual normal.</p><?php endif; ?>
            </div>
            <div class="mmc-review__section">
              <label class="mmc__field"><span>Volumen estimado <small>(m³, opcional)</small></span>
                <input class="mmc__input" data-ref="mmcVolume" type="number" min="0.1" max="10000" step="0.1" placeholder="Opcional si agregaste muebles" aria-label="Volumen estimado en metros cúbicos">
              </label>
              <p class="mmc-review__hint">Déjalo vacío para usar el volumen de los muebles seleccionados. Complétalo si describiste tu inventario y conoces su volumen.</p>
            </div>
            <details class="mmc__additional"><summary><span>Servicios adicionales<small>Personaliza tu servicio · opcional</small></span><span class="mmc-review__toggle" aria-hidden="true">+</span></summary>
              <div class="mmc-review__additional-body">
              <fieldset class="mmc-review__choices" data-ref="mmcTier">
                <legend>Tipo de servicio</legend>
                <div class="mmc-review__options">
                  <label class="mmc-review__option"><input type="radio" name="<?php echo esc_attr($mmc_review_id); ?>-tier" value="standard" checked><span><strong>Estándar</strong><small><?php echo $mmc_capture ? 'Servicio estándar' : 'Tarifa estándar'; ?></small></span></label>
                  <label class="mmc-review__option"><input type="radio" name="<?php echo esc_attr($mmc_review_id); ?>-tier" value="plus"><span><strong>Plus</strong><small><?php echo $mmc_capture ? 'Servicio Plus' : 'Tarifa Plus'; ?></small></span></label>
                </div>
              </fieldset>
              <div class="mmc-review__fields">
                <label class="mmc__field"><span>Distancia desde portería <small>(metros)</small></span><input class="mmc__input" data-ref="mmcPorter" type="number" min="0" step="100" value="0"></label>
                <label class="mmc__field"><span>Valor declarado para seguro <small>(COP, opcional · mínimo asegurable $5.000.000)</small></span><input class="mmc__input" data-ref="mmcInsured" type="number" min="0" max="100000000000" step="1000" value="0" aria-label="Valor declarado para seguro"></label>
              </div>
              <div class="mmc__rows" data-ref="mmcExtras"></div>
              </div>
            </details>
          </div>

          <!-- 10. BODEGA -->
          <div class="mmc__screen" data-screen="bodega">
            <p class="mmc__eyebrow">Una cosa más</p>
            <p class="mmc__title">Una pregunta más: ¿necesitas guardar algo en bodega?</p>
            <div class="mmc__stack" data-ref="mmcBodega">
              <button type="button" class="mmc__choice" data-value="interesado">Sí, me interesa saber más</button>
              <button type="button" class="mmc__choice" data-value="ya-tengo">Sí, pero ya tengo una bodega</button>
              <button type="button" class="mmc__choice" data-value="no">No, no necesito bodega</button>
            </div>
          </div>

          <!-- 11. COTIZACIÓN -->
          <?php include __DIR__ . '/quotation.php'; ?>

        </div>
      </div>

      <div class="mmc__footer" data-ref="mmcFooter">
        <button type="button" class="mmc__btn mmc__btn--ghost is-hidden" data-ref="mmcPrev">&#8592; Anterior</button>
        <button type="button" id="next-empecemos" class="mmc__btn mmc__btn--primary" data-ref="mmcNext" disabled>Siguiente &#8594;</button>
        <?php if ( $with_shell ) : ?>
        <!-- 0.5.23 · Bloque informativo (solo visual). Se muestra únicamente en el primer paso. -->
        <div class="mmc__promo" aria-label="Cómo funciona">
          <ol class="mmc__promo-steps">
            <?php if ( $mmc_capture ) : ?>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8 20.2 7v10L12 21.2 3.8 17V7z"/><path d="M3.8 7 12 11.2 20.2 7M12 11.2v10"/></svg><span>1. Cuéntanos qué necesitas</span></li>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="3" width="17" height="18" rx="2.2"/><path d="M7.5 8h9M7.5 12h9M7.5 16h5"/></svg><span>2. Comparte tus datos</span></li>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 14v-2.5a8.5 8.5 0 0 1 17 0V14M3.5 12.5h2.5v6h-2.5zM18 12.5h2.5v6H18zM20.5 18.5c0 2.2-3 2.8-6.5 2.8"/></svg><span>3. Un asesor te contacta</span></li>
            <?php else : ?>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8 20.2 7v10L12 21.2 3.8 17V7z"/><path d="M3.8 7 12 11.2 20.2 7M12 11.2v10"/></svg><span>1. Elige tu servicio</span></li>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 12.6V4.5a1 1 0 0 1 1-1h8.1l8 8a1.4 1.4 0 0 1 0 2l-7 7a1.4 1.4 0 0 1-2 0z"/><circle cx="8.3" cy="8.3" r="1.6"/></svg><span>2. Conoce el precio</span></li>
            <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.8" y="5" width="18.4" height="14" rx="2.2"/><path d="M2.8 9.6h18.4M6.5 15h3M12.5 15h2"/></svg><span>3. Reserva y paga</span></li>
            <?php endif; ?>
          </ol>
          <?php if ( $mmq_wa ) : ?>
          <p class="mmc__promo-help">¿Prefieres acompañamiento? <a href="<?php echo esc_url( 'https://wa.me/' . $mmq_wa . '?text=' . rawurlencode( 'Hola, quiero que un asesor de Más Metros me acompañe con mi cotización.' ) ); ?>" target="_blank" rel="noopener">Habla con un asesor</a></p>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="mmc-payment-modal" data-ref="mmcPaymentModal" hidden>
        <div class="mmc-payment-modal__backdrop" data-ref="mmcPaymentBackdrop"></div>
        <section class="mmc-payment-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $instance_id ); ?>-payment-title" aria-describedby="<?php echo esc_attr( $instance_id ); ?>-payment-message" tabindex="-1" data-ref="mmcPaymentDialog">
          <div class="mmc-payment-modal__icon" data-ref="mmcPaymentIcon" aria-hidden="true"><span>&#10003;</span></div>
          <p class="mmc-payment-modal__eyebrow" data-ref="mmcPaymentEyebrow">Pago seguro</p>
          <h2 id="<?php echo esc_attr( $instance_id ); ?>-payment-title" data-ref="mmcPaymentTitle">Preparando tu pago</h2>
          <p id="<?php echo esc_attr( $instance_id ); ?>-payment-message" data-ref="mmcPaymentMessage">Estamos creando tu pedido seguro en WooCommerce.</p>
          <p class="mmc-payment-modal__detail" data-ref="mmcPaymentDetail" hidden></p>
          <div class="mmc-payment-modal__actions">
            <button type="button" class="mmc__btn mmc__btn--primary" data-ref="mmcPaymentRefresh" hidden>Consultar de nuevo</button>
            <button type="button" class="mmc__btn mmc__btn--primary" data-ref="mmcPaymentRetry" hidden>Reintentar pago</button>
            <button type="button" class="mmc__btn mmc__btn--ghost" data-ref="mmcPaymentClose">Entendido</button>
          </div>
        </section>
      </div>

    </div>
    <!-- ============ /COTIZADOR ============ -->

  </div>
</section>
