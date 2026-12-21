<?php
/**
 * Removes the plugin settings when the plugin is deleted.
 *
 * @package Event_Pages_For_TEC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'eptec_settings' );
