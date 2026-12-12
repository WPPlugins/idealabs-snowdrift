<?php
/**
 * Removes the plugin settings when it is deleted from WordPress.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
delete_option( 'let_it_snow' );
