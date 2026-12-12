<?php
/**
 * Plugin Name:       Idealabs Snowdrift
 * Plugin URI:        https://apps.idealabs.cl/snowdrift
 * Description:       Light snow that falls and slowly piles up on your headings, menu, images and buttons. Lightweight and never gets in the way of browsing.
 * Version:           1.0.0
 * Requires at least: 5.0
 * Requires PHP:      7.0
 * Author:            Idealabs
 * Author URI:        https://idealabs.cl
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       idealabs-snowdrift
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'LET_IT_SNOW_VERSION', '1.0.0' );
define( 'LET_IT_SNOW_OPTION', 'let_it_snow' );
define( 'LET_IT_SNOW_FILE', __FILE__ );
define( 'LET_IT_SNOW_PRO_URL', 'https://apps.idealabs.cl/snowdrift' );

/* ------------------------------------------------------------------ */
/* Settings                                                            */
/* ------------------------------------------------------------------ */

function let_it_snow_defaults() {
	return array(
		'enabled'     => 1,
		'admins_only' => 0,
		'panel_lang'  => '',
		'start'       => '12-01',
		'end'         => '01-06',
	);
}

function let_it_snow_get() {
	$saved = get_option( LET_IT_SNOW_OPTION, array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), let_it_snow_defaults() );
}

/**
 * Is today inside the season? Dates are MM-DD and repeat every year;
 * if the end comes before the start (e.g. 12-01 to 01-06) it spans New Year.
 */
function let_it_snow_in_season( $o ) {
	$today = current_time( 'm-d' );
	if ( $o['start'] <= $o['end'] ) {
		return $today >= $o['start'] && $today <= $o['end'];
	}
	return $today >= $o['start'] || $today <= $o['end'];
}

/* ------------------------------------------------------------------ */
/* Translations: English is built in. Other languages come from      */
/* translate.wordpress.org; any Spanish locale (es_CL, es_MX…) falls   */
/* back to es_ES, and the control panel can be switched to English.    */
/* ------------------------------------------------------------------ */

function let_it_snow_locale() {
	$o = let_it_snow_get();
	if ( is_admin() && in_array( $o['panel_lang'], array( 'en_US', 'es_ES' ), true ) ) {
		return $o['panel_lang'];
	}
	return determine_locale();
}

/** Loads a text domain from a plugin's /languages folder following the panel language. */
function let_it_snow_load_domain( $domain, $plugin_file ) {
	$locale = let_it_snow_locale();
	if ( 0 === strpos( $locale, 'en' ) ) {
		unload_textdomain( $domain ); // English is built in: show the panel in English even on a translated site.
		return;
	}
	$dirs = array( WP_LANG_DIR . '/plugins/', dirname( $plugin_file ) . '/languages/' );
	$file = '';
	foreach ( $dirs as $dir ) {
		foreach ( array_unique( array( $locale, 0 === strpos( $locale, 'es' ) ? 'es_ES' : $locale ) ) as $try ) {
			if ( '' === $file && is_readable( $dir . $domain . '-' . $try . '.mo' ) ) {
				$file = $dir . $domain . '-' . $try . '.mo';
			}
		}
	}
	if ( '' !== $file ) {
		unload_textdomain( $domain );
		load_textdomain( $domain, $file );
	}
	// Other languages: WordPress loads the translations from WordPress.org by itself.
}

function let_it_snow_load_textdomain() {
	let_it_snow_load_domain( 'idealabs-snowdrift', LET_IT_SNOW_FILE );
}
add_action( 'init', 'let_it_snow_load_textdomain' );

/* ------------------------------------------------------------------ */
/* Public site                                                         */
/* ------------------------------------------------------------------ */

/** Configuration of the free version: light snow, low build-up. */
function let_it_snow_config() {
	return array(
		'density'      => 0.5,
		'maxDepth'     => 6,
		'accumRate'    => 0.35,
		'passRatio'    => 0.3,
		'targets'      => array(
			'headings' => true,
			'menu'     => true,
			'images'   => true,
			'buttons'  => true,
		),
		'mobile'       => true,
		'shakeOnHover' => true,
	);
}

function let_it_snow_enqueue() {
	$o = let_it_snow_get();

	if ( empty( $o['enabled'] ) || is_admin() || is_feed() || is_embed() ) {
		return;
	}
	// Stay out of visual editors.
	if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['et_fb'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	if ( ! empty( $o['admins_only'] ) ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
	} elseif ( ! let_it_snow_in_season( $o ) ) {
		return;
	}

	/**
	 * Filters the script URL and the configuration sent to it.
	 * Add-ons can replace both to offer more effects.
	 */
	$src    = apply_filters( 'let_it_snow_script_src', plugins_url( 'assets/snowdrift.js', LET_IT_SNOW_FILE ) );
	$ver    = apply_filters( 'let_it_snow_script_version', LET_IT_SNOW_VERSION );
	$config = apply_filters( 'let_it_snow_config', let_it_snow_config(), $o );

	wp_enqueue_script(
		'let-it-snow',
		$src,
		array(),
		$ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script( 'let-it-snow', 'window.LetItSnowConfig=' . wp_json_encode( $config ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'let_it_snow_enqueue' );

/* ------------------------------------------------------------------ */
/* Saving                                                              */
/* ------------------------------------------------------------------ */

function let_it_snow_pick( $in, $key, $allowed, $fallback ) {
	return isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ? $in[ $key ] : $fallback;
}

function let_it_snow_int( $in, $key, $min, $max, $fallback ) {
	return isset( $in[ $key ] ) && is_numeric( $in[ $key ] ) ? max( $min, min( $max, (int) $in[ $key ] ) ) : $fallback;
}

/** Builds MM-DD from the month and day dropdowns; keeps the previous value if the date does not exist. */
function let_it_snow_date( $in, $prefix, $fallback ) {
	$d = isset( $in[ $prefix . '_d' ] ) ? (int) $in[ $prefix . '_d' ] : 0;
	$m = isset( $in[ $prefix . '_m' ] ) ? (int) $in[ $prefix . '_m' ] : 0;
	return checkdate( $m, $d, 2024 ) ? sprintf( '%02d-%02d', $m, $d ) : $fallback;
}

function let_it_snow_sanitize( $in ) {
	$old = let_it_snow_get();
	$in  = is_array( $in ) ? $in : array();
	$out = $old; // keep keys stored by earlier versions untouched

	foreach ( array( 'enabled', 'admins_only' ) as $k ) {
		$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
	}
	$out['panel_lang'] = let_it_snow_pick( $in, 'panel_lang', array( '', 'en_US', 'es_ES' ), '' );
	$out['start']      = let_it_snow_date( $in, 'start', $old['start'] );
	$out['end']        = let_it_snow_date( $in, 'end', $old['end'] );
	return $out;
}

function let_it_snow_register_settings() {
	register_setting(
		'let_it_snow_group',
		LET_IT_SNOW_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'let_it_snow_sanitize',
			'default'           => let_it_snow_defaults(),
		)
	);
}
add_action( 'admin_init', 'let_it_snow_register_settings' );

/**
 * Settings only reach visitors once cached pages are rebuilt, so empty the page
 * cache of common caching plugins whenever the settings change.
 */
function let_it_snow_purge_caches() {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
}
add_action( 'update_option_' . LET_IT_SNOW_OPTION, 'let_it_snow_purge_caches' );
add_action( 'add_option_' . LET_IT_SNOW_OPTION, 'let_it_snow_purge_caches' );
register_activation_hook( __FILE__, 'let_it_snow_purge_caches' );
register_deactivation_hook( __FILE__, 'let_it_snow_purge_caches' );

/* ------------------------------------------------------------------ */
/* Control panel                                                       */
/* ------------------------------------------------------------------ */

require_once __DIR__ . '/includes/ui.php';
require_once __DIR__ . '/includes/panel.php';
