<?php
/**
 * Client for the MS Ads Network WordPress API (publisher: msadsnetwork.com, advertiser: dsp.msadsnetwork.com).
 *
 * Nothing is sent until the site owner connects an account (Connect button or API key).
 *
 * @package MSAdsNetwork
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API client.
 */
class MSADS_Net_API {

	const SSP = 'ssp';
	const DSP = 'dsp';

	/**
	 * Base URL of a service.
	 *
	 * @param string $svc ssp|dsp.
	 * @return string
	 */
	public static function base( $svc ) {
		return self::DSP === $svc ? 'https://dsp.msadsnetwork.com' : 'https://msadsnetwork.com';
	}

	/**
	 * Option name holding the token of a service.
	 *
	 * @param string $svc ssp|dsp.
	 * @return string
	 */
	public static function token_option( $svc ) {
		return self::DSP === $svc ? 'msads_network_dsp_token' : 'msads_network_ssp_token';
	}

	/**
	 * Stored token (never printed).
	 *
	 * @param string $svc ssp|dsp.
	 * @return string
	 */
	public static function token( $svc ) {
		return (string) get_option( self::token_option( $svc ), '' );
	}

	/**
	 * Whether a service is connected.
	 *
	 * @param string $svc ssp|dsp.
	 * @return bool
	 */
	public static function connected( $svc ) {
		return '' !== self::token( $svc );
	}

	/**
	 * Valid token prefix check.
	 *
	 * @param string $svc   ssp|dsp.
	 * @param string $token Token.
	 * @return bool
	 */
	public static function valid_token_format( $svc, $token ) {
		$prefix = self::DSP === $svc ? 'msd_' : 'msw_';
		return (bool) preg_match( '/^' . $prefix . '[A-Za-z0-9]{20,100}$/', $token );
	}

	/**
	 * Save a token.
	 *
	 * @param string $svc   ssp|dsp.
	 * @param string $token Token.
	 */
	public static function save_token( $svc, $token ) {
		update_option( self::token_option( $svc ), $token, false );
		self::flush_cache( $svc );
	}

	/**
	 * Forget a token.
	 *
	 * @param string $svc ssp|dsp.
	 */
	public static function forget( $svc ) {
		delete_option( self::token_option( $svc ) );
		self::flush_cache( $svc );
	}

	/**
	 * Cache keys used per service.
	 *
	 * @param string $svc ssp|dsp.
	 * @return string[]
	 */
	public static function cache_keys( $svc ) {
		$paths = self::DSP === $svc ? array( 'me', 'campaigns' ) : array( 'me', 'dashboard', 'sites', 'units' );
		$keys  = array();
		foreach ( $paths as $p ) {
			$keys[] = 'msads_net_c_' . $svc . '_' . $p;
		}
		return $keys;
	}

	/**
	 * Drop cached responses.
	 *
	 * @param string $svc ssp|dsp.
	 */
	public static function flush_cache( $svc ) {
		foreach ( self::cache_keys( $svc ) as $k ) {
			delete_transient( $k );
		}
	}

	/**
	 * Perform a request.
	 *
	 * @param string     $svc    ssp|dsp.
	 * @param string     $method GET|POST.
	 * @param string     $path   Path below /api/wp/v1/.
	 * @param array|null $body   POST fields.
	 * @param bool       $auth   Send the bearer token.
	 * @return array{ok:bool,status:int,data:array,error:string}
	 */
	public static function request( $svc, $method, $path, $body = null, $auth = true ) {
		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array(
				'Accept'         => 'application/json',
				'X-MSADS-Plugin' => 'wp-' . MSADS_NET_VERSION,
			),
		);
		if ( $auth ) {
			$token = self::token( $svc );
			if ( '' === $token ) {
				return array(
					'ok'     => false,
					'status' => 0,
					'data'   => array(),
					'error'  => 'not_connected',
				);
			}
			$args['headers']['Authorization'] = 'Bearer ' . $token;
		}
		if ( null !== $body ) {
			$args['body'] = $body;
		}
		$res = wp_remote_request( self::base( $svc ) . '/api/wp/v1/' . ltrim( $path, '/' ), $args );
		if ( is_wp_error( $res ) ) {
			return array(
				'ok'     => false,
				'status' => 0,
				'data'   => array(),
				'error'  => $res->get_error_message(),
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $res );
		$data   = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$data   = is_array( $data ) ? $data : array();
		$ok     = $status >= 200 && $status < 300 && ! empty( $data['ok'] );
		$error  = '';
		if ( ! $ok ) {
			$error = isset( $data['message'] ) && is_string( $data['message'] ) ? $data['message'] : ( isset( $data['error'] ) && is_string( $data['error'] ) ? $data['error'] : 'http_' . $status );
		}
		return array(
			'ok'     => $ok,
			'status' => $status,
			'data'   => $data,
			'error'  => $error,
		);
	}

	/**
	 * Cached GET (5 minutes).
	 *
	 * @param string $svc  ssp|dsp.
	 * @param string $path Path.
	 * @return array
	 */
	public static function get( $svc, $path ) {
		$key = 'msads_net_c_' . $svc . '_' . $path;
		$hit = get_transient( $key );
		if ( is_array( $hit ) ) {
			return $hit;
		}
		$res = self::request( $svc, 'GET', $path );
		if ( $res['ok'] ) {
			set_transient( $key, $res, 5 * MINUTE_IN_SECONDS );
		}
		return $res;
	}

	/**
	 * Exchange a one-time connect code for a token.
	 *
	 * @param string $svc  ssp|dsp.
	 * @param string $code Code.
	 * @return array
	 */
	public static function exchange_code( $svc, $code ) {
		return self::request(
			$svc,
			'POST',
			'token',
			array(
				'code'     => $code,
				'site_url' => home_url( '/' ),
			),
			false
		);
	}
}
