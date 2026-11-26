<?php
// Contract test: batches send only records not previously copied to a recipient.
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );

$meta = array(); $transients = array(); $last_get_posts_args = array(); $mail_should_fail = false;
$emails = array();
$posts = array(
    (object) array( 'ID'=>501, 'post_date'=>'2026-11-01 09:00:00' ),
    (object) array( 'ID'=>502, 'post_date'=>'2026-11-01 10:00:00' ),
    (object) array( 'ID'=>503, 'post_date'=>'2026-11-01 11:00:00' ),
);

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_option( $name, $default = false ) { return $default; }
function wp_parse_args( $value, $defaults ) { return array_merge( $defaults, $value ); }
function get_post_meta( $id, $key, $single = true ) { global $meta; return $meta[ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { global $meta; $meta[ $id ][ $key ] = $value; return true; }
function get_posts( $args = array() ) { global $posts, $last_get_posts_args; $last_get_posts_args = $args; return $posts; }
function number_format_i18n( $value, $decimals = 0 ) { return number_format( $value, $decimals, ',', '.' ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function remove_accents( $value ) { return strtr( $value, array( 'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n','Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N' ) ); }
function wp_mail( $to, $subject, $message, $headers = array() ) { global $emails, $mail_should_fail; if ( $mail_should_fail ) throw new RuntimeException( 'Límite temporal del servidor de correo' ); $emails[] = compact( 'to', 'subject', 'message', 'headers' ); return true; }
function absint( $value ) { return abs( (int) $value ); }
function get_transient( $key ) { global $transients; return $transients[ $key ] ?? false; }
function set_transient( $key, $value, $seconds ) { global $transients; $transients[ $key ] = $value; return true; }
function delete_transient( $key ) { global $transients; unset( $transients[ $key ] ); return true; }

require __DIR__ . '/../mas-metros-cotizador.php';

function expect_batch( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( 'FAIL: ' . $label ); echo 'OK: ' . $label . PHP_EOL; }

$meta[501] = array(
    '_mm_quote'=>array( 'firstName'=>'Ana', 'lastName'=>'Prueba', 'email'=>'ana@ejemplo.com', 'phone'=>'+573001234567', 'service'=>'local', 'date'=>'2026-11-10', 'originCity'=>'Bogotá', 'originAddress'=>'Calle 1 #2-3', 'originNeighbourhood'=>'Chicó', 'originPropertyType'=>'house', 'originLift'=>'no', 'destinationCity'=>'Cali', 'destinationAddress'=>'Carrera 4 #5-6', 'destinationNeighbourhood'=>'Granada', 'destinationPropertyType'=>'apartment', 'destinationUnit'=>'1203', 'destinationFloor'=>'12', 'destinationLift'=>'yes', 'storageInterest'=>'yes', 'inventory'=>'{"mode":"manual","items":{"sofa":1,"cajas":4}}', 'volume'=>10, 'latitude'=>'4.6', 'longitude'=>'-74.1' ),
    '_mm_calculation'=>array( 'total'=>348300, 'reserve'=>69660, 'lines'=>array( array( 'name'=>'Mudanza local', 'amount'=>348300 ) ) ),
    '_mm_status'=>'new', '_mm_intent'=>'quote',
);
$meta[502] = $meta[501]; $meta[502]['_mm_quote']['firstName'] = 'Bruno';
$meta[503] = $meta[501]; $meta[503]['_mm_quote']['firstName'] = 'Carla';

$plugin = new Mas_Metros_Cotizador();
$recipient = 'pruebas@masmetros.com.co';
$marker = new ReflectionMethod( $plugin, 'quote_batch_marker' ); $marker->setAccessible( true );
$marker_key = $marker->invoke( $plugin, $recipient );
update_post_meta( 501, $marker_key, '2026-11-03T00:00:00+00:00' );
$next = new ReflectionMethod( $plugin, 'quote_batch_posts' ); $next->setAccessible( true );
$pending = $next->invoke( $plugin, $recipient, 3 );
expect_batch( count( $pending ) === 2 && 502 === $pending[0]->ID && 503 === $pending[1]->ID, 'omite las cotizaciones ya enviadas al mismo correo' );
expect_batch( 'date ID' === ( $last_get_posts_args['orderby'] ?? '' ) && 'ASC' === ( $last_get_posts_args['order'] ?? '' ) && 'publish' === ( $last_get_posts_args['post_status'] ?? '' ), 'consulta en tiempo real solo cotizaciones existentes, de la más antigua a la más nueva' );
$automatic_recipient = 'automatico@masmetros.com.co';
update_post_meta( 502, '_mm_quote_sales_notification_' . md5( $automatic_recipient ), '2026-11-03T12:00:00+00:00' );
$automatic_pending = $next->invoke( $plugin, $automatic_recipient, 3 );
expect_batch( 2 === count( $automatic_pending ) && 501 === $automatic_pending[0]->ID && 503 === $automatic_pending[1]->ID, 'reconoce las cotizaciones enviadas automáticamente y no las duplica en recuperación' );
$counts_method = new ReflectionMethod( $plugin, 'quote_batch_counts' ); $counts_method->setAccessible( true );
$fresh_counts = $counts_method->invoke( $plugin, 'nuevo@masmetros.com.co' );
expect_batch( 0 === $fresh_counts['sent'] && 3 === $fresh_counts['pending'] && 3 === $fresh_counts['total'], 'un destinatario nuevo comienza con cero enviadas y el total actual pendiente' );

$message = new ReflectionMethod( $plugin, 'quote_batch_message' ); $message->setAccessible( true );
$html = $message->invoke( $plugin, $pending[0] );
expect_batch( false !== strpos( $html, 'Bruno') && false !== strpos( $html, 'Mudanza local' ) && false !== strpos( $html, 'Sofá / sala' ) && false !== strpos( $html, 'Apartamento / unidad de destino' ) && false !== strpos( $html, '1203' ), 'cada correo de lote incluye los datos completos de la cotización' );
expect_batch( $plugin->send_transactional_email( $recipient, 'Copia de cotización MM-00502 · Más Metros', $html ), 'envía el correo de prueba mediante el remitente transaccional' );
expect_batch( count( $emails ) === 1 && in_array( 'From: Más Metros <cotizar@masmetros.com.co>', $emails[0]['headers'], true ), 'mantiene el remitente autenticable del plugin' );
$run = new ReflectionMethod( $plugin, 'process_quote_batch' ); $run->setAccessible( true );
$cc = 'copia@masmetros.com.co';
$result = $run->invoke( $plugin, $recipient, 3, 77, $cc );
expect_batch( 2 === $result['sent'] && 3 === $result['sent_total'] && 3 === $result['total'] && 0 === $result['remaining'] && 2 === count( $result['tickets'] ), 'procesa el lote completo y conserva el progreso acumulado para la barra de carga' );
expect_batch( 3 === count( $emails ), 'envía una copia individual por cada cotización del lote automático' );
expect_batch( ! empty( $meta[502]['_mm_email_delivery_log'] ) && ! empty( $meta[503]['_mm_email_delivery_log'] ), 'guarda por cotización el destinatario, canal y fecha del envío' );
expect_batch( in_array( 'Cc: ' . $cc, $emails[1]['headers'], true ) && in_array( 'Cc: ' . $cc, $emails[2]['headers'], true ), 'adjunta el correo opcional como copia CC en cada mensaje del lote' );
$cc_counts = $counts_method->invoke( $plugin, $cc );
expect_batch( 2 === $cc_counts['sent'] && 1 === $cc_counts['pending'], 'registra también el historial de la cuenta que recibió la copia' );
$mail_should_fail = true;
$failed = $run->invoke( $plugin, 'fallos@masmetros.com.co', 3, 78 );
expect_batch( 0 === $failed['sent'] && 3 === count( $failed['errors'] ) && false !== strpos( $failed['errors'][0], 'Límite temporal' ), 'devuelve el motivo técnico cuando el servidor rechaza el correo' );

echo 'Todas las pruebas de lote fueron completadas.' . PHP_EOL;
