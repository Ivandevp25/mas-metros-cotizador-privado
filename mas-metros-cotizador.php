<?php
/**
 * Plugin Name: Más Metros Cotizador
 * Description: Cotizador de mudanzas y bodegas para Más Metros. Incluye shortcodes, panel de solicitudes y tarifario editable.
 * Version: 0.5.27
 * Author: Más Metros
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: mas-metros-cotizador
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Mas_Metros_Cotizador {
    const VERSION = '0.5.27';
    const OPTION  = 'mmc_options';
    const TARIFFS = 'mmc_tariffs';
    const LAUNCH_NOTICE_LOG = 'mmc_launch_notice_delivery_20261106';
    const LEGACY_WHATSAPP = '573000000000';
    const OFFICIAL_WHATSAPP = '573102585050';

    private $payments;
    private $last_mail_error = '';

    public function __construct() {
        add_action( 'init', array( $this, 'maybe_upgrade' ), 1 );
        add_action( 'init', array( $this, 'register_quote_type' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
        add_action( 'admin_menu', array( $this, 'admin_menu' ) );
        add_action( 'admin_post_mmc_save_options', array( $this, 'save_options' ) );
        add_action( 'admin_post_mmc_import_tariff', array( $this, 'import_tariff' ) );
        add_action( 'admin_post_mmc_export_quotes', array( $this, 'export_quotes' ) );
        add_action( 'admin_post_mmc_send_quote_batch', array( $this, 'send_quote_batch' ) );
        add_action( 'admin_post_mmc_send_pending_quote_recipients', array( $this, 'send_pending_quote_recipients' ) );
        add_action( 'admin_post_mmc_send_launch_notice', array( $this, 'send_launch_notice' ) );
        add_action( 'wp_ajax_mmc_send_quote_batch', array( $this, 'ajax_send_quote_batch' ) );
        add_action( 'wp_ajax_mmc_quote_batch_status', array( $this, 'ajax_quote_batch_status' ) );
        add_action( 'wp_ajax_mmc_recent_quote_delivery', array( $this, 'ajax_recent_quote_delivery' ) );
        add_action( 'admin_notices', array( $this, 'quote_batch_notice' ) );
        add_action( 'admin_footer-edit.php', array( $this, 'recent_quote_delivery_panel' ) );
        add_action( 'wp_mail_failed', array( $this, 'capture_mail_error' ) );
        add_action( 'wp_ajax_mmc_submit_quote', array( $this, 'submit_quote' ) );
        add_action( 'wp_ajax_nopriv_mmc_submit_quote', array( $this, 'submit_quote' ) );
        add_action( 'wp_ajax_mmc_update_intent', array( $this, 'update_intent' ) );
        add_action( 'wp_ajax_nopriv_mmc_update_intent', array( $this, 'update_intent' ) );
        add_action( 'admin_head', array( $this, 'priority_styles' ) );
        add_filter( 'post_class', array( $this, 'priority_row' ), 10, 3 );
        add_action( 'manage_mm_quote_posts_columns', array( $this, 'quote_columns' ) );
        add_action( 'manage_mm_quote_posts_custom_column', array( $this, 'quote_column_content' ), 10, 2 );
        add_action( 'add_meta_boxes', array( $this, 'quote_metabox' ) );
        add_action( 'save_post_mm_quote', array( $this, 'save_quote_status' ) );
        $this->payments = new MMC_WooCommerce_Payments( $this );
        add_shortcode( 'mas_metros_cotizador', array( $this, 'shortcode_simple' ) );
        for ( $i = 1; $i <= 4; $i++ ) {
            add_shortcode( 'mas_metros_cotizador_diseno_' . $i, function() use ( $i ) { return $this->render( $i, true ); } );
        }
    }

    public static function defaults() {
        return array(
            'whatsapp'       => '573102585050',
            'privacy_url'    => '',
            'web_discount'   => 0.10,
            'reserve_rate'   => 0.20,
            'payments_enabled' => '0',
            // 0.5.27 · Modo solo captura: el cliente envía sus datos sin ver cálculos,
            // precios ni pagos. Encendido por defecto mientras se corrigen los cálculos.
            'capture_mode'     => '1',
            'payment_mode'     => 'reserve',
            'payment_minimum'  => 1500,
            'sales_notification_email' => 'cotizar@masmetros.com.co',
            'sales_notification_emails' => 'cotizar@masmetros.com.co',
            'sales_notification_cc' => '',
            'email_from_name' => 'Más Metros',
            'email_from_email' => 'cotizar@masmetros.com.co',
            'email_reply_to' => 'cotizar@masmetros.com.co',
            'payment_success_title' => '¡Pago aprobado!',
            'payment_success_message' => 'Tu reserva fue registrada correctamente. En breve un asesor de Más Metros se comunicará contigo para confirmar los detalles.',
            'colors'         => array( 'navy' => '#122F4B', 'orange' => '#E55200', 'white' => '#FFFFFF', 'grey' => '#F1F3F7' ),
            'profiles'       => array(
                1 => array( 'badge' => 'Lo más usado', 'title' => 'Un estimado en 30 segundos.', 'subtitle' => 'Cuéntanos el origen, el destino y el tamaño. Un asesor confirma el precio final.' ),
                2 => array( 'badge' => 'Mudanzas sin complicaciones', 'title' => 'Cotiza tu mudanza.', 'subtitle' => 'Recibe una propuesta basada en tu servicio e inventario.' ),
                3 => array( 'badge' => 'Bodegas y logística', 'title' => 'Calcula tu espacio ideal.', 'subtitle' => 'Encuentra una solución a la medida de tus necesidades.' ),
                4 => array( 'badge' => 'Atención personalizada', 'title' => 'Planea tu próximo traslado.', 'subtitle' => 'Un asesor de Más Metros confirmará todos los detalles.' ),
            ),
        );
    }

    public static function default_tariffs() {
        return array(
            'local' => array(
                'bogota' => array( 10 => array( 'standard' => 38700, 'plus' => 47700 ), 15 => array( 'standard' => 35100, 'plus' => 41400 ), 20 => array( 'standard' => 31500, 'plus' => 36000 ), 30 => array( 'standard' => 24300, 'plus' => 28800 ), 40 => array( 'standard' => 24300, 'plus' => 28800 ) ),
                'other'  => array( 10 => array( 'standard' => 47700, 'plus' => 56700 ), 15 => array( 'standard' => 44100, 'plus' => 50400 ), 20 => array( 'standard' => 40500, 'plus' => 45000 ), 30 => array( 'standard' => 33300, 'plus' => 37800 ), 40 => array( 'standard' => 37800, 'plus' => 37800 ) ),
            ),
            'national' => array( 1 => array( 'base' => 1170000, 'per_m3' => 18000 ), 2 => array( 'base' => 1530000, 'per_m3' => 31500 ), 3 => array( 'base' => 1710000, 'per_m3' => 31500 ), 4 => array( 'base' => 2070000, 'per_m3' => 45000 ), 5 => array( 'base' => 2880000, 'per_m3' => 58500 ), 6 => array( 'base' => 4050000, 'per_m3' => 40500 ), 7 => array( 'base' => 4455000, 'per_m3' => 40500 ) ),
            'storage' => array(
                'bogota' => array( 1 => 85500, 2 => 108000, 3 => 135000, 5 => 171000, 6 => 205200, 7 => 239400, 8 => 273600, 10 => 306000, 15 => 405000, 20 => 450000, 25 => 562500, 30 => 675000, 35 => 724500, 40 => 828000, 45 => 931500, 50 => 1035000, 55 => 1138500, 60 => 1242000, 65 => 1345500, 70 => 1449000, 80 => 1656000, 90 => 1863000, 100 => 2070000, 150 => 3105000, 175 => 3622500 ),
                'barranquilla' => array( 2 => 125000, 3 => 160000, 5 => 220000, 7 => 280000, 10 => 380000, 15 => 555000, 20 => 600000, 25 => 690000, 30 => 830000, 35 => 930000, 40 => 1060000, 45 => 1190000, 50 => 1320000, 55 => 1450000, 60 => 1590000 ),
                'cali' => array( 2 => 108000, 5 => 225000, 10 => 324000, 15 => 405000, 20 => 450000, 25 => 562500, 30 => 675000, 35 => 724500, 40 => 828000, 45 => 931500 ),
                'medellin' => array( 2 => 117000, 10 => 342000, 15 => 513000, 20 => 630000, 25 => 675000, 30 => 810000, 35 => 945000, 40 => 1080000, 45 => 1215000, 50 => 1350000, 60 => 1620000, 70 => 1890000 ),
            ),
            'extras' => array(
                array( 'id' => 'contenedor_varios_bogota', 'name' => 'Contenedor plástico para varios', 'city' => 'bogota', 'unit' => 20700 ),
                array( 'id' => 'contenedor_delicado_bogota', 'name' => 'Contenedor plástico para delicados', 'city' => 'bogota', 'unit' => 24300 ),
                array( 'id' => 'contenedor_varios_otros', 'name' => 'Contenedor plástico para varios', 'city' => 'other', 'unit' => 27000 ),
                array( 'id' => 'contenedor_delicado_otros', 'name' => 'Contenedor plástico para delicados', 'city' => 'other', 'unit' => 28800 ),
                array( 'id' => 'caja_varios_bogota', 'name' => 'Caja de cartón para varios', 'city' => 'bogota', 'unit' => 24300 ),
                array( 'id' => 'caja_delicado_bogota', 'name' => 'Caja de cartón para delicados', 'city' => 'bogota', 'unit' => 28800 ),
                array( 'id' => 'auxiliar_bogota', 'name' => 'Auxiliar adicional', 'city' => 'bogota', 'unit' => 162000 ),
                array( 'id' => 'auxiliar_nacional', 'name' => 'Auxiliar adicional nacional', 'city' => 'national', 'unit' => 225000 ),
                array( 'id' => 'parada', 'name' => 'Parada adicional (hasta 5 km)', 'city' => 'all', 'unit' => 180000 ),
            ),
            'zones' => array(
                1 => array( 'La Vega', 'Sibaté', 'Ubaté', 'La Mesa', 'Fusagasugá', 'Villeta', 'Chiquinquirá' ),
                2 => array( 'Duitama', 'Sogamoso', 'Tunja', 'Ibagué', 'Guaduas', 'Anapoima', 'Flandes', 'Villa de Leyva', 'Girardot', 'Melgar', 'Paipa' ),
                3 => array( 'La Dorada', 'Puerto Boyacá', 'Monterrey', 'Acacías', 'Restrepo', 'Granada', 'Puerto López', 'Neiva', 'Villavicencio' ),
                4 => array( 'Medellín', 'Cali', 'Buga', 'Cartago', 'Palmira', 'Tuluá', 'Yumbo', 'Rionegro', 'Itagüí', 'Armenia', 'Manizales', 'Pereira', 'Bucaramanga', 'San Gil', 'Yopal', 'Aguazul' ),
                5 => array( 'Cúcuta', 'Santander de Quilichao', 'Jamundí', 'Girardota', 'Barrancabermeja', 'Puerto Gaitán', 'Buenaventura', 'Popayán', 'Florencia', 'Garzón' ),
                6 => array( 'Barranquilla', 'Cartagena', 'Santa Marta', 'Aguachica', 'Valledupar', 'Pasto', 'Arauca', 'Carepa', 'Apartadó', 'Chigorodó', 'Quibdó', 'Coveñas', 'Cereté', 'Montería', 'Sincelejo', 'Turbo' ),
                7 => array( 'Magangué', 'Mocoa', 'Ipiales', 'Necoclí', 'Pitalito', 'Maicao', 'Riohacha' ),
            ),
        );
    }

    private function options() {
        $saved_options = get_option( self::OPTION, array() );
        if ( ! is_array( $saved_options ) ) $saved_options = array();
        $options = wp_parse_args( $saved_options, self::defaults() );
        // La instalación puede conservar el número de prueba en la base de datos
        // aunque el valor predeterminado del plugin ya sea el oficial.
        $options['whatsapp'] = $this->normalize_whatsapp( $options['whatsapp'] ?? '' );
        // La decisión comercial vigente es cobrar exclusivamente el anticipo
        // del 20 %. No se acepta un importe total aunque una opción antigua
        // siga almacenada en la base de datos.
        $options['reserve_rate'] = 0.20;
        $options['payment_mode'] = 'reserve';
        $notification_value = array_key_exists( 'sales_notification_emails', $saved_options ) ? $saved_options['sales_notification_emails'] : ( $options['sales_notification_email'] ?? '' );
        $recipients = $this->normalize_notification_emails( $notification_value );
        if ( ! $recipients ) $recipients = array( self::defaults()['sales_notification_email'] );
        $options['sales_notification_emails'] = implode( ', ', $recipients );
        $cc_value = array_key_exists( 'sales_notification_cc', $saved_options ) ? $saved_options['sales_notification_cc'] : '';
        $options['sales_notification_cc'] = implode( ', ', $this->normalize_notification_emails( $cc_value ) );
        // Se conserva este valor para instalaciones anteriores y extensiones externas.
        $options['sales_notification_email'] = $recipients[0];
        foreach ( array( 'email_from_email', 'email_reply_to' ) as $field ) {
            if ( ! is_email( $options[ $field ] ?? '' ) ) {
                $options[ $field ] = $options['sales_notification_email'];
            }
        }
        $options['email_from_name'] = sanitize_text_field( $options['email_from_name'] ?? self::defaults()['email_from_name'] );
        if ( ! $options['email_from_name'] ) $options['email_from_name'] = self::defaults()['email_from_name'];
        return $options;
    }

    /**
     * Sustituye exclusivamente el marcador de pruebas. Los demás números de
     * WhatsApp se conservan sin cambios porque pueden pertenecer a otros flujos.
     */
    private function normalize_whatsapp( $value ) {
        $value  = sanitize_text_field( (string) $value );
        $digits = preg_replace( '/\D+/', '', $value );
        return self::LEGACY_WHATSAPP === $digits ? self::OFFICIAL_WHATSAPP : $value;
    }

    /** Migra de forma idempotente el ajuste antiguo guardado en WordPress. */
    public function maybe_upgrade() {
        $saved = get_option( self::OPTION, array() );
        if ( is_array( $saved ) && array_key_exists( 'whatsapp', $saved ) ) {
            $normalized = $this->normalize_whatsapp( $saved['whatsapp'] );
            if ( $normalized !== $saved['whatsapp'] ) {
                $saved['whatsapp'] = $normalized;
                update_option( self::OPTION, $saved );
            }
        }
        if ( self::VERSION !== get_option( 'mmc_plugin_version', '' ) ) {
            update_option( 'mmc_plugin_version', self::VERSION, false );
        }
    }

    private function normalize_notification_emails( $value ) {
        $emails = array();
        foreach ( preg_split( '/[\s,;]+/', (string) $value ) as $email ) {
            $email = sanitize_email( $email );
            if ( is_email( $email ) && ! in_array( strtolower( $email ), array_map( 'strtolower', $emails ), true ) ) $emails[] = $email;
        }
        return $emails;
    }

    /** Direcciones del equipo que reciben cotizaciones y confirmaciones de pago. */
    public function notification_recipients() {
        return $this->normalize_notification_emails( $this->options()['sales_notification_emails'] ?? '' );
    }

    /** Copias comerciales que reciben los avisos automáticos. */
    public function commercial_cc_recipients() {
        return $this->normalize_notification_emails( $this->options()['sales_notification_cc'] ?? '' );
    }

    public function commercial_cc_for( $recipient ) {
        $primary = strtolower( trim( (string) $recipient ) );
        return array_values( array_filter( $this->commercial_cc_recipients(), function( $copy ) use ( $primary ) { return strtolower( $copy ) !== $primary; } ) );
    }
    private function tariffs() { return get_option( self::TARIFFS, self::default_tariffs() ); }

    private function city_catalog() {
        $centers = json_decode( file_get_contents( __DIR__ . '/data/city-centers.json' ), true );
        if ( ! is_array( $centers ) ) $centers = array();
        $tariffs = $this->tariffs();
        $storage = array();
        $names = array( 'bogota' => 'Bogotá', 'medellin' => 'Medellín', 'cali' => 'Cali', 'barranquilla' => 'Barranquilla' );
        foreach ( $this->storage_products() as $product ) {
            $name = $names[ $product['city'] ?? '' ] ?? '';
            if ( $name && ! in_array( $name, $storage, true ) ) $storage[] = $name;
        }
        $routes = array();
        foreach ( (array) ( $tariffs['zones'] ?? array() ) as $zone => $cities ) {
            if ( ! isset( $tariffs['national'][ $zone ] ) ) continue;
            foreach ( (array) $cities as $city ) {
                if ( is_string( $city ) && $city && ! in_array( $city, $storage, true ) && ! in_array( $city, $routes, true ) ) $routes[] = $city;
            }
        }
        return array( 'storage' => $storage, 'routes' => $routes, 'centers' => $centers );
    }

    /** Capacidades que el área comercial retiró de la oferta pública. */
    private function excluded_storage_sizes() {
        return array( 1, 2, 4, 5, 6, 8, 9, 45, 55, 75 );
    }

    /**
     * El catálogo fuente se conserva para auditoría, pero solo las capacidades
     * habilitadas llegan al cotizador y a los cálculos de precio.
     */
    private function storage_products() {
        static $products = null;
        if ( null !== $products ) return $products;
        $catalog = json_decode( file_get_contents( __DIR__ . '/data/storage-2026.json' ), true );
        $excluded = $this->excluded_storage_sizes();
        $products = array_values( array_filter( (array) ( $catalog['products'] ?? array() ), function( $product ) use ( $excluded ) {
            return is_array( $product ) && ! in_array( absint( $product['volume'] ?? 0 ), $excluded, true );
        } ) );
        return $products;
    }

    private function insurance_rule( $service ) {
        $rules = array(
            'local'   => array( 'rate' => 0.007, 'label' => 'Mudanza local' ),
            'national'=> array( 'rate' => 0.01,  'label' => 'Mudanza nacional' ),
            'storage' => array( 'rate' => 0.003, 'label' => 'Bodega' ),
        );
        return $rules[ $service ] ?? null;
    }

    /**
     * Muestra una distribución operativa sin alterar el valor comercial ya
     * definido por el tarifario. Ningún vehículo supera 38 m³.
     */
    private function vehicle_plan( $service, $volume ) {
        if ( ! in_array( $service, array( 'local', 'national' ), true ) || $volume <= 0 ) return null;
        $capacity = 38.0;
        $remaining = (float) $volume;
        $loads = array();
        while ( $remaining > 0.0001 ) {
            $load = min( $capacity, $remaining );
            $loads[] = round( $load, 1 );
            $remaining -= $load;
        }
        return array( 'count' => count( $loads ), 'capacity' => $capacity, 'loads' => $loads );
    }

    public function register_quote_type() {
        register_post_type( 'mm_quote', array( 'labels' => array( 'name' => 'Cotizaciones', 'singular_name' => 'Cotización' ), 'public' => false, 'show_ui' => true, 'show_in_menu' => false, 'supports' => array( 'title' ), 'capability_type' => 'post' ) );
    }

    public function register_assets() {
        wp_register_style( 'mmc-phone', 'https://cdn.jsdelivr.net/npm/intl-tel-input@25.2.1/build/css/intlTelInput.css', array(), '25.2.1' );
        wp_register_script( 'mmc-phone', 'https://cdn.jsdelivr.net/npm/intl-tel-input@25.2.1/build/js/intlTelInputWithUtils.min.js', array(), '25.2.1', true );
        wp_register_style( 'mmc-font', plugins_url( 'assets/fonts.css', __FILE__ ), array(), self::VERSION );
        wp_register_style( 'mmc-reference', plugins_url( 'assets/reference.css', __FILE__ ), array( 'mmc-font', 'mmc-phone' ), self::VERSION );
        wp_register_style( 'mmc-quotation', plugins_url( 'assets/quotation.css', __FILE__ ), array( 'mmc-reference' ), self::VERSION );
        wp_register_style( 'mmc-style', plugins_url( 'assets/integration.css', __FILE__ ), array( 'mmc-reference', 'mmc-quotation' ), self::VERSION );
        wp_register_style( 'mmc-responsive', plugins_url( 'assets/responsive.css', __FILE__ ), array( 'mmc-style' ), self::VERSION );
        wp_register_style( 'mmc-hero', plugins_url( 'assets/hero.css', __FILE__ ), array( 'mmc-responsive' ), self::VERSION );
        wp_register_style( 'mmc-capture', plugins_url( 'assets/capture.css', __FILE__ ), array( 'mmc-responsive' ), self::VERSION );
        wp_register_script( 'mmc-bridge', plugins_url( 'assets/bridge.js', __FILE__ ), array( 'mmc-phone' ), self::VERSION, true );
        wp_register_script( 'mmc-script', plugins_url( 'assets/wizard.js', __FILE__ ), array( 'mmc-bridge' ), self::VERSION, true );
    }

    public function shortcode_simple() { return $this->render( 1, false ); }

    private function render( $profile_id, $with_shell ) {
        $this->register_assets();
        wp_enqueue_style( 'mmc-responsive' ); wp_enqueue_script( 'mmc-script' );
        if ( $with_shell ) wp_enqueue_style( 'mmc-hero' );
        $options = $this->options(); $profile = $options['profiles'][ $profile_id ]; $city_catalog = $this->city_catalog();
        $capture_mode = $this->capture_mode();
        $client_tariffs = $this->tariffs();
        if ( $capture_mode ) {
            // En modo solo captura el navegador no recibe tarifas: solo el nombre y la
            // ciudad de cada servicio adicional, para poder listarlos sin precio.
            $client_extras = array();
            foreach ( (array) ( $client_tariffs['extras'] ?? array() ) as $extra ) {
                $client_extras[] = array( 'id' => $extra['id'] ?? '', 'name' => $extra['name'] ?? '', 'city' => $extra['city'] ?? 'all' );
            }
            $client_tariffs = array( 'extras' => $client_extras );
        }
        wp_enqueue_style( 'mmc-capture' );
        wp_localize_script( 'mmc-bridge', 'MMCData', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'mmc_submit_quote' ),
            'captureMode' => $capture_mode,
            'tariffs' => $client_tariffs,
            'cities' => $city_catalog,
            'options' => array(
                'whatsapp' => $options['whatsapp'],
                'privacyUrl' => $options['privacy_url'],
                'webDiscount' => $options['web_discount'],
                'reserveRate' => $options['reserve_rate'],
            ),
            'payment' => array(
                'enabled' => ! $capture_mode && '1' === (string) $options['payments_enabled'] && function_exists( 'WC' ),
                'mode' => in_array( $options['payment_mode'], array( 'reserve', 'full' ), true ) ? $options['payment_mode'] : 'reserve',
                'minimum' => max( 1500, absint( $options['payment_minimum'] ) ),
                'successTitle' => $options['payment_success_title'],
                'successMessage' => $options['payment_success_message'],
            ),
        ) );
        ob_start();
        include __DIR__ . '/templates/calculator.php';
        return ob_get_clean();
    }

    public function submit_quote() {
        check_ajax_referer( 'mmc_submit_quote', 'nonce' );
        $raw = isset( $_POST['quote'] ) ? wp_unslash( $_POST['quote'] ) : array();
        if ( ! is_array( $raw ) ) wp_send_json_error( array( 'message' => 'Revisa tus datos.' ), 422 );
        $quote = $this->sanitize_quote( $raw );
        foreach(array('volume'=>10000,'insuredValue'=>100000000000,'porterDistance'=>100000) as $field=>$maximum) {
            if(!is_numeric($quote[$field]) && $quote[$field]!=='') wp_send_json_error(array('message'=>'Revisa los valores numéricos.'),422);
            if(!is_finite((float)$quote[$field]) || (float)$quote[$field]<0 || (float)$quote[$field]>$maximum) wp_send_json_error(array('message'=>'Revisa el volumen y los valores de servicios adicionales.'),422);
        }
        if ( ! is_email( $quote['email'] ) || ! preg_match('/^\\+[1-9][0-9]{6,14}$/', $quote['phone']) || $quote['privacy'] !== '1' || ! $quote['firstName'] || ! $quote['lastName'] || ! in_array($quote['service'],array('local','national','international','storage'),true) ) {
            wp_send_json_error( array( 'message' => 'Revisa el nombre, correo, teléfono y autorización de datos.' ), 422 );
        }
        $city_catalog = $this->city_catalog();
        $known_cities = array_merge( $city_catalog['storage'], $city_catalog['routes'] );
        $valid_destination = $quote['service'] === 'storage' || in_array( $quote['destinationCity'], $known_cities, true ) || ( $quote['service'] === 'international' && $quote['destinationCity'] === 'Destino internacional por confirmar' );
        if ( ! in_array( $quote['originCity'], $known_cities, true ) || ! $valid_destination || ( $quote['service'] === 'storage' && ! in_array( $quote['originCity'], $city_catalog['storage'], true ) ) ) {
            wp_send_json_error( array( 'message' => 'Selecciona una ciudad válida del tarifario para el origen y el destino.' ), 422 );
        }
        if ( ! $this->valid_location( $quote, 'origin' ) ) {
            wp_send_json_error( array( 'message' => 'Completa una dirección de origen válida, su barrio y los datos del apartamento cuando correspondan.' ), 422 );
        }
        if ( 'storage' !== $quote['service'] && ! $this->valid_location( $quote, 'destination' ) ) {
            wp_send_json_error( array( 'message' => 'Completa una dirección de destino válida, su barrio y los datos del apartamento cuando correspondan.' ), 422 );
        }
        $calc = $this->calculate( $quote );
        $capture_mode = $this->capture_mode();
        if ( $capture_mode ) {
            // El cálculo se conserva solo como referencia para el equipo y HubSpot.
            $calc['captureMode'] = true;
            $calc['referenceNote'] = self::CAPTURE_REFERENCE_NOTE;
        }
        $photos = $this->read_quote_photos();
        if ( is_wp_error( $photos ) ) wp_send_json_error( array( 'message' => $photos->get_error_message() ), 422 );
        $post_id = wp_insert_post( array( 'post_type' => 'mm_quote', 'post_status' => 'publish', 'post_title' => sprintf('MM-%s · %s %s',gmdate('Ymd-His'),$quote['firstName'],$quote['lastName']) ) );
        if ( ! $post_id || is_wp_error( $post_id ) ) wp_send_json_error( array( 'message' => 'No fue posible guardar tu solicitud.' ), 500 );
        $token = wp_generate_password(48,false,false);
        update_post_meta($post_id,'_mm_access_hash',hash('sha256',$token));
        update_post_meta( $post_id, '_mm_quote', $quote );
        update_post_meta( $post_id, '_mm_calculation', $calc );
        update_post_meta( $post_id, '_mm_status', 'new' );
        if ( $photos ) update_post_meta( $post_id, '_mm_photos', $photos );
        update_post_meta( $post_id, '_mm_hubspot_context', $this->hubspot_context( $quote ) );
        update_post_meta( $post_id, '_mm_intent', 'quote' );
        if ( $capture_mode ) update_post_meta( $post_id, '_mm_capture_mode', '1' );
        /**
         * Se ejecuta cuando la cotización ya tiene todos sus datos y archivos.
         * El conector Más Metros · HubSpot escucha este evento; el cotizador no
         * llama la API directamente para evitar contactos duplicados.
         */
        if ( function_exists( 'do_action' ) ) {
            do_action( 'mmc_quote_created', $post_id, $quote, $calc );
        }
        $this->send_quote_notifications( $post_id, $quote, $calc );
        wp_send_json_success( array(
            'id' => $post_id, 'token' => $token, 'ticket' => 'MM-' . str_pad( (string) $post_id, 5, '0', STR_PAD_LEFT ),
            // En modo solo captura el navegador no recibe ningún valor calculado.
            'calculation' => $capture_mode ? null : $calc,
            'captureMode' => $capture_mode,
        ) );
    }

    /** Conserva el contexto de atribución de la visita que originó el registro. */
    private function hubspot_context( $quote ) {
        $page_uri = ! empty( $quote['returnUrl'] ) ? $quote['returnUrl'] : wp_get_referer();
        if ( ! $page_uri ) $page_uri = home_url( '/calculadora/' );
        $context = array(
            'pageUri'  => esc_url_raw( $page_uri ),
            'pageName' => 'Más Metros · Cotizador',
        );
        if ( ! empty( $_COOKIE['hubspotutk'] ) ) {
            $context['hutk'] = sanitize_text_field( wp_unslash( $_COOKIE['hubspotutk'] ) );
        }
        return $context;
    }

    private function email_headers() {
        $options = $this->options();
        $name = trim( str_replace( array( "\r", "\n" ), '', (string) $options['email_from_name'] ) );
        $from = sanitize_email( $options['email_from_email'] );
        $reply_to = sanitize_email( $options['email_reply_to'] );
        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        if ( $name && is_email( $from ) ) $headers[] = 'From: ' . $name . ' <' . $from . '>';
        if ( is_email( $reply_to ) ) $headers[] = 'Reply-To: ' . $reply_to;
        return $headers;
    }

    /**
     * Todos los mensajes pasan por wp_mail para que el SMTP transaccional del
     * sitio pueda autenticarlos con el mismo dominio que aparece en From.
     */
    public function send_transactional_email( $recipient, $subject, $message, $cc = '' ) {
        if ( ! is_email( $recipient ) ) return false;
        $cc_list = is_array( $cc ) ? $cc : $this->normalize_notification_emails( $cc );
        $headers = $this->email_headers();
        foreach ( $cc_list as $copy_recipient ) if ( is_email( $copy_recipient ) && strtolower( $copy_recipient ) !== strtolower( $recipient ) ) $headers[] = 'Cc: ' . $copy_recipient;
        $this->last_mail_error = '';
        try {
            $sent = (bool) wp_mail( $recipient, $subject, $message, $headers );
        } catch ( Throwable $error ) {
            $this->last_mail_error = sanitize_text_field( $error->getMessage() );
            return false;
        }
        if ( ! $sent && ! $this->last_mail_error ) $this->last_mail_error = 'WordPress no pudo entregar el mensaje al servicio de correo.';
        return $sent;
    }

    public function capture_mail_error( $error ) {
        if ( is_wp_error( $error ) ) $this->last_mail_error = sanitize_text_field( $error->get_error_message() );
        elseif ( is_object( $error ) && method_exists( $error, 'getMessage' ) ) $this->last_mail_error = sanitize_text_field( $error->getMessage() );
    }

    private function transactional_email_html( $title, $intro, $details ) {
        $rows = '';
        foreach ( (array) $details as $label => $value ) {
            if ( '' === trim( (string) $value ) ) continue;
            $rows .= '<tr><td style="padding:11px 14px;border-bottom:1px solid #e7edf2;color:#637384;font-size:12px;font-weight:bold;letter-spacing:.1px;vertical-align:top;width:35%;">' . esc_html( $label ) . '</td><td style="padding:11px 14px;border-bottom:1px solid #e7edf2;color:#172b45;font-size:14px;line-height:1.5;word-break:break-word;">' . esc_html( $value ) . '</td></tr>';
        }
        return '<!doctype html><html lang="es"><body style="margin:0;background:#eef2f5;padding:28px 12px;font-family:Arial,Helvetica,sans-serif;color:#172b45;"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center"><table role="presentation" width="680" cellspacing="0" cellpadding="0" border="0" style="max-width:680px;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 18px rgba(19,48,76,.12);"><tr><td style="height:6px;background:#ff6200;font-size:0;line-height:0;">&nbsp;</td></tr><tr><td style="background:#13304c;padding:24px 30px;"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="color:#ffffff;font-size:23px;font-weight:bold;letter-spacing:.2px;">Más Metros</td><td align="right" style="color:#d9e5ee;font-size:11px;font-weight:bold;letter-spacing:1px;">COTIZACIÓN</td></tr></table></td></tr><tr><td style="padding:30px;"><h1 style="margin:0 0 12px;color:#13304c;font-size:24px;line-height:1.25;">' . esc_html( $title ) . '</h1><p style="margin:0 0 22px;color:#4c5f71;font-size:15px;line-height:1.6;">' . esc_html( $intro ) . '</p><div style="height:1px;background:#e7edf2;margin:0 0 20px;"></div><h2 style="margin:0 0 12px;color:#13304c;font-size:14px;letter-spacing:.5px;text-transform:uppercase;">Detalle de la solicitud</h2><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e1e8ee;border-radius:8px;border-collapse:separate;border-spacing:0;overflow:hidden;">' . $rows . '</table><p style="margin:24px 0 0;color:#788897;font-size:12px;line-height:1.55;">Mensaje automático de Más Metros. Para responder, utiliza la opción Responder de tu correo.</p></td></tr></table></td></tr></table></body></html>';
    }

    private function quote_full_details( $post_id, $quote, $calculation, $extra = array(), $audience = 'team' ) {
        $booking = $this->export_booking_status( $post_id );
        $ticket = 'MM-' . str_pad( (string) $post_id, 5, '0', STR_PAD_LEFT );
        $post = function_exists( 'get_post' ) ? get_post( $post_id ) : null;
        $inventory = array();
        foreach ( $this->export_inventory_items( $quote ) as $item ) $inventory[] = $item['quantity'] === '' ? $item['text'] : $item['quantity'] . ' × ' . $item['article'];
        $line_items = array();
        foreach ( (array) ( $calculation['lines'] ?? array() ) as $line ) $line_items[] = ( $line['name'] ?? '' ) . ( null !== ( $line['amount'] ?? null ) ? ' ($' . number_format_i18n( $line['amount'], 0 ) . ' COP)' : '' );
        $property = array( 'house'=>'Casa', 'apartment'=>'Apartamento' );
        $yes_no = function( $value ) { return 'yes' === $value ? 'Sí' : ( 'no' === $value ? 'No' : 'Sin información' ); };
        $origin = trim( ( $quote['originAddress'] ?? '' ) . ' · ' . ( $quote['originCity'] ?? '' ), ' ·' );
        $destination = 'storage' === ( $quote['service'] ?? '' ) ? 'Bodega por confirmar' : trim( ( $quote['destinationAddress'] ?? '' ) . ' · ' . ( $quote['destinationCity'] ?? '' ), ' ·' );
        $details = array(
            'Número de cotización' => $ticket,
            'Fecha de creación' => $post->post_date ?? '',
            'Estado de gestión' => $this->export_status_label( get_post_meta( $post_id, '_mm_status', true ) ?: 'new' ),
            'Tipo de cotización' => $booking['type'],
            'Estado de reserva' => $booking['reservation'],
            'Estado del pago' => $booking['payment'],
            'Cliente' => trim( ( $quote['firstName'] ?? '' ) . ' ' . ( $quote['lastName'] ?? '' ) ),
            'Correo del cliente' => $quote['email'] ?? '',
            'Teléfono' => $quote['phone'] ?? '',
            'Servicio' => $this->export_service_label( $quote['service'] ?? '' ),
            'Fecha solicitada' => $quote['date'] ?? '',
            'Dirección de origen' => $origin,
            'Barrio de origen' => $quote['originNeighbourhood'] ?? '',
            'Inmueble de origen' => $property[ $quote['originPropertyType'] ?? '' ] ?? '',
            'Apartamento / unidad de origen' => $quote['originUnit'] ?? '',
            'Piso de origen' => $quote['originFloor'] ?? '',
            'Ascensor de origen' => $yes_no( $quote['originLift'] ?? '' ),
            'Dirección de destino' => $destination,
            'Barrio de destino' => $quote['destinationNeighbourhood'] ?? '',
            'Inmueble de destino' => $property[ $quote['destinationPropertyType'] ?? '' ] ?? '',
            'Apartamento / unidad de destino' => $quote['destinationUnit'] ?? '',
            'Piso de destino' => $quote['destinationFloor'] ?? '',
            'Ascensor de destino' => $yes_no( $quote['destinationLift'] ?? '' ),
            'Interés en bodega' => $yes_no( $quote['storageInterest'] ?? '' ),
            'Inventario detallado' => $inventory ? implode( ' · ', $inventory ) : 'Sin detalle de inventario',
            'Volumen estimado' => isset( $quote['volume'] ) && '' !== $quote['volume'] ? $quote['volume'] . ' m³' : '',
            'Desglose estimado' => implode( ' · ', array_filter( $line_items ) ),
            'Total estimado' => empty( $calculation['needsAdvisor'] ) ? '$' . number_format_i18n( (float) ( $calculation['total'] ?? 0 ), 0 ) . ' COP' : 'Por confirmar con asesor',
            'Reserva estimada' => empty( $calculation['needsAdvisor'] ) ? '$' . number_format_i18n( (float) ( $calculation['reserve'] ?? 0 ), 0 ) . ' COP' : '',
            'Importe pagado' => $booking['amount'] ? '$' . number_format_i18n( (float) $booking['amount'], 0 ) . ' COP' : '',
            'Bodega seleccionada' => ! empty( $calculation['storage']['volume'] ) ? $calculation['storage']['volume'] . ' m³ / aprox. ' . ( $calculation['storage']['area'] ?? '' ) . ' m²' : '',
            'Latitud de origen' => $quote['latitude'] ?? '',
            'Longitud de origen' => $quote['longitude'] ?? '',
            'Latitud de destino' => $quote['destinationLatitude'] ?? '',
            'Longitud de destino' => $quote['destinationLongitude'] ?? '',
            'Notas del cliente' => $quote['notes'] ?? '',
        );
        foreach ( (array) $extra as $label => $value ) $details[ $label ] = $value;
        if ( get_post_meta( $post_id, '_mm_capture_mode', true ) ) {
            $price_rows = array( 'Desglose estimado', 'Total estimado', 'Reserva estimada', 'Bodega seleccionada', 'Estado de reserva', 'Estado del pago', 'Importe pagado' );
            if ( 'customer' === $audience ) {
                // Cotización en modo solo captura: el cliente nunca recibe valores calculados.
                foreach ( $price_rows as $label ) unset( $details[ $label ] );
            } else {
                $marked = array( 'Modo del cotizador' => self::CAPTURE_REFERENCE_NOTE );
                foreach ( $details as $label => $value ) {
                    if ( in_array( $label, array( 'Desglose estimado', 'Total estimado', 'Reserva estimada', 'Bodega seleccionada' ), true ) && '' !== trim( (string) $value ) ) {
                        $marked[ $label . ' (referencia, no confiable)' ] = $value;
                    } else {
                        $marked[ $label ] = $value;
                    }
                }
                $details = $marked;
            }
        }
        return $details;
    }

    /** Plantilla completa reutilizable por la confirmación, el equipo y los pagos. */
    public function quote_email_message( $post_id, $title, $intro, $extra = array(), $audience = 'team' ) {
        return $this->transactional_email_html( $title, $intro, $this->quote_full_details( $post_id, (array) get_post_meta( $post_id, '_mm_quote', true ), (array) get_post_meta( $post_id, '_mm_calculation', true ), $extra, $audience ) );
    }

    private function send_quote_notifications( $post_id, $quote, $calculation ) {
        $ticket = 'MM-' . str_pad( (string) $post_id, 5, '0', STR_PAD_LEFT );
        $customer_name = trim( ( $quote['firstName'] ?? '' ) . ' ' . ( $quote['lastName'] ?? '' ) );
        if ( ! get_post_meta( $post_id, '_mm_quote_customer_notification_sent', true ) && is_email( $quote['email'] ?? '' ) ) {
            $customer_intro = get_post_meta( $post_id, '_mm_capture_mode', true )
                ? 'Gracias por compartirnos tu información. Un asesor se comunicará contigo para continuar con tu cotización y brindarte una propuesta adecuada a tus necesidades.'
                : 'Recibimos tu solicitud correctamente. A continuación encontrarás el detalle registrado; un asesor confirmará el valor final y los datos operativos.';
            $message = $this->quote_email_message( $post_id, 'Confirmamos tu cotización', ( $customer_name ? 'Hola, ' . $customer_name . '. ' : '' ) . $customer_intro, array(), 'customer' );
            if ( $this->send_transactional_email( $quote['email'], 'Recibimos tu cotización ' . $ticket . ' · Más Metros', $message ) ) {
                update_post_meta( $post_id, '_mm_quote_customer_notification_sent', gmdate( 'c' ) );
                $this->record_quote_delivery( $post_id, $quote['email'], 'customer_automatic' );
            } else $this->record_quote_delivery_error( $post_id, $quote['email'], 'customer_automatic' );
        }
        foreach ( $this->notification_recipients() as $sales_email ) {
            $marker = '_mm_quote_sales_notification_' . md5( strtolower( $sales_email ) );
            if ( get_post_meta( $post_id, $marker, true ) ) continue;
            $message = $this->quote_email_message( $post_id, 'Nueva cotización recibida', 'Se generó una nueva cotización en el sitio web. Este informe contiene toda la información para realizar el seguimiento comercial.' );
            $commercial_cc = $this->commercial_cc_for( $sales_email );
            if ( $this->send_transactional_email( $sales_email, 'Nueva cotización ' . $ticket . ' · Más Metros', $message, $commercial_cc ) ) {
                update_post_meta( $post_id, $marker, gmdate( 'c' ) );
                update_post_meta( $post_id, '_mm_quote_sales_notification_sent', gmdate( 'c' ) );
                $this->record_quote_delivery( $post_id, $sales_email, 'commercial_automatic' );
                foreach ( $commercial_cc as $copy_recipient ) $this->record_quote_delivery( $post_id, $copy_recipient, 'commercial_automatic_cc' );
            } else $this->record_quote_delivery_error( $post_id, $sales_email, 'commercial_automatic' );
        }
    }

    public function calculate_for_payment( $quote ) {
        return $this->calculate( $quote );
    }

    public function payment_options() {
        return $this->options();
    }

    /** 0.5.27 · ¿Está activo el modo solo captura (sin precios ni pagos para el cliente)? */
    public function capture_mode() {
        $options = $this->options();
        return '1' === (string) ( $options['capture_mode'] ?? '1' );
    }

    /** Texto que acompaña los valores calculados en lo que recibe el equipo. */
    const CAPTURE_REFERENCE_NOTE = 'Referencia interna, no confiable. El cotizador está en modo solo captura: al cliente no se le mostraron precios ni se le ofreció pago.';

    public function update_intent() {
        check_ajax_referer('mmc_submit_quote','nonce');
        $id = absint($_POST['quote_id'] ?? 0);
        $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
        $hash = get_post_meta($id,'_mm_access_hash',true);
        if (!$id || get_post_type($id) !== 'mm_quote' || !is_string($hash) || !$hash || !hash_equals($hash,hash('sha256',$token))) wp_send_json_error(array('message'=>'No se pudo verificar esta cotización. Genera una nueva.'),403);
        $intent = is_string($_POST['intent'] ?? null) ? $_POST['intent'] : '';
        if (!in_array($intent,array('reserve','advisor','quote'),true)) wp_send_json_error(array('message'=>'Solicitud no válida.'),422);
        if ($intent === 'reserve' && $this->capture_mode()) wp_send_json_error(array('message'=>'Por ahora un asesor confirma cada cotización. Tu información ya quedó registrada.'),409);
        $previous = get_post_meta($id,'_mm_intent',true);
        // A later request for advice must never erase a reservation request.
        if ($intent === 'reserve' || ($previous !== 'reserve' && $intent !== 'quote')) {
            update_post_meta($id,'_mm_intent',$intent);
            update_post_meta($id,'_mm_intent_at',gmdate('c'));
        }
        $calc = get_post_meta($id,'_mm_calculation',true);
        if ($intent === 'reserve') {
            update_post_meta($id,'_mm_reserve_requested',!empty($calc['needsAdvisor']) ? null : $calc['reserve']);
        }
        wp_send_json_success(array('intent'=>get_post_meta($id,'_mm_intent',true),'message'=>$intent === 'reserve' ? 'Solicitud de reserva recibida. Un asesor te contactará con prioridad para confirmar la tarifa y coordinar el pago. No se ha cobrado nada.' : 'Tu solicitud quedó guardada. Un asesor se comunicará contigo.'));
    }

    public function priority_styles() {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== 'mm_quote') return;
        echo '<style>.mmc-intent{display:inline-block;padding:5px 9px;border-radius:5px;font-weight:600}.mmc-intent--reserve,.mmc-intent--payment{background:#fff0dc;color:#8a3e00;border:1px solid #f9a54a}.mmc-intent--paid{background:#e7f6ec;color:#146a36;border:1px solid #9ed5b0}.mmc-intent--advisor{background:#eaf2ff;color:#183c74}.mmc-priority td,.mmc-priority th{background:#fff8ee!important}.mmc-priority th{border-left:4px solid #ff6200}.mmc-status{padding:4px 8px;border-radius:4px}.mmc-status--new,.mmc-status--paid{background:#e7f6ec;color:#146a36}.mmc-status--contacted{background:#e7efff;color:#234d8e}.mmc-status--closed,.mmc-status--payment_failed,.mmc-status--refunded{background:#fde8e8;color:#9f2020}</style>';
    }

    public function priority_row($classes,$class,$post_id) {
        if ( is_admin() && get_post_type( $post_id ) === 'mm_quote' && in_array( get_post_meta( $post_id, '_mm_intent', true ), array( 'reserve', 'payment', 'paid' ), true ) ) $classes[] = 'mmc-priority';
        return $classes;
    }

    public function intent_label($id) {
        $intent = get_post_meta( $id, '_mm_intent', true );
        $labels = array(
            'reserve' => 'Quiere reservar · pago no iniciado',
            'payment' => 'Pedido creado · pago pendiente',
            'paid' => 'Pago aprobado',
            'advisor' => 'Solicita asesor',
            'quote' => 'Cotización generada',
        );
        return $labels[ $intent ] ?? 'Cotización generada';
    }

    private function read_quote_photos() {
        if ( empty( $_FILES['mmc_photos'] ) ) return array();
        $uploads = $_FILES['mmc_photos'];
        $photos = array(); $total = 0;
        if ( ! isset( $uploads['tmp_name'] ) || ! is_array( $uploads['tmp_name'] ) || count( $uploads['tmp_name'] ) > 6 ) return new WP_Error( 'photos', 'Puedes adjuntar hasta seis fotos.' );
        foreach ( $uploads['tmp_name'] as $category => $tmp ) {
            if ( ! is_scalar( $tmp ) || ! is_uploaded_file( $tmp ) || ( $uploads['error'][$category] ?? 1 ) !== UPLOAD_ERR_OK ) return new WP_Error( 'photos', 'No fue posible cargar una foto.' );
            $size = filesize( $tmp ); $total += $size;
            if ( $size > 3 * 1024 * 1024 || $total > 8 * 1024 * 1024 ) return new WP_Error( 'photos', 'Cada foto debe pesar hasta 3 MB, con 8 MB en total.' );
            $info = wp_getimagesize( $tmp );
            if ( ! $info || ! in_array( $info['mime'], array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) return new WP_Error( 'photos', 'Usa fotos JPG, PNG o WebP.' );
            $photos[ sanitize_key( $category ) ] = array( 'mime' => $info['mime'], 'data' => base64_encode( file_get_contents( $tmp ) ) );
        }
        return $photos;
    }

    public function inventory_detail_box( $post ) {
        $quote = get_post_meta( $post->ID, '_mm_quote', true );
        foreach ( array( 'destinationAddress'=>'Dirección destino', 'destinationCity'=>'Ciudad destino', 'destinationUnit'=>'Apartamento destino', 'destinationFloor'=>'Piso destino', 'destinationLift'=>'Ascensor destino', 'originNeighbourhood'=>'Barrio origen', 'destinationNeighbourhood'=>'Barrio destino', 'destinationLatitude'=>'Latitud destino', 'destinationLongitude'=>'Longitud destino', 'notes'=>'Notas', 'storageInterest'=>'Interés en bodega' ) as $field=>$label ) {
            if ( ! empty( $quote[$field] ) ) echo '<p><strong>' . esc_html( $label ) . ':</strong> ' . esc_html( $quote[$field] ) . '</p>';
        }
        $inventory = json_decode( $quote['inventory'] ?? '', true );
        if ( is_array( $inventory ) ) {
            echo '<h4>Inventario</h4><ul>';
            $selected = ($inventory['mode'] ?? '') === 'manual' ? ($inventory['items'] ?? array()) : ($inventory['categories'] ?? array());
            foreach ( $selected as $name=>$quantity ) if ( is_scalar($quantity) && (int)$quantity > 0 ) echo '<li>' . esc_html($name) . ': ' . absint($quantity) . '</li>';
            echo '</ul>';
        }
        foreach ( (array) get_post_meta( $post->ID, '_mm_photos', true ) as $category=>$photo ) {
            if ( ! is_array($photo) || ! in_array( $photo['mime'] ?? '', array('image/jpeg','image/png','image/webp'), true ) ) continue;
            echo '<p>' . esc_html($category) . '</p><img alt="' . esc_attr($category) . '" style="max-width:240px;max-height:180px" src="data:' . esc_attr($photo['mime']) . ';base64,' . esc_attr($photo['data']) . '">';
        }
    }

    private function sanitize_quote( $raw ) {
        $fields = array( 'firstName','lastName','email','phone','date','service','originAddress','destinationAddress','originCity','destinationCity','originPropertyType','destinationPropertyType','destinationUnit','destinationFloor','destinationLift','destinationNeighbourhood','originNeighbourhood','destinationLatitude','destinationLongitude','inventoryMode','storageType','storageInterest','inventory','originUnit','originFloor','originLift','notes','volume','tier','fragile','insuredValue','porterDistance','privacy','latitude','longitude','returnUrl' ); $out = array();
        foreach ( $fields as $field ) { $out[ $field ] = isset( $raw[ $field ] ) ? sanitize_text_field( is_scalar( $raw[ $field ] ) ? $raw[ $field ] : '' ) : ''; }
        $out['email'] = sanitize_email( $out['email'] ); $out['volume'] = (float) $out['volume']; $out['porterDistance'] = (int) $out['porterDistance']; $out['returnUrl'] = $this->sanitize_return_url( $out['returnUrl'] ); $out['extras'] = array();
        if ( ! empty( $raw['extras'] ) && is_array( $raw['extras'] ) ) foreach ( $raw['extras'] as $id => $qty ) $out['extras'][ sanitize_key( $id ) ] = max( 0, absint( $qty ) );
        return $out;
    }

    /**
     * Reject obviously incomplete or fabricated addresses without claiming that
     * they were verified by a geocoding provider. Real-address autocomplete can
     * be added later with a separately protected Google Places key.
     */
    private function valid_location( $quote, $prefix ) {
        $is_origin = 'origin' === $prefix;
        $address = $quote[ $is_origin ? 'originAddress' : 'destinationAddress' ] ?? '';
        $neighbourhood = $quote[ $is_origin ? 'originNeighbourhood' : 'destinationNeighbourhood' ] ?? '';
        $property_type = $quote[ $is_origin ? 'originPropertyType' : 'destinationPropertyType' ] ?? '';
        $unit = $quote[ $is_origin ? 'originUnit' : 'destinationUnit' ] ?? '';
        $floor = $quote[ $is_origin ? 'originFloor' : 'destinationFloor' ] ?? '';

        if ( ! in_array( $property_type, array( 'house', 'apartment' ), true ) ) return false;
        if ( ! $this->valid_address( $address ) || ! $this->valid_neighbourhood( $neighbourhood ) ) return false;
        if ( 'apartment' === $property_type && ( '' === trim( (string) $unit ) || '' === (string) $floor || ! is_numeric( $floor ) || (int) $floor < 0 || (int) $floor > 200 ) ) return false;
        return true;
    }

    private function valid_address( $address ) {
        $address = trim( preg_replace( '/\s+/', ' ', (string) $address ) );
        $length = function_exists( 'mb_strlen' ) ? mb_strlen( $address, 'UTF-8' ) : strlen( $address );
        if ( $length < 8 || $length > 160 || ! preg_match( '/[\p{L}]/u', $address ) || ! preg_match( '/\d/', $address ) ) return false;
        if ( preg_match( '/^(.)\1{5,}$/u', preg_replace( '/\s+/', '', $address ) ) ) return false;
        return (bool) preg_match( '/(?:^|\s)(calle|cll?|carrera|cra|kr|avenida|av|diagonal|diag|transversal|tv|autopista|kil[oó]metro|km|circular|vereda|manzana|mz|v[ií]a|ruta|street|st|road|rd|avenue|ave)(?:\.?\s|\s|$)/iu', $address ) || (bool) preg_match( '/\d\s*[#-]\s*\d/', $address );
    }

    private function valid_neighbourhood( $neighbourhood ) {
        $neighbourhood = trim( preg_replace( '/\s+/', ' ', (string) $neighbourhood ) );
        $length = function_exists( 'mb_strlen' ) ? mb_strlen( $neighbourhood, 'UTF-8' ) : strlen( $neighbourhood );
        return $length >= 2 && $length <= 80 && (bool) preg_match( '/[\p{L}]/u', $neighbourhood );
    }

    private function sanitize_return_url( $url ) {
        $url = esc_url_raw( $url );
        $home = wp_parse_url( home_url( '/' ) );
        $candidate = wp_parse_url( $url );
        $scheme_mismatch = ! empty( $candidate['scheme'] ) && ! empty( $home['scheme'] ) && strtolower( $candidate['scheme'] ) !== strtolower( $home['scheme'] );
        if ( ! $url || ! is_array( $candidate ) || empty( $candidate['host'] ) || empty( $home['host'] ) || strtolower( $candidate['host'] ) !== strtolower( $home['host'] ) || $scheme_mismatch ) {
            return home_url( '/' );
        }
        return remove_query_arg( array( 'mmc_payment', 'mmc_order', 'mmc_token' ), $url );
    }

    private function calculate( $q ) {
        $tariffs = $this->tariffs(); $options = $this->options(); $lines = array(); $volume = max( 0, (float) $q['volume'] ); $total = 0; $needs_advisor = false; $storage = null;
        if ($volume <= 0) { $needs_advisor = true; $lines[] = array('name'=>'Volumen de inventario por confirmar','amount'=>null); }
        elseif ( $q['service'] === 'international' ) { $needs_advisor = true; $lines[] = array( 'name' => 'Mudanza internacional', 'amount' => null ); }
        elseif ( $q['service'] === 'storage' ) {
            $city = $this->city_key( $q['originCity'] );
            foreach ( $this->storage_products() as $product ) {
                if ($product['city']===$city && $product['shared']===($q['storageType']==='shared') && $product['volume'] >= $volume && (!$storage || $product['volume'] < $storage['volume'])) $storage=$product;
            }
            if (!$storage) { $needs_advisor=true; $lines[]=array('name'=>'Bodega sin tarifa para la ciudad, tipo o volumen seleccionado','amount'=>null); }
            else {
                $storage['discount']=round($storage['monthly']*0.10);
                $storage['firstMonth']=$storage['monthly']-$storage['discount'];
                $total+=$storage['monthly'];
                $lines[]=array('name'=>($storage['shared']?'Bodega compartida ':'Bodega ').$storage['volume'].' m³ / aprox. '.number_format_i18n($storage['area'],1).' m² · primer mes antes del descuento','amount'=>$storage['monthly']);
            }
        } elseif ( $q['service'] === 'national' ) {
            $zone = $this->find_zone( $q['destinationCity'], $tariffs['zones'] ); if ( ! $zone ) { $needs_advisor = true; $lines[] = array( 'name' => 'Ruta nacional por confirmar', 'amount' => null ); } else { $rate = $tariffs['national'][ $zone ]; $amount = $rate['base'] + max( 0, $volume - 20 ) * $rate['per_m3']; $total += $amount; $lines[] = array( 'name' => 'Transporte nacional zona ' . $zone, 'amount' => $amount ); }
        } else {
            $city = $this->city_key( $q['originCity'] ); $set = isset( $tariffs['local'][ $city === 'bogota' ? 'bogota' : 'other' ] ) ? $tariffs['local'][ $city === 'bogota' ? 'bogota' : 'other' ] : array(); $band = 40;
            $billed_volume = max( $volume, 10 );
            foreach ( array_keys( $set ) as $candidate ) if ( $billed_volume <= $candidate ) { $band = $candidate; break; }
            $rate = isset( $set[ $band ][ $q['tier'] ] ) ? $set[ $band ][ $q['tier'] ] : 0; $amount = $rate * $billed_volume; if ($rate <= 0) $needs_advisor = true; $total += $amount;
            $local_label = 'Mudanza local ' . ($q['tier']==='plus'?'Plus':'Estándar') . ' · ' . $volume . ' m³';
            if ( $volume < 10 ) $local_label .= ' · cobro mínimo de 10 m³';
            $lines[] = array( 'name' => $local_label, 'amount' => $rate > 0 ? $amount : null );
        }
        $origin_city = $this->city_key( $q['originCity'] );
        foreach ( $tariffs['extras'] as $extra ) {
            $available = $extra['city'] === 'all' || $extra['city'] === $origin_city || ( $q['service'] === 'national' && in_array($extra['city'],array('other','national'),true) );
            if ( $available && ! empty( $q['extras'][ $extra['id'] ] ) ) { $amount = $q['extras'][ $extra['id'] ] * $extra['unit']; $total += $amount; $lines[] = array( 'name' => $extra['name'] . ' · ' . $q['extras'][ $extra['id'] ], 'amount' => $amount ); }
        }
        if ( $q['porterDistance'] > 0 && $this->city_key( $q['originCity'] ) === 'bogota' ) { $blocks = (int) ceil( $q['porterDistance'] / 100 ); $rate = $volume <= 10 ? 6300 : ( $volume <= 20 ? 7200 : 8100 ); $amount = $blocks * $rate; $total += $amount; $lines[] = array( 'name' => 'Portería alejada · ' . $blocks . ' bloque(s) de 100 m', 'amount' => $amount ); }
        if ( $q['originLift'] === 'no' && (int) $q['originFloor'] >= 3 ) { $amount = $this->city_key( $q['originCity'] ) === 'bogota' ? 18000 : 27000; $total += $amount; $lines[] = array( 'name' => 'Manipulación por escaleras', 'amount' => $amount ); }
        $insurance_rule = $this->insurance_rule( $q['service'] );
        $declared_value = max( 0, (float) $q['insuredValue'] );
        if ( ! $needs_advisor && $insurance_rule && $declared_value > 0 ) {
            $insured_base = max( 5000000, $declared_value );
            $insurance = round( $insured_base * $insurance_rule['rate'] );
            $total += $insurance;
            $basis_note = $declared_value < 5000000 ? ' · mínimo asegurable $5.000.000' : '';
            $lines[] = array( 'name' => 'Póliza de seguro ' . $insurance_rule['label'] . ' · base asegurada $' . number_format_i18n( $insured_base, 0 ) . $basis_note, 'amount' => $insurance );
        }
        $discount = !$needs_advisor ? ($storage ? $storage['discount'] + round(($total-$storage['monthly'])*max(0,min(1,(float)$options['web_discount']))) : round($total*max(0,min(1,(float)$options['web_discount'])))) : 0;
        $final=$total-$discount; $reserve=round($final*max(0,min(1,(float)$options['reserve_rate'])));
        return array( 'lines' => $lines, 'subtotal' => $total, 'discount' => $discount, 'total' => $final, 'reserve' => $reserve, 'balance' => $final - $reserve, 'needsAdvisor' => $needs_advisor, 'storage'=>$storage, 'vehicles' => $this->vehicle_plan( $q['service'], $volume ), 'storageTerms'=>$q['service']==='storage' ? 'El 10 % de descuento web de bodega aplica únicamente al primer mes. Desde el segundo mes se paga la tarifa mensual normal. Transporte y adicionales conservan sus condiciones de descuento vigentes.' : '' );
    }

    private function city_key( $city ) { $city = remove_accents( strtolower( trim( $city ) ) ); foreach ( array( 'bogota','medellin','cali','barranquilla' ) as $known ) if ( strpos( $city, $known ) !== false ) return $known; return 'other'; }
    private function find_zone( $city, $zones ) { $city = remove_accents( strtolower( trim( $city ) ) ); foreach ( $zones as $number => $cities ) foreach ( $cities as $item ) if ( strpos( $city, remove_accents( strtolower( $item ) ) ) !== false ) return $number; return 0; }

    public function admin_menu() { add_menu_page( 'Más Metros', 'Más Metros', 'manage_options', 'mmc', array( $this, 'settings_page' ), 'dashicons-location-alt', 58 ); add_submenu_page( 'mmc', 'Cotizaciones', 'Cotizaciones', 'manage_options', 'edit.php?post_type=mm_quote' ); add_submenu_page( 'mmc', 'Ajustes', 'Ajustes', 'manage_options', 'mmc', array( $this, 'settings_page' ) ); add_submenu_page( 'mmc', 'Tarifario', 'Tarifario', 'manage_options', 'mmc-tariffs', array( $this, 'tariffs_page' ) ); }

    public function settings_page() { if ( ! current_user_can( 'manage_options' ) ) return; $o = $this->options(); ?>
        <div class="wrap"><h1>Más Metros · Ajustes</h1><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><?php wp_nonce_field( 'mmc_save_options' ); ?><input type="hidden" name="action" value="mmc_save_options"><table class="form-table"><tr><th>Número de WhatsApp</th><td><input name="whatsapp" value="<?php echo esc_attr( $o['whatsapp'] ); ?>" class="regular-text"><p class="description">Solo números, con código de país.</p></td></tr><tr><th>URL de privacidad</th><td><input name="privacy_url" value="<?php echo esc_attr( $o['privacy_url'] ); ?>" class="regular-text"></td></tr><tr><th>Seguro sobre bienes declarados</th><td><p><strong>Mudanza local:</strong> 0,7 % · <strong>Mudanza nacional:</strong> 1 % · <strong>Bodega:</strong> 0,3 %.</p><p class="description">Si el cliente declara un valor, la base mínima asegurable es de $5.000.000 COP.</p></td></tr><tr><th>Descuento web</th><td><input name="web_discount" type="number" step="0.01" min="0" value="<?php echo esc_attr( $o['web_discount'] ); ?>"></td></tr><tr><th>Anticipo de reserva</th><td><strong>20 % del valor calculado</strong><p class="description">El cotizador no ofrece pago del 100 % ni permite alterar este porcentaje.</p></td></tr><tr><th>Correos de notificaciones comerciales</th><td><textarea name="sales_notification_emails" class="large-text" rows="3" placeholder="cotizar@masmetros.com.co, equipo@masmetros.com.co"><?php echo esc_textarea( $o['sales_notification_emails'] ); ?></textarea><p class="description">Reciben cada cotización y los avisos de pago aprobados. Escribe uno o varios correos separados por coma, punto y coma o una línea nueva.</p></td></tr><tr><th>Con copia (CC) comercial</th><td><textarea name="sales_notification_cc" class="large-text" rows="2" placeholder="copia@ejemplo.com"><?php echo esc_textarea( $o['sales_notification_cc'] ); ?></textarea><p class="description">Recibe una copia de los avisos automáticos de cotizaciones y pagos. Escribe uno o varios correos separados por coma, punto y coma o una línea nueva.</p></td></tr><tr><th>Nombre del remitente</th><td><input name="email_from_name" value="<?php echo esc_attr( $o['email_from_name'] ); ?>" class="regular-text"><p class="description">Nombre que verán el cliente y el equipo en los correos.</p></td></tr><tr><th>Correo remitente</th><td><input name="email_from_email" type="email" value="<?php echo esc_attr( $o['email_from_email'] ); ?>" class="regular-text"><p class="description">Debe ser una cuenta real del dominio Más Metros y coincidir con el servicio SMTP autenticado.</p></td></tr><tr><th>Responder a</th><td><input name="email_reply_to" type="email" value="<?php echo esc_attr( $o['email_reply_to'] ); ?>" class="regular-text"><p class="description">Las respuestas de clientes llegarán a esta cuenta.</p></td></tr></table>
        <h2>Modo del cotizador</h2><table class="form-table"><tr><th>Modo solo captura</th><td><label><input name="capture_mode" type="checkbox" value="1" <?php checked( '1', (string) ( $o['capture_mode'] ?? '1' ) ); ?>> Recibir los datos del cliente sin mostrar cálculos, precios, recomendaciones ni pagos.</label><p class="description">Encendido: el cliente completa el cotizador, pulsa «Enviar mi información» y ve un mensaje de gracias. La cotización se guarda y se envía a HubSpot y a los correos comerciales con los valores marcados como «referencia, no confiable». El pago con Wompi queda oculto y bloqueado. Apágalo para volver al cotizador con precios y pagos.</p></td></tr></table>
        <h2>WooCommerce y Wompi</h2><p>Esta integración crea pedidos de WooCommerce y utiliza la pasarela Wompi que ya esté instalada y configurada. Las llaves nunca se guardan dentro del cotizador.</p><table class="form-table">
        <tr><th>Activar pagos desde el cotizador</th><td><label><input name="payments_enabled" type="checkbox" value="1" <?php checked( '1', (string) $o['payments_enabled'] ); ?>> Crear pedidos y ofrecer pago cuando la cotización tenga una tarifa completa.</label><p class="description">Déjalo desmarcado hasta que WooCommerce y Wompi estén en modo de pruebas y verificados.</p></td></tr>
        <tr><th>Importe a cobrar</th><td><strong>Anticipo de reserva · 20 %</strong><p class="description">El importe se recalcula en el servidor antes de abrir Wompi.</p></td></tr>
        <tr><th>Monto mínimo</th><td><input name="payment_minimum" type="number" min="1500" step="1" value="<?php echo esc_attr( $o['payment_minimum'] ); ?>"> COP<p class="description">Wompi exige al menos $1.500 COP, salvo condiciones especiales de impuestos.</p></td></tr>
        <tr><th>Título de pago aprobado</th><td><input class="regular-text" name="payment_success_title" value="<?php echo esc_attr( $o['payment_success_title'] ); ?>"></td></tr>
        <tr><th>Mensaje de pago aprobado</th><td><textarea class="large-text" rows="3" name="payment_success_message"><?php echo esc_textarea( $o['payment_success_message'] ); ?></textarea></td></tr>
        </table><h2>Colores</h2><p><label>Azul <input name="color_navy" type="color" value="<?php echo esc_attr( $o['colors']['navy'] ); ?>"></label> <label>Naranja <input name="color_orange" type="color" value="<?php echo esc_attr( $o['colors']['orange'] ); ?>"></label></p><h2>Cuatro diseños</h2><?php for ( $i=1; $i<=4; $i++ ) : $p=$o['profiles'][$i]; ?><h3>Diseño <?php echo $i; ?></h3><p><input class="regular-text" name="profile[<?php echo $i; ?>][badge]" value="<?php echo esc_attr( $p['badge'] ); ?>" placeholder="Insignia"></p><p><input class="large-text" name="profile[<?php echo $i; ?>][title]" value="<?php echo esc_attr( $p['title'] ); ?>" placeholder="Título"></p><p><textarea class="large-text" name="profile[<?php echo $i; ?>][subtitle]" placeholder="Subtítulo"><?php echo esc_textarea( $p['subtitle'] ); ?></textarea></p><?php endfor; submit_button( 'Guardar ajustes' ); ?></form></div><?php }

    public function save_options() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin permisos.' );
        check_admin_referer( 'mmc_save_options' );
        $o = $this->options();
        $o['whatsapp'] = $this->normalize_whatsapp( wp_unslash( $_POST['whatsapp'] ?? '' ) );
        $o['privacy_url'] = isset( $_POST['privacy_url'] ) ? sanitize_text_field( wp_unslash( $_POST['privacy_url'] ) ) : '';
        $o['web_discount'] = isset($_POST['web_discount']) ? (float) $_POST['web_discount'] : 0;
        $o['reserve_rate'] = 0.20;
        $o['payments_enabled'] = isset( $_POST['payments_enabled'] ) ? '1' : '0';
        $o['capture_mode'] = isset( $_POST['capture_mode'] ) ? '1' : '0';
        $o['payment_mode'] = 'reserve';
        $recipients = $this->normalize_notification_emails( wp_unslash( $_POST['sales_notification_emails'] ?? ( $_POST['sales_notification_email'] ?? '' ) ) );
        if ( ! $recipients ) $recipients = array( self::defaults()['sales_notification_email'] );
        $o['sales_notification_emails'] = implode( ', ', $recipients );
        $o['sales_notification_email'] = $recipients[0];
        $cc_recipients = $this->normalize_notification_emails( wp_unslash( $_POST['sales_notification_cc'] ?? '' ) );
        $o['sales_notification_cc'] = implode( ', ', $cc_recipients );
        $o['email_from_name'] = sanitize_text_field( wp_unslash( $_POST['email_from_name'] ?? self::defaults()['email_from_name'] ) );
        if ( ! $o['email_from_name'] ) $o['email_from_name'] = self::defaults()['email_from_name'];
        foreach ( array( 'email_from_email', 'email_reply_to' ) as $field ) {
            $email = sanitize_email( wp_unslash( $_POST[ $field ] ?? '' ) );
            $o[ $field ] = is_email( $email ) ? $email : $o['sales_notification_email'];
        }
        $o['payment_minimum'] = max( 1500, absint( $_POST['payment_minimum'] ?? 1500 ) );
        $o['payment_success_title'] = sanitize_text_field( wp_unslash( $_POST['payment_success_title'] ?? self::defaults()['payment_success_title'] ) );
        $o['payment_success_message'] = sanitize_textarea_field( wp_unslash( $_POST['payment_success_message'] ?? self::defaults()['payment_success_message'] ) );
        if ( ! $o['payment_success_title'] ) $o['payment_success_title'] = self::defaults()['payment_success_title'];
        if ( ! $o['payment_success_message'] ) $o['payment_success_message'] = self::defaults()['payment_success_message'];
        $o['colors']['navy'] = sanitize_hex_color( $_POST['color_navy'] ?? $o['colors']['navy'] );
        $o['colors']['orange'] = sanitize_hex_color( $_POST['color_orange'] ?? $o['colors']['orange'] );
        if ( ! empty($_POST['profile']) && is_array($_POST['profile']) ) foreach ( $_POST['profile'] as $i=>$p ) if ( isset($o['profiles'][$i]) ) foreach ( array('badge','title','subtitle') as $field ) $o['profiles'][$i][$field] = sanitize_text_field(wp_unslash($p[$field] ?? ''));
        update_option( self::OPTION, $o );
        wp_safe_redirect( add_query_arg( 'updated', '1', admin_url( 'admin.php?page=mmc' ) ) );
        exit;
    }

    public function tariffs_page() { if ( ! current_user_can( 'manage_options' ) ) return; $tariffs = $this->tariffs(); ?><div class="wrap"><h1>Más Metros · Tarifario</h1><p>El cotizador inicia con las tarifas relevantes del archivo suministrado. Puedes importar una nueva hoja XLSX: se conserva una copia normalizada de sus filas para auditoría y futuras reglas.</p><form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><?php wp_nonce_field('mmc_import_tariff'); ?><input type="hidden" name="action" value="mmc_import_tariff"><input type="file" name="tariff" accept=".xlsx" required> <?php submit_button('Importar XLSX', 'secondary', 'submit', false); ?></form><h2>Tarifas activas</h2><p>Ciudades con bodega: <?php echo esc_html( implode(', ', array_keys($tariffs['storage']) ) ); ?>. Zonas nacionales: 1 a 7.</p><p><a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=mmc_export_quotes'),'mmc_export_quotes')); ?>">Exportar cotizaciones Excel (.xlsx)</a> <a href="<?php echo esc_url(admin_url('edit.php?post_type=mm_quote')); ?>">Ver cotizaciones recibidas</a></p></div><?php }

    public function import_tariff() { if(!current_user_can('manage_options')) wp_die('Sin permisos.'); check_admin_referer('mmc_import_tariff'); if(empty($_FILES['tariff']['tmp_name']) || strtolower(pathinfo($_FILES['tariff']['name'],PATHINFO_EXTENSION)) !== 'xlsx' || ! class_exists('ZipArchive')) { wp_safe_redirect(add_query_arg('mmc_error','1',admin_url('admin.php?page=mmc-tariffs'))); exit; } $rows=$this->read_xlsx($_FILES['tariff']['tmp_name']); update_option('mmc_imported_tariff_rows',$rows); wp_safe_redirect(add_query_arg('mmc_imported',count($rows),admin_url('admin.php?page=mmc-tariffs'))); exit; }
    private function read_xlsx($file) { $zip=new ZipArchive(); if(true !== $zip->open($file)) return array(); $strings=array(); $xml=$zip->getFromName('xl/sharedStrings.xml'); if($xml){$sx=simplexml_load_string($xml); foreach($sx->si as $si)$strings[]=(string)$si->t ?: implode('',array_map('strval',$si->r));} $rows=array(); for($i=1;$i<=20;$i++){ $sheet=$zip->getFromName('xl/worksheets/sheet'.$i.'.xml'); if(!$sheet) continue; $sx=simplexml_load_string($sheet); $sx->registerXPathNamespace('x','http://schemas.openxmlformats.org/spreadsheetml/2006/main'); foreach($sx->xpath('//x:row') as $row){$values=array(); foreach($row->c as $cell){$v=(string)$cell->v; if((string)$cell['t']==='s') $v=$strings[(int)$v]??''; if($v!=='')$values[]=$v;} if($values)$rows[]=$values; }} $zip->close(); return $rows; }

    private function export_status_label( $status ) {
        $labels = array( 'new'=>'Nuevo', 'contacted'=>'Contactado', 'paid'=>'Pagado', 'payment_failed'=>'Pago no aprobado', 'refunded'=>'Reembolsado', 'closed'=>'Cerrado' );
        return $labels[ $status ] ?? 'Nuevo';
    }

    private function export_service_label( $service ) {
        $labels = array( 'local'=>'Mudanza local', 'national'=>'Mudanza nacional', 'international'=>'Mudanza internacional', 'storage'=>'Solo bodega' );
        return $labels[ $service ] ?? 'Por confirmar';
    }

    /** Devuelve una línea independiente por cada artículo seleccionado en la cotización. */
    private function export_inventory_items( $quote ) {
        $inventory = json_decode( $quote['inventory'] ?? '', true );
        if ( ! is_array( $inventory ) ) return array();

        $manual = array( 'sofa'=>'Sofá / sala', 'cama'=>'Cama', 'closet'=>'Closet / armario', 'nevera'=>'Nevera', 'lavadora'=>'Lavadora', 'comedor'=>'Comedor', 'tv'=>'TV / entretenimiento', 'cajas'=>'Cajas' );
        $categories = array( 'sala'=>'Sala y comedor', 'habitacion'=>'Habitación', 'cocina'=>'Cocina', 'electro'=>'Electrodomésticos', 'oficina'=>'Oficina / estudio', 'cajas'=>'Cajas y misceláneos' );
        $source = ( $inventory['mode'] ?? '' ) === 'manual' ? ( $inventory['items'] ?? array() ) : ( $inventory['categories'] ?? array() );
        $labels = ( $inventory['mode'] ?? '' ) === 'manual' ? $manual : $categories;
        $mode = ( $inventory['mode'] ?? '' ) === 'manual' ? 'Inventario manual' : 'Inventario por categoría';
        $items = array();
        foreach ( (array) $source as $id => $quantity ) {
            $quantity = absint( $quantity );
            if ( ! $quantity ) continue;
            $label = $labels[ $id ] ?? sanitize_text_field( (string) $id );
            $items[] = array( 'article'=>$label, 'quantity'=>$quantity, 'text'=>sprintf( '%s: %d', $label, $quantity ), 'mode'=>$mode );
        }
        if ( ! empty( $quote['notes'] ) ) $items[] = array( 'article'=>'Descripción libre', 'quantity'=>'', 'text'=>$quote['notes'], 'mode'=>$mode );
        return $items;
    }

    /** Convierte los identificadores internos del inventario en una descripción comercial legible. */
    private function export_inventory_summary( $quote ) {
        $items = $this->export_inventory_items( $quote );
        $summary = array();
        foreach ( $items as $item ) $summary[] = $item['quantity'] === '' ? $item['article'] : sprintf( '%d × %s', $item['quantity'], $item['article'] );
        return $summary ? implode( '; ', $summary ) : 'Sin detalle de inventario';
    }

    /** Diferencia una cotización sin reserva de una solicitud, pago pendiente o reserva confirmada. */
    private function export_booking_status( $post_id ) {
        $intent = get_post_meta( $post_id, '_mm_intent', true );
        $payment = get_post_meta( $post_id, '_mm_payment_status', true );
        $amount = get_post_meta( $post_id, '_mm_payment_amount', true );
        $paid_at = get_post_meta( $post_id, '_mm_payment_paid_at', true );
        $labels = array( 'pending'=>'Pago pendiente', 'paid'=>'Pago aprobado', 'failed'=>'Pago no aprobado', 'cancelled'=>'Pago cancelado', 'refunded'=>'Pago reembolsado' );
        $data = array( 'type'=>'Cotización normal', 'reservation'=>'Sin reserva solicitada', 'payment'=>'No aplica', 'amount'=>'', 'date'=>'' );
        if ( 'paid' === $payment || 'paid' === $intent ) {
            $data = array( 'type'=>'Cotización con reserva pagada', 'reservation'=>'Reserva confirmada', 'payment'=>'Pago aprobado', 'amount'=>$amount, 'date'=>$paid_at );
        } elseif ( in_array( $payment, array( 'failed', 'cancelled', 'refunded' ), true ) ) {
            $data = array( 'type'=>'Cotización con intento de reserva', 'reservation'=>'Reserva no completada', 'payment'=>$labels[ $payment ], 'amount'=>$amount, 'date'=>'' );
        } elseif ( 'payment' === $intent || 'pending' === $payment ) {
            $data = array( 'type'=>'Cotización con pago de reserva', 'reservation'=>'Reserva en proceso', 'payment'=>'Pago pendiente', 'amount'=>$amount, 'date'=>'' );
        } elseif ( 'reserve' === $intent ) {
            $data = array( 'type'=>'Cotización con solicitud de reserva', 'reservation'=>'Reserva solicitada', 'payment'=>'Pago no iniciado', 'amount'=>'', 'date'=>'' );
        } elseif ( 'advisor' === $intent ) {
            $data['type'] = 'Cotización con solicitud de asesor';
        }
        return $data;
    }

    private function xlsx_column_name( $number ) {
        $column = '';
        $number++;
        while ( $number > 0 ) { $remainder = ( $number - 1 ) % 26; $column = chr( 65 + $remainder ) . $column; $number = (int) ( ( $number - 1 ) / 26 ); }
        return $column;
    }

    private function xlsx_cell( $reference, $cell ) {
        $style = isset( $cell['style'] ) ? absint( $cell['style'] ) : 3;
        if ( ( $cell['type'] ?? 'text' ) === 'number' && $cell['value'] !== '' && is_numeric( $cell['value'] ) ) {
            return '<c r="' . esc_attr( $reference ) . '" s="' . $style . '"><v>' . (float) $cell['value'] . '</v></c>';
        }
        $value = htmlspecialchars( (string) ( $cell['value'] ?? '' ), ENT_XML1 | ENT_COMPAT, 'UTF-8' );
        return '<c r="' . esc_attr( $reference ) . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $value . '</t></is></c>';
    }

    private function xlsx_sheet_xml( $title, $headers, $rows, $widths, $subtitle = '' ) {
        $last_column = $this->xlsx_column_name( count( $headers ) - 1 );
        $sheet_note = $subtitle ? $subtitle . ' · ' : '';
        $sheet_note .= 'Exportado el ' . current_time( 'Y-m-d H:i' );
        $sheet_rows = array( '<row r="1" ht="28" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . htmlspecialchars( $title, ENT_XML1 | ENT_COMPAT, 'UTF-8' ) . '</t></is></c></row>', '<row r="2" ht="30" customHeight="1"><c r="A2" s="3" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars( $sheet_note, ENT_XML1 | ENT_COMPAT, 'UTF-8' ) . '</t></is></c></row>', '<row r="3" ht="8" customHeight="1"/>' );
        $header_cells = array(); foreach ( $headers as $index => $header ) $header_cells[] = $this->xlsx_cell( $this->xlsx_column_name( $index ) . '4', array( 'value'=>$header, 'style'=>2 ) ); $sheet_rows[] = '<row r="4" ht="36" customHeight="1">' . implode( '', $header_cells ) . '</row>';
        $group_number = -1; $previous_group = null;
        foreach ( $rows as $index => $row ) {
            $row_number = $index + 5; $cells = array(); $group = (string) ( $row[0]['value'] ?? $index );
            if ( 0 === $index || $group !== $previous_group ) { $group_number++; $previous_group = $group; }
            foreach ( $row as $column => $cell ) {
                if ( $group_number % 2 ) {
                    if ( ( $cell['type'] ?? 'text' ) === 'number' ) {
                        $base_style = $cell['style'] ?? 3;
                        $cell['style'] = 4 === $base_style ? 7 : ( 5 === $base_style ? 8 : 9 );
                    } else $cell['style'] = 6;
                }
                $cells[] = $this->xlsx_cell( $this->xlsx_column_name( $column ) . $row_number, $cell );
            }
            $sheet_rows[] = '<row r="' . $row_number . '">' . implode( '', $cells ) . '</row>';
        }
        $last_row = max( 4, count( $rows ) + 4 );
        $columns = array(); foreach ( $widths as $index => $width ) $columns[] = '<col min="' . ( $index + 1 ) . '" max="' . ( $index + 1 ) . '" width="' . $width . '" customWidth="1"/>';
        // Excel exige que autoFilter aparezca antes de mergeCells en el XML de la hoja.
        // El orden inverso hace que Excel abra el archivo en modo de reparación.
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane xSplit="2" ySplit="4" topLeftCell="C5" activePane="bottomRight" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>' . implode( '', $columns ) . '</cols><sheetData>' . implode( '', $sheet_rows ) . '</sheetData><autoFilter ref="A4:' . $last_column . $last_row . '"/><mergeCells count="1"><mergeCell ref="A1:' . $last_column . '1"/></mergeCells></worksheet>';
    }

    /** Genera un XLSX nativo con una hoja comercial y otra hoja detallada de inventario. */
    private function write_quotes_xlsx( $posts, $file ) {
        $headers = array( 'Ticket', 'ID WordPress', 'Fecha de registro', 'Fecha del servicio', 'Estado de gestión', 'Tipo de cotización', 'Estado de reserva', 'Estado del pago', 'Fecha de pago', 'Cliente', 'Teléfono', 'Correo', 'Servicio', 'Ciudad de origen', 'Dirección de origen', 'Ciudad de destino', 'Dirección de destino', 'Resumen de inventario', 'Notas del cliente', 'Volumen estimado (m³)', 'Total estimado (COP)', 'Reserva estimada (COP)', 'Importe pagado (COP)', 'Bodega (m³)', 'Bodega (m² aprox.)', 'Primer mes bodega (COP)', 'Desde segundo mes (COP)', 'Condición de bodega', 'Latitud', 'Longitud' );
        $inventory_headers = array( 'Ticket', 'ID WordPress', 'Cliente', 'Fecha del servicio', 'Tipo de cotización', 'Artículo', 'Cantidad', 'Detalle / observaciones' );
        $rows = array(); $inventory_rows = array();
        foreach ( $posts as $post ) {
            $quote = (array) get_post_meta( $post->ID, '_mm_quote', true ); $calculation = (array) get_post_meta( $post->ID, '_mm_calculation', true ); $storage = (array) ( $calculation['storage'] ?? array() ); $booking = $this->export_booking_status( $post->ID ); $has_calculation = empty( $calculation['needsAdvisor'] ); $ticket = 'MM-' . str_pad( (string) $post->ID, 5, '0', STR_PAD_LEFT ); $customer = trim( ( $quote['firstName'] ?? '' ) . ' ' . ( $quote['lastName'] ?? '' ) );
            $rows[] = array(
                array( 'value'=>$ticket ), array( 'value'=>$post->ID, 'type'=>'number' ), array( 'value'=>$post->post_date ), array( 'value'=>$quote['date'] ?? '' ), array( 'value'=>$this->export_status_label( get_post_meta( $post->ID, '_mm_status', true ) ?: 'new' ) ), array( 'value'=>$booking['type'] ), array( 'value'=>$booking['reservation'] ), array( 'value'=>$booking['payment'] ), array( 'value'=>$booking['date'] ), array( 'value'=>$customer ), array( 'value'=>$quote['phone'] ?? '' ), array( 'value'=>$quote['email'] ?? '' ), array( 'value'=>$this->export_service_label( $quote['service'] ?? '' ) ), array( 'value'=>$quote['originCity'] ?? '' ), array( 'value'=>$quote['originAddress'] ?? '' ), array( 'value'=>$quote['destinationCity'] ?? '' ), array( 'value'=>$quote['destinationAddress'] ?? '' ), array( 'value'=>$this->export_inventory_summary( $quote ) ), array( 'value'=>$quote['notes'] ?? '' ),
                array( 'value'=>$quote['volume'] ?? '', 'type'=>'number', 'style'=>5 ), array( 'value'=>$has_calculation ? ( $calculation['total'] ?? '' ) : '', 'type'=>'number', 'style'=>4 ), array( 'value'=>$has_calculation ? ( $calculation['reserve'] ?? '' ) : '', 'type'=>'number', 'style'=>4 ), array( 'value'=>$booking['amount'], 'type'=>'number', 'style'=>4 ), array( 'value'=>$storage['volume'] ?? '', 'type'=>'number', 'style'=>5 ), array( 'value'=>$storage['area'] ?? '', 'type'=>'number', 'style'=>5 ), array( 'value'=>$storage['firstMonth'] ?? '', 'type'=>'number', 'style'=>4 ), array( 'value'=>$storage['monthly'] ?? '', 'type'=>'number', 'style'=>4 ), array( 'value'=>$calculation['storageTerms'] ?? '' ), array( 'value'=>$quote['latitude'] ?? '' ), array( 'value'=>$quote['longitude'] ?? '' )
            );
            foreach ( $this->export_inventory_items( $quote ) as $item ) {
                $detail = '' === $item['quantity'] ? $item['text'] : '';
                $inventory_rows[] = array( array( 'value'=>$ticket ), array( 'value'=>$post->ID, 'type'=>'number' ), array( 'value'=>$customer ), array( 'value'=>$quote['date'] ?? '' ), array( 'value'=>$booking['type'] ), array( 'value'=>$item['article'] ), array( 'value'=>$item['quantity'], 'type'=>'number' ), array( 'value'=>$detail ) );
            }
        }
        $sheet = $this->xlsx_sheet_xml( 'Más Metros · Reporte de cotizaciones', $headers, $rows, array( 15, 14, 19, 19, 19, 30, 24, 20, 19, 28, 18, 30, 20, 18, 38, 18, 38, 48, 38, 18, 22, 23, 22, 16, 20, 26, 30, 48, 16, 16 ) );
        $inventory_sheet = $this->xlsx_sheet_xml( 'Más Metros · Inventario por cotización', $inventory_headers, $inventory_rows, array( 15, 14, 30, 19, 30, 30, 12, 52 ), 'Una fila por artículo seleccionado; filtra por Ticket para revisar cada cotización' );
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="&quot;$&quot; #,##0;[Red]-&quot;$&quot; #,##0"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF13304C"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFF6200"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF1F3F7"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD9E0E7"/></left><right style="thin"><color rgb="FFD9E0E7"/></right><top style="thin"><color rgb="FFD9E0E7"/></top><bottom style="thin"><color rgb="FFD9E0E7"/></bottom><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="9"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" applyFont="1" applyFill="1"><alignment vertical="center"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="top"/></xf><xf numFmtId="2" fontId="0" fillId="0" borderId="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="top"/></xf><xf numFmtId="0" fontId="0" fillId="4" borderId="1" applyFill="1" applyBorder="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="4" borderId="1" applyFill="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="top"/></xf><xf numFmtId="2" fontId="0" fillId="4" borderId="1" applyFill="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right" vertical="top"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        // Paleta azul para el encabezado y estilo entero sombreado sin formato monetario.
        $styles = str_replace( 'FFFF6200', 'FF2E5B7C', $styles );
        $styles = str_replace( '<cellXfs count="9">', '<cellXfs count="10">', $styles );
        $styles = str_replace( '</cellXfs>', '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="top"/></xf></cellXfs>', $styles );
        $zip = new ZipArchive();
        if ( true !== $zip->open( $file, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) return false;
        $zip->addFromString( '[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/><Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/></Types>' );
        $zip->addFromString( '_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/></Relationships>' );
        $zip->addFromString( 'xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Cotizaciones" sheetId="1" r:id="rId1"/><sheet name="Inventario" sheetId="2" r:id="rId2"/></sheets></workbook>' );
        $zip->addFromString( 'xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/><Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>' );
        $zip->addFromString( 'xl/worksheets/sheet1.xml', $sheet ); $zip->addFromString( 'xl/worksheets/sheet2.xml', $inventory_sheet ); $zip->addFromString( 'xl/styles.xml', $styles );
        $zip->addFromString( 'docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:creator>Más Metros</dc:creator><dc:title>Reporte de cotizaciones</dc:title><dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate( 'c' ) . '</dcterms:created></cp:coreProperties>' );
        $zip->addFromString( 'docProps/app.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"><Application>Más Metros Cotizador</Application></Properties>' );
        return $zip->close();
    }

    public function export_quotes() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin permisos.' );
        check_admin_referer( 'mmc_export_quotes' );
        if ( ! class_exists( 'ZipArchive' ) ) wp_die( 'El servidor necesita la extensión ZIP de PHP para exportar Excel.' );
        $posts = get_posts( array( 'post_type'=>'mm_quote', 'post_status'=>'publish', 'posts_per_page'=>-1, 'orderby'=>'date', 'order'=>'DESC' ) );
        $file = wp_tempnam( 'mas-metros-cotizaciones.xlsx' );
        if ( ! $file || ! $this->write_quotes_xlsx( $posts, $file ) ) wp_die( 'No fue posible generar el archivo Excel.' );
        nocache_headers();
        header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
        header( 'Content-Disposition: attachment; filename=mas-metros-cotizaciones-' . current_time( 'Y-m-d' ) . '.xlsx' );
        header( 'Content-Length: ' . filesize( $file ) );
        readfile( $file );
        @unlink( $file );
        exit;
    }

    /** La marca depende del destinatario para permitir pruebas independientes. */
    private function quote_batch_marker( $recipient ) {
        return '_mm_bulk_email_' . md5( strtolower( trim( (string) $recipient ) ) );
    }

    private function quote_delivery_marker( $recipient ) {
        return '_mm_email_sent_' . md5( strtolower( trim( (string) $recipient ) ) );
    }

    private function quote_was_delivered_to( $post_id, $recipient ) {
        $hash = md5( strtolower( trim( (string) $recipient ) ) );
        return (bool) ( get_post_meta( $post_id, $this->quote_delivery_marker( $recipient ), true )
            ?: get_post_meta( $post_id, '_mm_bulk_email_' . $hash, true )
            ?: get_post_meta( $post_id, '_mm_quote_sales_notification_' . $hash, true ) );
    }

    private function record_quote_delivery( $post_id, $recipient, $channel ) {
        $sent_at = gmdate( 'c' );
        update_post_meta( $post_id, $this->quote_delivery_marker( $recipient ), $sent_at );
        if ( 'bulk_recovery' === $channel ) update_post_meta( $post_id, $this->quote_batch_marker( $recipient ), $sent_at );
        $log = get_post_meta( $post_id, '_mm_email_delivery_log', true );
        if ( ! is_array( $log ) ) $log = array();
        $log[] = array( 'recipient'=>$recipient, 'channel'=>$channel, 'sent_at'=>$sent_at );
        if ( count( $log ) > 20 ) $log = array_slice( $log, -20 );
        update_post_meta( $post_id, '_mm_email_delivery_log', $log );
        if ( function_exists( 'delete_post_meta' ) ) delete_post_meta( $post_id, '_mm_email_last_error_' . md5( strtolower( $recipient ) ) );
    }

    private function record_quote_delivery_error( $post_id, $recipient, $channel ) {
        update_post_meta( $post_id, '_mm_email_last_error_' . md5( strtolower( $recipient ) ), array( 'channel'=>$channel, 'error'=>$this->last_mail_error ?: 'Error de correo sin detalle.', 'failed_at'=>gmdate( 'c' ) ) );
    }

    private function quote_batch_posts( $recipient, $limit = 0 ) {
        // Se consulta de nuevo en cada lote: solo se incluyen las cotizaciones
        // publicadas que existen en ese momento, de la más antigua a la más nueva.
        $posts = get_posts( array( 'post_type'=>'mm_quote', 'post_status'=>'publish', 'posts_per_page'=>-1, 'orderby'=>'date ID', 'order'=>'ASC' ) );
        $pending = array();
        foreach ( $posts as $post ) {
            if ( ! $this->quote_was_delivered_to( $post->ID, $recipient ) ) $pending[] = $post;
        }
        return $limit > 0 ? array_slice( $pending, 0, $limit ) : $pending;
    }

    /** Reconstruye el avance usando únicamente las cotizaciones que existen. */
    private function quote_batch_counts( $recipient ) {
        $posts = get_posts( array( 'post_type'=>'mm_quote', 'post_status'=>'publish', 'posts_per_page'=>-1, 'orderby'=>'date ID', 'order'=>'ASC' ) );
        $sent = 0; $sent_tickets = array(); $pending_tickets = array(); $last_error = '';
        foreach ( $posts as $post ) {
            $ticket = 'MM-' . str_pad( (string) $post->ID, 5, '0', STR_PAD_LEFT );
            if ( $this->quote_was_delivered_to( $post->ID, $recipient ) ) { $sent++; $sent_tickets[] = $ticket; }
            else {
                $pending_tickets[] = $ticket;
                $failure = get_post_meta( $post->ID, '_mm_email_last_error_' . md5( strtolower( $recipient ) ), true );
                if ( is_array( $failure ) && ! empty( $failure['error'] ) ) $last_error = $ticket . ': ' . $failure['error'];
            }
        }
        $total = count( $posts );
        return array( 'sent'=>$sent, 'pending'=>max( 0, $total - $sent ), 'total'=>$total, 'sent_tickets'=>$sent_tickets, 'pending_tickets'=>$pending_tickets, 'last_error'=>$last_error );
    }

    private function quote_batch_message( $post ) {
        $ticket = 'MM-' . str_pad( (string) $post->ID, 5, '0', STR_PAD_LEFT );
        return $this->quote_email_message( $post->ID, 'Copia de cotización ' . $ticket, 'Este informe fue enviado manualmente desde el panel de Cotizaciones de Más Metros para seguimiento o prueba de entrega.' );
    }

    private function process_quote_batch( $recipient, $batch, $user_id, $cc = '' ) {
        $cc = sanitize_email( $cc );
        if ( strtolower( $cc ) === strtolower( $recipient ) ) $cc = '';
        $lock = 'mmc_quote_batch_lock_' . $user_id;
        if ( get_transient( $lock ) ) {
            $counts = $this->quote_batch_counts( $recipient );
            return array( 'busy'=>true, 'sent'=>0, 'sent_total'=>$counts['sent'], 'remaining'=>$counts['pending'], 'total'=>$counts['total'], 'tickets'=>array(), 'errors'=>array() );
        }
        set_transient( $lock, 1, MINUTE_IN_SECONDS );
        $sent = 0; $tickets = array(); $errors = array();
        foreach ( $this->quote_batch_posts( $recipient, $batch ) as $post ) {
            if ( function_exists( 'get_post_status' ) && 'publish' !== get_post_status( $post->ID ) ) continue;
            $ticket = 'MM-' . str_pad( (string) $post->ID, 5, '0', STR_PAD_LEFT );
            if ( $this->send_transactional_email( $recipient, 'Copia de cotización ' . $ticket . ' · Más Metros', $this->quote_batch_message( $post ), $cc ) ) {
                $this->record_quote_delivery( $post->ID, $recipient, 'bulk_recovery' );
                if ( is_email( $cc ) ) $this->record_quote_delivery( $post->ID, $cc, 'bulk_recovery_cc' );
                $sent++; $tickets[] = $ticket;
            } else {
                $this->record_quote_delivery_error( $post->ID, $recipient, 'bulk_recovery' );
                if ( is_email( $cc ) ) $this->record_quote_delivery_error( $post->ID, $cc, 'bulk_recovery_cc' );
                $errors[] = $ticket . ': ' . ( $this->last_mail_error ?: 'Error de correo sin detalle.' );
            }
        }
        delete_transient( $lock );
        $counts = $this->quote_batch_counts( $recipient );
        return array( 'busy'=>false, 'sent'=>$sent, 'sent_total'=>$counts['sent'], 'remaining'=>$counts['pending'], 'total'=>$counts['total'], 'tickets'=>$tickets, 'errors'=>$errors );
    }

    public function send_quote_batch() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin permisos.' );
        check_admin_referer( 'mmc_send_quote_batch' );
        $recipient = sanitize_email( wp_unslash( $_POST['recipient'] ?? '' ) );
        $cc = sanitize_email( wp_unslash( $_POST['cc'] ?? '' ) );
        $redirect = admin_url( 'edit.php?post_type=mm_quote' );
        if ( ! is_email( $recipient ) ) {
            wp_safe_redirect( add_query_arg( 'mmc_bulk_error', 'recipient', $redirect ) );
            exit;
        }
        if ( $cc && ! is_email( $cc ) ) {
            wp_safe_redirect( add_query_arg( 'mmc_bulk_error', 'cc', $redirect ) );
            exit;
        }
        $batch = absint( $_POST['batch_size'] ?? 3 );
        if ( ! in_array( $batch, array( 1, 2, 3, 4, 5 ), true ) ) $batch = 3;
        $safe_mode = ! empty( $_POST['safe_mode'] );
        if ( $safe_mode ) $batch = 1;
        $user_id = get_current_user_id();
        update_user_meta( $user_id, 'mmc_bulk_quote_recipient', $recipient );
        update_user_meta( $user_id, 'mmc_bulk_quote_cc', $cc );
        update_user_meta( $user_id, 'mmc_bulk_quote_batch', $batch );
        update_user_meta( $user_id, 'mmc_bulk_quote_safe_mode', $safe_mode ? '1' : '0' );
        $result = $this->process_quote_batch( $recipient, $batch, $user_id, $cc );
        if ( ! empty( $result['busy'] ) ) {
            wp_safe_redirect( add_query_arg( 'mmc_bulk_error', 'busy', $redirect ) );
            exit;
        }
        wp_safe_redirect( add_query_arg( array( 'mmc_bulk_sent'=>$result['sent'], 'mmc_bulk_remaining'=>$result['remaining'] ), $redirect ) );
        exit;
    }

    public function ajax_send_quote_batch() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message'=>'Sin permisos.' ), 403 );
        check_ajax_referer( 'mmc_send_quote_batch', 'nonce' );
        $recipient = sanitize_email( wp_unslash( $_POST['recipient'] ?? '' ) );
        $cc = sanitize_email( wp_unslash( $_POST['cc'] ?? '' ) );
        if ( ! is_email( $recipient ) ) wp_send_json_error( array( 'message'=>'Escribe un correo válido.' ), 422 );
        if ( $cc && ! is_email( $cc ) ) wp_send_json_error( array( 'message'=>'Escribe un correo de copia válido o deja el campo vacío.' ), 422 );
        $batch = absint( $_POST['batch_size'] ?? 3 );
        if ( ! in_array( $batch, array( 1, 2, 3, 4, 5 ), true ) ) $batch = 3;
        $safe_mode = ! empty( $_POST['safe_mode'] );
        if ( $safe_mode ) $batch = 1;
        $user_id = get_current_user_id();
        update_user_meta( $user_id, 'mmc_bulk_quote_recipient', $recipient );
        update_user_meta( $user_id, 'mmc_bulk_quote_cc', $cc );
        update_user_meta( $user_id, 'mmc_bulk_quote_batch', $batch );
        update_user_meta( $user_id, 'mmc_bulk_quote_safe_mode', $safe_mode ? '1' : '0' );
        $result = $this->process_quote_batch( $recipient, $batch, $user_id, $cc );
        if ( ! empty( $result['busy'] ) ) wp_send_json_error( array( 'message'=>'Ya hay un lote en proceso. Espera unos segundos.', 'busy'=>true ), 429 );
        wp_send_json_success( $result );
    }

    /** Consulta el historial del destinatario escrito sin recargar la página. */
    public function ajax_quote_batch_status() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message'=>'Sin permisos.' ), 403 );
        check_ajax_referer( 'mmc_send_quote_batch', 'nonce' );
        $recipient = sanitize_email( wp_unslash( $_POST['recipient'] ?? '' ) );
        if ( ! is_email( $recipient ) ) wp_send_json_error( array( 'message'=>'Escribe un correo válido.' ), 422 );
        $counts = $this->quote_batch_counts( $recipient );
        wp_send_json_success( array(
            'recipient'=>$recipient,
            'sent'=>$counts['sent'],
            'pending'=>$counts['pending'],
            'total'=>$counts['total'],
            'sent_tickets'=>array_slice( $counts['sent_tickets'], -8 ),
            'pending_tickets'=>array_slice( $counts['pending_tickets'], 0, 8 ),
            'last_error'=>$counts['last_error'],
        ) );
    }

    public function quote_batch_notice() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'edit-mm_quote' !== $screen->id ) return;
        if ( 'recipient' === ( $_GET['mmc_bulk_error'] ?? '' ) ) echo '<div class="notice notice-error is-dismissible"><p>Escribe un correo válido antes de enviar las cotizaciones.</p></div>';
        if ( 'cc' === ( $_GET['mmc_bulk_error'] ?? '' ) ) echo '<div class="notice notice-error is-dismissible"><p>Escribe un correo válido en el campo Con copia o déjalo vacío.</p></div>';
        if ( 'busy' === ( $_GET['mmc_bulk_error'] ?? '' ) ) echo '<div class="notice notice-warning is-dismissible"><p>Ya hay un lote en proceso. Espera un momento antes de intentarlo de nuevo.</p></div>';
        if ( isset( $_GET['mmc_bulk_sent'] ) ) {
            $sent = absint( $_GET['mmc_bulk_sent'] ); $remaining = absint( $_GET['mmc_bulk_remaining'] ?? 0 );
            echo '<div class="notice notice-success is-dismissible"><p>Se enviaron ' . esc_html( $sent ) . ' cotización(es). Quedan ' . esc_html( $remaining ) . ' pendientes para este correo.</p></div>';
        }
        if ( isset( $_GET['mmc_quote_retry_sent'] ) ) {
            $sent = absint( $_GET['mmc_quote_retry_sent'] );
            $failed = absint( $_GET['mmc_quote_retry_failed'] ?? 0 );
            $ticket = sanitize_text_field( wp_unslash( $_GET['mmc_quote_retry_ticket'] ?? '' ) );
            $class = $failed ? 'notice-warning' : 'notice-success';
            echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $ticket ?: 'Cotización' ) . ': se enviaron ' . esc_html( $sent ) . ' correo(s) pendiente(s).' . ( $failed ? ' No fue posible enviar ' . esc_html( $failed ) . '; revisa el estado mostrado en el panel.' : '' ) . '</p></div>';
        } elseif ( isset( $_GET['mmc_quote_retry_empty'] ) ) {
            echo '<div class="notice notice-info is-dismissible"><p>Esta cotización ya fue enviada a todos los destinatarios configurados.</p></div>';
        }
        if ( isset( $_GET['mmc_launch_notice_sent'] ) ) {
            $sent = absint( $_GET['mmc_launch_notice_sent'] );
            $failed = absint( $_GET['mmc_launch_notice_failed'] ?? 0 );
            $class = $failed ? 'notice-warning' : 'notice-success';
            echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>Correo informativo de inicio: ' . esc_html( $sent ) . ' enviado(s).' . ( $failed ? ' Quedaron ' . esc_html( $failed ) . ' destinatario(s) para reintentar.' : ' Todos los destinatarios configurados quedaron confirmados.' ) . '</p></div>';
        } elseif ( isset( $_GET['mmc_launch_notice_empty'] ) ) {
            echo '<div class="notice notice-info is-dismissible"><p>El correo informativo de inicio ya fue enviado a todos los destinatarios configurados.</p></div>';
        }
    }

    private function recent_quote_delivery_state( $post_id, $recipient ) {
        if ( $this->quote_was_delivered_to( $post_id, $recipient ) ) return array( 'key'=>'sent', 'label'=>'Enviado', 'detail'=>'WordPress aceptó el correo para este destinatario.' );
        $failure = get_post_meta( $post_id, '_mm_email_last_error_' . md5( strtolower( trim( (string) $recipient ) ) ), true );
        if ( is_array( $failure ) && ! empty( $failure['error'] ) ) return array( 'key'=>'error', 'label'=>'Error de envío', 'detail'=>$failure['error'] );
        return array( 'key'=>'pending', 'label'=>'Pendiente', 'detail'=>'No hay una entrega confirmada para este destinatario.' );
    }

    private function recent_quote_posts() {
        return get_posts( array(
            'post_type'      => 'mm_quote',
            'post_status'    => 'publish',
            'posts_per_page' => 4,
            'orderby'        => 'date ID',
            'order'          => 'DESC',
            'date_query'     => array( array( 'after'=>'2026-11-06 00:00:00', 'inclusive'=>true ) ),
        ) );
    }

    private function recent_quote_status_badge( $recipient, $state ) {
        $class = 'sent' === $state['key'] ? 'is-sent' : ( 'error' === $state['key'] ? 'is-error' : 'is-pending' );
        return '<span class="mmc-delivery-badge ' . esc_attr( $class ) . '" title="' . esc_attr( $state['detail'] ) . '">' . esc_html( $state['label'] ) . ': ' . esc_html( $recipient ) . '</span>';
    }

    private function recent_quote_delivery_rows( $posts ) {
        $sales = $this->notification_recipients();
        $cc = $this->commercial_cc_recipients();
        if ( ! $posts ) return '<tr class="mmc-recent-empty"><td colspan="6">No hay cotizaciones publicadas desde el 6 de noviembre de 2026.</td></tr>';
        ob_start();
        foreach ( $posts as $post ) {
            $quote = (array) get_post_meta( $post->ID, '_mm_quote', true );
            $ticket = 'MM-' . str_pad( (string) $post->ID, 5, '0', STR_PAD_LEFT );
            $customer = trim( ( $quote['firstName'] ?? '' ) . ' ' . ( $quote['lastName'] ?? '' ) );
            $sales_states = array(); foreach ( $sales as $recipient ) $sales_states[ $recipient ] = $this->recent_quote_delivery_state( $post->ID, $recipient );
            $cc_states = array(); foreach ( $cc as $recipient ) $cc_states[ $recipient ] = $this->recent_quote_delivery_state( $post->ID, $recipient );
            $states = array_merge( array_values( $sales_states ), array_values( $cc_states ) );
            $has_error = false; $all_sent = ! empty( $states ); $pending_count = 0;
            foreach ( $states as $state ) {
                if ( 'error' === $state['key'] ) $has_error = true;
                if ( 'sent' !== $state['key'] ) { $all_sent = false; $pending_count++; }
            }
            if ( ! $states ) $overall = array( 'label'=>'Sin destinatarios', 'class'=>'is-neutral' );
            elseif ( $all_sent ) $overall = array( 'label'=>'Enviado', 'class'=>'is-sent' );
            elseif ( $has_error ) $overall = array( 'label'=>'Error de envío', 'class'=>'is-error' );
            else $overall = array( 'label'=>'Pendiente', 'class'=>'is-pending' );
            $date_label = function_exists( 'mysql2date' ) ? mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $post->post_date ) : $post->post_date;
            $edit_url = function_exists( 'get_edit_post_link' ) ? get_edit_post_link( $post->ID, '' ) : '';
            $sales_text = array(); foreach ( $sales_states as $recipient=>$state ) $sales_text[] = $this->recent_quote_status_badge( $recipient, $state );
            $cc_text = array(); foreach ( $cc_states as $recipient=>$state ) $cc_text[] = $this->recent_quote_status_badge( $recipient, $state );
            ?>
            <tr>
                <td data-label="Fecha"><?php echo esc_html( $date_label ); ?></td>
                <td data-label="Ticket / cotización"><strong><?php echo esc_html( $ticket ); ?></strong><br><span class="mmc-recent-title"><?php echo esc_html( $post->post_title ); ?></span><br><span class="mmc-delivery-badge <?php echo esc_attr( $overall['class'] ); ?>"><?php echo esc_html( $overall['label'] ); ?></span></td>
                <td data-label="Cliente"><?php echo esc_html( $customer ?: 'Sin nombre' ); ?></td>
                <td data-label="Correo comercial"><?php echo $sales_text ? implode( '<br>', $sales_text ) : '<span class="mmc-recent-muted">Sin destinatario</span>'; ?></td>
                <td data-label="CC"><?php echo $cc_text ? implode( '<br>', $cc_text ) : '<span class="mmc-recent-muted">Sin CC</span>'; ?></td>
                <td data-label="Acciones" class="mmc-recent-actions">
                    <?php if ( $edit_url ) : ?><a class="button" href="<?php echo esc_url( $edit_url ); ?>" target="_blank" rel="noopener">Ver cotización</a><?php endif; ?>
                    <?php if ( $pending_count > 0 ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Se enviará esta cotización únicamente a los destinatarios que aparecen pendientes. ¿Deseas continuar?');">
                            <input type="hidden" name="action" value="mmc_send_pending_quote_recipients">
                            <input type="hidden" name="post_id" value="<?php echo esc_attr( $post->ID ); ?>">
                            <?php wp_nonce_field( 'mmc_send_pending_quote_' . $post->ID ); ?>
                            <button type="submit" class="button button-primary">Enviar a destinatarios pendientes</button>
                        </form>
                    <?php else : ?>
                        <button type="button" class="button" disabled>Sin destinatarios pendientes</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php
        }
        return ob_get_clean();
    }

    private function pending_quote_recipients( $post_id ) {
        $targets = array();
        foreach ( $this->notification_recipients() as $recipient ) {
            if ( ! $this->quote_was_delivered_to( $post_id, $recipient ) ) $targets[ strtolower( $recipient ) ] = array( 'email'=>$recipient, 'channel'=>'commercial_manual_retry', 'sales'=>true );
        }
        foreach ( $this->commercial_cc_recipients() as $recipient ) {
            $key = strtolower( $recipient );
            if ( ! isset( $targets[ $key ] ) && ! $this->quote_was_delivered_to( $post_id, $recipient ) ) $targets[ $key ] = array( 'email'=>$recipient, 'channel'=>'commercial_manual_cc_retry', 'sales'=>false );
        }
        return $targets;
    }

    private function launch_notice_recipients() {
        $recipients = array();
        foreach ( array_merge( $this->notification_recipients(), $this->commercial_cc_recipients() ) as $recipient ) {
            $key = strtolower( trim( (string) $recipient ) );
            if ( $key && ! isset( $recipients[ $key ] ) ) $recipients[ $key ] = $recipient;
        }
        return $recipients;
    }

    private function launch_notice_log() {
        $log = get_option( self::LAUNCH_NOTICE_LOG, array() );
        return is_array( $log ) ? $log : array();
    }

    private function launch_notice_pending_recipients() {
        $log = $this->launch_notice_log();
        $pending = array();
        foreach ( $this->launch_notice_recipients() as $key=>$recipient ) {
            if ( 'sent' !== ( $log[ $key ]['status'] ?? '' ) ) $pending[ $key ] = $recipient;
        }
        return $pending;
    }

    private function launch_notice_email_html() {
        return '<!doctype html><html lang="es"><body style="margin:0;background:#eef2f5;padding:28px 12px;font-family:Arial,Helvetica,sans-serif;color:#172b45;">'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td align="center">'
            . '<table role="presentation" width="680" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:680px;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 18px rgba(19,48,76,.12);">'
            . '<tr><td style="height:6px;background:#ff6200;font-size:0;line-height:0;">&nbsp;</td></tr>'
            . '<tr><td style="background:#13304c;padding:24px 30px;"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr><td style="color:#ffffff;font-size:23px;font-weight:bold;">Más Metros</td><td align="right" style="color:#d9e5ee;font-size:11px;font-weight:bold;letter-spacing:1px;">AVISO OPERATIVO</td></tr></table></td></tr>'
            . '<tr><td style="padding:30px;">'
            . '<p style="display:inline-block;margin:0 0 12px;padding:6px 10px;border-radius:999px;background:#fff3ea;color:#c64d00;font-size:11px;font-weight:bold;letter-spacing:.7px;">ACTUALIZACIÓN DEL COTIZADOR</p>'
            . '<h1 style="margin:0 0 18px;color:#13304c;font-size:25px;line-height:1.25;">El nuevo flujo de cotizaciones ya está activo</h1>'
            . '<p style="margin:0 0 14px;color:#4c5f71;font-size:15px;line-height:1.65;">Buenas tardes, equipo. Cordial saludo. Esperamos que se encuentren muy bien.</p>'
            . '<p style="margin:0 0 14px;color:#4c5f71;font-size:15px;line-height:1.65;">Este mensaje confirma la actualización del cotizador de Más Metros y de su sistema de notificaciones. Durante la etapa anterior, los mensajes recibidos correspondieron a pruebas y el seguimiento operativo se apoyó principalmente en el archivo Excel mientras se validaba el funcionamiento.</p>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:22px 0;border-left:5px solid #b42318;background:#fff1f0;border-radius:8px;"><tr><td style="padding:18px 20px;"><p style="margin:0 0 7px;color:#b42318;font-size:12px;font-weight:bold;letter-spacing:.8px;text-transform:uppercase;">A partir de ahora</p><p style="margin:0;color:#7a271a;font-size:16px;font-weight:bold;line-height:1.55;">Cada nueva cotización registrada será enviada automáticamente a los correos preseleccionados, con su información completa y respetando el orden en que fue generada.</p></td></tr></table>'
            . '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px;border:1px solid #e1e8ee;border-radius:8px;border-collapse:separate;border-spacing:0;overflow:hidden;">'
            . '<tr><td style="width:28px;padding:13px 8px 13px 16px;color:#ff6200;font-weight:bold;vertical-align:top;">✓</td><td style="padding:13px 16px 13px 4px;border-bottom:1px solid #e7edf2;color:#334a62;font-size:14px;line-height:1.55;">Los avisos llegarán a los destinatarios comerciales y correos con copia configurados.</td></tr>'
            . '<tr><td style="width:28px;padding:13px 8px 13px 16px;color:#ff6200;font-weight:bold;vertical-align:top;">✓</td><td style="padding:13px 16px 13px 4px;border-bottom:1px solid #e7edf2;color:#334a62;font-size:14px;line-height:1.55;">Cada correo incluirá los datos del cliente, servicio, ubicaciones, inventario, estado y valores disponibles.</td></tr>'
            . '<tr><td style="width:28px;padding:13px 8px 13px 16px;color:#ff6200;font-weight:bold;vertical-align:top;">✓</td><td style="padding:13px 16px 13px 4px;color:#334a62;font-size:14px;line-height:1.55;">El orden de llegada del correo permitirá continuar el seguimiento cronológico de las cotizaciones.</td></tr>'
            . '</table>'
            . '<p style="margin:0 0 14px;color:#4c5f71;font-size:15px;line-height:1.65;">El archivo Excel continuará disponible como respaldo y herramienta de comparación. Sin embargo, desde este aviso el seguimiento diario puede realizarse directamente desde la información enviada por correo electrónico.</p>'
            . '<p style="margin:0;color:#4c5f71;font-size:15px;line-height:1.65;">Si encuentran alguna diferencia entre el correo recibido y el registro del cotizador, por favor repórtenla para revisarla oportunamente.</p>'
            . '<div style="height:1px;background:#e7edf2;margin:24px 0 18px;"></div>'
            . '<p style="margin:0;color:#13304c;font-size:14px;font-weight:bold;line-height:1.55;">Equipo Más Metros</p><p style="margin:3px 0 0;color:#788897;font-size:12px;line-height:1.55;">Notificación informativa del sistema de cotizaciones.</p>'
            . '</td></tr></table></td></tr></table></body></html>';
    }

    public function send_launch_notice() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin permisos.' );
        check_admin_referer( 'mmc_send_launch_notice' );
        $redirect = admin_url( 'edit.php?post_type=mm_quote' );
        $pending = $this->launch_notice_pending_recipients();
        if ( ! $pending ) {
            wp_safe_redirect( add_query_arg( 'mmc_launch_notice_empty', 1, $redirect ) . '#mmc-recent-delivery-panel' );
            exit;
        }
        $log = $this->launch_notice_log();
        $message = $this->launch_notice_email_html();
        $sent = 0; $failed = 0;
        foreach ( $pending as $key=>$recipient ) {
            $this->last_mail_error = '';
            if ( $this->send_transactional_email( $recipient, 'Aviso de inicio · Nuevo flujo de cotizaciones Más Metros', $message ) ) {
                $log[ $key ] = array( 'email'=>$recipient, 'status'=>'sent', 'sent_at'=>gmdate( 'c' ) );
                $sent++;
            } else {
                $log[ $key ] = array( 'email'=>$recipient, 'status'=>'error', 'error'=>$this->last_mail_error ?: 'Error de correo sin detalle.', 'failed_at'=>gmdate( 'c' ) );
                $failed++;
            }
        }
        update_option( self::LAUNCH_NOTICE_LOG, $log, false );
        wp_safe_redirect( add_query_arg( array( 'mmc_launch_notice_sent'=>$sent, 'mmc_launch_notice_failed'=>$failed ), $redirect ) . '#mmc-recent-delivery-panel' );
        exit;
    }

    public function send_pending_quote_recipients() {
        if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Sin permisos.' );
        $post_id = absint( $_POST['post_id'] ?? 0 );
        check_admin_referer( 'mmc_send_pending_quote_' . $post_id );
        $redirect = admin_url( 'edit.php?post_type=mm_quote' );
        if ( ! $post_id || 'mm_quote' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) wp_die( 'La cotización ya no está disponible.' );
        $targets = $this->pending_quote_recipients( $post_id );
        if ( ! $targets ) {
            wp_safe_redirect( add_query_arg( 'mmc_quote_retry_empty', 1, $redirect ) . '#mmc-recent-delivery-panel' );
            exit;
        }
        $ticket = 'MM-' . str_pad( (string) $post_id, 5, '0', STR_PAD_LEFT );
        $message = $this->quote_email_message( $post_id, 'Nueva cotización recibida', 'Este informe fue reenviado manualmente desde el panel de Cotizaciones porque este destinatario figuraba como pendiente.' );
        $sent = 0; $failed = 0;
        foreach ( $targets as $target ) {
            $this->last_mail_error = '';
            if ( $this->send_transactional_email( $target['email'], 'Nueva cotización ' . $ticket . ' · Más Metros', $message ) ) {
                $this->record_quote_delivery( $post_id, $target['email'], $target['channel'] );
                if ( $target['sales'] ) update_post_meta( $post_id, '_mm_quote_sales_notification_' . md5( strtolower( $target['email'] ) ), gmdate( 'c' ) );
                $sent++;
            } else {
                $this->record_quote_delivery_error( $post_id, $target['email'], $target['channel'] );
                $failed++;
            }
        }
        wp_safe_redirect( add_query_arg( array( 'mmc_quote_retry_sent'=>$sent, 'mmc_quote_retry_failed'=>$failed, 'mmc_quote_retry_ticket'=>$ticket ), $redirect ) . '#mmc-recent-delivery-panel' );
        exit;
    }

    public function ajax_recent_quote_delivery() {
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message'=>'Sin permisos.' ), 403 );
        check_ajax_referer( 'mmc_recent_quote_delivery', 'nonce' );
        $posts = $this->recent_quote_posts();
        wp_send_json_success( array( 'rows'=>$this->recent_quote_delivery_rows( $posts ), 'count'=>count( $posts ) ) );
    }

    /** Reporte dinámico de las cuatro cotizaciones más recientes desde el 6 de noviembre de 2026. */
    public function recent_quote_delivery_panel() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'edit-mm_quote' !== $screen->id || ! current_user_can( 'manage_options' ) ) return;
        $recent = $this->recent_quote_posts();
        $sales = $this->notification_recipients();
        $launch_recipients = $this->launch_notice_recipients();
        $launch_pending = $this->launch_notice_pending_recipients();
        $launch_sent = count( $launch_recipients ) - count( $launch_pending );
        $nonce = wp_create_nonce( 'mmc_recent_quote_delivery' );
        ?>
        <style>
            #mmc-recent-delivery-panel{box-sizing:border-box;clear:both;width:auto;max-width:100%;margin:24px 0 28px;padding:20px 24px;background:#fff;border:1px solid #c3c4c7;border-left:5px solid #13304c;box-shadow:0 1px 1px rgba(0,0,0,.04)}
            #mmc-recent-delivery-panel *{box-sizing:border-box}
            #mmc-recent-delivery-panel h2{margin:0 0 8px;color:#13304c}
            #mmc-recent-delivery-panel .mmc-recent-intro{margin:0 0 8px}
            #mmc-recent-delivery-panel .mmc-recent-count{margin:0 0 16px;color:#646970}
            .mmc-recent-header{display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,390px);align-items:start;gap:18px 28px;margin-bottom:16px}
            .mmc-recent-header .mmc-recent-count{margin-bottom:0!important}
            .mmc-launch-notice{padding:16px;border:1px solid #ffd2b3;border-radius:8px;background:#fff8f2}
            .mmc-launch-notice__eyebrow{display:block;margin-bottom:5px;color:#c64d00;font-size:11px;font-weight:700;letter-spacing:.7px;text-transform:uppercase}
            .mmc-launch-notice strong{color:#13304c}
            .mmc-launch-notice p{margin:7px 0 12px;color:#526173;font-size:12px;line-height:1.5}
            .mmc-launch-notice form{margin:0}
            .mmc-launch-notice .button{width:100%;height:auto;min-height:38px;padding:7px 12px;white-space:normal;font-weight:600}
            .mmc-launch-notice__status{display:block;margin-top:8px;color:#646970;font-size:11px;line-height:1.4;overflow-wrap:anywhere}
            .mmc-launch-notice__status.is-complete{color:#16794c;font-weight:600}
            .mmc-recent-table-wrap{width:100%;max-width:100%;overflow-x:auto;border:1px solid #dcdcde}
            .mmc-recent-table{width:100%;min-width:980px;border:0!important}
            .mmc-recent-table th:last-child{text-align:right}
            .mmc-recent-title,.mmc-recent-muted{color:#646970}
            .mmc-delivery-badge{display:inline-block;max-width:100%;margin:4px 4px 0 0;padding:3px 7px;border-radius:12px;overflow-wrap:anywhere}
            .mmc-delivery-badge.is-sent{background:#e6f4ea;color:#16794c}
            .mmc-delivery-badge.is-pending{background:#fff4ce;color:#7a4d00}
            .mmc-delivery-badge.is-error{background:#fbeaea;color:#8a2424}
            .mmc-delivery-badge.is-neutral{background:#f0f0f1;color:#50575e}
            .mmc-recent-actions{text-align:right;white-space:normal}
            .mmc-recent-actions form{display:inline-block;margin:6px 0 0 6px}
            .mmc-recent-actions .button{white-space:normal;height:auto;min-height:32px;line-height:1.3;padding-top:6px;padding-bottom:6px}
            .mmc-recent-empty td{text-align:center;padding:24px!important;color:#646970}
            @media(max-width:1200px){.mmc-recent-header{grid-template-columns:1fr}.mmc-launch-notice{max-width:none}}
            @media(max-width:782px){
                #mmc-recent-delivery-panel{padding:16px 12px;border-left-width:4px}
                .mmc-recent-table-wrap{overflow:visible;border:0}
                .mmc-recent-table{min-width:0;background:transparent;border:0!important;box-shadow:none}
                .mmc-recent-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
                .mmc-recent-table tbody,.mmc-recent-table tr,.mmc-recent-table td{display:block;width:100%}
                .mmc-recent-table tr{margin:0 0 14px;border:1px solid #dcdcde;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.04)}
                .mmc-recent-table td{display:grid;grid-template-columns:minmax(112px,32%) minmax(0,1fr);gap:12px;padding:12px!important;border:0!important;border-bottom:1px solid #f0f0f1!important;overflow-wrap:anywhere}
                .mmc-recent-table td::before{content:attr(data-label);font-weight:600;color:#1d2327}
                .mmc-recent-table td:last-child{border-bottom:0!important}
                .mmc-recent-actions{text-align:left}
                .mmc-recent-actions form{display:block;margin:8px 0 0}
                .mmc-recent-actions .button{width:100%;min-height:40px;text-align:center}
            }
            @media(max-width:480px){
                #mmc-recent-delivery-panel{padding-inline:10px}
                .mmc-recent-table td{grid-template-columns:1fr;gap:6px}
            }
        </style>
        <div id="mmc-recent-delivery-panel">
            <div class="mmc-recent-header">
                <div>
                    <h2>Estado de correos de cotizaciones recientes</h2>
                    <p class="mmc-recent-intro">Se muestran las cuatro cotizaciones más recientes desde el 6 de noviembre de 2026. El estado confirma que WordPress aceptó el envío; no significa que el destinatario ya haya abierto el mensaje.</p>
                    <p class="mmc-recent-count">Mostrando <strong data-mmc-recent-count><?php echo esc_html( count( $recent ) ); ?></strong> cotización(es). La vista se actualiza automáticamente.</p>
                </div>
                <aside class="mmc-launch-notice" aria-label="Correo informativo temporal">
                    <span class="mmc-launch-notice__eyebrow">Acción temporal</span>
                    <strong>Correo informativo de inicio</strong>
                    <p>Confirma al equipo que el nuevo flujo automático de cotizaciones ya está activo.</p>
                    <?php if ( $launch_recipients && $launch_pending ) : ?>
                        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Se enviará el aviso informativo a <?php echo esc_js( count( $launch_pending ) ); ?> destinatario(s) pendiente(s). ¿Deseas continuar?');">
                            <input type="hidden" name="action" value="mmc_send_launch_notice">
                            <?php wp_nonce_field( 'mmc_send_launch_notice' ); ?>
                            <button type="submit" class="button button-primary"><?php echo $launch_sent ? 'Reintentar aviso pendiente' : 'Enviar correo de inicio'; ?></button>
                        </form>
                        <span class="mmc-launch-notice__status"><?php echo esc_html( count( $launch_pending ) ); ?> pendiente(s) de <?php echo esc_html( count( $launch_recipients ) ); ?> · <?php echo esc_html( implode( ', ', array_values( $launch_recipients ) ) ); ?></span>
                    <?php elseif ( $launch_recipients ) : ?>
                        <button type="button" class="button" disabled>Aviso enviado</button>
                        <span class="mmc-launch-notice__status is-complete">Enviado a los <?php echo esc_html( count( $launch_recipients ) ); ?> destinatarios configurados.</span>
                    <?php else : ?>
                        <button type="button" class="button" disabled>Configura destinatarios</button>
                        <span class="mmc-launch-notice__status">Agrega correos comerciales o CC en Más Metros &gt; Ajustes.</span>
                    <?php endif; ?>
                </aside>
            </div>
            <?php if ( ! $sales ) : ?><div class="notice notice-warning inline"><p>No hay destinatarios comerciales configurados en Ajustes.</p></div><?php endif; ?>
            <div class="mmc-recent-table-wrap">
                <table class="widefat striped mmc-recent-table">
                    <thead><tr><th>Fecha</th><th>Ticket / cotización</th><th>Cliente</th><th>Correo comercial</th><th>CC</th><th>Acciones</th></tr></thead>
                    <tbody data-mmc-recent-rows><?php echo $this->recent_quote_delivery_rows( $recent ); ?></tbody>
                </table>
            </div>
        </div>
        <script>
        (function(){
            var panel=document.getElementById('mmc-recent-delivery-panel');
            var wrap=document.querySelector('#wpbody-content .wrap');
            var list=wrap&&wrap.querySelector('#posts-filter');
            if(wrap&&panel){if(list&&list.parentNode===wrap)list.insertAdjacentElement('afterend',panel);else wrap.appendChild(panel);}
            if(!panel||typeof ajaxurl==='undefined'||typeof window.fetch!=='function')return;
            var timer=null;
            function refresh(){
                if(document.hidden)return;
                var body=new URLSearchParams();body.set('action','mmc_recent_quote_delivery');body.set('nonce','<?php echo esc_js( $nonce ); ?>');
                fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()})
                    .then(function(response){return response.json();})
                    .then(function(result){if(!result||!result.success||!result.data)return;var rows=panel.querySelector('[data-mmc-recent-rows]');var count=panel.querySelector('[data-mmc-recent-count]');if(rows)rows.innerHTML=result.data.rows||'';if(count)count.textContent=String(result.data.count||0);})
                    .catch(function(){});
            }
            timer=window.setInterval(refresh,30000);
            window.addEventListener('beforeunload',function(){if(timer)window.clearInterval(timer);});
        })();
        </script>
        <?php
    }

    /** Panel al pie del listado de Cotizaciones, reservado a administradores. */
    public function quote_batch_panel() {
        $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( ! $screen || 'edit-mm_quote' !== $screen->id || ! current_user_can( 'manage_options' ) ) return;
        $user_id = get_current_user_id();
        $recipient = sanitize_email( get_user_meta( $user_id, 'mmc_bulk_quote_recipient', true ) );
        $cc = sanitize_email( get_user_meta( $user_id, 'mmc_bulk_quote_cc', true ) );
        $batch = absint( get_user_meta( $user_id, 'mmc_bulk_quote_batch', true ) );
        $safe_option = get_user_meta( $user_id, 'mmc_bulk_quote_safe_mode', true );
        $safe_mode = '' === $safe_option ? true : '1' === $safe_option;
        if ( ! in_array( $batch, array( 1, 2, 3, 4, 5 ), true ) ) $batch = 3;
        $counts = is_email( $recipient ) ? $this->quote_batch_counts( $recipient ) : array( 'sent'=>0, 'pending'=>count( get_posts( array( 'post_type'=>'mm_quote', 'post_status'=>'publish', 'posts_per_page'=>-1 ) ) ), 'sent_tickets'=>array(), 'pending_tickets'=>array(), 'last_error'=>'' );
        $pending = $counts['pending']; $already_sent = $counts['sent']; $total_quotes = $pending + $already_sent;
        $progress_percent = $total_quotes ? round( ( $already_sent / $total_quotes ) * 100 ) : 100;
        $button_label = $already_sent && $pending ? 'Continuar envío restante' : ( $pending ? 'Iniciar envío automático' : 'Todo enviado' );
        $recent_sent = array_slice( $counts['sent_tickets'], -8 );
        $next_pending = array_slice( $counts['pending_tickets'], 0, 8 );
        ?>
        <div id="mmc-bulk-email-panel" class="mmc-bulk-email-panel" data-pending="<?php echo esc_attr( $pending ); ?>" data-sent="<?php echo esc_attr( $already_sent ); ?>" style="box-sizing:border-box;width:100%;max-width:none;margin:24px 0 28px;padding:20px 24px;background:#fff;border:1px solid #c3c4c7;border-left:5px solid #13304c;box-shadow:0 1px 1px rgba(0,0,0,.04);">
            <h2 style="margin:0 0 8px;color:#13304c;">Enviar cotizaciones por correo</h2>
            <p style="margin:0 0 16px;">Envía las cotizaciones que existen actualmente, desde la más antigua hasta la más nueva. Mientras no exista SMTP, el modo seguro envía una cotización cada 60 segundos: hasta 60 por hora si el servidor las acepta sin errores. Si el servidor local de correo falla, conserva el ticket pendiente y amplía la espera antes de reintentarlo. Puedes cancelar o salir de la página: el proceso se pausa y conserva lo enviado para continuar después.</p>
            <form id="mmc-bulk-email-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'mmc_send_quote_batch' ); ?>
                <input type="hidden" name="action" value="mmc_send_quote_batch">
                <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:14px 18px;">
                    <p style="margin:0;flex:1 1 260px;"><label for="mmc-bulk-recipient"><strong>Correo destinatario</strong></label><br><input id="mmc-bulk-recipient" name="recipient" type="email" class="regular-text" style="width:100%;" value="<?php echo esc_attr( $recipient ); ?>" placeholder="destinatario@ejemplo.com" required></p>
                    <p style="margin:0;flex:1 1 260px;"><label for="mmc-bulk-cc"><strong>Con copia (CC)</strong> <span style="font-weight:normal;color:#646970;">opcional</span></label><br><input id="mmc-bulk-cc" name="cc" type="email" class="regular-text" style="width:100%;" value="<?php echo esc_attr( $cc ); ?>" placeholder="copia@ejemplo.com"></p>
                    <p style="margin:0;flex:0 1 235px;"><label for="mmc-bulk-size"><strong>Cotizaciones por lote</strong></label><br><select id="mmc-bulk-size" name="batch_size"><option value="1" <?php selected( $batch, 1 ); ?>>1 por vez — modo seguro sin SMTP</option><option value="2" <?php selected( $batch, 2 ); ?>>2 por vez</option><option value="3" <?php selected( $batch, 3 ); ?>>3 por vez — recomendado con SMTP</option><option value="4" <?php selected( $batch, 4 ); ?>>4 por vez</option><option value="5" <?php selected( $batch, 5 ); ?>>5 por vez</option></select></p>
                    <p style="margin:0;flex:0 0 auto;"><?php submit_button( $button_label, 'primary large', 'submit', false ); ?></p>
                </div>
                <p style="margin:12px 0 0;"><label><input id="mmc-bulk-safe-mode" name="safe_mode" type="checkbox" value="1" <?php checked( $safe_mode ); ?>> <strong>Modo seguro sin SMTP:</strong> fuerza una cotización cada 60 segundos, aunque el selector tenga otro lote.</label></p>
                <p id="mmc-bulk-summary" class="description" style="margin:12px 0 0;"><?php if ( $already_sent ) : ?><strong><?php echo esc_html( $already_sent ); ?> enviadas</strong> · <strong><?php echo esc_html( $pending ); ?> pendientes</strong> para este destinatario.<?php else : ?>No se detectan cotizaciones enviadas anteriormente a este correo. <strong>0 enviadas</strong> · <strong><?php echo esc_html( $pending ); ?> pendientes</strong>.<?php endif; ?></p>
                <div id="mmc-bulk-history" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px 24px;margin-top:12px;padding:12px 14px;background:#f6f8fa;border:1px solid #e1e6eb;border-radius:4px;font-size:12px;line-height:1.5;">
                    <div><strong>Últimas enviadas:</strong><br><span id="mmc-bulk-sent-list"><?php echo esc_html( $recent_sent ? implode( ', ', $recent_sent ) : 'Ninguna todavía' ); ?></span></div>
                    <div><strong>Próximas pendientes:</strong><br><span id="mmc-bulk-pending-list"><?php echo esc_html( $next_pending ? implode( ', ', $next_pending ) : 'Ninguna' ); ?></span></div>
                    <div id="mmc-bulk-last-error" style="grid-column:1/-1;color:#8a2424;<?php echo empty( $counts['last_error'] ) ? 'display:none;' : ''; ?>"><strong>Último error registrado:</strong> <span><?php echo esc_html( $counts['last_error'] ); ?></span></div>
                </div>
            </form>
            <div id="mmc-bulk-progress-wrap" <?php echo is_email( $recipient ) ? '' : 'hidden'; ?> style="margin-top:20px;">
                <div style="display:flex;justify-content:space-between;gap:16px;margin-bottom:7px;"><strong id="mmc-bulk-progress-title" style="color:#13304c;">Progreso guardado</strong><span id="mmc-bulk-progress-count"><?php echo esc_html( $already_sent ); ?> / <?php echo esc_html( $total_quotes ); ?></span></div>
                <div style="height:12px;background:#e8edf2;border-radius:99px;overflow:hidden;"><div id="mmc-bulk-progress-bar" style="width:<?php echo esc_attr( $progress_percent ); ?>%;height:100%;background:#ff6200;transition:width .35s ease;"></div></div>
                <p id="mmc-bulk-progress-status" aria-live="polite" style="margin:9px 0 0;color:#526173;"><?php echo $already_sent ? esc_html( $already_sent . ' cotización(es) enviadas anteriormente. Quedan ' . $pending . '.' ) : ''; ?></p>
                <ul id="mmc-bulk-progress-log" style="margin:10px 0 0;padding-left:18px;max-height:130px;overflow:auto;color:#526173;"></ul>
            </div>
        </div>
        <script>
        (function(){
            var panel=document.getElementById('mmc-bulk-email-panel'), form=document.getElementById('mmc-bulk-email-form'); if(!panel||!form||!window.fetch)return;
            var page=document.querySelector('#wpbody-content > .wrap')||document.querySelector('#wpbody-content .wrap'); if(page&&panel.parentNode!==page)page.appendChild(panel);
            var button=form.querySelector('[type="submit"]'), recipient=form.querySelector('[name="recipient"]'), copy=form.querySelector('[name="cc"]'), size=form.querySelector('[name="batch_size"]'), safe=form.querySelector('[name="safe_mode"]'), wrap=document.getElementById('mmc-bulk-progress-wrap'), bar=document.getElementById('mmc-bulk-progress-bar'), count=document.getElementById('mmc-bulk-progress-count'), status=document.getElementById('mmc-bulk-progress-status'), title=document.getElementById('mmc-bulk-progress-title'), log=document.getElementById('mmc-bulk-progress-log'), summary=document.getElementById('mmc-bulk-summary'), sentList=document.getElementById('mmc-bulk-sent-list'), pendingList=document.getElementById('mmc-bulk-pending-list'), lastError=document.getElementById('mmc-bulk-last-error');
            var ajaxUrl='<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', nonce='<?php echo esc_js( wp_create_nonce( 'mmc_send_quote_batch' ) ); ?>';
            var currentRemaining=Number(panel.getAttribute('data-pending'))||0, completed=Number(panel.getAttribute('data-sent'))||0, total=currentRemaining+completed, running=false, cancelRequested=false, timer=null, lookupTimer=null, lookupSequence=0, zeroRetries=0, normalDelay=60, recoveryDelays=[120,180,300], statusRecipient=(recipient.value||'').trim().toLowerCase();
            function setButtonLabel(label){if(button.tagName==='INPUT')button.value=label;else button.textContent=label;}
            function syncSafeMode(){if(safe.checked){size.value='1';size.disabled=true;}else if(!running){size.disabled=false;}}
            function addLog(text){var item=document.createElement('li');item.textContent=text;log.appendChild(item);log.scrollTop=log.scrollHeight;}
            function normalizedRecipient(){return (recipient.value||'').trim().toLowerCase();}
            function update(remaining,text,sentTotal,totalNow){currentRemaining=remaining;if(typeof sentTotal==='number'&&!isNaN(sentTotal))completed=sentTotal;if(typeof totalNow==='number'&&!isNaN(totalNow))total=totalNow;else total=completed+remaining;var percent=total?Math.min(100,Math.round((completed/total)*100)):100;bar.style.width=percent+'%';count.textContent=completed+' / '+total;status.textContent=text;if(completed){summary.innerHTML='<strong>'+completed+' enviadas</strong> · <strong>'+currentRemaining+' pendientes</strong> para este destinatario.';}else{summary.innerHTML='No se detectan cotizaciones enviadas anteriormente a este correo. <strong>0 enviadas</strong> · <strong>'+currentRemaining+' pendientes</strong>.';}}
            function applyStatus(result){completed=Number(result.sent)||0;currentRemaining=Number(result.pending)||0;total=Number(result.total)||0;statusRecipient=(result.recipient||normalizedRecipient()).toLowerCase();panel.setAttribute('data-sent',completed);panel.setAttribute('data-pending',currentRemaining);wrap.hidden=false;sentList.textContent=(result.sent_tickets||[]).length?result.sent_tickets.join(', '):'Ninguna todavía';pendingList.textContent=(result.pending_tickets||[]).length?result.pending_tickets.join(', '):'Ninguna';var errorText=result.last_error||'';lastError.style.display=errorText?'':'none';lastError.querySelector('span').textContent=errorText;title.textContent='Progreso guardado';update(currentRemaining,completed?completed+' cotización(es) enviadas anteriormente. Quedan '+currentRemaining+'.':'Este destinatario comienza desde cero. Se enviará primero la cotización más antigua.',completed,total);button.disabled=!currentRemaining;setButtonLabel(currentRemaining?(completed?'Continuar envío restante':'Iniciar envío automático'):'Todo enviado');}
            function stop(message,state){if(timer){clearTimeout(timer);timer=null;}running=false;button.disabled=false;recipient.disabled=false;copy.disabled=false;safe.disabled=false;syncSafeMode();button.style.background='';button.style.borderColor='';if(state==='error'){setButtonLabel('Reintentar envío pendiente');title.textContent='Envío detenido';}else if(state==='cancelled'){setButtonLabel('Continuar envío restante');title.textContent='Envío cancelado';}else{setButtonLabel('Envío finalizado');title.textContent='Envío completado';button.disabled=true;}status.textContent=message;}
            function schedule(seconds,message){title.textContent=message;status.textContent='Puedes cancelar mientras esperas. El proceso conserva las cotizaciones ya enviadas.';timer=setTimeout(function(){timer=null;send();},seconds*1000);}
            function cancel(){cancelRequested=true;if(timer){clearTimeout(timer);timer=null;addLog('Envío cancelado por el usuario.');stop('El proceso fue cancelado. Puedes continuarlo después sin repetir correos.','cancelled');}else{button.disabled=true;setButtonLabel('Cancelando…');status.textContent='Se detendrá cuando termine el lote que ya está en proceso.';}}
            function lookupRecipient(startAfter){if(!recipient.checkValidity()||!recipient.value){recipient.reportValidity();return;}var requested=normalizedRecipient(), sequence=++lookupSequence;button.disabled=true;setButtonLabel('Consultando historial…');summary.textContent='Consultando las cotizaciones enviadas a '+recipient.value+'…';var data=new URLSearchParams();data.append('action','mmc_quote_batch_status');data.append('nonce',nonce);data.append('recipient',recipient.value);fetch(ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:data.toString()}).then(function(response){return response.json();}).then(function(json){if(sequence!==lookupSequence||requested!==normalizedRecipient())return;if(!json.success)throw new Error((json.data&&json.data.message)||'No fue posible consultar el historial.');applyStatus(json.data);if(startAfter&&currentRemaining)startSending();}).catch(function(error){if(sequence!==lookupSequence)return;summary.textContent=error.message;button.disabled=false;setButtonLabel('Consultar nuevamente');});}
            function send(){
                var data=new URLSearchParams();data.append('action','mmc_send_quote_batch');data.append('nonce',nonce);data.append('recipient',recipient.value);data.append('cc',copy.value);data.append('batch_size',safe.checked?'1':size.value);if(safe.checked)data.append('safe_mode','1');
                title.textContent='Enviando cotización…';status.textContent=safe.checked?'Enviando una cotización. Si el servidor responde correctamente, la siguiente se programará en 60 segundos.':'Enviando hasta '+size.value+' cotizaciones. El siguiente lote se programará en 60 segundos.';
                fetch(ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:data.toString()}).then(function(response){return response.json();}).then(function(json){
                    if(!json.success)throw new Error((json.data&&json.data.message)||'No fue posible enviar el lote.');
                    var result=json.data, tickets=(result.tickets||[]), errors=(result.errors||[]), sent=Number(result.sent)||0, remaining=Number(result.remaining)||0, sentTotal=Number(result.sent_total), totalNow=Number(result.total); update(remaining,'Lote procesado. Quedan '+remaining+' cotización(es).',sentTotal,totalNow); addLog('Enviadas: '+(tickets.length?tickets.join(', '):'ninguna')+'. Pendientes actuales: '+remaining+'.');
                    errors.slice(0,3).forEach(function(error){addLog('Error del servidor: '+error);});
                    if(cancelRequested){addLog('Envío cancelado por el usuario.');stop('El proceso fue cancelado después de terminar el lote actual. Puedes continuarlo sin repetir correos.','cancelled');return;}
                    if(!remaining){update(0,'Todas las cotizaciones pendientes fueron aceptadas por WordPress.',sentTotal,totalNow);stop('Proceso terminado. Puedes dejar esta página o usar otro correo de prueba.','complete');return;}
                    if(errors.length){safe.checked=true;size.value='1';zeroRetries++;addLog('Modo seguro activado: se intentará una sola cotización por minuto.');if(zeroRetries<=3){var wait=recoveryDelays[zeroRetries-1];addLog('Reintento '+zeroRetries+' de 3 programado en '+wait+' segundos para dar tiempo al servidor de correo.');schedule(wait,'Pausa de recuperación: '+wait+' segundos…');return;}stop('El servidor rechazó tres intentos consecutivos. Las cotizaciones fallidas siguen pendientes y podrás continuarlas después.','error');return;}
                    if(sent>0){zeroRetries=0;schedule(normalDelay,'Esperando '+normalDelay+' segundos…');return;}
                    zeroRetries++;
                    if(zeroRetries<=3){var wait=recoveryDelays[zeroRetries-1];addLog('Reintento '+zeroRetries+' de 3 programado en '+wait+' segundos.');schedule(wait,'Pausa de recuperación: '+wait+' segundos…');return;}
                    stop('El servidor rechazó tres intentos consecutivos. Revisa el último error mostrado en el registro y vuelve a intentarlo más tarde.','error');
                }).catch(function(error){addLog('Error: '+error.message);if(cancelRequested){stop('El proceso fue cancelado.','cancelled');return;}stop(error.message,'error');});
            }
            function startSending(){if(!currentRemaining){wrap.hidden=false;title.textContent='Sin pendientes';status.textContent='No hay cotizaciones pendientes para este correo.';return;}if(copy.value&&!copy.checkValidity()){copy.reportValidity();return;}if(safe.checked)size.value='1';var copyText=copy.value&&copy.value.toLowerCase()!==recipient.value.toLowerCase()?' con copia a '+copy.value:'', cadence=safe.checked?'una cotización cada 60 segundos':'lotes de '+size.value+' cada 60 segundos';if(!window.confirm('Se enviarán automáticamente las cotizaciones de la más antigua a la más nueva a '+recipient.value+copyText+', '+cadence+'. La cotización más reciente será la última. ¿Deseas continuar?'))return;running=true;cancelRequested=false;zeroRetries=0;wrap.hidden=false;recipient.disabled=true;copy.disabled=true;safe.disabled=true;size.disabled=true;button.disabled=false;setButtonLabel('Cancelar envío automático');button.style.background='#b32d2e';button.style.borderColor='#b32d2e';log.innerHTML='';update(currentRemaining,'Preparando primero la cotización más antigua…',completed,total);send();}
            form.addEventListener('submit',function(event){event.preventDefault();if(running){if(window.confirm('¿Quieres cancelar el envío automático? El lote que ya está procesándose puede terminar antes de detenerse.'))cancel();return;}if(!recipient.checkValidity()){recipient.reportValidity();return;}if(statusRecipient!==normalizedRecipient()){lookupRecipient(true);return;}startSending();});
            recipient.addEventListener('input',function(){if(running)return;statusRecipient='';lookupSequence++;if(lookupTimer)clearTimeout(lookupTimer);button.disabled=true;setButtonLabel('Consultando historial…');summary.textContent='Escribe el correo completo para consultar su historial.';lookupTimer=setTimeout(function(){lookupTimer=null;if(recipient.checkValidity()&&recipient.value)lookupRecipient(false);},600);});
            recipient.addEventListener('change',function(){if(!running&&recipient.checkValidity()&&recipient.value&&statusRecipient!==normalizedRecipient())lookupRecipient(false);});
            safe.addEventListener('change',syncSafeMode);
            syncSafeMode();
            button.disabled=!currentRemaining;
        })();
        </script>
        <?php
    }

    public function quote_columns( $columns ) { return array( 'cb'=>$columns['cb'], 'title'=>'Ticket', 'mm_customer'=>'Cliente', 'mm_service'=>'Servicio', 'mm_total'=>'Total estimado', 'mm_intent'=>'Interés / prioridad', 'mm_status'=>'Estado', 'date'=>'Fecha' ); }
    public function quote_column_content( $column, $post_id ) {
        $q = get_post_meta( $post_id, '_mm_quote', true );
        $c = get_post_meta( $post_id, '_mm_calculation', true );
        $s = get_post_meta( $post_id, '_mm_status', true ) ?: 'new';
        if ( 'mm_customer' === $column ) echo esc_html( ( $q['firstName'] ?? '' ) . ' ' . ( $q['lastName'] ?? '' ) );
        elseif ( 'mm_service' === $column ) echo esc_html( $q['service'] ?? '' );
        elseif ( 'mm_total' === $column ) echo ! empty( $c['needsAdvisor'] ) ? ( isset( $c['subtotal'] ) && $c['subtotal'] > 0 ? esc_html( '$' . number_format_i18n( $c['subtotal'], 0 ) . ' parcial · falta tarifa' ) : 'Pendiente de tarifa' ) : ( isset( $c['total'] ) ? esc_html( '$' . number_format_i18n( $c['total'], 0 ) ) : 'Pendiente de cálculo' );
        elseif ( 'mm_intent' === $column ) {
            $intent = get_post_meta( $post_id, '_mm_intent', true );
            echo '<span class="mmc-intent mmc-intent--' . esc_attr( $intent ) . '">' . esc_html( $this->intent_label( $post_id ) ) . '</span>';
            if ( in_array( $intent, array( 'reserve', 'payment', 'paid' ), true ) ) {
                $amount = get_post_meta( $post_id, '_mm_payment_amount', true );
                if ( ! $amount ) $amount = $c['reserve'] ?? 0;
                echo '<br><small>' . ( ! empty( $c['needsAdvisor'] ) ? 'Importe por confirmar' : esc_html( 'Pago: $' . number_format_i18n( $amount, 0 ) ) ) . '</small>';
            }
        } elseif ( 'mm_status' === $column ) {
            $labels = array( 'new'=>'Nuevo', 'contacted'=>'Contactado', 'paid'=>'Pagado', 'payment_failed'=>'Pago no aprobado', 'refunded'=>'Reembolsado', 'closed'=>'Cerrado' );
            echo '<span class="mmc-status mmc-status--' . esc_attr( $s ) . '">' . esc_html( $labels[ $s ] ?? $s ) . '</span>';
        }
    }
    public function quote_metabox() { add_meta_box('mmc_inventory_detail','Inventario y destino',array($this,'inventory_detail_box'),'mm_quote','normal','default'); add_meta_box('mmc_quote_detail','Datos de cotización',array($this,'quote_detail_box'),'mm_quote','normal','high'); }
    public function quote_detail_box($post) { $q=get_post_meta($post->ID,'_mm_quote',true); $c=get_post_meta($post->ID,'_mm_calculation',true); $s=get_post_meta($post->ID,'_mm_status',true)?:'new'; $payment_status=get_post_meta($post->ID,'_mm_payment_status',true); $order_id=absint(get_post_meta($post->ID,'_mm_wc_order_id',true)); wp_nonce_field('mmc_quote_status','mmc_quote_status_nonce'); echo '<p><strong>'.esc_html($this->intent_label($post->ID)).'</strong></p>'; if($order_id){echo '<p><strong>Pago WooCommerce:</strong> '.esc_html($payment_status?:'pending').' · Pedido #'.esc_html($order_id); if(function_exists('wc_get_order')){$order=wc_get_order($order_id);if($order)echo ' · <a href="'.esc_url($order->get_edit_order_url()).'">Abrir pedido</a>';} echo '</p>';} else echo '<p>Solicitud comercial sin pedido de pago creado.</p>'; echo '<p><label>Estado <select name="mmc_status"><option value="new" '.selected($s,'new',false).'>Nuevo</option><option value="contacted" '.selected($s,'contacted',false).'>Contactado</option><option value="paid" '.selected($s,'paid',false).'>Pagado</option><option value="payment_failed" '.selected($s,'payment_failed',false).'>Pago no aprobado</option><option value="refunded" '.selected($s,'refunded',false).'>Reembolsado</option><option value="closed" '.selected($s,'closed',false).'>Cerrado</option></select></label></p><h3>Cliente</h3><p>'.esc_html(($q['firstName']??'').' '.($q['lastName']??'').' · '.($q['email']??'').' · '.($q['phone']??'')).'</p><h3>Ubicación</h3><p>'.esc_html(($q['originAddress']??'').' — '.($q['originCity']??'')).'<br>Coordenadas: '.esc_html(($q['latitude']??'').' , '.($q['longitude']??'')).'</p>'; if(!empty($q['latitude'])&&!empty($q['longitude'])) { $lat=(float)$q['latitude']; $lng=(float)$q['longitude']; $bbox=($lng-.01).','.($lat-.006).','.($lng+.01).','.($lat+.006); $src='https://www.openstreetmap.org/export/embed.html?bbox='.rawurlencode($bbox).'&layer=mapnik&marker='.rawurlencode($lat.','.$lng); echo '<iframe title="Ubicación seleccionada" style="width:100%;height:250px;border:1px solid #ddd" src="'.esc_url($src).'" loading="lazy"></iframe><p><a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat='.rawurlencode($q['latitude']).'&mlon='.rawurlencode($q['longitude']).'#map=16/'.rawurlencode($q['latitude']).'/'.rawurlencode($q['longitude']).'">Abrir ubicación en OpenStreetMap</a></p>'; } if(!empty($c['storage'])) echo '<h3>Bodega</h3><p>'.esc_html($c['storage']['volume'].' m³ / aprox. '.$c['storage']['area'].' m² · Primer mes: $'.number_format_i18n($c['storage']['firstMonth'],0).' · Desde el segundo mes: $'.number_format_i18n($c['storage']['monthly'],0)).'</p><p>'.esc_html($c['storageTerms']).'</p>'; echo '<h3>Desglose</h3>'; if(!empty($c['lines'])){echo '<ul>';foreach($c['lines'] as $line)echo '<li>'.esc_html($line['name']).': '.(null===$line['amount']?'Por confirmar':esc_html('$'.number_format_i18n($line['amount'],0))).'</li>';echo '</ul>';} echo '<p><strong>Total: '.(!empty($c['needsAdvisor'])?'Por asesor':esc_html('$'.number_format_i18n($c['total'],0))).'</strong></p>'; }
    public function save_quote_status($post_id) { if(!isset($_POST['mmc_quote_status_nonce'])||!wp_verify_nonce($_POST['mmc_quote_status_nonce'],'mmc_quote_status')||defined('DOING_AUTOSAVE')&&DOING_AUTOSAVE||!current_user_can('edit_post',$post_id))return; $status=sanitize_key($_POST['mmc_status']??'new'); if(!in_array($status,array('new','contacted','paid','payment_failed','refunded','closed'),true))$status='new'; update_post_meta($post_id,'_mm_status',$status); }
}

require_once __DIR__ . '/includes/class-mmc-woocommerce-payments.php';
require_once __DIR__ . '/includes/class-mmc-whatsapp-temporal.php';

new Mas_Metros_Cotizador();
new MMC_WhatsApp_Temporal_Controller_20261111( __FILE__ );
