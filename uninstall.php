<?php
/**
 * Remove plugin data on uninstall. Order metadata is kept for your records.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'afojcc_settings' );
