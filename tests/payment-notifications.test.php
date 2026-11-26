<?php
// Contract test: a confirmed WooCommerce payment must notify both the client
// and the commercial inbox exactly once.
define( 'ABSPATH', __DIR__ );

$actions = array();
$meta = array();
$emails = array();
$options = array(
    'mmc_options' => array(
        'payments_enabled' => '1',
        'sales_notification_email' => 'cotizar@masmetros.com.co',
        'sales_notification_emails' => 'cotizar@masmetros.com.co, operaciones@masmetros.com.co',
    ),
);

function add_action( $name, $callback ) { global $actions; $actions[ $name ] = $callback; }
function add_filter() {}
function add_shortcode() {}
function get_option( $name, $default = false ) { global $options; return $options[ $name ] ?? $default; }
function wp_parse_args( $value, $defaults ) { return array_merge( $defaults, $value ); }
function get_post_meta( $id, $key, $single = true ) { global $meta; return $meta[ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { global $meta; $meta[ $id ][ $key ] = $value; return true; }
function get_post_type( $id ) { global $meta; return isset( $meta[ $id ] ) ? 'mm_quote' : null; }
function absint( $value ) { return abs( (int) $value ); }
function number_format_i18n( $value, $decimals = 0 ) { return number_format( $value, $decimals, ',', '.' ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function wp_mail( $to, $subject, $message, $headers = array() ) {
    global $emails;
    $emails[] = compact( 'to', 'subject', 'message', 'headers' );
    return true;
}

class WC_Order {
    private $id = 9020;
    private $status = 'processing';
    private $meta = array();
    private $total = 85800;
    private $billing_email = 'cliente@ejemplo.com';
    public function __construct( $meta ) { $this->meta = $meta; }
    public function get_id() { return $this->id; }
    public function get_order_number() { return (string) $this->id; }
    public function get_status() { return $this->status; }
    public function is_paid() { return in_array( $this->status, array( 'processing', 'completed' ), true ); }
    public function get_meta( $key, $single = true ) { return $this->meta[ $key ] ?? ''; }
    public function update_meta_data( $key, $value ) { $this->meta[ $key ] = $value; }
    public function get_billing_email() { return $this->billing_email; }
    public function get_total() { return $this->total; }
    public function save() {}
}

require __DIR__ . '/../mas-metros-cotizador.php';

function expect_true( $condition, $label ) {
    if ( ! $condition ) throw new RuntimeException( 'FAIL: ' . $label );
    echo 'OK: ' . $label . PHP_EOL;
}

$quote_id = 811;
$meta[ $quote_id ] = array(
    '_mm_quote' => array(
        'firstName' => 'Iván',
        'lastName' => 'Prueba',
        'email' => 'cliente@ejemplo.com',
        'phone' => '+573001234567',
        'service' => 'local',
        'originCity' => 'Bogotá',
        'destinationCity' => 'Cali',
    ),
    '_mm_calculation' => array(
        'total' => 429000,
        'reserve' => 85800,
        'balance' => 343200,
    ),
);

$order = new WC_Order( array( '_mm_quote_id' => $quote_id, '_mm_ticket' => 'MM-00811' ) );
$bridge = $actions['woocommerce_order_status_changed'][0];
$bridge->order_status_changed( $order->get_id(), 'pending', 'processing', $order );

expect_true( 'paid' === get_post_meta( $quote_id, '_mm_payment_status', true ), 'el pago aprobado actualiza la cotización' );
expect_true( 3 === count( $emails ), 'envía un correo al cliente y uno a cada destinatario comercial' );
expect_true( 'cliente@ejemplo.com' === $emails[0]['to'], 'el comprobante llega al correo del cliente' );
expect_true( 'cotizar@masmetros.com.co' === $emails[1]['to'], 'ventas recibe la notificación configurada' );
expect_true( 'operaciones@masmetros.com.co' === $emails[2]['to'], 'admite un segundo correo comercial configurable' );
expect_true( in_array( 'From: Más Metros <cotizar@masmetros.com.co>', $emails[0]['headers'], true ), 'el comprobante de pago usa el remitente configurado' );
expect_true( false !== strpos( $emails[0]['message'], '$85.800 COP' ) && false !== strpos( $emails[0]['message'], '$343.200 COP' ), 'el cliente ve el anticipo pagado y el saldo pendiente' );
expect_true( false !== strpos( $emails[1]['message'], 'Bogotá' ) && false !== strpos( $emails[1]['message'], 'Cali' ), 'ventas recibe los datos operativos de la reserva' );

$bridge->order_status_changed( $order->get_id(), 'processing', 'completed', $order );
expect_true( 3 === count( $emails ), 'un segundo aviso de WooCommerce no duplica los correos' );

echo 'Todas las pruebas de notificaciones fueron completadas.' . PHP_EOL;
