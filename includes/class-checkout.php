<?php
/**
 * The CUI field on the classic and the block checkout, its validation and what is saved on the order.
 */

defined( 'ABSPATH' ) || exit;

final class MentorSync_CUI_Checkout {

	const BLOCK_FIELD   = 'mentorsync/cui';
	const CLASSIC_FIELD = 'billing_cui';
	const OPT_INACTIVE  = 'mentorsync_cui_block_inactive';

	public static function init() {
		add_action( 'woocommerce_init', array( __CLASS__, 'register_block_field' ) );
		add_action( 'woocommerce_validate_additional_field', array( __CLASS__, 'validate_block_field' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( __CLASS__, 'save_from_blocks' ), 10, 2 );

		add_filter( 'woocommerce_billing_fields', array( __CLASS__, 'classic_field' ) );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_classic' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'save_from_classic' ), 10, 2 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_mentorsync_cui', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_mentorsync_cui', array( __CLASS__, 'ajax' ) );

		add_action( 'woocommerce_admin_order_data_after_billing_address', array( __CLASS__, 'admin_box' ) );
		add_filter( 'woocommerce_email_order_meta_fields', array( __CLASS__, 'email_fields' ), 10, 3 );

		add_filter( 'woocommerce_get_sections_advanced', array( __CLASS__, 'settings_section' ) );
		add_filter( 'woocommerce_get_settings_advanced', array( __CLASS__, 'settings' ), 10, 2 );
	}

	/* ---------- Validation shared by both checkouts ---------- */

	/** Error message for the customer, or '' when the CUI may be used. */
	public static function problem( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! MentorSync_CUI_Anaf::is_valid( $value ) ) {
			/* translators: %s: the CUI the customer typed */
			return sprintf( __( 'The CUI %s is not valid. Please check the digits.', 'facturare-firma-cui-anaf' ), $value );
		}
		$company = MentorSync_CUI_Anaf::lookup( $value );
		if ( is_wp_error( $company ) ) {
			return ''; // ANAF is down: do not lose the sale. The order is marked as not checked.
		}
		if ( null === $company ) {
			/* translators: %s: CUI */
			return sprintf( __( 'ANAF has no company with the CUI %s.', 'facturare-firma-cui-anaf' ), $value );
		}
		if ( $company['deleted'] ) {
			/* translators: %s: company name */
			return sprintf( __( 'The company %s has been dissolved.', 'facturare-firma-cui-anaf' ), $company['name'] );
		}
		if ( $company['inactive'] && 'yes' === get_option( self::OPT_INACTIVE, 'no' ) ) {
			/* translators: %s: company name */
			return sprintf( __( 'The company %s is listed as tax-inactive by ANAF.', 'facturare-firma-cui-anaf' ), $company['name'] );
		}
		return '';
	}

	/** Writes the company data on the order. Same meta keys for both checkouts. */
	public static function save( WC_Order $order, $value ) {
		$cui = MentorSync_CUI_Anaf::normalize( $value );
		if ( '' === $cui ) {
			return;
		}
		$order->update_meta_data( '_mentorsync_cui', $cui );
		$company = MentorSync_CUI_Anaf::lookup( $cui );
		if ( ! is_array( $company ) ) {
			$order->update_meta_data( '_mentorsync_anaf_checked', 'no' );
			return;
		}
		$order->update_meta_data( '_mentorsync_vat_code', $company['vat_code'] );
		$order->update_meta_data( '_mentorsync_regcom', $company['regcom'] );
		$order->update_meta_data( '_mentorsync_company_name', $company['name'] );
		$order->update_meta_data( '_mentorsync_vat_payer', $company['vat_payer'] ? 'yes' : 'no' );
		$order->update_meta_data( '_mentorsync_inactive', $company['inactive'] ? 'yes' : 'no' );
		$order->update_meta_data( '_mentorsync_anaf_checked', gmdate( 'Y-m-d' ) );
		if ( '' === $order->get_billing_company() ) {
			$order->set_billing_company( $company['name'] );
		}
	}

	/* ---------- Block checkout ---------- */

	public static function register_block_field() {
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		woocommerce_register_additional_checkout_field(
			array(
				'id'                => self::BLOCK_FIELD,
				'label'             => __( 'Company CUI', 'facturare-firma-cui-anaf' ),
				'optionalLabel'     => __( 'Company CUI (only for an invoice to a company)', 'facturare-firma-cui-anaf' ),
				'location'          => 'contact',
				'type'              => 'text',
				'required'          => false,
				'attributes'        => array(
					'autocomplete' => 'off',
					'maxLength'    => 14,
				),
				'sanitize_callback' => function ( $value ) {
					return strtoupper( preg_replace( '/\s+/', '', (string) $value ) );
				},
			)
		);
	}

	public static function validate_block_field( WP_Error $errors, $key, $value ) {
		if ( self::BLOCK_FIELD !== $key ) {
			return;
		}
		$problem = self::problem( $value );
		if ( '' !== $problem ) {
			$errors->add( 'mentorsync_cui', $problem );
		}
	}

	public static function save_from_blocks( WC_Order $order, $request ) {
		$fields = (array) $request->get_param( 'additional_fields' );
		if ( isset( $fields[ self::BLOCK_FIELD ] ) ) {
			self::save( $order, $fields[ self::BLOCK_FIELD ] );
		}
	}

	/* ---------- Classic checkout ---------- */

	public static function classic_field( $fields ) {
		$fields[ self::CLASSIC_FIELD ] = array(
			'label'       => __( 'Company CUI', 'facturare-firma-cui-anaf' ),
			'placeholder' => __( 'Only for an invoice to a company', 'facturare-firma-cui-anaf' ),
			'required'    => false,
			'class'       => array( 'form-row-wide' ),
			'priority'    => 31,
			'custom_attributes' => array(
				'autocomplete' => 'off',
				'maxlength'    => 14,
			),
		);
		return $fields;
	}

	public static function validate_classic( $data, $errors ) {
		$problem = self::problem( isset( $data[ self::CLASSIC_FIELD ] ) ? $data[ self::CLASSIC_FIELD ] : '' );
		if ( '' !== $problem ) {
			$errors->add( 'mentorsync_cui', $problem );
		}
	}

	public static function save_from_classic( WC_Order $order, $data ) {
		if ( ! empty( $data[ self::CLASSIC_FIELD ] ) ) {
			self::save( $order, $data[ self::CLASSIC_FIELD ] );
		}
	}

	/* ---------- Live lookup while the customer types ---------- */

	public static function assets() {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		wp_enqueue_script( 'facturare-firma-cui-anaf', MENTORSYNC_CUI_URL . 'assets/checkout.js', array( 'wp-data' ), MENTORSYNC_CUI_VERSION, true );
		wp_localize_script(
			'facturare-firma-cui-anaf',
			'MentorSyncCUI',
			array(
				'url'      => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'mentorsync_cui' ),
				'checking' => __( 'Looking up the company at ANAF…', 'facturare-firma-cui-anaf' ),
				'found'    => __( 'Found at ANAF:', 'facturare-firma-cui-anaf' ),
				'down'     => __( 'ANAF is not answering right now. You can still place the order.', 'facturare-firma-cui-anaf' ),
			)
		);
	}

	public static function ajax() {
		check_ajax_referer( 'mentorsync_cui', 'nonce' );

		// The endpoint is public: limit it, so it cannot be used to query ANAF in bulk through the shop.
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'mscui_ip_' . md5( $ip );
		$count = (int) get_transient( $key );
		if ( $count >= 20 ) {
			wp_send_json_error( array( 'message' => __( 'Too many lookups. Please try again in a few minutes.', 'facturare-firma-cui-anaf' ) ), 429 );
		}
		set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );

		$value   = isset( $_POST['cui'] ) ? sanitize_text_field( wp_unslash( $_POST['cui'] ) ) : '';
		$problem = self::problem( $value );
		if ( '' !== $problem ) {
			wp_send_json_error( array( 'message' => $problem ) );
		}
		$company = MentorSync_CUI_Anaf::lookup( $value );
		if ( ! is_array( $company ) ) {
			wp_send_json_error( array( 'down' => true ) );
		}
		wp_send_json_success(
			array_intersect_key(
				$company,
				array_flip( array( 'vat_code', 'name', 'regcom', 'vat_payer', 'address_1', 'address_2', 'city', 'state', 'postcode', 'inactive' ) )
			)
		);
	}

	/* ---------- Admin and e-mails ---------- */

	public static function admin_box( WC_Order $order ) {
		$cui = $order->get_meta( '_mentorsync_cui' );
		if ( ! $cui ) {
			return;
		}
		$code    = $order->get_meta( '_mentorsync_vat_code' ) ? $order->get_meta( '_mentorsync_vat_code' ) : $cui;
		$checked = $order->get_meta( '_mentorsync_anaf_checked' );
		echo '<p><strong>' . esc_html__( 'Company details (ANAF)', 'facturare-firma-cui-anaf' ) . '</strong><br>';
		echo esc_html__( 'CUI:', 'facturare-firma-cui-anaf' ) . ' ' . esc_html( $code ) . '<br>';
		if ( $order->get_meta( '_mentorsync_regcom' ) ) {
			echo esc_html__( 'Trade register:', 'facturare-firma-cui-anaf' ) . ' ' . esc_html( $order->get_meta( '_mentorsync_regcom' ) ) . '<br>';
		}
		if ( 'no' === $checked ) {
			echo '<em>' . esc_html__( 'Not checked: ANAF did not answer when the order was placed.', 'facturare-firma-cui-anaf' ) . '</em>';
		} else {
			echo esc_html( 'yes' === $order->get_meta( '_mentorsync_vat_payer' ) ? __( 'VAT registered', 'facturare-firma-cui-anaf' ) : __( 'Not VAT registered', 'facturare-firma-cui-anaf' ) );
			if ( 'yes' === $order->get_meta( '_mentorsync_inactive' ) ) {
				echo '<br><strong style="color:#b32d2e">' . esc_html__( 'Tax-inactive at ANAF', 'facturare-firma-cui-anaf' ) . '</strong>';
			}
			/* translators: %s: date */
			echo '<br><small>' . esc_html( sprintf( __( 'Checked at ANAF on %s', 'facturare-firma-cui-anaf' ), $checked ) ) . '</small>';
		}
		echo '</p>';
	}

	public static function email_fields( $fields, $sent_to_admin, $order ) {
		if ( ! $order instanceof WC_Order || ! $order->get_meta( '_mentorsync_cui' ) ) {
			return $fields;
		}
		$code = $order->get_meta( '_mentorsync_vat_code' ) ? $order->get_meta( '_mentorsync_vat_code' ) : $order->get_meta( '_mentorsync_cui' );
		$fields['mentorsync_cui'] = array(
			'label' => __( 'CUI', 'facturare-firma-cui-anaf' ),
			'value' => $code,
		);
		if ( $order->get_meta( '_mentorsync_regcom' ) ) {
			$fields['mentorsync_regcom'] = array(
				'label' => __( 'Trade register', 'facturare-firma-cui-anaf' ),
				'value' => $order->get_meta( '_mentorsync_regcom' ),
			);
		}
		return $fields;
	}

	/* ---------- Settings: WooCommerce > Settings > Advanced > CUI firmă ---------- */

	public static function settings_section( $sections ) {
		$sections['mentorsync_cui'] = __( 'Company CUI', 'facturare-firma-cui-anaf' );
		return $sections;
	}

	public static function settings( $settings, $section ) {
		if ( 'mentorsync_cui' !== $section ) {
			return $settings;
		}
		return array(
			array(
				'title' => __( 'Company CUI from ANAF', 'facturare-firma-cui-anaf' ),
				'type'  => 'title',
				'desc'  => __( 'The customer types the CUI; the company name, trade register number and registered address come from ANAF\'s public service. Dissolved companies are always refused.', 'facturare-firma-cui-anaf' ),
				'id'    => 'mentorsync_cui_title',
			),
			array(
				'title'   => __( 'Tax-inactive companies', 'facturare-firma-cui-anaf' ),
				'desc'    => __( 'Refuse the order if ANAF lists the company as tax-inactive', 'facturare-firma-cui-anaf' ),
				'id'      => self::OPT_INACTIVE,
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'    => __( 'MentorSync key (optional)', 'facturare-firma-cui-anaf' ),
				'desc'     => self::api_key_desc(),
				'id'       => 'mentorsync_cui_api_key',
				'type'     => 'password',
				'default'  => '',
				'autoload' => false,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'mentorsync_cui_title',
			),
		);
	}

	private static function api_key_desc() {
		$desc = __( 'Without a key, data comes straight from ANAF, which is sometimes slow or down. With a key, lookups go through MentorSync: cached answers, and data kept when ANAF is down. If that service cannot be used, the plugin asks ANAF directly.', 'facturare-firma-cui-anaf' );
		$desc .= ' <a href="https://mentorsync.ro/date-firme?utm_source=plugin&amp;utm_medium=cui&amp;utm_campaign=cheie" target="_blank" rel="noopener">' . esc_html__( 'Try the demo and request a key', 'facturare-firma-cui-anaf' ) . '</a>';
		$status = get_option( 'mentorsync_cui_api_status' );
		if ( is_array( $status ) && get_option( 'mentorsync_cui_api_key' ) ) {
			$why = array(
				401 => __( 'the key is not recognised', 'facturare-firma-cui-anaf' ),
				429 => __( 'the key\'s monthly limit has been reached', 'facturare-firma-cui-anaf' ),
			);
			$reason = isset( $why[ $status['code'] ] ) ? $why[ $status['code'] ] : /* translators: %d: HTTP status code */
				sprintf( __( 'code %d', 'facturare-firma-cui-anaf' ), $status['code'] );
			/* translators: 1: date and time, 2: reason */
			$desc .= '<br><strong style="color:#b32d2e">' . esc_html( sprintf( __( 'The last lookup through MentorSync (%1$s) failed: %2$s. ANAF was used directly.', 'facturare-firma-cui-anaf' ), wp_date( 'd.m.Y H:i', $status['at'] ), $reason ) ) . '</strong>';
		}
		return $desc;
	}
}
