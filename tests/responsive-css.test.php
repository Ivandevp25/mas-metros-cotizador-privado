<?php

$root = dirname( __DIR__ );
$css  = file_get_contents( $root . '/assets/responsive.css' );
$main = file_get_contents( $root . '/mas-metros-cotizador.php' );

if ( false === $css || false === $main ) {
    fwrite( STDERR, "No fue posible leer los archivos responsive.\n" );
    exit( 1 );
}

$checks = array(
    'tableta'              => '@media (max-width: 768px)',
    'celular'              => '@media (max-width: 640px)',
    'celular estrecho'     => '@media (max-width: 480px)',
    'ancho mínimo'         => 'min-width: 0;',
    'campos sin zoom'      => 'font-size: 16px !important;',
    'zona segura inferior' => 'env(safe-area-inset-bottom)',
    'modal con dvh'        => 'calc(100dvh - 24px)',
    'controles táctiles'   => 'min-height: 44px !important;',
);

foreach ( $checks as $label => $needle ) {
    if ( false === strpos( $css, $needle ) ) {
        fwrite( STDERR, "Falta cobertura responsive: {$label}.\n" );
        exit( 1 );
    }
}

if ( false === strpos( $main, "wp_register_style( 'mmc-responsive'" ) || false === strpos( $main, "wp_enqueue_style( 'mmc-responsive'" ) ) {
    fwrite( STDERR, "La hoja responsive no está registrada o no se carga.\n" );
    exit( 1 );
}

echo "OK responsive CSS\n";
