<?php
/**
 * Admin screens: Dashboard, Sites & verification, Ad units, Advertise, Settings.
 *
 * @package MSAdsNetwork
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin controller.
 */
class MSADS_Net_Admin {

	const CAP = 'manage_options';

	/**
	 * Page slugs => labels (filled in init for i18n).
	 *
	 * @var array
	 */
	private static $pages = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'redirect_hosts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MSADS_NET_FILE ), array( __CLASS__, 'action_links' ) );
		$posts = array( 'connect', 'save_key', 'disconnect', 'refresh', 'add_site', 'verify', 'create_unit', 'place_unit', 'save', 'append', 'campaign' );
		foreach ( $posts as $a ) {
			add_action( 'admin_post_msads_net_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_action( 'admin_post_msads_net_connect_cb', array( __CLASS__, 'handle_connect_cb' ) );
	}

	/**
	 * Page slugs and titles.
	 *
	 * @return array
	 */
	private static function pages() {
		if ( empty( self::$pages ) ) {
			self::$pages = array(
				'msads-network'           => __( 'Dashboard', 'msads-network' ),
				'msads-network-sites'     => __( 'Sites & verification', 'msads-network' ),
				'msads-network-units'     => __( 'Ad units', 'msads-network' ),
				'msads-network-advertise' => __( 'Advertise', 'msads-network' ),
				'msads-network-settings'  => __( 'Settings', 'msads-network' ),
			);
		}
		return self::$pages;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( MSADS_NET_DIR . 'assets/images/menu-icon.svg' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bundled SVG menu icon as a data URI, the format add_menu_page() documents.
		add_menu_page( __( 'MS Ads Network', 'msads-network' ), __( 'MS Ads Network', 'msads-network' ), self::CAP, 'msads-network', array( __CLASS__, 'page_dashboard' ), $icon, 58 );
		$cb = array(
			'msads-network'           => 'page_dashboard',
			'msads-network-sites'     => 'page_sites',
			'msads-network-units'     => 'page_units',
			'msads-network-advertise' => 'page_advertise',
			'msads-network-settings'  => 'page_settings',
		);
		foreach ( self::pages() as $slug => $label ) {
			add_submenu_page( 'msads-network', $label . ' ‹ ' . __( 'MS Ads Network', 'msads-network' ), $label, self::CAP, $slug, array( __CLASS__, $cb[ $slug ] ) );
		}
	}

	/**
	 * Plugins list link.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=msads-network' ) ) . '">' . esc_html__( 'Dashboard', 'msads-network' ) . '</a>' );
		return $links;
	}

	/**
	 * CSS/JS on our screens only.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'msads-network' ) ) {
			return;
		}
		wp_enqueue_style( 'msads-network-admin', MSADS_NET_URL . 'assets/css/admin.css', array(), MSADS_NET_VERSION );
		wp_enqueue_script( 'msads-network-admin', MSADS_NET_URL . 'assets/js/admin.js', array(), MSADS_NET_VERSION, true );
		wp_localize_script(
			'msads-network-admin',
			'msadsNetAdmin',
			array(
				'copied' => __( 'Copied', 'msads-network' ),
				'copy'   => __( 'Copy', 'msads-network' ),
			)
		);
	}

	/**
	 * Allow redirects to the MS Ads connect screens.
	 *
	 * @param array $hosts Hosts.
	 * @return array
	 */
	public static function redirect_hosts( $hosts ) {
		$hosts[] = 'msadsnetwork.com';
		$hosts[] = 'dsp.msadsnetwork.com';
		return $hosts;
	}

	/* ------------------------------------------------------------ helpers */

	/**
	 * Abort unless the current user may manage the plugin and the nonce is valid.
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'msads-network' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * Store a one-time notice for the current user.
	 *
	 * @param string $type success|error|warning|info.
	 * @param string $msg  Text.
	 */
	private static function notice( $type, $msg ) {
		set_transient(
			'msads_net_notice_' . get_current_user_id(),
			array(
				'type' => $type,
				'msg'  => $msg,
			),
			120
		);
	}

	/**
	 * Redirect back to one of our pages.
	 *
	 * @param string $page Slug.
	 */
	private static function back( $page ) {
		wp_safe_redirect( admin_url( 'admin.php?page=' . $page ) );
		exit;
	}

	/**
	 * Read a POST field (nonce is verified by guard() before any call).
	 *
	 * @param string $key Field.
	 * @return string
	 */
	private static function post( $key ) {
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
	}

	/**
	 * Service from request.
	 *
	 * @param string $raw Raw value.
	 * @return string
	 */
	private static function svc( $raw ) {
		return MSADS_Net_API::DSP === $raw ? MSADS_Net_API::DSP : MSADS_Net_API::SSP;
	}

	/**
	 * Human message for an API error code.
	 *
	 * @param array $res API result.
	 * @return string
	 */
	private static function api_error( $res ) {
		$map = array(
			'not_connected'            => __( 'Not connected yet.', 'msads-network' ),
			'invalid_or_revoked_token' => __( 'The connection was revoked or the key is invalid. Please connect again.', 'msads-network' ),
			'unauthenticated'          => __( 'The connection was revoked or the key is invalid. Please connect again.', 'msads-network' ),
			'rate_limited'             => __( 'Too many requests. Please wait a minute and try again.', 'msads-network' ),
			'invalid_or_expired_code'  => __( 'The connect request expired. Please click Connect again.', 'msads-network' ),
			'site_mismatch'            => __( 'The connection was approved for a different site address.', 'msads-network' ),
			'site_not_added'           => __( 'This site is not in your MS Ads account yet. Add it first.', 'msads-network' ),
			'insufficient_scope'       => __( 'This key does not allow that action.', 'msads-network' ),
		);
		$e   = (string) $res['error'];
		return isset( $map[ $e ] ) ? $map[ $e ] : $e;
	}

	/**
	 * Money.
	 *
	 * @param mixed $v Amount.
	 * @param int   $d Decimals.
	 * @return string
	 */
	private static function money( $v, $d = 2 ) {
		return null === $v ? '—' : '$' . number_format_i18n( (float) $v, $d );
	}

	/* ------------------------------------------------------------ layout */

	/**
	 * Page header with logo and tabs.
	 *
	 * @param string $active Active slug.
	 */
	private static function header( $active ) {
		$adv = 'msads-network-advertise' === $active;
		$on  = MSADS_Net_API::connected( $adv ? MSADS_Net_API::DSP : MSADS_Net_API::SSP );
		echo '<div class="wrap msads-wrap">';
		echo '<h1 class="screen-reader-text">' . esc_html( self::pages()[ $active ] . ' – ' . __( 'MS Ads Network', 'msads-network' ) ) . '</h1>';
		echo '<div class="msads-bar"><img class="msads-logo" src="' . esc_url( MSADS_NET_URL . 'assets/images/logo-white.svg' ) . '" alt="' . esc_attr__( 'MS Ads Network', 'msads-network' ) . '" width="120" height="44">';
		if ( $on ) {
			$label = $adv ? __( 'Advertiser account connected', 'msads-network' ) : __( 'Publisher account connected', 'msads-network' );
		} else {
			$label = $adv ? __( 'Advertiser account not connected', 'msads-network' ) : __( 'Not connected', 'msads-network' );
		}
		echo '<span class="msads-status ' . ( $on ? 'is-on' : 'is-off' ) . '">' . esc_html( $label ) . '</span></div>';
		echo '<nav class="msads-tabs" aria-label="' . esc_attr__( 'MS Ads Network sections', 'msads-network' ) . '">';
		foreach ( self::pages() as $slug => $label ) {
			$cur = $slug === $active;
			echo '<a class="msads-tab' . ( $cur ? ' is-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . $slug ) ) . '"' . ( $cur ? ' aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a>';
		}
		echo '</nav>';
		$n = get_transient( 'msads_net_notice_' . get_current_user_id() );
		if ( is_array( $n ) && isset( $n['type'], $n['msg'] ) ) {
			delete_transient( 'msads_net_notice_' . get_current_user_id() );
			$type = in_array( $n['type'], array( 'success', 'error', 'warning', 'info' ), true ) ? $n['type'] : 'info';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible msads-notice"><p>' . esc_html( $n['msg'] ) . '</p></div>';
		}
	}

	/**
	 * Close wrap.
	 */
	private static function footer() {
		echo '</div>';
	}

	/**
	 * POST form opener for an admin-post action.
	 *
	 * @param string $action Action suffix.
	 * @param string $css    Extra class.
	 */
	private static function form_open( $action, $css = '' ) {
		echo '<form method="post" class="msads-form ' . esc_attr( $css ) . '" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( 'msads_net_' . $action ) . '">';
		wp_nonce_field( 'msads_net_' . $action );
	}

	/**
	 * Connect card (publisher or advertiser).
	 *
	 * @param string $svc ssp|dsp.
	 */
	private static function connect_card( $svc ) {
		$dsp = MSADS_Net_API::DSP === $svc;
		echo '<div class="msads-card msads-connect">';
		echo '<img class="msads-connect-mark" src="' . esc_url( MSADS_NET_URL . 'assets/images/logo-mark.svg' ) . '" alt="" width="56" height="56">';
		if ( $dsp ) {
			echo '<h2>' . esc_html__( 'Advertise your business with MS Ads', 'msads-network' ) . '</h2>';
			echo '<p>' . esc_html__( 'Connect your MS Ads DSP advertiser account to see your campaigns, spend, impressions and clicks here, pause or resume them, and start new campaigns.', 'msads-network' ) . '</p>';
		} else {
			echo '<h2>' . esc_html__( 'Connect your MS Ads Network account', 'msads-network' ) . '</h2>';
			echo '<p>' . esc_html__( 'See your earnings, verify this site and manage ad units without leaving WordPress. You will sign in on msadsnetwork.com and approve the connection; nothing is shared before you approve.', 'msads-network' ) . '</p>';
		}
		self::form_open( 'connect', 'msads-inline' );
		echo '<input type="hidden" name="svc" value="' . esc_attr( $svc ) . '">';
		echo '<button type="submit" class="button button-primary button-hero">' . esc_html( $dsp ? __( 'Connect advertiser account', 'msads-network' ) : __( 'Connect account', 'msads-network' ) ) . '</button></form>';
		$reg = $dsp ? 'https://dsp.msadsnetwork.com/advertiser/register' : 'https://msadsnetwork.com/publisher/register';
		echo '<p class="msads-muted">' . esc_html__( 'No account yet?', 'msads-network' ) . ' <a href="' . esc_url( $reg ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Create a free account', 'msads-network' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'msads-network' ) . '</span></a></p>';
		echo '<details class="msads-details"><summary>' . esc_html__( 'Use an API key instead', 'msads-network' ) . '</summary>';
		$where = $dsp ? __( 'Create a key under Connected sites in your DSP advertiser account, then paste it here.', 'msads-network' ) : __( 'Create a key under Account → Connected sites in your MS Ads publisher panel, then paste it here.', 'msads-network' );
		echo '<p class="msads-muted">' . esc_html( $where ) . '</p>';
		self::form_open( 'save_key', 'msads-inline' );
		echo '<input type="hidden" name="svc" value="' . esc_attr( $svc ) . '">';
		echo '<label class="screen-reader-text" for="msads-key-' . esc_attr( $svc ) . '">' . esc_html__( 'API key', 'msads-network' ) . '</label>';
		echo '<input type="password" autocomplete="off" class="regular-text" id="msads-key-' . esc_attr( $svc ) . '" name="api_key" placeholder="' . esc_attr( $dsp ? 'msd_…' : 'msw_…' ) . '" required> ';
		echo '<button type="submit" class="button">' . esc_html__( 'Save key', 'msads-network' ) . '</button></form></details>';
		echo '</div>';
	}

	/**
	 * API error box with retry/reconnect hint.
	 *
	 * @param array $res Result.
	 */
	private static function error_card( $res ) {
		echo '<div class="msads-card msads-error"><p><strong>' . esc_html__( 'Could not load data from MS Ads Network.', 'msads-network' ) . '</strong> ' . esc_html( self::api_error( $res ) ) . '</p></div>';
	}

	/**
	 * KPI tile.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $hint  Hint.
	 */
	private static function kpi( $label, $value, $hint = '' ) {
		echo '<div class="msads-kpi"><div class="msads-kpi-l">' . esc_html( $label ) . '</div><div class="msads-kpi-v">' . esc_html( $value ) . '</div>';
		if ( '' !== $hint ) {
			echo '<div class="msads-kpi-h">' . esc_html( $hint ) . '</div>';
		}
		echo '</div>';
	}

	/**
	 * Inline SVG bar chart of daily earnings.
	 *
	 * @param array $chart Rows with date/earnings/impressions.
	 */
	private static function chart( $chart ) {
		$w   = 720;
		$h   = 200;
		$n   = max( 1, count( $chart ) );
		$max = 0.0;
		foreach ( $chart as $c ) {
			$max = max( $max, (float) $c['earnings'] );
		}
		$bw = $w / $n;
		echo '<svg class="msads-chart" viewBox="0 0 ' . esc_attr( $w ) . ' ' . esc_attr( $h + 24 ) . '" role="img" aria-label="' . esc_attr__( 'Daily earnings, last 30 days', 'msads-network' ) . '" preserveAspectRatio="none">';
		echo '<line x1="0" y1="' . esc_attr( $h ) . '" x2="' . esc_attr( $w ) . '" y2="' . esc_attr( $h ) . '" class="msads-axis"/>';
		foreach ( array_values( $chart ) as $i => $c ) {
			$v  = (float) $c['earnings'];
			$bh = $max > 0 ? max( $v > 0 ? 2 : 0, round( $v / $max * ( $h - 10 ), 2 ) ) : 0;
			$x  = round( $i * $bw + $bw * 0.15, 2 );
			echo '<rect class="msads-bar-r" x="' . esc_attr( $x ) . '" y="' . esc_attr( $h - $bh ) . '" width="' . esc_attr( round( $bw * 0.7, 2 ) ) . '" height="' . esc_attr( $bh ) . '"><title>' . esc_html( $c['date'] . ': ' . self::money( $v, 4 ) . ' · ' . number_format_i18n( (int) $c['impressions'] ) . ' ' . __( 'impressions', 'msads-network' ) ) . '</title></rect>';
			if ( 0 === $i % 5 ) {
				echo '<text class="msads-tick" x="' . esc_attr( $x ) . '" y="' . esc_attr( $h + 16 ) . '">' . esc_html( gmdate( 'M j', (int) strtotime( (string) $c['date'] ) ) ) . '</text>';
			}
		}
		echo '</svg>';
		echo '<p class="msads-muted">' . esc_html(
			/* translators: %s: highest daily earnings */
			sprintf( __( 'Highest day: %s', 'msads-network' ), self::money( $max, 4 ) )
		) . '</p>';
	}

	/* ------------------------------------------------------------ pages */

	/**
	 * Dashboard.
	 */
	public static function page_dashboard() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'msads-network' );
		if ( ! MSADS_Net_API::connected( MSADS_Net_API::SSP ) ) {
			self::connect_card( MSADS_Net_API::SSP );
			self::footer();
			return;
		}
		$res = MSADS_Net_API::get( MSADS_Net_API::SSP, 'dashboard' );
		if ( ! $res['ok'] ) {
			self::error_card( $res );
			self::footer();
			return;
		}
		$d      = $res['data'];
		$p      = isset( $d['periods'] ) ? (array) $d['periods'] : array();
		$labels = array(
			'today'        => __( 'Today', 'msads-network' ),
			'yesterday'    => __( 'Yesterday', 'msads-network' ),
			'last_7_days'  => __( 'Last 7 days', 'msads-network' ),
			'last_30_days' => __( 'Last 30 days', 'msads-network' ),
			'this_month'   => __( 'This month', 'msads-network' ),
		);
		echo '<div class="msads-head"><h2>' . esc_html__( 'Earnings', 'msads-network' ) . '</h2>';
		self::form_open( 'refresh', 'msads-inline' );
		echo '<button type="submit" class="button">' . esc_html__( 'Refresh', 'msads-network' ) . '</button></form></div>';
		echo '<div class="msads-grid">';
		foreach ( $labels as $k => $l ) {
			$row = isset( $p[ $k ] ) ? (array) $p[ $k ] : array();
			self::kpi(
				$l,
				self::money( isset( $row['earnings'] ) ? $row['earnings'] : 0, 4 ),
				/* translators: 1: impressions, 2: clicks */
				sprintf( __( '%1$s impressions · %2$s clicks', 'msads-network' ), number_format_i18n( (int) ( $row['impressions'] ?? 0 ) ), number_format_i18n( (int) ( $row['clicks'] ?? 0 ) ) )
			);
		}
		echo '</div>';
		$m = isset( $p['last_30_days'] ) ? (array) $p['last_30_days'] : array();
		echo '<div class="msads-grid msads-grid-4">';
		self::kpi( __( 'Impressions (30 days)', 'msads-network' ), number_format_i18n( (int) ( $m['impressions'] ?? 0 ) ) );
		self::kpi( __( 'Clicks (30 days)', 'msads-network' ), number_format_i18n( (int) ( $m['clicks'] ?? 0 ) ) );
		self::kpi( __( 'CTR (30 days)', 'msads-network' ), number_format_i18n( (float) ( $m['ctr'] ?? 0 ), 2 ) . '%' );
		self::kpi( __( 'eCPM (30 days)', 'msads-network' ), self::money( $m['ecpm'] ?? 0, 4 ) );
		echo '</div>';
		echo '<div class="msads-cols"><div class="msads-card msads-col-main"><h2>' . esc_html__( 'Daily earnings, last 30 days', 'msads-network' ) . '</h2>';
		self::chart( isset( $d['chart'] ) ? (array) $d['chart'] : array() );
		echo '</div>';
		$b = isset( $d['balance'] ) ? (array) $d['balance'] : array();
		echo '<div class="msads-card msads-col-side"><h2>' . esc_html__( 'Balance & payouts', 'msads-network' ) . '</h2>';
		echo '<div class="msads-balance">' . esc_html( self::money( $b['available'] ?? null, 4 ) ) . '</div><p class="msads-muted">' . esc_html__( 'Available balance', 'msads-network' ) . '</p>';
		echo '<dl class="msads-dl">';
		$rows = array(
			__( 'Estimated pending', 'msads-network' )   => self::money( $b['pending'] ?? null, 4 ),
			__( 'Verified this month', 'msads-network' ) => self::money( $b['verified_this_month'] ?? null, 4 ),
			__( 'Paid to date', 'msads-network' )        => self::money( $b['paid_to_date'] ?? null, 2 ),
			__( 'Minimum payout', 'msads-network' )      => self::money( $b['payout_threshold'] ?? null, 2 ) . ' · ' . (string) ( $b['payout_schedule'] ?? '' ),
		);
		if ( ! empty( $b['last_payout'] ) && is_array( $b['last_payout'] ) ) {
			$lp = $b['last_payout'];
			$rows[ __( 'Last payout', 'msads-network' ) ] = self::money( $lp['amount'] ?? 0, 2 ) . ' · ' . ucfirst( (string) ( $lp['status'] ?? '' ) );
		}
		foreach ( $rows as $k => $v ) {
			echo '<dt>' . esc_html( $k ) . '</dt><dd>' . esc_html( $v ) . '</dd>';
		}
		echo '</dl>';
		$eligible = ! empty( $b['eligible_for_payout'] );
		echo '<p class="msads-pill ' . ( $eligible ? 'is-ok' : 'is-wait' ) . '">' . esc_html( $eligible ? __( 'Eligible for payout', 'msads-network' ) : __( 'Below the payout minimum', 'msads-network' ) ) . '</p>';
		if ( ! empty( $b['request_url'] ) ) {
			echo '<a class="button button-primary" href="' . esc_url( $b['request_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Request payout in panel', 'msads-network' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'msads-network' ) . '</span></a>';
		}
		echo '</div></div>';
		echo '<div class="msads-card"><h2>' . esc_html__( 'Top ad units, last 7 days', 'msads-network' ) . '</h2>';
		$top = isset( $d['top_units'] ) ? (array) $d['top_units'] : array();
		if ( empty( $top ) ) {
			echo '<p class="msads-muted">' . esc_html__( 'No ad unit activity in this period yet.', 'msads-network' ) . '</p>';
		} else {
			echo '<table class="widefat striped msads-table"><thead><tr><th scope="col">' . esc_html__( 'Ad unit', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Site', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Impressions', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Clicks', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Earnings', 'msads-network' ) . '</th></tr></thead><tbody>';
			foreach ( $top as $u ) {
				echo '<tr><td>' . esc_html( (string) ( $u['name'] ?? '' ) ) . ' <code>' . esc_html( (string) ( $u['code'] ?? '' ) ) . '</code></td><td>' . esc_html( (string) ( $u['site'] ?? '' ) ) . '</td><td class="num">' . esc_html( number_format_i18n( (int) ( $u['impressions'] ?? 0 ) ) ) . '</td><td class="num">' . esc_html( number_format_i18n( (int) ( $u['clicks'] ?? 0 ) ) ) . '</td><td class="num">' . esc_html( self::money( $u['earnings'] ?? 0, 4 ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
		echo '<p class="msads-muted">' . esc_html(
			/* translators: %s: IVT amount */
			sprintf( __( 'Figures are your net publisher earnings, the same numbers as your MS Ads panel. Invalid traffic deducted (30 days): %s.', 'msads-network' ), self::money( $d['ivt_deducted_30d'] ?? 0, 4 ) )
		) . '</p>';
		self::footer();
	}

	/**
	 * Sites & verification.
	 */
	public static function page_sites() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'msads-network-sites' );
		if ( ! MSADS_Net_API::connected( MSADS_Net_API::SSP ) ) {
			self::connect_card( MSADS_Net_API::SSP );
			self::footer();
			return;
		}
		$res = MSADS_Net_API::get( MSADS_Net_API::SSP, 'sites' );
		if ( ! $res['ok'] ) {
			self::error_card( $res );
			self::footer();
			return;
		}
		$d    = $res['data'];
		$mine = ! empty( $d['this_site'] ) && is_array( $d['this_site'] ) ? $d['this_site'] : null;
		echo '<div class="msads-card msads-site"><h2>' . esc_html__( 'This site', 'msads-network' ) . '</h2><p class="msads-site-url">' . esc_html( (string) ( $d['site_url'] ?? home_url() ) ) . '</p>';
		if ( ! $mine ) {
			echo '<p>' . esc_html__( 'This site is not in your MS Ads Network account yet. Add it to start verification and review.', 'msads-network' ) . '</p>';
			self::form_open( 'add_site', 'msads-inline' );
			echo '<button type="submit" class="button button-primary">' . esc_html__( 'Add this site to MS Ads', 'msads-network' ) . '</button></form>';
		} else {
			$verified = 'verified' === ( $mine['verification_status'] ?? '' );
			$steps    = array(
				array( __( 'Added to account', 'msads-network' ), true ),
				array( __( 'Domain verified', 'msads-network' ), $verified ),
				array( __( 'Approved by MS Ads', 'msads-network' ), ! empty( $mine['approved'] ) ),
			);
			echo '<ol class="msads-steps">';
			foreach ( $steps as $s ) {
				echo '<li class="' . ( $s[1] ? 'is-done' : 'is-todo' ) . '"><span class="msads-dot" aria-hidden="true"></span>' . esc_html( $s[0] ) . '<span class="screen-reader-text"> ' . esc_html( $s[1] ? __( '(done)', 'msads-network' ) : __( '(pending)', 'msads-network' ) ) . '</span></li>';
			}
			echo '</ol>';
			/* translators: %s: site status */
			echo '<p>' . esc_html( sprintf( __( 'Status: %s', 'msads-network' ), ucfirst( str_replace( '_', ' ', (string) ( $mine['status'] ?? '' ) ) ) ) ) . '</p>';
			if ( ! empty( $mine['rejection_reason'] ) ) {
				echo '<p class="msads-err">' . esc_html( (string) $mine['rejection_reason'] ) . '</p>';
			}
			if ( ! $verified ) {
				echo '<p>' . esc_html__( 'One-click verification: the plugin adds your MS Ads verification meta tag to your home page (and a verification line to the virtual ads.txt), then asks MS Ads Network to check it.', 'msads-network' ) . '</p>';
				self::form_open( 'verify', 'msads-inline' );
				echo '<button type="submit" class="button button-primary">' . esc_html__( 'Verify domain', 'msads-network' ) . '</button></form>';
				echo '<p class="msads-muted">' . esc_html__( 'If you use a page cache, clear it first so the home page shows the new tag.', 'msads-network' ) . '</p>';
			}
			if ( ! empty( $mine['panel_url'] ) ) {
				echo '<p><a href="' . esc_url( $mine['panel_url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open this site in the MS Ads panel', 'msads-network' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'msads-network' ) . '</span></a></p>';
			}
		}
		echo '</div>';
		echo '<div class="msads-card"><h2>' . esc_html__( 'All sites in your account', 'msads-network' ) . '</h2>';
		$sites = isset( $d['sites'] ) ? (array) $d['sites'] : array();
		if ( empty( $sites ) ) {
			echo '<p class="msads-muted">' . esc_html__( 'No sites yet.', 'msads-network' ) . '</p>';
		} else {
			echo '<table class="widefat striped msads-table"><thead><tr><th scope="col">' . esc_html__( 'Site', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Status', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Verification', 'msads-network' ) . '</th><th scope="col">ads.txt</th></tr></thead><tbody>';
			foreach ( $sites as $s ) {
				echo '<tr><td>' . esc_html( (string) ( $s['url'] ?? '' ) ) . ( ! empty( $s['this_site'] ) ? ' <span class="msads-pill is-ok">' . esc_html__( 'this site', 'msads-network' ) . '</span>' : '' ) . '</td><td>' . esc_html( ucfirst( str_replace( '_', ' ', (string) ( $s['status'] ?? '' ) ) ) ) . '</td><td>' . esc_html( ucfirst( (string) ( $s['verification_status'] ?? '' ) ) ) . '</td><td>' . esc_html( ! empty( $s['ads_txt_verified'] ) ? __( 'Found', 'msads-network' ) : __( 'Not found', 'msads-network' ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
		self::footer();
	}

	/**
	 * Ad units and placements.
	 */
	public static function page_units() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'msads-network-units' );
		$s      = msads_net_settings();
		$placed = array();
		foreach ( (array) $s['units'] as $u ) {
			if ( isset( $u['code'] ) ) {
				$placed[ $u['code'] ] = isset( $u['position'] ) ? $u['position'] : 'manual';
			}
		}
		$labels = array(
			'manual' => __( 'Manual (shortcode / widget)', 'msads-network' ),
			'before' => __( 'Before post content', 'msads-network' ),
			'middle' => __( 'Middle of post content', 'msads-network' ),
			'after'  => __( 'After post content', 'msads-network' ),
		);
		if ( MSADS_Net_API::connected( MSADS_Net_API::SSP ) ) {
			$res = MSADS_Net_API::get( MSADS_Net_API::SSP, 'units' );
			if ( ! $res['ok'] ) {
				self::error_card( $res );
			} else {
				$d = $res['data'];
				echo '<div class="msads-card"><h2>' . esc_html__( 'Your ad units', 'msads-network' ) . '</h2>';
				$units = isset( $d['units'] ) ? (array) $d['units'] : array();
				if ( empty( $units ) ) {
					echo '<p class="msads-muted">' . esc_html__( 'No ad units yet.', 'msads-network' ) . '</p>';
				} else {
					echo '<table class="widefat striped msads-table"><thead><tr><th scope="col">' . esc_html__( 'Ad unit', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Format', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Site', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Impr. (7d)', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Earnings (7d)', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Place on this site', 'msads-network' ) . '</th></tr></thead><tbody>';
					foreach ( $units as $u ) {
						$code = msads_net_clean_code( $u['code'] ?? '' );
						$l7   = isset( $u['last_7_days'] ) ? (array) $u['last_7_days'] : array();
						echo '<tr><td><strong>' . esc_html( (string) ( $u['name'] ?? '' ) ) . '</strong><br><code>' . esc_html( $code ) . '</code> <button type="button" class="button-link msads-copy" data-copy="' . esc_attr( '[msads unit="' . $code . '"]' ) . '">' . esc_html__( 'Copy shortcode', 'msads-network' ) . '</button></td>';
						echo '<td>' . esc_html( ucfirst( (string) ( $u['type'] ?? '' ) ) . ' ' . (string) ( $u['size'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $u['site'] ?? '' ) ) . '</td>';
						echo '<td class="num">' . esc_html( number_format_i18n( (int) ( $l7['impressions'] ?? 0 ) ) ) . '</td><td class="num">' . esc_html( self::money( $l7['earnings'] ?? 0, 4 ) ) . '</td><td>';
						self::form_open( 'place_unit', 'msads-inline' );
						echo '<input type="hidden" name="code" value="' . esc_attr( $code ) . '"><label class="screen-reader-text" for="msads-pos-' . esc_attr( $code ) . '">' . esc_html__( 'Placement', 'msads-network' ) . '</label><select id="msads-pos-' . esc_attr( $code ) . '" name="position"><option value="">' . esc_html__( 'Not placed', 'msads-network' ) . '</option>';
						foreach ( $labels as $k => $v ) {
							echo '<option value="' . esc_attr( $k ) . '"' . selected( isset( $placed[ $code ] ) ? $placed[ $code ] : '', $k, false ) . '>' . esc_html( $v ) . '</option>';
						}
						echo '</select> <button type="submit" class="button">' . esc_html__( 'Save', 'msads-network' ) . '</button></form></td></tr>';
					}
					echo '</tbody></table>';
				}
				echo '</div>';
				echo '<div class="msads-card"><h2>' . esc_html__( 'Create an ad unit for this site', 'msads-network' ) . '</h2>';
				if ( empty( $d['can_create'] ) ) {
					echo '<p class="msads-muted">' . esc_html__( 'New ad units can be created once this site is approved (see Sites & verification).', 'msads-network' ) . '</p>';
				} else {
					self::form_open( 'create_unit', 'msads-grid-form' );
					echo '<p><label for="msads-un">' . esc_html__( 'Name', 'msads-network' ) . '</label><input id="msads-un" name="name" class="regular-text" required maxlength="200" placeholder="' . esc_attr__( 'e.g. Sidebar', 'msads-network' ) . '"></p>';
					echo '<p><label for="msads-ut">' . esc_html__( 'Format', 'msads-network' ) . '</label><select id="msads-ut" name="type">';
					foreach ( (array) ( $d['types'] ?? array() ) as $k => $v ) {
						echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $v ) . '</option>';
					}
					echo '</select></p><p><label for="msads-us">' . esc_html__( 'Size', 'msads-network' ) . '</label><select id="msads-us" name="size">';
					foreach ( (array) ( $d['sizes'] ?? array() ) as $grp => $opts ) {
						echo '<optgroup label="' . esc_attr( $grp ) . '">';
						foreach ( (array) $opts as $k => $v ) {
							echo '<option value="' . esc_attr( $k ) . '"' . selected( '300x250', $k, false ) . '>' . esc_html( $v ) . '</option>';
						}
						echo '</optgroup>';
					}
					echo '</select></p><p><button type="submit" class="button button-primary">' . esc_html__( 'Create ad unit', 'msads-network' ) . '</button></p></form>';
				}
				echo '</div>';
			}
		} else {
			echo '<div class="msads-card"><p>' . esc_html__( 'Connect your account on the Dashboard tab to list and create ad units here. You can still place units by code below.', 'msads-network' ) . '</p></div>';
		}
		self::placements_form( $labels );
		self::footer();
	}

	/**
	 * Placements, publisher ID and ads.txt (same settings as version 1).
	 *
	 * @param array $labels Placement labels.
	 */
	private static function placements_form( $labels ) {
		$s       = msads_net_settings();
		$line    = msads_net_ads_txt_line();
		$st      = msads_net_physical_status();
		$units   = (array) $s['units'];
		$units[] = array(
			'code'     => '',
			'position' => 'manual',
		);
		$units[] = array(
			'code'     => '',
			'position' => 'manual',
		);
		echo '<div class="msads-card"><h2>' . esc_html__( 'Placements & ads.txt', 'msads-network' ) . '</h2>';
		self::form_open( 'save' );
		echo '<table class="form-table" role="presentation"><tr><th scope="row"><label for="msads-publisher-id">' . esc_html__( 'Publisher ID', 'msads-network' ) . '</label></th><td><input id="msads-publisher-id" name="publisher_id" value="' . esc_attr( $s['publisher_id'] ) . '" class="regular-text" placeholder="' . esc_attr__( 'e.g. 306', 'msads-network' ) . '"><p class="description">' . esc_html__( 'The number shown in your MS Ads publisher panel (ads.txt page). Filled in automatically when you connect.', 'msads-network' ) . '</p></td></tr>';
		echo '<tr><th scope="row">' . esc_html__( 'Ad units', 'msads-network' ) . '</th><td><table class="msads-units-table"><thead><tr><th scope="col">' . esc_html__( 'Unit code', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Placement', 'msads-network' ) . '</th></tr></thead><tbody>';
		foreach ( $units as $i => $u ) {
			$p = isset( $u['position'] ) ? $u['position'] : 'manual';
			echo '<tr><td><label class="screen-reader-text" for="msads-code-' . esc_attr( $i ) . '">' . esc_html__( 'Unit code', 'msads-network' ) . '</label><input id="msads-code-' . esc_attr( $i ) . '" name="unit_code[]" value="' . esc_attr( isset( $u['code'] ) ? $u['code'] : '' ) . '"></td><td><label class="screen-reader-text" for="msads-place-' . esc_attr( $i ) . '">' . esc_html__( 'Placement', 'msads-network' ) . '</label><select id="msads-place-' . esc_attr( $i ) . '" name="unit_pos[]">';
			foreach ( $labels as $k => $v ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $p, $k, false ) . '>' . esc_html( $v ) . '</option>';
			}
			echo '</select></td></tr>';
		}
		/* translators: %s: shortcode example. */
		echo '</tbody></table><p class="description">' . sprintf( esc_html__( 'Manual: use the shortcode %s or the "MS Ads unit" widget.', 'msads-network' ), '<code>[msads unit="CODE"]</code>' ) . '</p></td></tr>';
		echo '<tr><th scope="row">ads.txt</th><td><label><input type="checkbox" name="adstxt" value="1"' . checked( ! empty( $s['adstxt'] ), true, false ) . '> ' . esc_html__( 'Serve a virtual /ads.txt. Leave this off when another plugin already serves ads.txt.', 'msads-network' ) . '</label>';
		echo '<p>' . esc_html__( 'Line:', 'msads-network' ) . ' <code>' . esc_html( '' !== $line ? $line : __( 'enter your Publisher ID first', 'msads-network' ) ) . '</code></p>';
		if ( $st['exists'] ) {
			if ( $st['has_line'] ) {
				$msg = __( 'Your site has a physical ads.txt file. It already contains the MS Ads line.', 'msads-network' );
			} elseif ( $st['writable'] ) {
				$msg = __( 'Your site has a physical ads.txt file. The MS Ads line is missing — use the button below to add it.', 'msads-network' );
			} else {
				$msg = __( 'Your site has a physical ads.txt file. The MS Ads line is missing and the file is not writable; add it by hand.', 'msads-network' );
			}
			echo '<p>' . esc_html( $msg ) . '</p>';
		} else {
			echo '<p>' . esc_html__( 'Off unless the box above is checked. With no physical file, a checked box serves the lines below plus the MS Ads line. An empty ads.txt is never sent.', 'msads-network' ) . '</p>';
			echo '<label class="screen-reader-text" for="msads-adstxt-extra">' . esc_html__( 'Other ads.txt lines', 'msads-network' ) . '</label><textarea id="msads-adstxt-extra" name="adstxt_extra" rows="6" class="large-text code" placeholder="' . esc_attr__( 'Other ads.txt lines (Google AdSense etc.)', 'msads-network' ) . '">' . esc_textarea( (string) get_option( 'msads_network_adstxt_extra', '' ) ) . '</textarea>';
		}
		echo '</td></tr></table>';
		submit_button( __( 'Save placements', 'msads-network' ) );
		echo '</form>';
		if ( $st['exists'] && ! $st['has_line'] && $st['writable'] && '' !== $line ) {
			self::form_open( 'append' );
			submit_button( __( 'Add MS Ads line to ads.txt', 'msads-network' ), 'secondary' );
			echo '</form>';
		}
		echo '<p class="msads-muted">' . esc_html__( 'Optimisation plugins: t.js is automatically excluded from WP Rocket, Autoptimize, LiteSpeed Cache and SiteGround Optimizer minify / combine / defer / delay.', 'msads-network' ) . '</p></div>';
	}

	/**
	 * Advertise tab.
	 */
	public static function page_advertise() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'msads-network-advertise' );
		if ( ! MSADS_Net_API::connected( MSADS_Net_API::DSP ) ) {
			self::connect_card( MSADS_Net_API::DSP );
			self::footer();
			return;
		}
		$me  = MSADS_Net_API::get( MSADS_Net_API::DSP, 'me' );
		$res = MSADS_Net_API::get( MSADS_Net_API::DSP, 'campaigns' );
		if ( ! $res['ok'] ) {
			self::error_card( $res );
			self::footer();
			return;
		}
		$d   = $res['data'];
		$adv = $me['ok'] && isset( $me['data']['advertiser'] ) ? (array) $me['data']['advertiser'] : array();
		$t   = isset( $d['totals'] ) ? (array) $d['totals'] : array();
		echo '<div class="msads-head"><h2>' . esc_html( isset( $adv['company_name'] ) ? (string) $adv['company_name'] : __( 'Your campaigns', 'msads-network' ) ) . '</h2>';
		echo '<a class="button button-primary" href="' . esc_url( (string) ( $d['create_url'] ?? 'https://dsp.msadsnetwork.com/advertiser/campaigns/create' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Create campaign', 'msads-network' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'msads-network' ) . '</span></a></div>';
		echo '<div class="msads-grid msads-grid-4">';
		self::kpi( __( 'Wallet balance', 'msads-network' ), self::money( $adv['wallet_balance'] ?? null, 2 ) );
		self::kpi( __( 'Total spend', 'msads-network' ), self::money( $t['spend'] ?? 0, 2 ) );
		self::kpi( __( 'Impressions', 'msads-network' ), number_format_i18n( (int) ( $t['impressions'] ?? 0 ) ) );
		self::kpi( __( 'Clicks', 'msads-network' ), number_format_i18n( (int) ( $t['clicks'] ?? 0 ) ) );
		echo '</div><div class="msads-card"><h2>' . esc_html__( 'Campaigns', 'msads-network' ) . '</h2>';
		$list = isset( $d['campaigns'] ) ? (array) $d['campaigns'] : array();
		if ( empty( $list ) ) {
			echo '<p class="msads-muted">' . esc_html__( 'No campaigns yet. Use "Create campaign" to start one in the MS Ads DSP.', 'msads-network' ) . '</p>';
		} else {
			echo '<table class="widefat striped msads-table"><thead><tr><th scope="col">' . esc_html__( 'Campaign', 'msads-network' ) . '</th><th scope="col">' . esc_html__( 'Status', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Spend', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Impressions', 'msads-network' ) . '</th><th scope="col" class="num">' . esc_html__( 'Clicks', 'msads-network' ) . '</th><th scope="col"><span class="screen-reader-text">' . esc_html__( 'Actions', 'msads-network' ) . '</span></th></tr></thead><tbody>';
			foreach ( $list as $c ) {
				$st = (string) ( $c['status'] ?? '' );
				echo '<tr><td><a href="' . esc_url( (string) ( $c['url'] ?? '' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) ( $c['name'] ?? '' ) ) . '</a></td><td><span class="msads-pill ' . esc_attr( 'active' === $st ? 'is-ok' : 'is-wait' ) . '">' . esc_html( ucfirst( str_replace( '_', ' ', $st ) ) ) . '</span></td>';
				echo '<td class="num">' . esc_html( self::money( $c['spend'] ?? 0, 2 ) ) . '</td><td class="num">' . esc_html( number_format_i18n( (int) ( $c['impressions'] ?? 0 ) ) ) . '</td><td class="num">' . esc_html( number_format_i18n( (int) ( $c['clicks'] ?? 0 ) ) ) . '</td><td>';
				if ( ! empty( $c['can_pause'] ) || ! empty( $c['can_resume'] ) ) {
					$op = ! empty( $c['can_pause'] ) ? 'pause' : 'resume';
					self::form_open( 'campaign', 'msads-inline' );
					echo '<input type="hidden" name="id" value="' . esc_attr( (int) ( $c['id'] ?? 0 ) ) . '"><input type="hidden" name="op" value="' . esc_attr( $op ) . '">';
					echo '<button type="submit" class="button">' . esc_html( 'pause' === $op ? __( 'Pause', 'msads-network' ) : __( 'Resume', 'msads-network' ) ) . '</button></form>';
				}
				echo '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
		self::footer();
	}

	/**
	 * Settings / connections.
	 */
	public static function page_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::header( 'msads-network-settings' );
		$rows = array(
			MSADS_Net_API::SSP => array( __( 'Publisher account', 'msads-network' ), 'https://msadsnetwork.com/panel/connected-sites' ),
			MSADS_Net_API::DSP => array( __( 'Advertiser account (DSP)', 'msads-network' ), 'https://dsp.msadsnetwork.com/advertiser/connected-sites' ),
		);
		echo '<div class="msads-cols">';
		foreach ( $rows as $svc => $r ) {
			echo '<div class="msads-card msads-col-half"><h2>' . esc_html( $r[0] ) . '</h2>';
			if ( MSADS_Net_API::connected( $svc ) ) {
				$tok = MSADS_Net_API::token( $svc );
				/* translators: %s: last 4 characters of the key */
				echo '<p><span class="msads-pill is-ok">' . esc_html__( 'Connected', 'msads-network' ) . '</span> ' . esc_html( sprintf( __( 'Key ending in …%s', 'msads-network' ), substr( $tok, -4 ) ) ) . '</p>';
				echo '<p class="msads-muted">' . esc_html__( 'You can also revoke this site from your MS Ads account at any time.', 'msads-network' ) . ' <a href="' . esc_url( $r[1] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Connected sites', 'msads-network' ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'msads-network' ) . '</span></a></p>';
				self::form_open( 'disconnect', 'msads-inline' );
				echo '<input type="hidden" name="svc" value="' . esc_attr( $svc ) . '"><button type="submit" class="button button-link-delete msads-confirm" data-confirm="' . esc_attr__( 'Disconnect this account from WordPress?', 'msads-network' ) . '">' . esc_html__( 'Disconnect', 'msads-network' ) . '</button></form>';
			} else {
				echo '<p><span class="msads-pill is-wait">' . esc_html__( 'Not connected', 'msads-network' ) . '</span></p>';
				$page = MSADS_Net_API::DSP === $svc ? 'msads-network-advertise' : 'msads-network';
				echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=' . $page ) ) . '">' . esc_html__( 'Connect', 'msads-network' ) . '</a></p>';
			}
			echo '</div>';
		}
		echo '</div><div class="msads-card"><h2>' . esc_html__( 'Privacy', 'msads-network' ) . '</h2><p>' . esc_html__( 'The plugin talks to MS Ads Network only after you connect an account, and only when you open these screens or use their buttons. The ad script (t.js) is loaded for visitors only on pages that show an MS Ads ad unit.', 'msads-network' ) . '</p>';
		echo '<p><a href="https://msadsnetwork.com/privacy-policy" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'msads-network' ) . '</a> · <a href="https://msadsnetwork.com/terms" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Terms of Service', 'msads-network' ) . '</a> · <a href="https://docs.msadsnetwork.com/publishers/wordpress.html" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Documentation', 'msads-network' ) . '</a></p></div>';
		self::footer();
	}

	/* ------------------------------------------------------------ handlers */

	/**
	 * Start the Connect flow.
	 */
	public static function handle_connect() {
		self::guard( 'msads_net_connect' );
		$svc   = self::svc( self::post( 'svc' ) );
		$state = wp_generate_password( 40, false, false );
		set_transient( 'msads_net_state_' . $svc . '_' . get_current_user_id(), $state, 15 * MINUTE_IN_SECONDS );
		$return = add_query_arg(
			array(
				'action'   => 'msads_net_connect_cb',
				'svc'      => $svc,
				'_wpnonce' => wp_create_nonce( 'msads_net_connect_cb_' . $svc ),
			),
			admin_url( 'admin-post.php' )
		);
		$path   = MSADS_Net_API::DSP === $svc ? '/advertiser/wp-connect' : '/panel/wp-connect';
		$target = add_query_arg(
			array(
				'site'   => rawurlencode( home_url() ),
				'name'   => rawurlencode( wp_strip_all_tags( get_bloginfo( 'name' ) ) ),
				'return' => rawurlencode( $return ),
				'state'  => $state,
			),
			MSADS_Net_API::base( $svc ) . $path
		);
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Return from the Connect approve screen.
	 */
	public static function handle_connect_cb() {
		$svc = isset( $_GET['svc'] ) && MSADS_Net_API::DSP === $_GET['svc'] ? MSADS_Net_API::DSP : MSADS_Net_API::SSP; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only selects which nonce action is verified on the next lines.
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'msads-network' ), 403 );
		}
		check_admin_referer( 'msads_net_connect_cb_' . $svc );
		$page  = MSADS_Net_API::DSP === $svc ? 'msads-network-advertise' : 'msads-network';
		$key   = 'msads_net_state_' . $svc . '_' . get_current_user_id();
		$saved = (string) get_transient( $key );
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		delete_transient( $key );
		if ( '' === $saved || ! hash_equals( $saved, $state ) ) {
			self::notice( 'error', __( 'The connect request expired or did not start here. Please click Connect again.', 'msads-network' ) );
			self::back( $page );
		}
		if ( isset( $_GET['error'] ) ) {
			self::notice( 'warning', __( 'Connection cancelled.', 'msads-network' ) );
			self::back( $page );
		}
		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$res  = MSADS_Net_API::exchange_code( $svc, $code );
		$tok  = isset( $res['data']['token'] ) ? (string) $res['data']['token'] : '';
		if ( ! $res['ok'] || ! MSADS_Net_API::valid_token_format( $svc, $tok ) ) {
			self::notice( 'error', __( 'Could not finish connecting:', 'msads-network' ) . ' ' . self::api_error( $res ) );
			self::back( $page );
		}
		MSADS_Net_API::save_token( $svc, $tok );
		self::after_connect( $svc );
		self::notice( 'success', __( 'Account connected.', 'msads-network' ) );
		self::back( $page );
	}

	/**
	 * Fill the Publisher ID after a publisher connection.
	 *
	 * @param string $svc ssp|dsp.
	 */
	private static function after_connect( $svc ) {
		if ( MSADS_Net_API::SSP !== $svc ) {
			return;
		}
		$me = MSADS_Net_API::request( MSADS_Net_API::SSP, 'GET', 'me' );
		$s  = msads_net_settings();
		if ( $me['ok'] && isset( $me['data']['publisher']['id'] ) && '' === (string) $s['publisher_id'] ) {
			$s['publisher_id'] = (string) absint( $me['data']['publisher']['id'] );
			update_option( MSADS_NET_OPT, $s );
		}
	}

	/**
	 * Save a pasted API key.
	 */
	public static function handle_save_key() {
		self::guard( 'msads_net_save_key' );
		$svc  = self::svc( self::post( 'svc' ) );
		$page = MSADS_Net_API::DSP === $svc ? 'msads-network-advertise' : 'msads-network';
		$key  = trim( self::post( 'api_key' ) );
		if ( ! MSADS_Net_API::valid_token_format( $svc, $key ) ) {
			self::notice( 'error', __( 'That does not look like a valid key for this account type.', 'msads-network' ) );
			self::back( $page );
		}
		MSADS_Net_API::save_token( $svc, $key );
		$me = MSADS_Net_API::request( $svc, 'GET', 'me' );
		if ( ! $me['ok'] ) {
			MSADS_Net_API::forget( $svc );
			self::notice( 'error', __( 'The key was not accepted:', 'msads-network' ) . ' ' . self::api_error( $me ) );
			self::back( $page );
		}
		self::after_connect( $svc );
		self::notice( 'success', __( 'Account connected.', 'msads-network' ) );
		self::back( $page );
	}

	/**
	 * Disconnect.
	 */
	public static function handle_disconnect() {
		self::guard( 'msads_net_disconnect' );
		$svc = self::svc( self::post( 'svc' ) );
		MSADS_Net_API::request( $svc, 'POST', 'disconnect', array() );
		MSADS_Net_API::forget( $svc );
		if ( MSADS_Net_API::SSP === $svc ) {
			delete_option( 'msads_network_verify_token' );
		}
		self::notice( 'success', __( 'Disconnected. The key was revoked.', 'msads-network' ) );
		self::back( 'msads-network-settings' );
	}

	/**
	 * Refresh cached data.
	 */
	public static function handle_refresh() {
		self::guard( 'msads_net_refresh' );
		MSADS_Net_API::flush_cache( MSADS_Net_API::SSP );
		self::back( 'msads-network' );
	}

	/**
	 * Add this site to the account.
	 */
	public static function handle_add_site() {
		self::guard( 'msads_net_add_site' );
		$res = MSADS_Net_API::request( MSADS_Net_API::SSP, 'POST', 'sites', array( 'name' => wp_strip_all_tags( get_bloginfo( 'name' ) ) ) );
		MSADS_Net_API::flush_cache( MSADS_Net_API::SSP );
		self::notice( $res['ok'] ? 'success' : 'error', $res['ok'] ? __( 'Site added. Next: verify the domain.', 'msads-network' ) : __( 'Could not add the site:', 'msads-network' ) . ' ' . self::api_error( $res ) . self::field_errors( $res ) );
		self::back( 'msads-network-sites' );
	}

	/**
	 * Flatten validation errors.
	 *
	 * @param array $res Result.
	 * @return string
	 */
	private static function field_errors( $res ) {
		$out = array();
		if ( isset( $res['data']['errors'] ) && is_array( $res['data']['errors'] ) ) {
			foreach ( $res['data']['errors'] as $msgs ) {
				foreach ( (array) $msgs as $m ) {
					$out[] = (string) $m;
				}
			}
		}
		return empty( $out ) ? '' : ' ' . implode( ' ', $out );
	}

	/**
	 * One-click verification.
	 */
	public static function handle_verify() {
		self::guard( 'msads_net_verify' );
		$v = MSADS_Net_API::request( MSADS_Net_API::SSP, 'GET', 'sites/verification' );
		if ( ! $v['ok'] || empty( $v['data']['token'] ) ) {
			self::notice( 'error', __( 'Could not start verification:', 'msads-network' ) . ' ' . self::api_error( $v ) );
			self::back( 'msads-network-sites' );
		}
		update_option( 'msads_network_verify_token', preg_replace( '/[^A-Za-z0-9]/', '', (string) $v['data']['token'] ), false );
		$res = MSADS_Net_API::request( MSADS_Net_API::SSP, 'POST', 'sites/verify', array() );
		MSADS_Net_API::flush_cache( MSADS_Net_API::SSP );
		if ( $res['ok'] ) {
			self::notice( 'success', __( 'Domain verified. MS Ads Network will now review your site.', 'msads-network' ) );
		} else {
			self::notice( 'error', __( 'Not verified yet:', 'msads-network' ) . ' ' . self::api_error( $res ) );
		}
		self::back( 'msads-network-sites' );
	}

	/**
	 * Create an ad unit.
	 */
	public static function handle_create_unit() {
		self::guard( 'msads_net_create_unit' );
		$res = MSADS_Net_API::request(
			MSADS_Net_API::SSP,
			'POST',
			'units',
			array(
				'name' => self::post( 'name' ),
				'type' => sanitize_key( self::post( 'type' ) ),
				'size' => self::post( 'size' ),
			)
		);
		MSADS_Net_API::flush_cache( MSADS_Net_API::SSP );
		if ( $res['ok'] ) {
			/* translators: %s: unit code */
			self::notice( 'success', sprintf( __( 'Ad unit %s created. Choose a placement for it below.', 'msads-network' ), (string) ( $res['data']['unit']['code'] ?? '' ) ) );
		} else {
			self::notice( 'error', __( 'Could not create the ad unit:', 'msads-network' ) . ' ' . self::api_error( $res ) . self::field_errors( $res ) );
		}
		self::back( 'msads-network-units' );
	}

	/**
	 * Place (or unplace) one unit from the API list.
	 */
	public static function handle_place_unit() {
		self::guard( 'msads_net_place_unit' );
		$code = msads_net_clean_code( self::post( 'code' ) );
		$pos  = self::post( 'position' );
		if ( '' === $code ) {
			self::back( 'msads-network-units' );
		}
		$s     = msads_net_settings();
		$units = array();
		foreach ( (array) $s['units'] as $u ) {
			if ( isset( $u['code'] ) && $u['code'] !== $code ) {
				$units[] = $u;
			}
		}
		if ( in_array( $pos, array( 'manual', 'before', 'middle', 'after' ), true ) ) {
			$units[] = array(
				'code'     => $code,
				'position' => $pos,
			);
		}
		$s['units'] = $units;
		update_option( MSADS_NET_OPT, $s );
		self::notice( 'success', __( 'Placement saved.', 'msads-network' ) );
		self::back( 'msads-network-units' );
	}

	/**
	 * Save placements / publisher ID / ads.txt (version 1 form).
	 */
	public static function handle_save() {
		self::guard( 'msads_net_save' );
		$units = array();
		$codes = isset( $_POST['unit_code'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['unit_code'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		$pos   = isset( $_POST['unit_pos'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['unit_pos'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		foreach ( $codes as $i => $c ) {
			$c = msads_net_clean_code( $c );
			if ( '' === $c ) {
				continue;
			}
			$p       = isset( $pos[ $i ] ) && in_array( $pos[ $i ], array( 'manual', 'before', 'middle', 'after' ), true ) ? $pos[ $i ] : 'manual';
			$units[] = array(
				'code'     => $c,
				'position' => $p,
			);
		}
		update_option(
			MSADS_NET_OPT,
			array(
				'publisher_id' => preg_replace( '/[^0-9]/', '', self::post( 'publisher_id' ) ),
				'units'        => $units,
				'adstxt'       => '' === self::post( 'adstxt' ) ? 0 : 1,
			)
		);
		$extra = isset( $_POST['adstxt_extra'] ) ? sanitize_textarea_field( wp_unslash( $_POST['adstxt_extra'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in guard().
		update_option( 'msads_network_adstxt_extra', $extra );
		self::notice( 'success', __( 'Saved.', 'msads-network' ) );
		self::back( 'msads-network-units' );
	}

	/**
	 * Append the MS Ads line to a physical ads.txt.
	 */
	public static function handle_append() {
		self::guard( 'msads_net_append' );
		$fs   = msads_net_fs();
		$f    = ABSPATH . 'ads.txt';
		$line = msads_net_ads_txt_line();
		$st   = msads_net_physical_status();
		if ( '' !== $line && $st['exists'] && ! $st['has_line'] && $st['writable'] ) {
			$c = (string) $fs->get_contents( $f );
			// ads.txt is only valid in the site root (IAB spec), so it cannot be moved to wp_upload_dir().
			$fs->put_contents( $f, rtrim( $c, "\r\n" ) . "\n" . $line . "\n" ); // phpcs:ignore PluginCheck.CodeAnalysis.WriteFile.ABSPATHDetected -- the user explicitly asked to append the line to their own ads.txt in the site root.
		}
		self::notice( 'success', __( 'ads.txt updated.', 'msads-network' ) );
		self::back( 'msads-network-units' );
	}

	/**
	 * Pause / resume a DSP campaign.
	 */
	public static function handle_campaign() {
		self::guard( 'msads_net_campaign' );
		$id  = absint( self::post( 'id' ) );
		$op  = 'resume' === self::post( 'op' ) ? 'resume' : 'pause';
		$res = MSADS_Net_API::request( MSADS_Net_API::DSP, 'POST', 'campaigns/' . $id . '/' . $op, array() );
		MSADS_Net_API::flush_cache( MSADS_Net_API::DSP );
		if ( $res['ok'] ) {
			self::notice( 'success', 'pause' === $op ? __( 'Campaign paused.', 'msads-network' ) : __( 'Campaign resumed.', 'msads-network' ) );
		} else {
			self::notice( 'error', __( 'Could not change the campaign:', 'msads-network' ) . ' ' . self::api_error( $res ) );
		}
		self::back( 'msads-network-advertise' );
	}
}
