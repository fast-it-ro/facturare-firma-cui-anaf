<?php
/**
 * Removes the plugin's settings. Company data saved on orders stays, as part of the order record.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mentorsync_cui_block_inactive' );
delete_option( 'mentorsync_cui_api_key' );
delete_option( 'mentorsync_cui_api_status' );
