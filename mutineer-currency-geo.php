<?php
/**
 * Plugin Name: Mutineer Currency Geo Switcher
 * Plugin URI:  https://mutineeratwork.com
 * Description: Extends YayCurrency with automatic geo-based currency detection (GBP for UK, USD for US/Canada) and a floating currency switcher on every page.
 * Version:     1.0.0
 * Author:      Mutineer At Work
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * WC requires at least: 4.0.0
 * Text Domain: mutineer-currency-geo
 *
 * @package MutineerCurrencyGeo
 */

namespace Mutineer\CurrencyGeo;

defined( 'ABSPATH' ) || exit;

define( 'MCG_VERSION', '1.0.0' );
define( 'MCG_FILE', __FILE__ );
define( 'MCG_DIR', plugin_dir_path( __FILE__ ) );
define( 'MCG_URL', plugin_dir_url( __FILE__ ) );

/**
 * YayCurrency custom post type name for currencies.
 */
const YAY_POST_TYPE = 'yay-currency-manage';

/**
 * YayCurrency cookie name (stores the selected currency post ID).
 */
const YAY_COOKIE_NAME = 'yay_currency_widget';

/**
 * Map of ISO country codes to currency codes.
 * Only countries that should be auto-switched are listed here.
 * Visitors from other countries will use the WooCommerce default currency.
 */
const COUNTRY_CURRENCY_MAP = array(
	'GB' => 'GBP', // Great Britain  → British Pound
	'US' => 'USD', // United States  → US Dollar
	'CA' => 'USD', // Canada         → US Dollar
);

// ---------------------------------------------------------------------------
// Boot
// ---------------------------------------------------------------------------

add_action( 'plugins_loaded', __NAMESPACE__ . '\boot' );

/**
 * Boot the plugin after all plugins are loaded.
 * We verify that YayCurrency is active before doing anything.
 */
function boot(): void {
	if ( ! defined( 'YAY_CURRENCY_FILE' ) ) {
		add_action( 'admin_notices', __NAMESPACE__ . '\notice_yaycurrency_missing' );
		return;
	}

	// Auto-detect currency on every frontend request (runs before YayCurrency reads the cookie).
	add_action( 'init', __NAMESPACE__ . '\auto_detect_currency', 1 );

	// Frontend assets + floating widget.
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets' );
	add_action( 'wp_footer', __NAMESPACE__ . '\render_switcher_widget' );
}

// ---------------------------------------------------------------------------
// Admin notice
// ---------------------------------------------------------------------------

/**
 * Show a notice when YayCurrency is not active.
 */
function notice_yaycurrency_missing(): void {
	echo '<div class="notice notice-error"><p>';
	echo '<strong>Mutineer Currency Geo Switcher</strong>: ';
	esc_html_e( 'YayCurrency must be installed and active for this plugin to work.', 'mutineer-currency-geo' );
	echo '</p></div>';
}

// ---------------------------------------------------------------------------
// Geo-based auto-detection
// ---------------------------------------------------------------------------

/**
 * Detect the visitor's country and set the YayCurrency cookie automatically
 * on the first visit (i.e. when no cookie is present yet).
 *
 * Runs on 'init' with priority 1 so it executes before YayCurrency reads the
 * cookie in its own init routine.
 */
function auto_detect_currency(): void {
	// Only on the frontend.
	if ( is_admin() ) {
		return;
	}

	// If a currency cookie is already set the visitor has either been
	// auto-detected before or has made a manual choice. Either way, respect it.
	if ( isset( $_COOKIE[ YAY_COOKIE_NAME ] ) ) {
		return;
	}

	// Requires WooCommerce geolocation.
	if ( ! class_exists( 'WC_Geolocation' ) ) {
		return;
	}

	$geolocation = \WC_Geolocation::geolocate_ip();
	$country     = $geolocation['country'] ?? '';

	if ( empty( $country ) ) {
		return;
	}

	$currency_code = COUNTRY_CURRENCY_MAP[ $country ] ?? null;
	if ( ! $currency_code ) {
		return; // Country not in our map – use the store default.
	}

	$post_id = get_currency_post_id( $currency_code );
	if ( ! $post_id ) {
		return; // Currency not configured in YayCurrency – skip silently.
	}

	// Make the change visible to YayCurrency within this very request.
	$_COOKIE[ YAY_COOKIE_NAME ] = $post_id;

	// Persist for future requests (30 days, same as YayCurrency).
	if ( ! headers_sent() ) {
		setcookie( YAY_COOKIE_NAME, (string) $post_id, time() + ( 86400 * 30 ), '/', '', is_ssl(), false );
	}
}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * Return the YayCurrency post ID for a given currency code, or 0 if not found.
 *
 * @param string $currency_code ISO 4217 currency code, e.g. 'GBP'.
 * @return int
 */
function get_currency_post_id( string $currency_code ): int {
	$posts = get_posts(
		array(
			'post_type'      => YAY_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'title'          => $currency_code,
			'fields'         => 'ids',
		)
	);

	return ! empty( $posts ) ? (int) $posts[0] : 0;
}

/**
 * Return all published YayCurrency currencies as WP_Post objects.
 *
 * @return \WP_Post[]
 */
function get_all_currencies(): array {
	return get_posts(
		array(
			'post_type'      => YAY_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);
}

/**
 * Return the currency code that is currently active for this visitor.
 *
 * Falls back to the WooCommerce store default when no cookie is set.
 *
 * @return string E.g. 'EUR', 'USD', 'GBP'.
 */
function get_current_currency_code(): string {
	if ( isset( $_COOKIE[ YAY_COOKIE_NAME ] ) ) {
		$post = get_post( (int) $_COOKIE[ YAY_COOKIE_NAME ] );
		if ( $post && YAY_POST_TYPE === $post->post_type ) {
			return $post->post_title;
		}
	}

	return function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
}

// ---------------------------------------------------------------------------
// Assets
// ---------------------------------------------------------------------------

/**
 * Enqueue the floating widget's CSS and JS on the frontend.
 */
function enqueue_assets(): void {
	if ( is_admin() ) {
		return;
	}

	wp_enqueue_style(
		'mcg-currency-switcher',
		MCG_URL . 'assets/css/currency-switcher.css',
		array(),
		MCG_VERSION
	);

	wp_enqueue_script(
		'mcg-currency-switcher',
		MCG_URL . 'assets/js/currency-switcher.js',
		array(),
		MCG_VERSION,
		true // Load in footer.
	);

	wp_localize_script(
		'mcg-currency-switcher',
		'mcgData',
		array(
			'cookieName' => YAY_COOKIE_NAME,
			'secure'     => is_ssl() ? 'Secure;' : '',
		)
	);
}

// ---------------------------------------------------------------------------
// Floating widget
// ---------------------------------------------------------------------------

/**
 * Render the floating currency switcher widget in the page footer.
 */
function render_switcher_widget(): void {
	if ( is_admin() ) {
		return;
	}

	$currencies           = get_all_currencies();
	$current_currency_code = get_current_currency_code();

	// Don't render when there is nothing to switch to.
	if ( count( $currencies ) < 2 ) {
		return;
	}

	// Pass data to the template via local variables.
	include MCG_DIR . 'templates/currency-switcher-widget.php';
}
