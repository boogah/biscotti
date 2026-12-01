<?php
/**
 * Uninstall Biscotti
 *
 * Removes all plugin data from the database when the plugin is deleted.
 *
 * @package Biscotti
 * @author  Jason Cosper <boogah@gmail.com>
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GPL-2.0+
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete the setting for every user. This clears each affected user's meta
// cache instead of flushing the whole object cache.
delete_metadata( 'user', 0, 'biscotti_login_cookie_expiration', '', true );
