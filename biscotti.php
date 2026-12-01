<?php
/**
 * Biscotti
 *
 * Biscotti is a plugin that modifies the expiration of the logged in user
 * cookie in WordPress to three months, six months, one year, or the default
 * WordPress expiration. Because some people hate to have to keep entering
 * their passwords.
 *
 * @package Biscotti
 * @author  Jason Cosper <boogah@gmail.com>
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GPL-2.0+
 * @link    https://github.com/boogah/biscotti
 *
 * @wordpress-plugin
 * Plugin Name:       Biscotti
 * Plugin URI:        https://github.com/boogah/biscotti
 * Description:       Biscotti makes your user's login cookie a little bit longer.
 * Version:           3.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.3
 * Author:            Jason Cosper
 * Author URI:        https://jasoncosper.com/
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       biscotti
 * GitHub Plugin URI: boogah/biscotti
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Plugin constants.
define( 'BISCOTTI_META_KEY', 'biscotti_login_cookie_expiration' );
define( 'BISCOTTI_NONCE_ACTION', 'biscotti_update_expiration' );
define( 'BISCOTTI_NONCE_NAME', 'biscotti_nonce' );

// Expiration options constants.
define( 'BISCOTTI_3_MONTHS', '3 months' );
define( 'BISCOTTI_6_MONTHS', '6 months' );
define( 'BISCOTTI_1_YEAR', '1 year' );
define( 'BISCOTTI_DEFAULT', 'default' );

/**
 * The expiration choices, keyed by the value stored in user meta.
 *
 * A `days` value of 0 means Biscotti leaves the expiration to WordPress.
 *
 * @return array<string, array{days: int, label: string}>
 */
function biscotti_expiration_options(): array {
	return array(
		BISCOTTI_DEFAULT  => array(
			'days'  => 0,
			'label' => __( 'Default (14 days)', 'biscotti' ),
		),
		BISCOTTI_3_MONTHS => array(
			'days'  => 90,
			'label' => __( '3 months (90 days)', 'biscotti' ),
		),
		BISCOTTI_6_MONTHS => array(
			'days'  => 180,
			'label' => __( '6 months (180 days)', 'biscotti' ),
		),
		BISCOTTI_1_YEAR   => array(
			'days'  => 365,
			'label' => __( '1 year (365 days)', 'biscotti' ),
		),
	);
}

/**
 * Get a user's chosen expiration, falling back to the default.
 *
 * @param int $user_id The user ID.
 * @return string One of the keys from biscotti_expiration_options().
 */
function biscotti_get_user_expiration( int $user_id ): string {
	$value = get_user_meta( $user_id, BISCOTTI_META_KEY, true );

	return is_string( $value ) && array_key_exists( $value, biscotti_expiration_options() ) ? $value : BISCOTTI_DEFAULT;
}

/**
 * Add a dropdown menu to the user profile page that allows you to choose the login cookie's expiration date.
 *
 * @param WP_User $user The user object for the profile being edited.
 * @return void
 */
function biscotti_login_cookie_expiration_form_fields( $user ): void {
	$selected_expiration = biscotti_get_user_expiration( (int) $user->ID );
	$is_own_profile      = defined( 'IS_PROFILE_PAGE' ) && IS_PROFILE_PAGE;
	?>
	<h3><?php esc_html_e( 'Login Cookie Expiration', 'biscotti' ); ?></h3>
	<table class="form-table" role="presentation">
	<tr>
		<th><label for="biscotti_login_cookie_expiration"><?php esc_html_e( 'Expiration', 'biscotti' ); ?></label></th>
		<td>
		<select name="biscotti_login_cookie_expiration" id="biscotti_login_cookie_expiration">
			<?php foreach ( biscotti_expiration_options() as $value => $option ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $selected_expiration, $value ); ?>><?php echo esc_html( $option['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php
			if ( $is_own_profile ) {
				esc_html_e( 'Applies when you check "Remember Me" on the login screen. If your current login used "Remember Me", saving applies the new expiration right away.', 'biscotti' );
			} else {
				esc_html_e( 'Applies when this user checks "Remember Me" on the login screen, starting with their next login.', 'biscotti' );
			}
			?>
		</p>
		<?php wp_nonce_field( BISCOTTI_NONCE_ACTION, BISCOTTI_NONCE_NAME ); ?>
		</td>
	</tr>
	</table>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {

	/**
	 * Manages a user's logged in session cookie expiration via WP-CLI.
	 *
	 * This class provides WP-CLI commands for getting and setting cookie expiration.
	 *
	 * @since 2.1.0
	 */
	class Biscotti_Command {

		/**
		 * Get the logged in session cookie expiration of a user.
		 *
		 * ## OPTIONS
		 *
		 * <user>
		 * : User ID, user email, or user login.
		 *
		 * ## EXAMPLES
		 *
		 *     # Get cookie expiration for user ID 123
		 *     wp biscotti get 123
		 *
		 *     # Get cookie expiration by login
		 *     wp biscotti get admin
		 *
		 * @param array $args Positional arguments passed to the command.
		 * @return void
		 */
		public function get( array $args ): void {
			$user       = ( new \WP_CLI\Fetchers\User() )->get_check( $args[0] );
			$expiration = biscotti_get_user_expiration( (int) $user->ID );
			$options    = biscotti_expiration_options();

			WP_CLI::line( sprintf( 'Cookie expiration for %s (ID: %d): %s', $user->user_login, $user->ID, $options[ $expiration ]['label'] ) );
		}

		/**
		 * Set the logged in session cookie expiration of a user.
		 *
		 * ## OPTIONS
		 *
		 * <user>
		 * : User ID, user email, or user login.
		 *
		 * <expiration>
		 * : New expiration duration. One of: default, 3 months, 6 months, 1 year
		 *
		 * ## EXAMPLES
		 *
		 *     # Set cookie expiration to 1 year for user ID 123
		 *     wp biscotti set 123 '1 year'
		 *
		 *     # Reset to default WordPress expiration
		 *     wp biscotti set admin@example.com default
		 *
		 * @param array $args Positional arguments passed to the command.
		 * @return void
		 */
		public function set( array $args ): void {
			list( $user_arg, $expiration ) = $args;

			$user           = ( new \WP_CLI\Fetchers\User() )->get_check( $user_arg );
			$allowed_values = array_keys( biscotti_expiration_options() );

			if ( ! in_array( $expiration, $allowed_values, true ) ) {
				WP_CLI::error(
					sprintf(
						'Invalid expiration value "%s". Allowed values: %s',
						$expiration,
						implode( ', ', $allowed_values )
					)
				);
			}

			update_user_meta( $user->ID, BISCOTTI_META_KEY, $expiration );

			WP_CLI::success( sprintf( 'Updated cookie expiration for %s (ID: %d) to: %s', $user->user_login, $user->ID, $expiration ) );
		}
	}

	if ( class_exists( 'WP_CLI' ) ) {
		WP_CLI::add_command( 'biscotti', 'Biscotti_Command' );
	}
}

// Add the form fields to the user profile page.
add_action( 'show_user_profile', 'biscotti_login_cookie_expiration_form_fields' );
add_action( 'edit_user_profile', 'biscotti_login_cookie_expiration_form_fields' );

/**
 * Update the user meta with the chosen login cookie expiration date.
 *
 * @param int $user_id The ID of the user being updated.
 * @return void
 */
function biscotti_login_cookie_expiration_form_fields_update( $user_id ): void {
	$user_id = (int) $user_id;

	// Check user capabilities.
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}

	// Verify nonce for CSRF protection.
	if ( ! isset( $_POST[ BISCOTTI_NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ BISCOTTI_NONCE_NAME ] ) ), BISCOTTI_NONCE_ACTION ) ) {
		return;
	}

	$value = isset( $_POST['biscotti_login_cookie_expiration'] ) ? sanitize_text_field( wp_unslash( $_POST['biscotti_login_cookie_expiration'] ) ) : BISCOTTI_DEFAULT;

	if ( ! array_key_exists( $value, biscotti_expiration_options() ) ) {
		return;
	}

	if ( ! update_user_meta( $user_id, BISCOTTI_META_KEY, $value ) ) {
		return;
	}

	// Core re-issues the login cookie itself when the password changes, and
	// it reads the new expiration because this runs first.
	if ( get_current_user_id() === $user_id && empty( $_POST['pass1'] ) ) {
		biscotti_refresh_current_login( $user_id );
	}
}

// Save the chosen login cookie expiration date when the user profile is updated.
add_action( 'personal_options_update', 'biscotti_login_cookie_expiration_form_fields_update' );
add_action( 'edit_user_profile_update', 'biscotti_login_cookie_expiration_form_fields_update' );

/**
 * Re-issue the current user's login cookie so a new expiration applies now.
 *
 * Only touches logins that used "Remember Me". It detects those the same way
 * core does when a password changes: the cookie outlives a session login.
 *
 * @param int $user_id The current user's ID.
 * @return void
 */
function biscotti_refresh_current_login( int $user_id ): void {
	$cookie = wp_parse_auth_cookie( '', 'logged_in' );

	if ( false === $cookie || headers_sent() ) {
		return;
	}

	/** This filter is documented in wp-includes/pluggable.php */
	$session_life = (int) apply_filters( 'auth_cookie_expiration', 2 * DAY_IN_SECONDS, $user_id, false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.

	if ( ( (int) $cookie['expiration'] - time() ) <= $session_life ) {
		return;
	}

	// Reusing the old token would keep the old expiration on the session, so
	// start a fresh session and retire the old one.
	wp_set_auth_cookie( $user_id, true );
	WP_Session_Tokens::get_instance( $user_id )->destroy( $cookie['token'] );
}

/**
 * Modify the expiration of the logged in user cookie.
 *
 * Logins without "Remember Me" keep the core expiration, so a browser session
 * cookie never carries a login that stays valid for months.
 *
 * @param mixed $expiration The default expiration time in seconds.
 * @param mixed $user_id    The user ID.
 * @param mixed $remember   Whether the "remember me" checkbox was checked.
 * @return int The modified expiration time in seconds.
 */
function biscotti_login_cookie_expiration_set_auth_cookie( $expiration, $user_id = 0, $remember = false ): int {
	$expiration = (int) $expiration;

	if ( ! $remember || ! $user_id ) {
		return $expiration;
	}

	$options = biscotti_expiration_options();
	$days    = $options[ biscotti_get_user_expiration( (int) $user_id ) ]['days'];

	return $days > 0 ? $days * DAY_IN_SECONDS : $expiration;
}

// Modify the expiration of the logged in user cookie when a user logs into the site.
add_filter( 'auth_cookie_expiration', 'biscotti_login_cookie_expiration_set_auth_cookie', 10, 3 );
