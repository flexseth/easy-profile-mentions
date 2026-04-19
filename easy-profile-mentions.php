<?php
/**
 * Plugin Name:       Easy Profile Mentions
 * Plugin URI:        https://example.com/easy-profile-mentions
 * Description:       Type @ in the block editor (or comments) to mention WordPress, BuddyPress, or bbPress user profiles. Mentions link to the user's profile page.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Flex Perception
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       easy-profile-mentions
 * Domain Path:       /languages
 *
 * @package EasyProfileMentions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin constants.
 */
define( 'EPM_VERSION', '1.0.0' );
define( 'EPM_PLUGIN_FILE', __FILE__ );
define( 'EPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load plugin modules.
 */
require_once EPM_PLUGIN_DIR . 'includes/rest-api.php';
require_once EPM_PLUGIN_DIR . 'includes/comment-support.php';
require_once EPM_PLUGIN_DIR . 'includes/integrations.php';

/**
 * Load plugin textdomain.
 *
 * @return void
 */
function epm_load_textdomain() {
	load_plugin_textdomain(
		'easy-profile-mentions',
		false,
		dirname( plugin_basename( EPM_PLUGIN_FILE ) ) . '/languages'
	);
}
add_action( 'init', 'epm_load_textdomain' );

/**
 * Register the rich text format script for the block editor.
 *
 * Uses the build output from `@wordpress/scripts`.
 *
 * @return void
 */
function epm_register_editor_assets() {
	$asset_file = EPM_PLUGIN_DIR . 'build/index.asset.php';

	if ( ! file_exists( $asset_file ) ) {
		return;
	}

	$asset = include $asset_file;

	wp_register_script(
		'epm-mention-format',
		EPM_PLUGIN_URL . 'build/index.js',
		$asset['dependencies'],
		$asset['version'],
		true
	);

	wp_set_script_translations( 'epm-mention-format', 'easy-profile-mentions' );

	wp_localize_script(
		'epm-mention-format',
		'epmData',
		array(
			'restUrl' => esc_url_raw( rest_url( 'epm/v1/users' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
		)
	);

	if ( file_exists( EPM_PLUGIN_DIR . 'build/index.css' ) ) {
		wp_register_style(
			'epm-mention-format-editor',
			EPM_PLUGIN_URL . 'build/index.css',
			array(),
			$asset['version']
		);
	}
}
add_action( 'init', 'epm_register_editor_assets' );

/**
 * Enqueue the format script in the block editor.
 *
 * @return void
 */
function epm_enqueue_block_editor_assets() {
	wp_enqueue_script( 'epm-mention-format' );

	if ( wp_style_is( 'epm-mention-format-editor', 'registered' ) ) {
		wp_enqueue_style( 'epm-mention-format-editor' );
	}
}
add_action( 'enqueue_block_editor_assets', 'epm_enqueue_block_editor_assets' );

/**
 * Register front-end styles and view script.
 *
 * @return void
 */
function epm_register_frontend_assets() {
	$style_asset_file = EPM_PLUGIN_DIR . 'build/style-index.asset.php';
	$style_version    = file_exists( $style_asset_file ) ? ( include $style_asset_file )['version'] : EPM_VERSION;

	if ( file_exists( EPM_PLUGIN_DIR . 'build/style-index.css' ) ) {
		wp_register_style(
			'epm-mention-style',
			EPM_PLUGIN_URL . 'build/style-index.css',
			array(),
			$style_version
		);
	}

	$view_asset_file = EPM_PLUGIN_DIR . 'build/view.asset.php';

	if ( file_exists( $view_asset_file ) ) {
		$view_asset = include $view_asset_file;

		wp_register_script_module(
			'epm/mentions-view',
			EPM_PLUGIN_URL . 'build/view.js',
			$view_asset['dependencies'],
			$view_asset['version']
		);
	}
}
add_action( 'init', 'epm_register_frontend_assets' );

/**
 * Enqueue front-end assets when content may contain mentions.
 *
 * The view script (Interactivity API) is only loaded on singular pages where
 * the comment form is present, to keep the front-end payload minimal.
 *
 * @return void
 */
function epm_enqueue_frontend_assets() {
	if ( is_admin() ) {
		return;
	}

	if ( wp_style_is( 'epm-mention-style', 'registered' ) ) {
		wp_enqueue_style( 'epm-mention-style' );
	}

	// Only load the interactive comment autocomplete on pages with an open comment form.
	if ( is_singular() && comments_open() && is_user_logged_in() ) {
		wp_enqueue_script_module( 'epm/mentions-view' );

		wp_localize_script(
			'epm/mentions-view',
			'epmData',
			array(
				'restUrl' => esc_url_raw( rest_url( 'epm/v1/users' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'epm_enqueue_frontend_assets' );
