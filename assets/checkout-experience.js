( function () {
  'use strict';

  function el( tag, className, text ) {
    const node = document.createElement( tag );
    if ( className ) node.className = className;
    if ( text ) node.textContent = text;
    return node;
  }

  function trustItem( icon, title, copy ) {
    const item = el( 'li', 'mmc-checkout-trust__item' );
    const mark = el( 'span', 'mmc-checkout-trust__icon', icon );
    mark.setAttribute( 'aria-hidden', 'true' );
    const words = el( 'span', 'mmc-checkout-trust__words' );
    words.append( el( 'strong', '', title ), el( 'small', '', copy ) );
    item.append( mark, words );
    return item;
  }

  function buildIntro() {
    const intro = el( 'section', 'mmc-checkout-intro' );
    intro.setAttribute( 'aria-labelledby', 'mmc-checkout-intro-title' );

    const brands = el( 'div', 'mmc-checkout-brands' );
    const mm = el( 'div', 'mmc-checkout-brand mmc-checkout-brand--mm' );
    const bars = el( 'span', 'mmc-checkout-brand__bars' );
    bars.setAttribute( 'aria-hidden', 'true' );
    bars.append( el( 'i' ), el( 'i' ), el( 'i' ) );
    mm.append( bars, el( 'strong', '', 'MÁS METROS' ) );

    const connector = el( 'span', 'mmc-checkout-brands__connector', '+' );
    connector.setAttribute( 'aria-hidden', 'true' );

    const wompi = el( 'div', 'mmc-checkout-brand mmc-checkout-brand--wompi' );
    const logo = document.createElement( 'img' );
    const existingLogo = document.querySelector( 'img[alt*="Wompi" i]' );
    const configuredLogo = window.MMCCheckoutExperience && window.MMCCheckoutExperience.wompiLogo;
    logo.src = existingLogo ? existingLogo.src : configuredLogo;
    logo.alt = 'Wompi';
    logo.width = 123;
    logo.height = 69;
    wompi.append( logo );
    brands.append( mm, connector, wompi );

    const eyebrow = el( 'p', 'mmc-checkout-intro__eyebrow', 'Pago protegido' );
    const title = el( 'h2', 'mmc-checkout-intro__title', 'Tu reserva está lista para confirmar' );
    title.id = 'mmc-checkout-intro-title';
    const copy = el(
      'p',
      'mmc-checkout-intro__copy',
      'Revisa el importe y continúa con tranquilidad. WooCommerce valida tu pedido y Wompi procesa el pago de forma segura.'
    );

    const trust = el( 'ul', 'mmc-checkout-trust' );
    trust.append(
      trustItem( '✓', 'Importe verificado', 'Calculado en el servidor' ),
      trustItem( '⌁', 'Conexión cifrada', 'Tus datos viajan protegidos' ),
      trustItem( '○', 'Tarjeta protegida', 'Más Metros no guarda sus datos' )
    );

    intro.append( brands, eyebrow, title, copy, trust );
    return intro;
  }

  function addSecurityNote( target ) {
    if ( ! target || target.querySelector( '.mmc-wompi-security' ) ) return;
    const note = el( 'div', 'mmc-wompi-security' );
    note.append(
      el( 'span', 'mmc-wompi-security__shield', '✓' ),
      el( 'span', '', 'Serás dirigido al entorno seguro de Wompi para completar el pago.' )
    );
    target.prepend( note );
  }

  function init() {
    if ( ! document.body.classList.contains( 'woocommerce-order-pay' ) ) return;
    const checkout = document.querySelector( 'main .woocommerce' );
    if ( ! checkout || checkout.querySelector( '.mmc-checkout-intro' ) ) return;

    const isForm = Boolean( checkout.querySelector( '#order_review' ) );
    checkout.classList.add( 'mmc-checkout-shell', isForm ? 'mmc-checkout-shell--form' : 'mmc-checkout-shell--receipt' );
    checkout.prepend( buildIntro() );

    const payment = checkout.querySelector( '#payment' );
    const wompiButton = checkout.querySelector( '#wompi-button' );
    addSecurityNote( payment || wompiButton );

    const pageTitle = document.querySelector( '.woocommerce-order-pay .page-header .entry-title' );
    if ( pageTitle ) pageTitle.textContent = 'Finaliza tu reserva';
  }

  if ( document.readyState === 'loading' ) {
    document.addEventListener( 'DOMContentLoaded', init, { once: true } );
  } else {
    init();
  }
}() );
