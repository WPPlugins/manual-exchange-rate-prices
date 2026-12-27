<?php
/**
 * Uninstall: removes data only if the "delete data on uninstall" option was enabled.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$rsft_settings = get_option( 'rsft_settings', array() );
if ( is_array( $rsft_settings ) && ! empty( $rsft_settings['delete_data'] ) ) {
	delete_option( 'rsft_settings' );
	delete_option( 'rsft_version' );
	delete_option( 'rsft_log' );
}
