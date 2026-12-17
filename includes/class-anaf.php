<?php
/**
 * Lookup of Romanian companies in ANAF's free public VAT-payer service.
 * https://static.anaf.ro/static/10/Anaf/Informatii_R/Servicii_web/doc_WS_V9.txt
 */

defined( 'ABSPATH' ) || exit;

final class MentorSync_CUI_Anaf {

	const ENDPOINT  = 'https://webservicesp.anaf.ro/api/PlatitorTvaRest/v9/tva';
	const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/** Digits only, without the RO prefix, or '' when the text cannot be a CUI. */
	public static function normalize( $value ) {
		$value = strtoupper( preg_replace( '/[\s.\-]+/', '', (string) $value ) );
		$value = preg_replace( '/^RO/', '', $value );
		return preg_match( '/^[1-9]\d{1,9}$/', $value ) ? $value : '';
	}

	/** Romanian CUI control digit, key 753217532. */
	public static function is_valid( $cui ) {
		$cui = self::normalize( $cui );
		if ( '' === $cui ) {
			return false;
		}
		$control = (int) substr( $cui, -1 );
		$body    = str_pad( substr( $cui, 0, -1 ), 9, '0', STR_PAD_LEFT );
		$key     = '753217532';
		$sum     = 0;
		for ( $i = 0; $i < 9; $i++ ) {
			$sum += (int) $body[ $i ] * (int) $key[ $i ];
		}
		$check = $sum * 10 % 11;
		return ( 10 === $check ? 0 : $check ) === $control;
	}

	/**
	 * Company data, or null when ANAF does not know the CUI.
	 * Returns WP_Error when no source answers, so the caller can decide not to block the sale.
	 * With a MentorSync key the lookup goes to the MentorSync API first (cached, kept when ANAF is down),
	 * and falls back to ANAF directly if that API cannot be used.
	 */
	public static function lookup( $cui ) {
		$cui = self::normalize( $cui );
		if ( ! self::is_valid( $cui ) ) {
			return null;
		}
		$cache_key = 'mscui_' . $cui;
		$cached    = get_transient( $cache_key );
		if ( false !== $cached ) {
			return 'none' === $cached ? null : $cached;
		}

		$key = trim( (string) get_option( 'mentorsync_cui_api_key', '' ) );
		if ( '' !== $key ) {
			$company = self::lookup_mentorsync( $cui, $key );
			if ( ! is_wp_error( $company ) ) {
				set_transient( $cache_key, null === $company ? 'none' : $company, self::CACHE_TTL );
				return $company;
			}
		}
		return self::lookup_anaf( $cui, $cache_key );
	}

	/** Company data from api.mentorsync.ro, null for an unknown CUI, WP_Error when the API cannot be used. */
	private static function lookup_mentorsync( $cui, $key ) {
		$base     = defined( 'MENTORSYNC_API_URL' ) ? MENTORSYNC_API_URL : 'https://api.mentorsync.ro/v1';
		$response = wp_remote_get(
			trailingslashit( $base ) . 'firme/' . rawurlencode( $cui ),
			array(
				'timeout' => 8,
				'headers' => array( 'Authorization' => 'Bearer ' . $key ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 404 === $code ) {
			return null;
		}
		if ( 200 !== $code || ! is_array( $data ) || empty( $data['cui'] ) ) {
			// 401 wrong key, 429 monthly limit, 503 no data: let ANAF answer instead.
			update_option( 'mentorsync_cui_api_status', array( 'code' => $code, 'at' => time() ), false );
			return new WP_Error( 'mscui_api', sprintf( 'MentorSync API: %d', $code ) );
		}
		delete_option( 'mentorsync_cui_api_status' );
		$a = isset( $data['address'] ) ? $data['address'] : array();
		return array(
			'cui'       => (string) $data['cui'],
			'vat_code'  => $data['vat_code'],
			'name'      => $data['name'],
			'regcom'    => $data['trade_register'],
			'vat_payer' => ! empty( $data['vat_payer'] ),
			'address_1' => trim( ( isset( $a['street'] ) ? $a['street'] : '' ) . ( ! empty( $a['number'] ) ? ' nr. ' . $a['number'] : '' ) ),
			'address_2' => isset( $a['details'] ) ? $a['details'] : '',
			'city'      => isset( $a['city'] ) ? $a['city'] : '',
			'state'     => isset( $a['county_code'] ) ? $a['county_code'] : '',
			'postcode'  => isset( $a['postcode'] ) ? $a['postcode'] : '',
			'inactive'  => ! empty( $data['inactive'] ),
			'deleted'   => ! empty( $data['deleted'] ),
		);
	}

	private static function lookup_anaf( $cui, $cache_key ) {

		// ANAF allows one request per second from one client.
		$last = (float) get_transient( 'mscui_last_call' );
		$wait = $last + 1.0 - microtime( true );
		if ( $wait > 0 ) {
			usleep( (int) ( min( $wait, 1.0 ) * 1e6 ) );
		}
		set_transient( 'mscui_last_call', (string) microtime( true ), 60 );

		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 8,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( array( 'cui' => (int) $cui, 'data' => gmdate( 'Y-m-d' ) ) ) ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		// An unknown CUI comes back as HTTP 404 with the CUI listed under notFound.
		$not_found = is_array( $data ) && empty( $data['found'] ) && ! empty( $data['notFound'] );
		if ( ! $not_found && ( 200 !== $code || ! is_array( $data ) || ! isset( $data['found'] ) ) ) {
			return new WP_Error( 'mscui_anaf', sprintf( 'ANAF answered with HTTP %d.', $code ) );
		}
		if ( $not_found || empty( $data['found'][0] ) ) {
			set_transient( $cache_key, 'none', self::CACHE_TTL );
			return null;
		}

		$company = self::map( $data['found'][0] );
		set_transient( $cache_key, $company, self::CACHE_TTL );
		return $company;
	}

	/** Reduces ANAF's answer to what a shop needs on an invoice. */
	public static function map( array $row ) {
		$general = isset( $row['date_generale'] ) ? $row['date_generale'] : array();
		$seat    = isset( $row['adresa_sediu_social'] ) ? $row['adresa_sediu_social'] : array();
		$vat     = ! empty( $row['inregistrare_scop_Tva']['scpTVA'] );
		$state   = isset( $row['stare_inactiv'] ) ? $row['stare_inactiv'] : array();

		$street = trim(
			implode(
				' ',
				array_filter(
					array(
						isset( $seat['sdenumire_Strada'] ) ? $seat['sdenumire_Strada'] : '',
						! empty( $seat['snumar_Strada'] ) ? 'nr. ' . $seat['snumar_Strada'] : '',
					)
				)
			)
		);

		return array(
			'cui'       => (string) $general['cui'],
			'vat_code'  => ( $vat ? 'RO' : '' ) . $general['cui'],
			'name'      => isset( $general['denumire'] ) ? $general['denumire'] : '',
			'regcom'    => isset( $general['nrRegCom'] ) ? $general['nrRegCom'] : '',
			'vat_payer' => $vat,
			'address_1' => $street,
			'address_2' => isset( $seat['sdetalii_Adresa'] ) ? $seat['sdetalii_Adresa'] : '',
			'city'      => isset( $seat['sdenumire_Localitate'] ) ? $seat['sdenumire_Localitate'] : '',
			'state'     => isset( $seat['scod_JudetAuto'] ) ? $seat['scod_JudetAuto'] : '',
			// ANAF drops the leading zero of Bucharest postcodes (060787 comes back as 60787).
			'postcode'  => isset( $seat['scod_Postal'] ) && preg_match( '/^\d{5,6}$/', $seat['scod_Postal'] ) ? str_pad( $seat['scod_Postal'], 6, '0', STR_PAD_LEFT ) : '',
			'inactive'  => ! empty( $state['statusInactivi'] ),
			'deleted'   => ! empty( $state['dataRadiere'] ),
		);
	}
}
