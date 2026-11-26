<?php
/**
 * Secure bridge between calculator quotes and WooCommerce orders.
 *
 * Wompi credentials remain owned by the official WooCommerce gateway. This
 * class only creates a payable order, selects the enabled Wompi gateway and
 * reports the resulting WooCommerce status back to the calculator.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class MMC_WooCommerce_Payments {
    private $calculator;

    public function __construct( $calculator ) {
        $this->calculator = $calculator;

        add_action( 'wp_ajax_mmc_create_payment', array( $this, 'create_payment' ) );
        add_action( 'wp_ajax_nopriv_mmc_create_payment', array( $this, 'create_payment' ) );
        add_action( 'wp_ajax_mmc_payment_status', array( $this, 'payment_status' ) );
        add_action( 'wp_ajax_nopriv_mmc_payment_status', array( $this, 'payment_status' ) );
        add_action( 'wp_ajax_mmc_retry_payment', array( $this, 'retry_payment' ) );
        add_action( 'wp_ajax_nopriv_mmc_retry_payment', array( $this, 'retry_payment' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_experience' ), 40 );
        add_filter( 'woocommerce_get_return_url', array( $this, 'filter_return_url' ), 20, 2 );
        add_action( 'template_redirect', array( $this, 'redirect_order_received' ), 20 );
        add_action( 'woocommerce_payment_complete', array( $this, 'payment_complete' ) );
        add_action( 'woocommerce_order_status_changed', array( $this, 'order_status_changed' ), 10, 4 );
    }

    /**
     * Load the branded checkout experience only on WooCommerce order-payment
     * endpoints. Payment handling remains entirely owned by WooCommerce/Wompi.
     */
    public function enqueue_checkout_experience() {
        if ( is_admin() || ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-pay' ) ) return;

        $plugin_file = dirname( __DIR__ ) . '/mas-metros-cotizador.php';
        $version = defined( 'Mas_Metros_Cotizador::VERSION' ) ? Mas_Metros_Cotizador::VERSION : '0.5.0';
        wp_enqueue_style(
            'mmc-checkout-experience',
            plugins_url( 'assets/checkout-experience.css', $plugin_file ),
            array(),
            $version
        );
        wp_enqueue_script(
            'mmc-checkout-experience',
            plugins_url( 'assets/checkout-experience.js', $plugin_file ),
            array(),
            $version,
            true
        );
        wp_localize_script( 'mmc-checkout-experience', 'MMCCheckoutExperience', array(
            'wompiLogo' => content_url( '/plugins/wompi-portal-de-pagos/assets/img/wompi-logo.png' ),
        ) );
    }

    public function create_payment() {
        check_ajax_referer( 'mmc_submit_quote', 'nonce' );

        $options = $this->calculator->payment_options();
        if ( method_exists( $this->calculator, 'capture_mode' ) && $this->calculator->capture_mode() ) {
            // 0.5.27 · Modo solo captura: no se crean pedidos nuevos desde el cotizador.
            wp_send_json_error( array( 'message' => 'Por ahora un asesor confirma cada cotización. Tu información ya quedó registrada.' ), 409 );
        }
        if ( '1' !== (string) ( $options['payments_enabled'] ?? '0' ) ) {
            wp_send_json_error( array( 'message' => 'Los pagos desde el cotizador todavía no están activados.' ), 409 );
        }
        if ( ! function_exists( 'wc_create_order' ) || ! function_exists( 'wc_get_order' ) || ! class_exists( 'WC_Order_Item_Fee' ) ) {
            wp_send_json_error( array( 'message' => 'WooCommerce no está disponible. Tu cotización sigue guardada y un asesor puede ayudarte.' ), 503 );
        }

        $quote_id = absint( $_POST['quote_id'] ?? 0 );
        $token = is_string( $_POST['token'] ?? null ) ? wp_unslash( $_POST['token'] ) : '';
        if ( ! $this->verify_quote_access( $quote_id, $token ) ) {
            wp_send_json_error( array( 'message' => 'No se pudo verificar esta cotización. Genera una nueva antes de pagar.' ), 403 );
        }

        $lock_key = 'mmc_payment_lock_' . $quote_id;
        $lock_time = (int) get_option( $lock_key, 0 );
        if ( $lock_time && time() - $lock_time < 30 ) {
            wp_send_json_error( array( 'message' => 'Ya estamos preparando tu pago. Espera unos segundos antes de intentarlo de nuevo.' ), 409 );
        }
        if ( $lock_time ) delete_option( $lock_key );
        if ( ! add_option( $lock_key, time(), '', 'no' ) ) {
            wp_send_json_error( array( 'message' => 'Ya estamos preparando tu pago. Espera unos segundos antes de intentarlo de nuevo.' ), 409 );
        }

        try {
            $quote = get_post_meta( $quote_id, '_mm_quote', true );
            if ( ! is_array( $quote ) ) throw new RuntimeException( 'No fue posible recuperar los datos de la cotización.' );

            // The amount is always recalculated on the server. No amount sent by JavaScript is accepted.
            $calculation = $this->calculator->calculate_for_payment( $quote );
            update_post_meta( $quote_id, '_mm_calculation', $calculation );
            if ( ! empty( $calculation['needsAdvisor'] ) ) {
                throw new RuntimeException( 'Esta cotización requiere confirmación de un asesor antes de habilitar el pago.' );
            }

            // El único importe pagable desde el cotizador es el anticipo del 20 %.
            $mode = 'reserve';
            $amount = (int) round( (float) $calculation['reserve'] );
            $minimum = max( 1500, absint( $options['payment_minimum'] ?? 1500 ) );
            if ( $amount < $minimum ) {
                throw new RuntimeException( sprintf( 'El importe calculado es inferior al mínimo permitido de $%s COP.', number_format_i18n( $minimum, 0 ) ) );
            }

            $gateway = $this->wompi_gateway();
            if ( ! $gateway ) {
                throw new RuntimeException( 'La pasarela Wompi no está activa en WooCommerce. Tu cotización no se perdió.' );
            }

            $order = $this->existing_order( $quote_id );
            if ( $order && ( $order->is_paid() || 'on-hold' === $order->get_status() ) ) {
                $this->sync_quote_status( $order );
                $response = $this->status_payload( $order );
            } else {
                if ( ! $order ) {
                    $order = wc_create_order();
                    if ( is_wp_error( $order ) ) throw new RuntimeException( $order->get_error_message() );
                    $order->set_created_via( 'mas-metros-cotizador' );
                }

                $this->prepare_order( $order, $quote_id, $quote, $calculation, $mode, $amount, $gateway );
                update_post_meta( $quote_id, '_mm_wc_order_id', $order->get_id() );
                update_post_meta( $quote_id, '_mm_payment_amount', $amount );
                update_post_meta( $quote_id, '_mm_payment_status', 'pending' );
                update_post_meta( $quote_id, '_mm_payment_started_at', gmdate( 'c' ) );
                update_post_meta( $quote_id, '_mm_intent', 'payment' );
                update_post_meta( $quote_id, '_mm_intent_at', gmdate( 'c' ) );

                $response = $this->status_payload( $order );
                $response['paymentUrl'] = $order->get_checkout_payment_url();
                $response['message'] = 'Tu pedido seguro está listo. Te llevaremos a Wompi para completar el pago.';
            }
        } catch ( Throwable $error ) {
            $message = sanitize_text_field( $error->getMessage() );
            if ( ! $message ) $message = 'No fue posible preparar el pago. Tu cotización sigue guardada.';
        }
        delete_option( $lock_key );
        if ( isset( $message ) ) wp_send_json_error( array( 'message' => $message ), 422 );
        wp_send_json_success( $response );
    }

    private function prepare_order( $order, $quote_id, $quote, $calculation, $mode, $amount, $gateway ) {
        $ticket = $this->ticket( $quote_id );
        $line_name = 'full' === $mode ? 'Pago total de cotización ' . $ticket : 'Reserva de cotización ' . $ticket;
        $service_labels = array( 'local'=>'Mudanza local', 'national'=>'Mudanza nacional', 'international'=>'Mudanza internacional', 'storage'=>'Bodega' );
        $service_name = $service_labels[ $quote['service'] ?? '' ] ?? 'Servicio Más Metros';
        $fee = null;
        foreach ( $order->get_fees() as $candidate ) {
            if ( 'calculator_payment' === $candidate->get_meta( '_mm_line_type', true ) ) {
                $fee = $candidate;
                break;
            }
        }
        if ( ! $fee ) {
            $fee = new WC_Order_Item_Fee();
            $fee->add_meta_data( '_mm_line_type', 'calculator_payment', true );
            $order->add_item( $fee );
        }
        $fee->set_name( $line_name );
        $fee->set_amount( $amount );
        $fee->set_total( $amount );
        $fee->set_tax_status( 'none' );
        $fee->update_meta_data( 'Cotización', $ticket );
        $fee->update_meta_data( 'Servicio', $service_name );
        $fee->update_meta_data( 'Origen', $quote['originCity'] ?? 'Por confirmar' );
        if ( 'storage' !== ( $quote['service'] ?? '' ) ) $fee->update_meta_data( 'Destino', $quote['destinationCity'] ?? 'Por confirmar' );
        if ( 'reserve' === $mode ) $fee->update_meta_data( 'Saldo estimado pendiente', '$' . number_format_i18n( $calculation['balance'] ?? 0, 0 ) . ' COP' );
        $fee->save();

        $order->set_currency( 'COP' );
        $order->set_billing_first_name( $quote['firstName'] ?? '' );
        $order->set_billing_last_name( $quote['lastName'] ?? '' );
        $order->set_billing_email( $quote['email'] ?? '' );
        $order->set_billing_phone( $quote['phone'] ?? '' );
        $order->set_payment_method( $gateway );
        $order->set_payment_method_title( $gateway->get_title() );
        $order->update_meta_data( '_mm_quote_id', $quote_id );
        $order->update_meta_data( '_mm_ticket', $ticket );
        $order->update_meta_data( '_mm_payment_mode', $mode );
        $order->update_meta_data( '_mm_calculated_total', (int) round( $calculation['total'] ) );
        $order->update_meta_data( '_mm_calculated_reserve', (int) round( $calculation['reserve'] ) );
        $order->update_meta_data( '_mm_estimated_balance', (int) round( $calculation['balance'] ) );
        $order->update_meta_data( '_mm_service', $service_name );
        $order->update_meta_data( '_mm_origin', $quote['originCity'] ?? '' );
        $order->update_meta_data( '_mm_destination', $quote['destinationCity'] ?? '' );
        $order->update_meta_data( '_mm_cost_breakdown', $calculation['lines'] ?? array() );
        $order->update_meta_data( '_mm_pricing_hash', hash( 'sha256', wp_json_encode( $calculation ) ) );
        $order->update_meta_data( '_mm_return_url', $this->safe_return_base( $quote['returnUrl'] ?? home_url( '/' ) ) );
        if ( ! $order->get_meta( '_mm_return_token', true ) ) {
            $order->update_meta_data( '_mm_return_token', wp_generate_password( 40, false, false ) );
        }
        if ( in_array( $order->get_status(), array( 'failed', 'cancelled' ), true ) ) {
            $order->set_status( 'pending' );
        }
        $order->calculate_totals( false );
        $order->save();

        if ( ! $order->get_meta( '_mm_created_note', true ) ) {
            $order->add_order_note( sprintf( 'Pedido creado automáticamente desde la cotización %s. El importe fue recalculado en el servidor.', $ticket ) );
            $order->update_meta_data( '_mm_created_note', '1' );
            $order->save();
        }
    }

    private function existing_order( $quote_id ) {
        $order_id = absint( get_post_meta( $quote_id, '_mm_wc_order_id', true ) );
        if ( ! $order_id ) return null;
        $order = wc_get_order( $order_id );
        if ( ! $order || absint( $order->get_meta( '_mm_quote_id', true ) ) !== $quote_id ) return null;
        return $order;
    }

    private function wompi_gateway() {
        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) return null;
        foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
            $identity = strtolower( $gateway->id . ' ' . $gateway->get_method_title() . ' ' . $gateway->get_title() );
            if ( false !== strpos( $identity, 'wompi' ) && 'yes' === $gateway->enabled ) return $gateway;
        }
        return null;
    }

    private function verify_quote_access( $quote_id, $token ) {
        if ( ! $quote_id || 'mm_quote' !== get_post_type( $quote_id ) || ! is_string( $token ) || '' === $token ) return false;
        $hash = get_post_meta( $quote_id, '_mm_access_hash', true );
        return is_string( $hash ) && '' !== $hash && hash_equals( $hash, hash( 'sha256', $token ) );
    }

    public function payment_status() {
        check_ajax_referer( 'mmc_submit_quote', 'nonce' );
        if ( ! function_exists( 'wc_get_order' ) ) wp_send_json_error( array( 'message' => 'WooCommerce no está disponible.' ), 503 );
        $order = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
        $token = is_string( $_POST['token'] ?? null ) ? wp_unslash( $_POST['token'] ) : '';
        if ( ! $this->verify_order_access( $order, $token ) ) {
            wp_send_json_error( array( 'message' => 'No fue posible verificar el estado de este pago.' ), 403 );
        }
        $this->sync_quote_status( $order );
        wp_send_json_success( $this->status_payload( $order ) );
    }

    /**
     * Reopen the same WooCommerce order only after a definitive failed/cancelled
     * state. Pending, on-hold, refunded and paid orders are deliberately blocked
     * to avoid creating a second payment while Wompi may still be confirming one.
     */
    public function retry_payment() {
        check_ajax_referer( 'mmc_submit_quote', 'nonce' );
        if ( ! function_exists( 'wc_get_order' ) ) wp_send_json_error( array( 'message' => 'WooCommerce no está disponible.' ), 503 );

        $order = wc_get_order( absint( $_POST['order_id'] ?? 0 ) );
        $token = is_string( $_POST['token'] ?? null ) ? wp_unslash( $_POST['token'] ) : '';
        if ( ! $this->verify_order_access( $order, $token ) ) {
            wp_send_json_error( array( 'message' => 'No fue posible verificar este pedido.' ), 403 );
        }

        $this->sync_quote_status( $order );
        $payload = $this->status_payload( $order );
        if ( 'paid' === $payload['state'] ) wp_send_json_success( $payload );
        if ( ! $this->order_can_retry( $order ) ) {
            wp_send_json_error( array( 'message' => 'Este pedido aún está siendo verificado. Consulta su estado antes de iniciar otro pago.' ), 409 );
        }

        $gateway = $this->wompi_gateway();
        if ( ! $gateway ) wp_send_json_error( array( 'message' => 'La pasarela Wompi no está activa en WooCommerce.' ), 503 );

        $previous_status = $order->get_status();
        $order->set_payment_method( $gateway );
        $order->set_payment_method_title( $gateway->get_title() );
        $order->set_status( 'pending' );
        $order->add_order_note( sprintf( 'El cliente solicitó reintentar el pago desde el cotizador. Estado anterior: %s. Se conserva el mismo pedido y el mismo importe.', $previous_status ) );
        $order->save();
        $quote_id = absint( $order->get_meta( '_mm_quote_id', true ) );
        if ( $quote_id ) {
            update_post_meta( $quote_id, '_mm_intent', 'payment' );
            update_post_meta( $quote_id, '_mm_status', 'new' );
            update_post_meta( $quote_id, '_mm_payment_status', 'pending' );
        }
        $this->sync_quote_status( $order );

        $payload = $this->status_payload( $order );
        $payload['paymentUrl'] = $order->get_checkout_payment_url();
        $payload['message'] = 'Abriremos nuevamente Wompi usando el mismo pedido y el mismo importe.';
        wp_send_json_success( $payload );
    }

    private function verify_order_access( $order, $token ) {
        $stored = $order ? (string) $order->get_meta( '_mm_return_token', true ) : '';
        return $order && $stored && is_string( $token ) && $token && hash_equals( $stored, $token ) && $order->get_meta( '_mm_quote_id', true );
    }

    private function order_can_retry( $order ) {
        return $order && ! $order->is_paid() && in_array( $order->get_status(), array( 'failed', 'cancelled' ), true );
    }

    private function status_payload( $order ) {
        $options = $this->calculator->payment_options();
        $status = $order->get_status();
        $state = $order->is_paid() || in_array( $status, array( 'processing', 'completed' ), true ) ? 'paid' : 'pending';
        $title = 'Estamos confirmando tu pago';
        $message = 'Wompi está verificando la transacción. Puedes esperar en esta ventana o volver a consultar el estado.';

        if ( 'paid' === $state ) {
            $title = $options['payment_success_title'] ?? '¡Pago aprobado!';
            $message = $options['payment_success_message'] ?? 'Tu reserva fue registrada correctamente. En breve nos comunicaremos contigo.';
        } elseif ( in_array( $status, array( 'failed', 'cancelled' ), true ) ) {
            $state = 'failed';
            $title = 'El pago no fue aprobado';
            $message = 'No se confirmó ningún pago. Puedes usar «Reintentar pago» sin volver a llenar la cotización.';
        } elseif ( 'refunded' === $status ) {
            $state = 'refunded';
            $title = 'Pago reembolsado';
            $message = 'WooCommerce registra este pago como reembolsado. Un asesor puede ayudarte si necesitas más información.';
        }

        return array(
            'state' => $state,
            'orderId' => $order->get_id(),
            'orderNumber' => $order->get_order_number(),
            'ticket' => (string) $order->get_meta( '_mm_ticket', true ),
            'amount' => (float) $order->get_total(),
            'currency' => (string) $order->get_currency(),
            'canRetry' => $this->order_can_retry( $order ),
            'title' => $title,
            'message' => $message,
        );
    }

    public function filter_return_url( $return_url, $order ) {
        if ( ! is_a( $order, 'WC_Order' ) || ! $order->get_meta( '_mm_quote_id', true ) ) return $return_url;
        return $this->calculator_return_url( $order );
    }

    public function redirect_order_received() {
        if ( is_admin() || ! function_exists( 'is_wc_endpoint_url' ) || ! function_exists( 'wc_get_order' ) ) return;
        $is_received = is_wc_endpoint_url( 'order-received' );
        $is_pay = is_wc_endpoint_url( 'order-pay' );
        if ( ! $is_received && ! $is_pay ) return;
        $order_id = absint( get_query_var( $is_received ? 'order-received' : 'order-pay' ) );
        $order = $order_id ? wc_get_order( $order_id ) : null;
        if ( ! $order || ! $order->get_meta( '_mm_quote_id', true ) ) return;
        $key = is_string( $_GET['key'] ?? null ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
        if ( ! $key || ! hash_equals( (string) $order->get_order_key(), $key ) ) return;
        if ( $is_pay && ! ( $order->is_paid() || in_array( $order->get_status(), array( 'processing', 'completed' ), true ) ) ) return;
        wp_safe_redirect( $this->calculator_return_url( $order ) );
        exit;
    }

    private function calculator_return_url( $order ) {
        $base = $this->safe_return_base( $order->get_meta( '_mm_return_url', true ) );
        $token = (string) $order->get_meta( '_mm_return_token', true );
        if ( ! $token ) {
            $token = wp_generate_password( 40, false, false );
            $order->update_meta_data( '_mm_return_token', $token );
            $order->save();
        }
        return add_query_arg( array(
            'mmc_payment' => 'return',
            'mmc_order' => $order->get_id(),
            'mmc_token' => $token,
        ), $base );
    }

    private function safe_return_base( $url ) {
        $url = esc_url_raw( $url );
        $home = wp_parse_url( home_url( '/' ) );
        $candidate = wp_parse_url( $url );
        $scheme_mismatch = ! empty( $candidate['scheme'] ) && ! empty( $home['scheme'] ) && strtolower( $candidate['scheme'] ) !== strtolower( $home['scheme'] );
        $home_scheme = strtolower( $home['scheme'] ?? 'https' );
        $candidate_scheme = strtolower( $candidate['scheme'] ?? $home_scheme );
        $home_port = isset( $home['port'] ) ? (int) $home['port'] : ( 'https' === $home_scheme ? 443 : 80 );
        $candidate_port = isset( $candidate['port'] ) ? (int) $candidate['port'] : ( 'https' === $candidate_scheme ? 443 : 80 );
        $has_credentials = ! empty( $candidate['user'] ) || ! empty( $candidate['pass'] );
        if ( ! $url || ! is_array( $candidate ) || empty( $candidate['host'] ) || empty( $home['host'] ) || strtolower( $candidate['host'] ) !== strtolower( $home['host'] ) || $scheme_mismatch || $candidate_port !== $home_port || $has_credentials ) {
            $url = home_url( '/' );
        }
        return remove_query_arg( array( 'mmc_payment', 'mmc_order', 'mmc_token' ), $url );
    }

    public function payment_complete( $order_id ) {
        if ( ! function_exists( 'wc_get_order' ) ) return;
        $order = wc_get_order( $order_id );
        if ( $order ) {
            $this->sync_quote_status( $order );
            $this->send_payment_notifications( $order );
        }
    }

    public function order_status_changed( $order_id, $old_status, $new_status, $order ) {
        if ( is_a( $order, 'WC_Order' ) ) {
            $this->sync_quote_status( $order );
            $this->send_payment_notifications( $order );
        }
    }

    /**
     * Envía los comprobantes únicamente cuando WooCommerce ya marca el pedido
     * como pagado. Los metadatos evitan correos duplicados ante varios webhooks.
     */
    private function send_payment_notifications( $order ) {
        if ( ! $order || ! ( $order->is_paid() || in_array( $order->get_status(), array( 'processing', 'completed' ), true ) ) ) return;
        $quote_id = absint( $order->get_meta( '_mm_quote_id', true ) );
        if ( ! $quote_id || 'mm_quote' !== get_post_type( $quote_id ) ) return;

        $quote = get_post_meta( $quote_id, '_mm_quote', true );
        $calculation = get_post_meta( $quote_id, '_mm_calculation', true );
        if ( ! is_array( $quote ) || ! is_array( $calculation ) ) return;

        $ticket = (string) $order->get_meta( '_mm_ticket', true );
        $ticket = $ticket ? $ticket : $this->ticket( $quote_id );
        $customer_name = trim( (string) ( $quote['firstName'] ?? '' ) . ' ' . (string) ( $quote['lastName'] ?? '' ) );
        $paid = (float) $order->get_total();
        $total = max( 0, (float) ( $calculation['total'] ?? 0 ) );
        $balance = max( 0, (float) ( $calculation['balance'] ?? ( $total - $paid ) ) );
        $service_labels = array( 'local'=>'Mudanza local', 'national'=>'Mudanza nacional', 'international'=>'Mudanza internacional', 'storage'=>'Bodega' );
        $service = $service_labels[ $quote['service'] ?? '' ] ?? 'Servicio Más Metros';
        $amounts = array(
            'total' => '$' . number_format_i18n( $total, 0 ) . ' COP',
            'paid' => '$' . number_format_i18n( $paid, 0 ) . ' COP',
            'balance' => '$' . number_format_i18n( $balance, 0 ) . ' COP',
        );

        $billing_email = method_exists( $order, 'get_billing_email' ) ? $order->get_billing_email() : '';
        $customer_email = is_email( $billing_email ) ? $billing_email : ( $quote['email'] ?? '' );
        if ( is_email( $customer_email ) && ! $order->get_meta( '_mm_customer_confirmation_sent', true ) ) {
            $subject = sprintf( 'Confirmación de reserva %s | Más Metros', $ticket );
            $message = $this->calculator->quote_email_message( $quote_id, 'Confirmamos tu reserva', 'Hola ' . ( $customer_name ?: 'cliente' ) . '. Recibimos tu pago correctamente. A continuación encontrarás el detalle completo de tu cotización y reserva.', array( 'Pedido WooCommerce'=>'#' . $order->get_order_number(), 'Valor pagado'=>$amounts['paid'], 'Saldo estimado pendiente'=>$amounts['balance'] ) );
            if ( $this->send_email( $customer_email, $subject, $message ) ) {
                $order->update_meta_data( '_mm_customer_confirmation_sent', gmdate( 'c' ) );
            }
        }

        foreach ( $this->calculator->notification_recipients() as $sales_email ) {
            $marker = '_mm_sales_notification_' . md5( strtolower( $sales_email ) );
            if ( $order->get_meta( $marker, true ) ) continue;
            $subject = sprintf( 'Pago aprobado · %s · Pedido #%s', $ticket, $order->get_order_number() );
            $message = $this->calculator->quote_email_message( $quote_id, 'Pago de reserva aprobado', 'WooCommerce y Wompi confirmaron el pago. Este informe contiene todos los datos comerciales, operativos y de inventario de la cotización.', array( 'Pedido WooCommerce'=>'#' . $order->get_order_number(), 'Valor pagado'=>$amounts['paid'], 'Saldo estimado pendiente'=>$amounts['balance'] ) );
            if ( $this->send_email( $sales_email, $subject, $message, $this->calculator->commercial_cc_for( $sales_email ) ) ) {
                $order->update_meta_data( $marker, gmdate( 'c' ) );
                $order->update_meta_data( '_mm_sales_notification_sent', gmdate( 'c' ) );
            }
        }

        $order->save();
    }

    private function send_email( $recipient, $subject, $message, $cc = array() ) {
        return $this->calculator->send_transactional_email( $recipient, $subject, $message, $cc );
    }

    private function sync_quote_status( $order ) {
        $quote_id = absint( $order->get_meta( '_mm_quote_id', true ) );
        if ( ! $quote_id || 'mm_quote' !== get_post_type( $quote_id ) ) return;

        $status = $order->get_status();
        if ( $order->is_paid() || in_array( $status, array( 'processing', 'completed' ), true ) ) {
            update_post_meta( $quote_id, '_mm_payment_status', 'paid' );
            update_post_meta( $quote_id, '_mm_status', 'paid' );
            update_post_meta( $quote_id, '_mm_intent', 'paid' );
            if ( ! get_post_meta( $quote_id, '_mm_payment_paid_at', true ) ) {
                update_post_meta( $quote_id, '_mm_payment_paid_at', gmdate( 'c' ) );
            }
        } elseif ( in_array( $status, array( 'failed', 'cancelled' ), true ) ) {
            update_post_meta( $quote_id, '_mm_payment_status', $status );
            update_post_meta( $quote_id, '_mm_status', 'payment_failed' );
        } elseif ( 'refunded' === $status ) {
            update_post_meta( $quote_id, '_mm_payment_status', 'refunded' );
            update_post_meta( $quote_id, '_mm_status', 'refunded' );
        } else {
            update_post_meta( $quote_id, '_mm_payment_status', 'pending' );
        }
    }

    private function ticket( $quote_id ) {
        return 'MM-' . str_pad( (string) $quote_id, 5, '0', STR_PAD_LEFT );
    }
}
