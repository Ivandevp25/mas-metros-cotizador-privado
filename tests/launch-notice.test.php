<?php

define( 'ABSPATH', __DIR__ );

$options = array(
    'sales_notification_emails' => 'equipo@masmetros.com.co, operaciones@masmetros.com.co',
    'sales_notification_cc'     => 'operaciones@masmetros.com.co, gerencia@masmetros.com.co',
);
$launch_log = array(
    'equipo@masmetros.com.co' => array( 'status'=>'sent', 'sent_at'=>'2026-11-06T15:00:00+00:00' ),
);

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_option( $name, $default = false ) {
    global $options, $launch_log;
    if ( 'mmc_options' === $name ) return array_merge( $default, $options );
    if ( 'mmc_launch_notice_delivery_20261106' === $name ) return $launch_log;
    return $default;
}
function wp_parse_args( $value, $defaults ) { return array_merge( $defaults, $value ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function remove_accents( $value ) { return $value; }

require __DIR__ . '/../mas-metros-cotizador.php';

function expect_launch( $condition, $label ) {
    if ( ! $condition ) throw new RuntimeException( 'FAIL: ' . $label );
    echo 'OK: ' . $label . PHP_EOL;
}

$plugin = new Mas_Metros_Cotizador();
$recipients_method = new ReflectionMethod( $plugin, 'launch_notice_recipients' );
$recipients_method->setAccessible( true );
$recipients = $recipients_method->invoke( $plugin );
expect_launch( 3 === count( $recipients ), 'combina correos comerciales y CC sin duplicados' );

$pending_method = new ReflectionMethod( $plugin, 'launch_notice_pending_recipients' );
$pending_method->setAccessible( true );
$pending = $pending_method->invoke( $plugin );
expect_launch( 2 === count( $pending ) && ! isset( $pending['equipo@masmetros.com.co'] ), 'un reintento excluye el aviso ya enviado' );

$html_method = new ReflectionMethod( $plugin, 'launch_notice_email_html' );
$html_method->setAccessible( true );
$html = $html_method->invoke( $plugin );
expect_launch( false !== strpos( $html, 'Más Metros' ) && false !== strpos( $html, 'AVISO OPERATIVO' ), 'usa la identidad visual de Más Metros' );
expect_launch( false !== strpos( $html, 'A partir de ahora' ) && false !== strpos( $html, '#b42318' ), 'destaca visualmente el inicio del nuevo flujo' );
expect_launch( false !== strpos( $html, 'archivo Excel' ) && false !== strpos( $html, 'nueva cotización' ), 'explica la transición desde Excel al correo automático' );

$source = file_get_contents( __DIR__ . '/../mas-metros-cotizador.php' );
expect_launch( false !== strpos( $source, "admin_post_mmc_send_launch_notice" ) && false !== strpos( $source, 'Enviar correo de inicio' ), 'registra la acción y muestra el botón temporal' );
expect_launch( false !== strpos( $source, 'Aviso de inicio · Nuevo flujo de cotizaciones Más Metros' ), 'define un asunto informativo claro' );

echo 'Todas las pruebas del aviso de inicio fueron completadas.' . PHP_EOL;
