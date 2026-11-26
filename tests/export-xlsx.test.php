<?php
// Contract test: generated worksheet XML follows the element order Excel requires.
define( 'ABSPATH', __DIR__ );

$meta = array(
    950 => array(
        '_mm_quote' => array( 'firstName'=>'Prueba', 'lastName'=>'Excel', 'phone'=>'+573001234567', 'email'=>'excel@ejemplo.com', 'service'=>'local', 'originCity'=>'Bogotá', 'originAddress'=>'Calle 1 #2-3', 'destinationCity'=>'Cali', 'destinationAddress'=>'Carrera 4 #5-6', 'inventory'=>'{"mode":"manual","items":{"sofa":2}}', 'volume'=>10 ),
        '_mm_calculation' => array( 'total'=>348300, 'reserve'=>69660, 'lines'=>array( array( 'name'=>'Mudanza local', 'amount'=>348300 ) ) ),
        '_mm_status'=>'new', '_mm_intent'=>'quote',
    ),
);
$meta[951] = $meta[950];
$meta[951]['_mm_quote']['firstName'] = 'Segundo';

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function get_option( $name, $default = false ) { return $default; }
function wp_parse_args( $value, $defaults ) { return array_merge( $defaults, $value ); }
function get_post_meta( $id, $key, $single = true ) { global $meta; return $meta[ $id ][ $key ] ?? ''; }
function absint( $value ) { return abs( (int) $value ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function remove_accents( $value ) { return $value; }
function current_time( $format ) { return '2026-11-03 12:30'; }
function number_format_i18n( $value, $decimals = 0 ) { return number_format( $value, $decimals, ',', '.' ); }
function is_email( $value ) { return false !== filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function sanitize_email( $value ) { return filter_var( $value, FILTER_SANITIZE_EMAIL ); }

if ( ! class_exists( 'ZipArchive' ) ) {
    class ZipArchive {
        const CREATE = 1; const OVERWRITE = 8; public static $entries = array();
        public function open( $file, $flags = 0 ) { self::$entries = array(); return true; }
        public function addFromString( $name, $contents ) { self::$entries[ $name ] = $contents; return true; }
        public function close() { return true; }
    }
}

require __DIR__ . '/../mas-metros-cotizador.php';

function expect_xlsx( $condition, $label ) { if ( ! $condition ) throw new RuntimeException( 'FAIL: ' . $label ); echo 'OK: ' . $label . PHP_EOL; }

$plugin = new Mas_Metros_Cotizador();
$writer = new ReflectionMethod( $plugin, 'write_quotes_xlsx' ); $writer->setAccessible( true );
$post = (object) array( 'ID'=>950, 'post_date'=>'2026-11-03 12:00:00' );
$post_two = (object) array( 'ID'=>951, 'post_date'=>'2026-11-03 12:05:00' );
expect_xlsx( $writer->invoke( $plugin, array( $post, $post_two ), sys_get_temp_dir() . '/mmc-export.xlsx' ), 'genera el paquete XLSX' );
$sheet = ZipArchive::$entries['xl/worksheets/sheet1.xml'] ?? '';
expect_xlsx( false !== strpos( $sheet, '<autoFilter' ) && false !== strpos( $sheet, '<mergeCells' ) && strpos( $sheet, '<autoFilter' ) < strpos( $sheet, '<mergeCells' ), 'ubica el filtro antes de las celdas combinadas como requiere Excel' );
expect_xlsx( false !== strpos( ZipArchive::$entries['xl/workbook.xml'] ?? '', 'Cotizaciones' ) && false !== strpos( ZipArchive::$entries['xl/worksheets/sheet2.xml'] ?? '', 'Inventario por cotización' ), 'incluye las hojas Cotizaciones e Inventario' );
$inventory = ZipArchive::$entries['xl/worksheets/sheet2.xml'] ?? '';
$styles = ZipArchive::$entries['xl/styles.xml'] ?? '';
expect_xlsx( false !== strpos( $inventory, '<c r="B6" s="9"><v>951</v></c>' ) && false !== strpos( $inventory, '<c r="G6" s="9"><v>2</v></c>' ), 'los identificadores y cantidades alternas conservan formato numérico sin símbolo de moneda' );
expect_xlsx( false !== strpos( $inventory, 'Detalle / observaciones' ) && false === strpos( $inventory, 'Modo de captura' ), 'la hoja Inventario usa columnas simples y elimina duplicados visuales' );
expect_xlsx( false !== strpos( $styles, 'FF2E5B7C' ) && false === strpos( $styles, 'FFFF6200' ), 'usa encabezados azules sin el naranja anterior' );
echo 'Todas las pruebas de exportación XLSX fueron completadas.' . PHP_EOL;
