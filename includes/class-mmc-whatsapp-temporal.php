<?php
/**
 * Consola interna y temporal de WhatsApp para el Cotizador de Más Metros.
 *
 * Se carga desde el plugin principal para que el submenú sea hijo real de
 * "Más Metros". No escribe contactos ni propiedades de HubSpot.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * Identificador exclusivo para evitar conflictos con implementaciones previas.
 */
if ( class_exists( 'MMC_WhatsApp_Temporal_Controller_20261111' ) ) {
	return;
}

final class MMC_WhatsApp_Temporal_Controller_20261111 {
	const VERSION       = '0.5.22';
	const MENU_SLUG     = 'mmc-whatsapp-temporal';
	const NONCE_ACTION  = 'mmc_tempwa_guard_20261111';
	const SETTINGS_KEY  = 'mmc_tempwa_settings_20261111';
	// Dos horas expresadas en segundos para no depender de una constante
	// externa durante el análisis estático y las pruebas unitarias.
	const SCAN_TTL      = 7200;
	const TARGET_NUMBER = '573102585050';
	const TARGET_DISPLAY = '+57 310 258 5050';
	const SCAN_BATCH     = 80;
	const APPLY_BATCH    = 12;

	private $plugin_url;

	public function __construct( $plugin_file ) {
		$this->plugin_url = function_exists( 'plugin_dir_url' ) ? plugin_dir_url( $plugin_file ) : '';

		/* El menú principal mmc se crea en prioridad 10; este queda debajo de Tarifario. */
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );

		add_action( 'wp_ajax_mmc_tempwa_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_mmc_tempwa_scan_start', array( $this, 'ajax_scan_start' ) );
		add_action( 'wp_ajax_mmc_tempwa_scan_step', array( $this, 'ajax_scan_step' ) );
		add_action( 'wp_ajax_mmc_tempwa_apply_start', array( $this, 'ajax_apply_start' ) );
		add_action( 'wp_ajax_mmc_tempwa_apply_step', array( $this, 'ajax_apply_step' ) );

		add_action( 'template_redirect', array( $this, 'maybe_start_public_guard' ), 1 );
	}

	public function admin_menu() {
		add_submenu_page(
			'mmc',
			'WhatsApp temporal',
			'WhatsApp temporal',
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_admin_page' )
		);
	}

	public function admin_assets( $hook ) {
		if ( false === strpos( (string) $hook, self::MENU_SLUG ) ) {
			return;
		}

		$base_url = $this->plugin_url;
		wp_enqueue_style( 'mmc-tempwa-admin', $base_url . 'assets/mmc-whatsapp-temporal.css', array(), self::VERSION );
		wp_enqueue_script( 'mmc-tempwa-admin', $base_url . 'assets/mmc-whatsapp-temporal.js', array( 'jquery' ), self::VERSION, true );
		wp_localize_script(
			'mmc-tempwa-admin',
			'MMCTempWAAdmin',
			array(
				'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( self::NONCE_ACTION ),
				'target'      => self::TARGET_NUMBER,
				'targetDisplay' => self::TARGET_DISPLAY,
				'guardEnabled' => ! empty( $this->settings()['public_guard'] ),
			)
		);
	}

	public function render_admin_page() {
		$settings = $this->settings();
		?>
		<div class="wrap mmw-wrap">
			<h1>Más Metros · WhatsApp temporal</h1>
			<p class="mmw-lead">
				Este módulo busca únicamente el número de prueba de la calculadora y permite reemplazarlo por el número oficial.
				Los números legítimos de otras secciones no se modifican.
			</p>
			<p class="description">No crea ni actualiza contactos, propiedades, fuentes ni atribución de HubSpot.</p>

			<div class="notice notice-warning inline">
				<p><strong>Regla de seguridad:</strong> solo se busca el patrón de prueba <code>573000000000</code> o su equivalente con espacios y guiones.</p>
			</div>

			<div class="mmw-card mmw-settings-card">
				<h2>Configuración temporal</h2>
				<div class="mmw-setting-row">
					<div>
						<strong>Número de destino</strong>
						<p class="description"><code><?php echo esc_html( self::TARGET_DISPLAY ); ?></code> · enlace: <code><?php echo esc_html( self::TARGET_NUMBER ); ?></code></p>
					</div>
					<label class="mmw-switch-label">
						<input type="checkbox" id="mmw-public-guard" <?php checked( ! empty( $settings['public_guard'] ) ); ?>>
						<span>Activar protección temporal en la vista pública</span>
					</label>
				</div>
				<p class="description">Mientras esté activa, los enlaces públicos que todavía contengan el número de prueba funcionarán con el número oficial sin modificar el contenido guardado.</p>
				<button type="button" class="button" id="mmw-save-settings">Guardar protección</button>
				<span class="mmw-save-status" id="mmw-save-status"></span>
			</div>

			<div class="mmw-card">
				<div class="mmw-card-heading">
					<div>
						<h2>1. Detectar páginas y plantillas</h2>
						<p class="description">Busca en páginas, entradas, plantillas Elementor y ajustes activos. Omite revisiones, adjuntos y cachés internas.</p>
					</div>
					<button type="button" class="button button-primary" id="mmw-start-scan">Escanear el sitio</button>
				</div>
				<div class="mmw-progress-panel" id="mmw-scan-progress" hidden>
					<div class="mmw-progress-meta"><span id="mmw-scan-label">Preparando escaneo…</span><strong id="mmw-scan-percent">0%</strong></div>
					<div class="mmw-progress-track"><div class="mmw-progress-bar" id="mmw-scan-bar"></div></div>
				</div>
				<div class="mmw-summary" id="mmw-scan-summary"></div>
				<div class="mmw-table-wrap" id="mmw-results-wrap" hidden>
					<table class="widefat striped mmw-results-table">
						<thead>
							<tr>
								<th class="check-column"><input type="checkbox" id="mmw-select-all"></th>
								<th>URL / plantilla</th>
								<th>Ubicación encontrada</th>
								<th>Ejemplo</th>
							</tr>
						</thead>
						<tbody id="mmw-results-body"></tbody>
					</table>
				</div>
			</div>

			<div class="mmw-card mmw-apply-card">
				<div class="mmw-card-heading">
					<div>
						<h2>2. Corregir seleccionados</h2>
						<p class="description">La corrección reemplaza solo el número de prueba. No borra páginas ni altera los teléfonos legítimos.</p>
					</div>
					<button type="button" class="button button-primary" id="mmw-apply" disabled>Corregir seleccionados</button>
				</div>
				<div class="mmw-progress-panel" id="mmw-apply-progress" hidden>
					<div class="mmw-progress-meta"><span id="mmw-apply-label">Aplicando corrección…</span><strong id="mmw-apply-percent">0%</strong></div>
					<div class="mmw-progress-track"><div class="mmw-progress-bar mmw-progress-bar-green" id="mmw-apply-bar"></div></div>
				</div>
				<div class="mmw-apply-result" id="mmw-apply-result"></div>
			</div>

			<div class="mmw-card mmw-help-card">
				<h2>Antes de aplicar</h2>
				<ol>
					<li>Haz una copia de seguridad de WordPress.</li>
					<li>Ejecuta el escaneo y revisa las URLs encontradas.</li>
					<li>Selecciona solo las páginas o plantillas que quieras corregir.</li>
					<li>Después de aplicar, limpia la caché de LiteSpeed.</li>
				</ol>
				<p class="description">El plugin no cambia números como <code>573112236442</code>, <code>573102585050</code> o <code>573116653539</code>.</p>
			</div>
		</div>
		<?php
	}

	public function ajax_save_settings() {
		$this->verify_ajax_request();
		$enabled = ! empty( $_POST['public_guard'] ) && 'true' === sanitize_text_field( wp_unslash( $_POST['public_guard'] ) );
		update_option( self::SETTINGS_KEY, array( 'public_guard' => $enabled ), false );
		wp_send_json_success( array( 'enabled' => $enabled ) );
	}

	public function ajax_scan_start() {
		$this->verify_ajax_request();
		$counts = $this->scan_counts();
		$state  = array(
			'stage'     => 'posts',
			'last_id'   => 0,
			'processed' => 0,
			'total'     => array_sum( $counts ),
			'counts'    => $counts,
			'matches'   => array(),
			'started'   => current_time( 'mysql' ),
			'done'      => false,
		);
		set_transient( $this->scan_key(), $state, self::SCAN_TTL );
		wp_send_json_success( array( 'total' => $state['total'], 'counts' => $counts ) );
	}

	public function ajax_scan_step() {
		$this->verify_ajax_request();
		$state = get_transient( $this->scan_key() );
		if ( ! is_array( $state ) ) {
			wp_send_json_error( array( 'message' => 'El escaneo expiró. Inícialo nuevamente.' ), 400 );
		}

		$rows = $this->fetch_scan_rows( $state['stage'], (int) $state['last_id'], self::SCAN_BATCH );
		if ( empty( $rows ) ) {
			$this->advance_stage( $state );
			if ( ! $state['done'] ) {
				$rows = $this->fetch_scan_rows( $state['stage'], 0, self::SCAN_BATCH );
			}
		}

		foreach ( $rows as $row ) {
			$id = (int) $row['source_id'];
			$state['last_id'] = $id;
			$state['processed']++;
			$this->inspect_scan_row( $state, $row );
		}

		if ( count( $rows ) < self::SCAN_BATCH ) {
			$this->advance_stage( $state );
		}

		set_transient( $this->scan_key(), $state, self::SCAN_TTL );
		wp_send_json_success( $this->scan_payload( $state ) );
	}

	public function ajax_apply_start() {
		$this->verify_ajax_request();
		$state = get_transient( $this->scan_key() );
		if ( ! is_array( $state ) || empty( $state['done'] ) ) {
			wp_send_json_error( array( 'message' => 'Primero termina el escaneo del sitio.' ), 400 );
		}

		$keys = isset( $_POST['keys'] ) ? json_decode( wp_unslash( $_POST['keys'] ), true ) : array();
		$keys = is_array( $keys ) ? array_map( 'sanitize_text_field', $keys ) : array();
		if ( empty( $keys ) ) {
			wp_send_json_error( array( 'message' => 'Selecciona al menos una página o plantilla.' ), 400 );
		}

		$selected_keys = array();
		foreach ( $keys as $key ) {
			if ( isset( $state['matches'][ $key ] ) ) {
				$selected_keys[] = $key;
			}
		}
		$selected_keys = array_values( array_unique( $selected_keys ) );
		if ( empty( $selected_keys ) ) {
			wp_send_json_error( array( 'message' => 'La selección ya no está disponible. Escanea nuevamente.' ), 400 );
		}

		$job = array(
			/* Se conservan solo las claves: evita duplicar un escaneo grande en otro transient. */
			'keys'    => $selected_keys,
			'index'   => 0,
			'total'   => count( $selected_keys ),
			'changed' => 0,
			'errors'  => array(),
			'done'    => false,
		);
		if ( ! set_transient( $this->apply_key(), $job, self::SCAN_TTL ) ) {
			wp_send_json_error( array( 'message' => 'No fue posible preparar la corrección. Intenta con menos elementos o vuelve a escanear.' ), 500 );
		}
		wp_send_json_success( array( 'total' => $job['total'] ) );
	}

	public function ajax_apply_step() {
		$this->verify_ajax_request();
		$job = get_transient( $this->apply_key() );
		if ( ! is_array( $job ) ) {
			wp_send_json_error( array( 'message' => 'La corrección expiró. Ejecuta nuevamente el escaneo.' ), 400 );
		}
		$state = get_transient( $this->scan_key() );
		if ( ! is_array( $state ) || empty( $state['matches'] ) ) {
			wp_send_json_error( array( 'message' => 'El resultado del escaneo expiró. Vuelve a escanear antes de corregir.' ), 400 );
		}

		$end = min( $job['index'] + self::APPLY_BATCH, $job['total'] );
		for ( $i = $job['index']; $i < $end; $i++ ) {
			$key = isset( $job['keys'][ $i ] ) ? $job['keys'][ $i ] : '';
			if ( empty( $key ) || empty( $state['matches'][ $key ] ) ) {
				$job['errors'][] = 'No se encontró uno de los elementos seleccionados. Vuelve a escanear.';
				continue;
			}
			$result = $this->apply_match( $state['matches'][ $key ] );
			if ( ! empty( $result['changed'] ) ) {
				$job['changed'] += (int) $result['changed'];
			}
			if ( ! empty( $result['error'] ) ) {
				$job['errors'][] = $result['error'];
			}
		}
		$job['index'] = $end;
		$job['done']  = $job['index'] >= $job['total'];
		if ( ! set_transient( $this->apply_key(), $job, self::SCAN_TTL ) ) {
			wp_send_json_error( array( 'message' => 'No fue posible guardar el avance de la corrección.' ), 500 );
		}

		wp_send_json_success(
			array(
				'processed' => $job['index'],
				'total'     => $job['total'],
				'changed'   => $job['changed'],
				'errors'    => array_slice( $job['errors'], -10 ),
				'done'      => $job['done'],
			)
		);
	}

	public function maybe_start_public_guard() {
		if ( empty( $this->settings()['public_guard'] ) ) {
			return;
		}
		if ( is_admin() || is_feed() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		ob_start( array( $this, 'replace_legacy_numbers' ) );
	}

	public function replace_legacy_numbers( $value ) {
		if ( ! is_string( $value ) || '' === $value ) {
			return $value;
		}

		$count = 0;
		$link_pattern = '~((?:wa\.me/|[?&]phone=|tel:)(?:\+|%2B)?)(?:57)(?:[\s().%2D_-]*3)(?:[\s().%2D_-]*0){9}(?!\d)~i';
		$value = preg_replace_callback(
			$link_pattern,
			function ( $matches ) use ( &$count ) {
				$count++;
				return $matches[1] . self::TARGET_NUMBER;
			},
			$value
		);

		$number_pattern = $this->legacy_number_pattern();
		$value = preg_replace_callback(
			$number_pattern,
			function () use ( &$count ) {
				$count++;
				return self::TARGET_DISPLAY;
			},
			$value
		);

		return $value;
	}

	private function verify_ajax_request() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'No tienes permisos para realizar esta acción.' ), 403 );
		}
	}

	private function settings() {
		$settings = get_option( self::SETTINGS_KEY, array() );
		return is_array( $settings ) ? $settings : array();
	}

	private function scan_key() {
		return 'mmc_tempwa_scan_20261111_' . get_current_user_id();
	}

	private function apply_key() {
		return 'mmc_tempwa_apply_20261111_' . get_current_user_id();
	}

	private function scan_counts() {
		global $wpdb;
		return array(
			'posts'    => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type NOT IN ('revision', 'attachment')" ),
			'postmeta' => (int) $wpdb->get_var( "SELECT COUNT(pm.meta_id) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_status = 'publish' AND p.post_type NOT IN ('revision', 'attachment')" ),
			'options'  => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(option_id) FROM {$wpdb->options} WHERE option_name = %s", 'mmc_options' ) ),
		);
	}

	private function fetch_scan_rows( $stage, $last_id, $limit ) {
		global $wpdb;
		$limit = max( 1, min( 200, (int) $limit ) );
		$last_id = max( 0, (int) $last_id );

		if ( 'posts' === $stage ) {
			$sql = $wpdb->prepare(
				"SELECT ID AS source_id, post_type, post_status, post_title, post_name, post_content, post_excerpt, guid FROM {$wpdb->posts} WHERE ID > %d AND post_status = 'publish' AND post_type NOT IN ('revision', 'attachment') ORDER BY ID ASC LIMIT %d",
				$last_id,
				$limit
			);
			return $wpdb->get_results( $sql, ARRAY_A );
		}

		if ( 'postmeta' === $stage ) {
			$sql = $wpdb->prepare(
				"SELECT pm.meta_id AS source_id, pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_id > %d AND p.post_status = 'publish' AND p.post_type NOT IN ('revision', 'attachment') ORDER BY pm.meta_id ASC LIMIT %d",
				$last_id,
				$limit
			);
			return $wpdb->get_results( $sql, ARRAY_A );
		}

		$sql = $wpdb->prepare(
			"SELECT option_id AS source_id, option_name, option_value FROM {$wpdb->options} WHERE option_id > %d AND option_name = %s ORDER BY option_id ASC LIMIT %d",
			$last_id,
			'mmc_options',
			$limit
		);
		return $wpdb->get_results( $sql, ARRAY_A );
	}

	private function advance_stage( &$state ) {
		$stages = array( 'posts', 'postmeta', 'options' );
		$index  = array_search( $state['stage'], $stages, true );
		if ( false === $index || $index >= count( $stages ) - 1 ) {
			$state['done'] = true;
			return;
		}
		$state['stage']   = $stages[ $index + 1 ];
		$state['last_id'] = 0;
	}

	private function inspect_scan_row( &$state, $row ) {
		$stage = $state['stage'];
		if ( 'posts' === $stage ) {
			$fields = array();
			foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $field ) {
				if ( ! empty( $row[ $field ] ) && $this->contains_legacy_number( (string) $row[ $field ] ) ) {
					$fields[] = $field;
				}
			}
			if ( empty( $fields ) ) {
				return;
			}
			$this->add_match( $state, 'post:' . (int) $row['source_id'], (int) $row['source_id'], array( 'source_type' => 'post', 'post_id' => (int) $row['source_id'], 'fields' => $fields ), $this->snippet( implode( ' ', array_map( function ( $field ) use ( $row ) { return $row[ $field ]; }, $fields ) ) ) );
			return;
		}

		if ( 'postmeta' === $stage ) {
			if ( ! $this->contains_legacy_number( (string) $row['meta_value'] ) ) {
				return;
			}
			$post_id = (int) $row['post_id'];
			$key     = $post_id ? 'post:' . $post_id : 'postmeta:' . (int) $row['source_id'];
			$this->add_match( $state, $key, $post_id, array( 'source_type' => 'postmeta', 'post_id' => $post_id, 'meta_id' => (int) $row['source_id'], 'meta_key' => (string) $row['meta_key'] ), $this->snippet( (string) $row['meta_value'] ) );
			return;
		}

		if ( ! $this->contains_legacy_number( (string) $row['option_value'] ) ) {
			return;
		}
		$this->add_match( $state, 'option:' . (int) $row['source_id'], 0, array( 'source_type' => 'option', 'option_id' => (int) $row['source_id'], 'option_name' => (string) $row['option_name'] ), $this->snippet( (string) $row['option_value'] ) );
	}

	private function add_match( &$state, $key, $post_id, $location, $snippet ) {
		if ( ! isset( $state['matches'][ $key ] ) ) {
			$post = $post_id ? get_post( $post_id ) : null;
			$url  = $post ? get_permalink( $post ) : '';
			if ( ! $url || is_wp_error( $url ) ) {
				$url = $post ? admin_url( 'post.php?post=' . $post_id . '&action=edit' ) : admin_url( 'admin.php?page=mmc' );
			}
			$state['matches'][ $key ] = array(
				'key'       => $key,
				'url'       => esc_url_raw( $url ),
				'edit_url'   => $post ? admin_url( 'post.php?post=' . $post_id . '&action=edit' ) : admin_url( 'admin.php?page=mmc' ),
				'title'     => $post ? get_the_title( $post ) : 'Ajuste del Cotizador',
				'slug'      => $post ? $post->post_name : '',
				'post_type' => $post ? $post->post_type : 'option',
				'locations'  => array(),
				'snippet'   => $snippet,
			);
		}
		$state['matches'][ $key ]['locations'][] = $location;
		if ( '' === $state['matches'][ $key ]['snippet'] && '' !== $snippet ) {
			$state['matches'][ $key ]['snippet'] = $snippet;
		}
	}

	private function scan_payload( $state ) {
		$percent = $state['total'] > 0 ? min( 100, (int) floor( ( $state['processed'] / $state['total'] ) * 100 ) ) : 100;
		return array(
			'processed' => (int) $state['processed'],
			'total'     => (int) $state['total'],
			'percent'   => $state['done'] ? 100 : $percent,
			'stage'     => $state['done'] ? 'done' : $state['stage'],
			'done'      => ! empty( $state['done'] ),
			'matches'   => array_values( $state['matches'] ),
			'matchCount' => count( $state['matches'] ),
		);
	}

	private function apply_match( $match ) {
		$result = array( 'changed' => 0 );
		if ( empty( $match['locations'] ) ) {
			return $result;
		}

		foreach ( $match['locations'] as $location ) {
			$type = $location['source_type'] ?? '';
			if ( 'post' === $type && ! empty( $location['post_id'] ) ) {
				$post = get_post( (int) $location['post_id'], ARRAY_A );
				if ( ! $post ) {
					$result['error'] = 'No se encontró la entrada ' . (int) $location['post_id'];
					continue;
				}
				$update = array( 'ID' => (int) $location['post_id'] );
				foreach ( $location['fields'] ?? array() as $field ) {
					if ( isset( $post[ $field ] ) ) {
						$replacement = $this->replace_legacy_numbers( (string) $post[ $field ] );
						if ( $replacement !== $post[ $field ] ) {
							$update[ $field ] = $replacement;
							$result['changed']++;
						}
					}
				}
				if ( count( $update ) > 1 ) {
					$updated = wp_update_post( $update, true );
					if ( is_wp_error( $updated ) ) {
						$result['error'] = $updated->get_error_message();
					}
				}
				continue;
			}

			if ( 'postmeta' === $type && ! empty( $location['meta_id'] ) ) {
				$old = get_metadata_by_mid( 'post', (int) $location['meta_id'] );
				if ( null === $old || false === $old ) {
					$result['error'] = 'No se encontró el campo ' . (int) $location['meta_id'];
					continue;
				}
				$changed = 0;
				$new = $this->replace_recursive( $old, $changed );
				if ( $changed > 0 && update_metadata_by_mid( 'post', (int) $location['meta_id'], $new ) ) {
					$result['changed'] += $changed;
				}
				continue;
			}

			if ( 'option' === $type && ! empty( $location['option_name'] ) ) {
				$old = get_option( $location['option_name'], null );
				if ( null === $old ) {
					continue;
				}
				$changed = 0;
				$new = $this->replace_recursive( $old, $changed );
				if ( $changed > 0 && update_option( $location['option_name'], $new, false ) ) {
					$result['changed'] += $changed;
				}
			}
		}
		return $result;
	}

	private function replace_recursive( $value, &$changed ) {
		if ( is_string( $value ) ) {
			$new = $this->replace_legacy_numbers( $value );
			if ( $new !== $value ) {
				$changed++;
			}
			return $new;
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = $this->replace_recursive( $item, $changed );
			}
			return $value;
		}
		if ( is_object( $value ) ) {
			foreach ( get_object_vars( $value ) as $key => $item ) {
				$value->{$key} = $this->replace_recursive( $item, $changed );
			}
		}
		return $value;
	}

	private function contains_legacy_number( $value ) {
		return is_string( $value ) && preg_match( $this->legacy_number_pattern(), $value );
	}

	private function legacy_number_pattern() {
		return '~(?<!\d)(?:\+?\s*)57(?:[\s().-]*3)(?:[\s().-]*0){9}(?!\d)~i';
	}

	private function snippet( $value ) {
		$value = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $value ) ) );
		if ( preg_match( $this->legacy_number_pattern(), $value, $match, PREG_OFFSET_CAPTURE ) ) {
			$start   = max( 0, (int) $match[0][1] - 105 );
			$length  = 260;
			$snippet = function_exists( 'mb_strcut' ) ? mb_strcut( $value, $start, $length, 'UTF-8' ) : substr( $value, $start, $length );
			return ( $start > 0 ? '…' : '' ) . $snippet . ( strlen( $value ) > $start + $length ? '…' : '' );
		}
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 260, 'UTF-8' ) : substr( $value, 0, 260 );
	}
}
