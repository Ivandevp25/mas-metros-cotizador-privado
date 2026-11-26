<?php

define( 'ABSPATH', __DIR__ );

$meta = array();
$last_get_posts_args = array();
$options = array(
    'sales_notification_emails' => 'uno@masmetros.com.co, dos@masmetros.com.co',
    'sales_notification_cc'     => 'copia@masmetros.com.co',
);
$posts = array(
    (object) array( 'ID'=>5, 'post_date'=>'2026-11-06 15:00:00' ),
    (object) array( 'ID'=>4, 'post_date'=>'2026-11-06 14:00:00' ),
    (object) array( 'ID'=>3, 'post_date'=>'2026-11-06 13:00:00' ),
    (object) array( 'ID'=>2, 'post_date'=>'2026-11-06 12:00:00' ),
    (object) array( 'ID'=>1, 'post_date'=>'2026-11-06 11:00:00' ),
);

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_option( $name, $default = false ) { global $options; return 'mmc_options' === $name ? array_merge( $default, $options ) : $default; }
function wp_parse_args( $value, $defaults ) { return array_merge( $defaults, $value ); }
function get_post_meta( $id, $key, $single = true ) { global $meta; return $meta[ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { global $meta; $meta[ $id ][ $key ] = $value; return true; }
function get_posts( $args = array() ) { global $posts, $last_get_posts_args; $last_get_posts_args = $args; return array_slice( $posts, 0, (int) ( $args['posts_per_page'] ?? count( $posts ) ) ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function remove_accents( $value ) { return $value; }

require __DIR__ . '/../mas-metros-cotizador.php';

function expect_recent( $condition, $label ) {
    if ( ! $condition ) throw new RuntimeException( 'FAIL: ' . $label );
    echo 'OK: ' . $label . PHP_EOL;
}

$plugin = new Mas_Metros_Cotizador();
$delivered = '_mm_email_sent_' . md5( 'uno@masmetros.com.co' );
$meta[5][ $delivered ] = '2026-11-06T15:01:00+00:00';

$targets_method = new ReflectionMethod( $plugin, 'pending_quote_recipients' );
$targets_method->setAccessible( true );
$targets = $targets_method->invoke( $plugin, 5 );
expect_recent( 2 === count( $targets ), 'selecciona únicamente los destinatarios pendientes' );
expect_recent( ! isset( $targets['uno@masmetros.com.co'] ) && isset( $targets['dos@masmetros.com.co'] ) && isset( $targets['copia@masmetros.com.co'] ), 'no duplica el destinatario que ya figura como enviado' );
expect_recent( false === $targets['copia@masmetros.com.co']['sales'] && 'commercial_manual_cc_retry' === $targets['copia@masmetros.com.co']['channel'], 'conserva la clasificación de la copia comercial' );

$recent_method = new ReflectionMethod( $plugin, 'recent_quote_posts' );
$recent_method->setAccessible( true );
$recent = $recent_method->invoke( $plugin );
expect_recent( 4 === count( $recent ) && 5 === $recent[0]->ID && 2 === $recent[3]->ID, 'limita la previsualización a las cuatro cotizaciones más recientes' );
expect_recent( 4 === $last_get_posts_args['posts_per_page'] && 'DESC' === $last_get_posts_args['order'], 'consulta del registro más nuevo al más antiguo' );
expect_recent( '2026-11-06 00:00:00' === $last_get_posts_args['date_query'][0]['after'] && true === $last_get_posts_args['date_query'][0]['inclusive'], 'mantiene el inicio histórico solicitado del 6 de noviembre de 2026' );

$source = file_get_contents( __DIR__ . '/../mas-metros-cotizador.php' );
expect_recent( false !== strpos( $source, "list.insertAdjacentElement('afterend',panel)" ), 'reubica el panel dentro del contenedor adaptable de WordPress' );
expect_recent( false !== strpos( $source, 'window.setInterval(refresh,30000)' ), 'actualiza la previsualización automáticamente' );

echo 'Todas las pruebas del panel reciente fueron completadas.' . PHP_EOL;
