<?php
/*
Plugin Name: Speed Up - Translation Cache
Plugin URI: http://wordpress.org/plugins/speed-up-translation/
Description: The translations reduces speed of WordPress. This plugin offers a caching solution that reduces this effects on performance.
Version: 1.0.21
Author: Simone Nigro
Author URI: https://profiles.wordpress.org/nigrosimone
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


class SpeedUp_Translation {

	/**
	 * Instance of the object.
	 *
	 * @since  1.0.0
	 * @static
	 * @access public
	 * @var null|object
	 */
	public static $instance = null;

	/**
	 * Number of mo files stored in cached.
	 *
	 * @since  1.0.5
	 * @var unknown
	 */
	private $mo_cached_num = 0;


	/**
	 * Total number of mo files.
	 *
	 * @since  1.0.5
	 * @var unknown
	 */
	private $mo_files_num = 0;

	/**
	 * Access the single instance of this class.
	 *
	 * @since  1.0.0
	 * @return SpeedUp_Translation
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * @since  1.0.0
	 * @return SpeedUp_Translation
	 */
	private function __construct() {

		if ( ! is_admin() ) {
			add_filter( 'override_load_textdomain', array( $this, 'cache_textdomain' ), PHP_INT_MAX, 3 );
			add_action( 'wp_footer', array( $this, 'print_stats' ), PHP_INT_MAX );
		} else {
			// Il plugin resta funzionante: l'avviso informa, non rompe.
			add_action( 'admin_notices', array( $this, 'deprecation_notice' ) );
		}
	}

	/**
	 * Print some cache statistics.
	 *
	 * @since  1.0.5
	 * @return void
	 */
	public function print_stats() {
		if ( $this->mo_files_num > 0 ) {
			echo '<!-- "Speed Up - Translation" has cached ' . esc_html( $this->mo_cached_num ) . ' of ' . esc_html( $this->mo_files_num ) . ' translation files -->';
		}
	}

	/**
	 * Cache the textdomain.
	 *
	 * @since  1.0.0
	 * @param  boolean $override
	 * @param  string  $domain
	 * @param  string  $mofile
	 * @return boolean
	 */
	public function cache_textdomain( $override, $domain, $mofile ) {

		global $l10n;

		// check if override
		if ( $override ) {
			return true;
		}

		// check if $mofile exisist and is readable
		if ( ! is_readable( $mofile ) ) {
			return false;
		}

		// increment mo files number
		++$this->mo_files_num;

		// Creates a unique key for cache
		$key = $domain . '_' . md5( $mofile );

		// Try to retrive data from cache
		$data = get_transient( $key, null );

		// Retrieve the last modified date of the translation files
		$mtime = filemtime( $mofile );

		$mo = new \MO();

		// if cache not return data or data it's old
		if ( ! $data || ! isset( $data['mtime'] ) || ( $mtime > $data['mtime'] ) ) {

			// retrive data from MO file
			if ( $mo->import_from_file( $mofile ) ) {

				$data = array(
					'mtime'   => $mtime,
					'entries' => $mo->entries,
					'headers' => $mo->headers,
				);

				// save data in cache
				set_transient( $key, $data, DAY_IN_SECONDS );

			} else {
				return false;
			}
		} else {

			// increment total number of mo files.
			++$this->mo_cached_num;

			$mo->entries = $data['entries'];
			$mo->headers = $data['headers'];
		}

		if ( isset( $l10n[ $domain ] ) ) {
			$mo->merge_with( $l10n[ $domain ] );
		}

		// Scrivere in $l10n e' il senso stesso del filtro override_load_textdomain:
		// dicendo a WordPress "l'ho caricato io", il dominio va popolato qui,
		// altrimenti le traduzioni non arrivano da nessuna parte.
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$l10n[ $domain ] = &$mo;

		return true;
	}

	/**
	 * Warn that this plugin is no longer needed.
	 *
	 * Deliberately not dismissible: a notice that can be dismissed is a notice
	 * that gets forgotten, and the point of this one is that the plugin has no
	 * reason left to run. It is shown only where it can be acted on — the
	 * dashboard and the plugins screen — and only to people who can deactivate
	 * plugins. A permanent notice on every admin screen would be irritating
	 * rather than informative.
	 *
	 * @since  1.0.22
	 * @access public
	 * @return void
	 */
	public function deprecation_notice() {

		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();

		if ( null === $screen ) {
			return;
		}

		$screens = array( 'dashboard', 'dashboard-network', 'plugins', 'plugins-network' );

		if ( ! in_array( $screen->id, $screens, true ) ) {
			return;
		}

		echo wp_kses_post( self::deprecation_message() );
	}

	/**
	 * The text of the deprecation notice.
	 *
	 * Separate from the hook so a test can assert it without simulating an
	 * admin screen.
	 *
	 * @since  1.0.22
	 * @static
	 * @access public
	 * @return string
	 */
	public static function deprecation_message() {
		return '<div class="notice notice-warning">'
			. '<p><strong>Speed Up &#8211; Translation Cache is no longer needed.</strong></p>'
			. '<p>WordPress 6.5 introduced performant translations: the core caches parsed translations itself, through <code>.l10n.php</code> files, without transients and faster than this plugin can.</p>'
			. '<p>On WordPress 6.5 and later the two overlap, and the core implementation is the faster of the two.</p>'
			. '<p><strong>You can safely deactivate this plugin.</strong> On WordPress 6.4 and earlier it still does useful work.</p>'
			. '</div>';
	}
}

// Init
SpeedUp_Translation::get_instance();
