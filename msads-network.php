<?php
/**
 * Plugin Name:       MS Ads Network
 * Plugin URI:        https://docs.msadsnetwork.com/publishers/wordpress.html
 * Description:       Connect your site to MS Ads Network: earnings dashboard, site verification, ad units and placements, ads.txt, and advertiser campaigns in one place.
 * Version:           2.0.2
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            MS Ads Network
 * Author URI:        https://msadsnetwork.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       msads-network
 *
 * @package MSAdsNetwork
 */

/*
MS Ads Network is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.

MS Ads Network is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MSADS_NET_VERSION', '2.0.2' );
define( 'MSADS_NET_FILE', __FILE__ );
define( 'MSADS_NET_DIR', plugin_dir_path( __FILE__ ) );
define( 'MSADS_NET_URL', plugin_dir_url( __FILE__ ) );
define( 'MSADS_NET_TAG_SRC', 'https://msadsnetwork.com/t.js' );
define( 'MSADS_NET_OPT', 'msads_network_settings' );

require_once MSADS_NET_DIR . 'includes/functions-frontend.php';
require_once MSADS_NET_DIR . 'includes/class-msads-net-api.php';

if ( is_admin() ) {
	require_once MSADS_NET_DIR . 'includes/class-msads-net-admin.php';
	MSADS_Net_Admin::init();
}
