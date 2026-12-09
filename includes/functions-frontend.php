<?php
/**
 * Front end: ad tag, shortcode, automatic placements, widget, caching exclusions, ads.txt, verification meta tag.
 *
 * @package MSAdsNetwork
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------ settings */

/**
 * Plugin settings merged with defaults.
 *
 * @return array
 */
function msads_net_settings() {
	$d = array(
		'publisher_id' => '',
		'units'        => array(),
		'adstxt'       => 0,
	);
	$s = get_option( MSADS_NET_OPT, array() );
	return wp_parse_args( is_array( $s ) ? $s : array(), $d );
}

/**
 * Keep only characters allowed in an MS Ads unit code.
 *
 * @param mixed $c Raw code.
 * @return string
 */
function msads_net_clean_code( $c ) {
	return preg_replace( '/[^A-Za-z0-9_\-]/', '', is_scalar( $c ) ? (string) $c : '' );
}

/**
 * The MS Ads ads.txt line for this publisher.
 *
 * @return string
 */
function msads_net_ads_txt_line() {
	$s   = msads_net_settings();
	$pid = preg_replace( '/[^0-9]/', '', (string) $s['publisher_id'] );
	return '' === $pid ? '' : 'msadsnetwork.com, pub-' . $pid . ', DIRECT';
}

/* --------------------------------------------------------------- the ad tag */

/**
 * Register the MS Ads tag (t.js). It is only enqueued on pages that show an ad unit.
 */
function msads_net_register_script() {
	wp_register_script(
		'msads-network-tag',
		MSADS_NET_TAG_SRC,
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- remote service script, versioned by MS Ads Network.
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'msads_net_register_script' );

/**
 * Keep t.js out of LiteSpeed, WP Rocket (delay JS) and Cloudflare Rocket Loader optimisation.
 *
 * @param string $tag    Script tag HTML.
 * @param string $handle Script handle.
 * @return string
 */
function msads_net_script_attrs( $tag, $handle ) {
	if ( 'msads-network-tag' !== $handle || false !== strpos( $tag, 'data-no-optimize' ) ) {
		return $tag;
	}
	return str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" data-cfasync="false" data-noptimize="1" ', $tag );
}
add_filter( 'script_loader_tag', 'msads_net_script_attrs', 10, 2 );

/**
 * Markup for one ad unit. The t.js tag fills every <ins class="msads" data-unit> slot on the page.
 *
 * @param string $code Unit code.
 * @return string
 */
function msads_net_tag( $code ) {
	$code = msads_net_clean_code( $code );
	if ( '' === $code ) {
		return '';
	}
	if ( ! wp_script_is( 'msads-network-tag', 'registered' ) ) {
		msads_net_register_script();
	}
	wp_enqueue_script( 'msads-network-tag' );
	return '<div class="msads-unit" data-msads-unit="' . esc_attr( $code ) . '">'
		. '<ins class="msads" data-unit="' . esc_attr( $code ) . '"></ins>'
		. '</div>';
}

/**
 * Shortcode: [msads unit="CODE"].
 *
 * @param array $atts Shortcode attributes.
 * @return string
 */
function msads_net_shortcode( $atts ) {
	$a = shortcode_atts( array( 'unit' => '' ), $atts, 'msads' );
	return msads_net_tag( $a['unit'] );
}
add_shortcode( 'msads', 'msads_net_shortcode' );

/**
 * Automatic placements (before / after / middle of post content).
 *
 * @param string $content Post content.
 * @return string
 */
function msads_net_content( $content ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	$s = msads_net_settings();
	foreach ( (array) $s['units'] as $u ) {
		$code = msads_net_clean_code( isset( $u['code'] ) ? $u['code'] : '' );
		$pos  = isset( $u['position'] ) ? $u['position'] : 'manual';
		if ( '' === $code || 'manual' === $pos ) {
			continue;
		}
		$tag = msads_net_tag( $code );
		if ( 'before' === $pos ) {
			$content = $tag . $content;
		} elseif ( 'after' === $pos ) {
			$content .= $tag;
		} elseif ( 'middle' === $pos ) {
			$parts = explode( '</p>', $content );
			if ( count( $parts ) > 2 ) {
				$mid                = (int) floor( count( $parts ) / 2 );
				$parts[ $mid - 1 ] .= '</p>' . $tag;
				$content            = implode( '</p>', array_slice( $parts, 0, $mid ) ) . implode( '</p>', array_slice( $parts, $mid ) );
			} else {
				$content .= $tag;
			}
		}
	}
	return $content;
}
add_filter( 'the_content', 'msads_net_content', 20 );

/**
 * Register the widget.
 */
function msads_net_widgets_init() {
	require_once MSADS_NET_DIR . 'includes/class-msads-net-widget.php';
	register_widget( 'MSADS_Net_Widget' );
}
add_action( 'widgets_init', 'msads_net_widgets_init' );

/* -------------------------------------- keep t.js out of minify / combine / delay */

/**
 * Add t.js to an exclusion list.
 *
 * @param mixed $items Existing exclusions.
 * @return array
 */
function msads_net_excl_array( $items ) {
	$items   = is_array( $items ) ? $items : array();
	$items[] = 'msadsnetwork.com/t.js';
	$items[] = 't.js';
	$items[] = 'data-unit';
	return array_values( array_unique( $items ) );
}

/**
 * WP Rocket external JS exclusion.
 *
 * @param mixed $l Existing exclusions.
 * @return array
 */
function msads_net_excl_host( $l ) {
	$l   = is_array( $l ) ? $l : array();
	$l[] = 'msadsnetwork.com';
	return $l;
}

/**
 * Autoptimize exclusion (comma separated string).
 *
 * @param mixed $ex Existing exclusions.
 * @return string
 */
function msads_net_excl_autoptimize( $ex ) {
	$ex = (string) $ex;
	return $ex . ( '' === $ex ? '' : ', ' ) . 'msadsnetwork.com/t.js, data-unit';
}

// WP Rocket.
add_filter( 'rocket_exclude_js', 'msads_net_excl_array' );
add_filter( 'rocket_exclude_defer_js', 'msads_net_excl_array' );
add_filter( 'rocket_delay_js_exclusions', 'msads_net_excl_array' );
add_filter( 'rocket_minify_excluded_external_js', 'msads_net_excl_host' );
// LiteSpeed Cache.
add_filter( 'litespeed_optimize_js_excludes', 'msads_net_excl_array' );
add_filter( 'litespeed_optm_js_defer_exc', 'msads_net_excl_array' );
add_filter( 'litespeed_optm_gm_js_exc', 'msads_net_excl_array' );
// Autoptimize.
add_filter( 'autoptimize_filter_js_exclude', 'msads_net_excl_autoptimize' );
// SiteGround Optimizer (harmless if not installed).
add_filter( 'sgo_js_minify_exclude', 'msads_net_excl_array' );
add_filter( 'sgo_javascript_combine_exclude', 'msads_net_excl_array' );
add_filter( 'sgo_js_async_exclude', 'msads_net_excl_array' );

/* ------------------------------------------------------------------- ads.txt */

/**
 * Direct filesystem object for the site-root ads.txt (ads.txt must live in the site root, so wp_upload_dir() cannot be used).
 *
 * @return WP_Filesystem_Direct
 */
function msads_net_fs() {
	static $fs = null;
	if ( null === $fs ) {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		$fs = new WP_Filesystem_Direct( null );
	}
	return $fs;
}

/**
 * Virtual /ads.txt when the site has no physical file: keeps your own lines (saved in the plugin) and adds the MS Ads line.
 */
function msads_net_virtual_ads_txt() {
	$s = msads_net_settings();
	if ( empty( $s['adstxt'] ) ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = strtok( $uri, '?' );
	if ( '/ads.txt' !== $path || file_exists( ABSPATH . 'ads.txt' ) ) {
		return;
	}
	$own  = trim( (string) get_option( 'msads_network_adstxt_extra', '' ) );
	$line = msads_net_ads_txt_line();
	$body = $own;
	if ( '' !== $line && false === stripos( $own, $line ) ) {
		$body .= ( '' === $body ? '' : "\n" ) . $line;
	}
	$vtok = msads_net_verify_token();
	if ( '' !== $vtok ) {
		$body .= ( '' === $body ? '' : "\n" ) . '# msads-verification=' . $vtok;
	}
	$body = trim( $body );
	// An empty 200 would replace another plugin's virtual ads.txt. Stay out until there is a real line.
	if ( '' === $body ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	// Plain-text ads.txt body (saved via sanitize_textarea_field); HTML escaping would corrupt it.
	echo $body . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain ads.txt body; every line is sanitized when saved.
	exit;
}
add_action( 'init', 'msads_net_virtual_ads_txt', 0 );

/**
 * State of a physical ads.txt in the site root.
 *
 * @return array
 */
function msads_net_physical_status() {
	$fs   = msads_net_fs();
	$f    = ABSPATH . 'ads.txt';
	$line = msads_net_ads_txt_line();
	if ( ! $fs->exists( $f ) ) {
		return array(
			'exists'   => false,
			'has_line' => false,
			'writable' => $fs->is_writable( ABSPATH ),
		);
	}
	$c = (string) $fs->get_contents( $f );
	return array(
		'exists'   => true,
		'has_line' => '' !== $line && false !== stripos( $c, $line ),
		'writable' => $fs->is_writable( $f ),
	);
}

/* ------------------------------------------------------- site verification */

/**
 * Domain verification token received from MS Ads Network (only after the site owner clicks "Verify").
 *
 * @return string
 */
function msads_net_verify_token() {
	return preg_replace( '/[^A-Za-z0-9]/', '', (string) get_option( 'msads_network_verify_token', '' ) );
}

/**
 * Print the msads-verification meta tag on the home page while a verification is pending.
 */
function msads_net_verification_meta() {
	$t = msads_net_verify_token();
	if ( '' === $t || ! ( is_front_page() || is_home() ) ) {
		return;
	}
	echo '<meta name="msads-verification" content="' . esc_attr( $t ) . '">' . "\n";
}
add_action( 'wp_head', 'msads_net_verification_meta', 1 );
