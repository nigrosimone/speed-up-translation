<?php
/**
 * Bootstrap dei test.
 *
 * Il plugin si sostituisce al caricatore di traduzioni di WordPress: gli servono
 * i transient, la classe MO e il globale $l10n. Sono tutti stub locali, cosi' la
 * suite gira in millisecondi senza installare WordPress.
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

define('ABSPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
define('DAY_IN_SECONDS', 86400);

/** @var array<string, array> */
$GLOBALS['speedup_calls'] = array(
    'add_action' => array(),
    'add_filter' => array(),
);

/** Valore restituito da is_admin(). */
$GLOBALS['speedup_is_admin'] = false;

/** Magazzino dei transient, ispezionabile dai test. */
$GLOBALS['speedup_transients'] = array();

/** Il globale che WordPress usa per i domini di traduzione caricati. */
$GLOBALS['l10n'] = array();

if (!function_exists('is_admin')) {
    function is_admin() {
        return (bool) $GLOBALS['speedup_is_admin'];
    }
}

if (!function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1) {
        $GLOBALS['speedup_calls']['add_action'][] = array($hook, $callback, $priority);
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted_args = 1) {
        $GLOBALS['speedup_calls']['add_filter'][] = array($hook, $callback, $priority);
    }
}

if (!function_exists('get_transient')) {
    function get_transient($key) {
        return isset($GLOBALS['speedup_transients'][$key])
            ? $GLOBALS['speedup_transients'][$key]
            : false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient($key, $value, $expiration = 0) {
        $GLOBALS['speedup_transients'][$key] = $value;
        return true;
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Sostituto della classe MO di WordPress.
 *
 * Riproduce solo cio' che il plugin usa: import_from_file(), entries, headers e
 * merge_with(). Il contenuto importato e l'esito dell'import sono controllabili
 * dai test tramite le proprieta' statiche.
 */
class MO {

    /** @var array */
    public $entries = array();

    /** @var array */
    public $headers = array();

    /** Esito che import_from_file() deve restituire. */
    public static $import_succeeds = true;

    /** Quante volte e' stato letto un file .mo: distingue cache hit da miss. */
    public static $import_count = 0;

    /** Contenuto che l'import finto produce. */
    public static $imported_entries = array('ciao' => 'hello');
    public static $imported_headers = array('Language' => 'en_US');

    public static function reset() {
        self::$import_succeeds  = true;
        self::$import_count     = 0;
        self::$imported_entries = array('ciao' => 'hello');
        self::$imported_headers = array('Language' => 'en_US');
    }

    public function import_from_file($filename) {
        self::$import_count++;
        if (!self::$import_succeeds) {
            return false;
        }
        $this->entries = self::$imported_entries;
        $this->headers = self::$imported_headers;
        return true;
    }

    public function merge_with(&$other) {
        $this->entries = array_merge($other->entries, $this->entries);
    }
}

/** Schermata di amministrazione corrente, controllata dai test. */
$GLOBALS['speedup_screen_id'] = 'plugins';
$GLOBALS['speedup_can_manage'] = true;

if (!function_exists('current_user_can')) {
    function current_user_can($capability) {
        return (bool) $GLOBALS['speedup_can_manage'];
    }
}

if (!function_exists('get_current_screen')) {
    function get_current_screen() {
        if (null === $GLOBALS['speedup_screen_id']) {
            return null;
        }
        $screen = new stdClass();
        $screen->id = $GLOBALS['speedup_screen_id'];
        return $screen;
    }
}

if (!function_exists('wp_kses_post')) {
    function wp_kses_post($html) {
        return $html;
    }
}

require_once dirname(__DIR__) . '/speed-up-translation.php';

$GLOBALS['speedup_registered_at_load'] = $GLOBALS['speedup_calls'];
