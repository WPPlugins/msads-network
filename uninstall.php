<?php
/**
 * Removes MS Ads Network options and cached data when the plugin is deleted.
 *
 * @package MSAdsNetwork
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Revoke this site's keys on MS Ads Network (best effort), then remove local data.
foreach ( array(
	'msads_network_ssp_token' => 'https://msadsnetwork.com',
	'msads_network_dsp_token' => 'https://dsp.msadsnetwork.com',
) as $msads_net_opt => $msads_net_base ) {
	$msads_net_tok = (string) get_option( $msads_net_opt, '' );
	if ( '' !== $msads_net_tok ) {
		wp_remote_post(
			$msads_net_base . '/api/wp/v1/disconnect',
			array(
				'timeout' => 5,
				'headers' => array(
					'Authorization' => 'Bearer ' . $msads_net_tok,
					'Accept'        => 'application/json',
				),
			)
		);
	}
}

foreach ( array( 'msads_network_settings', 'msads_network_adstxt_extra', 'msads_network_ssp_token', 'msads_network_dsp_token', 'msads_network_verify_token' ) as $msads_net_opt ) {
	delete_option( $msads_net_opt );
}
foreach ( array( 'ssp_me', 'ssp_dashboard', 'ssp_sites', 'ssp_units', 'dsp_me', 'dsp_campaigns' ) as $msads_net_key ) {
	delete_transient( 'msads_net_c_' . $msads_net_key );
}
