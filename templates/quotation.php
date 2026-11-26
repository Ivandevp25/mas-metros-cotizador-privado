<?php if ( ! defined( 'ABSPATH' ) ) { exit; }
$mmc_icon = function( $name ) {
    $paths = array(
        'truck'=>'<path d="M1 5h13v12H1zM14 9h4l4 5v3h-8"/><circle cx="5" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',
        'pin'=>'<path d="M12 22S4 14 4 9a8 8 0 0 1 16 0c0 5-8 13-8 13Z"/><circle cx="12" cy="9" r="3"/>',
        'box'=>'<path d="m12 2 10 5v11l-10 5-10-5V7Zm-10 5 10 5 10-5M12 12v11M7 4.5l10 5"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="17" rx="2"/><path d="M7 2v6m10-6v6M3 11h18M7 15h2m3 0h2m3 0h1M7 18h2m3 0h2"/>',
        'document'=>'<path d="M5 2h9l5 5v15H5Zm9 0v6h5M8 12h8m-8 4h8"/>',
        'shield'=>'<path d="M12 2c3 3 6 3 9 4v7c0 5-9 10-9 10S3 18 3 13V6c3-1 6-1 9-4Z"/><path d="m8 12 3 3 5-6"/>',
        'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 5 10 8L22 5"/>',
        'card'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 9h20M6 15h4"/>',
        'headset'=>'<path d="M3 14v-3a9 9 0 0 1 18 0v3M3 12H1v7h4v-7Zm18 0h2v7h-4v-7Zm0 7c0 3-4 3-7 3"/>'
    );
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
};
?>
<div class="mmc__screen mmc-proposal" data-screen="cotizacion" aria-live="polite">
  <p class="mmc__eyebrow">Tu cotización</p>
  <h2 class="mmc__title" data-ref="mmcProposalTitle">¡Listo! Esta es la propuesta para tu mudanza</h2>

  <section class="mmc-proposal__panel mmc-proposal__summary">
    <p class="mmc-proposal__folio">Ticket de cotización · <span data-ref="mmcFolio">Generando…</span></p>
    <div class="mmc-proposal__service">
      <span class="mmc-proposal__service-icon"><?php echo $mmc_icon('truck'); ?></span>
      <div><h3 data-ref="mmcResServicio">Tu servicio</h3><p data-ref="mmcServiceDescription"></p></div>
    </div>
    <div class="mmc-proposal__facts">
      <div><?php echo $mmc_icon('pin'); ?><span>Origen<strong data-ref="mmcResOrigen">—</strong></span></div>
      <div><?php echo $mmc_icon('pin'); ?><span>Destino<strong data-ref="mmcResDestino">—</strong></span></div>
      <div><?php echo $mmc_icon('box'); ?><span>Inventario estimado<strong data-ref="mmcResInv">—</strong></span></div>
      <div><?php echo $mmc_icon('calendar'); ?><span>Fecha del servicio<strong data-ref="mmcResFecha">—</strong></span></div>
    </div>
  </section>

  <section class="mmc-proposal__panel">
    <h3 class="mmc-proposal__heading"><span><?php echo $mmc_icon('document'); ?></span>Desglose de costos</h3>
    <div data-ref="mmcBreakdown" class="mmc-proposal__lines"></div>
    <div class="mmc-proposal__row mmc-proposal__subtotal"><strong data-ref="mmcSubtotalLabel">Subtotal</strong><strong data-ref="mmcSubtotal">Calculando…</strong></div>
    <div class="mmc-proposal__row mmc-proposal__discount"><strong data-ref="mmcDiscountLabel">Descuento web</strong><strong data-ref="mmcDiscount">—</strong></div>
    <div class="mmc-proposal__total"><span data-ref="mmcTotalLabel">Total estimado</span><strong data-ref="mmcPrecio">Calculando…</strong></div>
    <p class="mmc-proposal__note" data-ref="mmcPriceNote">Estimación sujeta a confirmación por un asesor.</p>
    <p class="mmc-proposal__note" data-ref="mmcVehicleInfo" hidden></p>
    <div class="mmc-proposal__storage" data-ref="mmcStorageTerms" hidden>
      <strong>Tu bodega: <span data-ref="mmcStorageSize"></span></strong>
      <div class="mmc-proposal__row"><span>Primer mes de bodega · 10 % de descuento</span><strong data-ref="mmcStorageFirst"></strong></div>
      <div class="mmc-proposal__row"><span>Desde el segundo mes · tarifa mensual normal</span><strong data-ref="mmcStorageNormal"></strong></div>
      <p>El descuento del 10 % por compra web aplica únicamente al valor del primer mes de bodega. Desde el segundo mes pagarás la tarifa mensual normal. Transporte y servicios adicionales conservan sus condiciones de descuento vigentes.</p>
    </div>
  </section>

  <section class="mmc-proposal__panel mmc-proposal__reserve">
    <span class="mmc-proposal__badge" data-ref="mmcReserveBadge">Para reservar</span>
    <h3 class="mmc-proposal__heading"><span><?php echo $mmc_icon('shield'); ?></span>Reserva esta tarifa</h3>
    <p data-ref="mmcReserveDescription">Solicita tu reserva. Un asesor confirmará la tarifa y te indicará cómo pagar.</p>
    <div class="mmc-proposal__amounts">
      <div>Valor estimado para reservar<strong data-ref="mmcReserve">—</strong></div>
      <div>Saldo estimado pendiente<strong data-ref="mmcBalance">—</strong></div>
    </div>
  </section>

  <section class="mmc-proposal__panel">
    <h3 class="mmc-proposal__heading"><span><?php echo $mmc_icon('shield'); ?></span>¿Qué incluye?</h3>
    <ul class="mmc-proposal__includes" data-ref="mmcIncludes"></ul>
  </section>

  <section class="mmc-proposal__contact">
    <span class="mmc-proposal__contact-icon"><?php echo $mmc_icon('mail'); ?></span>
    <div><h3>Guarda tu cotización</h3>
      <label>Correo de contacto<input type="email" class="mmc__input" data-ref="mmcQuoteEmail" aria-label="Correo de contacto de la cotización" readonly></label>
      <small>Cuando Wompi apruebe el pago, recibirás la confirmación con el valor pagado y el saldo pendiente.</small>
    </div>
    <button type="button" class="mmc-proposal__button" data-ref="mmcGuardar">Guardar cotización</button>
  </section>

  <?php if ( ! empty( $mmc_capture ) ) : ?>
  <!-- 0.5.27 · Modo solo captura: envío de datos sin precios ni pago -->
  <section class="mmc-capture" data-ref="mmcCapture">
    <p class="mmc-capture__intro" data-ref="mmcCaptureIntro">Revisa el resumen y envía tu información. Un asesor de Más Metros se comunicará contigo para continuar con tu cotización.</p>
    <div class="mmc-capture__thanks" data-ref="mmcCaptureThanks" role="status" hidden>
      <span class="mmc-capture__check" aria-hidden="true">&#10003;</span>
      <div>
        <strong>¡Gracias!</strong>
        <p>Gracias por compartirnos tu información. Un asesor se comunicará contigo para continuar con tu cotización y brindarte una propuesta adecuada a tus necesidades.</p>
        <p class="mmc-capture__ticket">Tu número de cotización es <b data-ref="mmcCaptureTicket"></b>.</p>
      </div>
    </div>
    <button type="button" id="enviar-cotizacion" class="mmc-proposal__button mmc-capture__send" data-ref="mmcEnviar"><?php echo $mmc_icon('mail'); ?><span data-ref="mmcEnviarLabel">Enviar mi información</span></button>
  </section>
  <?php endif; ?>

  <div class="mmc-proposal__actions">
    <button type="button" id="reservar-tarifa" class="mmc-proposal__button" data-ref="mmcPagar" disabled><?php echo $mmc_icon('card'); ?><span data-ref="mmcReserveButtonLabel">Calculando reserva…</span></button>
    <button type="button" class="mmc-proposal__button mmc-proposal__button--alt" data-ref="mmcAsesor" disabled><?php echo $mmc_icon('headset'); ?><span>Necesito un asesor para<br>completar mi cotización</span></button>
  </div>
  <p class="mmc-proposal__feedback" data-ref="mmcQuoteStatus" role="status">Guardando tu cotización…</p>
  <p class="mmc-proposal__feedback mmc-proposal__reserve-feedback" data-ref="mmcReserveStatus" role="status" hidden></p>
  <p class="mmc-proposal__note" data-ref="mmcPaymentNote">Solicitar la reserva no realiza un cobro ni confirma disponibilidad.</p>
  <button type="button" class="mmc-proposal__edit" data-ref="mmcEditar">← Revisar mis datos</button>
</div>
