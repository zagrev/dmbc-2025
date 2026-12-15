<?php

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
define( 'WP_DEBUG', false );

$GLOBALS['dmbc_theme_test_state'] = array(
	'actions'      => array(),
	'filters'      => array(),
	'enqueued'     => array(),
	'enqueued_scripts' => array(),
	'logged_in'    => false,
	'current_roles' => array(),
	'options'      => array(),
);

function add_action( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['dmbc_theme_test_state']['actions'][ $hook_name ][] = compact( 'callback', 'priority', 'accepted_args' );
	return true;
}

function add_filter( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['dmbc_theme_test_state']['filters'][ $hook_name ][] = compact( 'callback', 'priority', 'accepted_args' );
	return true;
}

function wp_enqueue_style( string $handle, string $src = '', array $deps = array(), string|bool|null $version = false, string $media = 'all' ): void {
	$GLOBALS['dmbc_theme_test_state']['enqueued'][] = compact( 'handle', 'src', 'deps', 'version', 'media' );
}

function wp_enqueue_script( string $handle, string $src = '', array $deps = array(), string|bool|null $version = false, bool $in_footer = false ): void {
	if ( ! isset( $GLOBALS['dmbc_theme_test_state']['enqueued_scripts'] ) ) {
		$GLOBALS['dmbc_theme_test_state']['enqueued_scripts'] = array();
	}
	$GLOBALS['dmbc_theme_test_state']['enqueued_scripts'][] = compact( 'handle', 'src', 'deps', 'version', 'in_footer' );
}

function get_stylesheet_directory_uri(): string {
	return 'https://example.test/wp-content/themes/dmbc-2025';
}

function get_stylesheet_uri(): string {
	return 'https://example.test/wp-content/themes/dmbc-2025/style.css';
}

function get_stylesheet_directory(): string {
	return dirname( __DIR__ );
}

function is_user_logged_in(): bool {
	return $GLOBALS['dmbc_theme_test_state']['logged_in'];
}

function wp_get_current_user(): object {
	return (object) array( 'roles' => $GLOBALS['dmbc_theme_test_state']['current_roles'] );
}

function get_option( string $name, mixed $default = false ): mixed {
	return $GLOBALS['dmbc_theme_test_state']['options'][ $name ] ?? $default;
}

function wp_normalize_path( string $path ): string {
	return str_replace( '\\', '/', $path );
}

function wp_make_link_relative( string $url ): string {
	return preg_replace( '#^https?://[^/]+#', '', $url ) ?? $url;
}

function admin_url(): string {
	return 'https://example.test/wp-admin/';
}

function home_url( string $path = '' ): string {
	return 'https://example.test' . $path;
}

function wp_logout_url( string $redirect = '' ): string {
	$GLOBALS['dmbc_theme_test_state']['logout_redirect'] = $redirect;
	return 'https://example.test/wp-login.php?action=logout&_wpnonce=test-logout-nonce';
}

function wp_parse_url( string $url, int $component = -1 ): mixed {
	return parse_url( $url, $component );
}

function wp_get_theme( string $stylesheet ): object {
	$GLOBALS['dmbc_theme_test_state']['updater_stylesheet'] = $stylesheet;
	return new stdClass();
}

function wp_next_scheduled( string $hook ): bool {
	return false;
}

function wp_rand( int $min, int $max ): int {
	return $min;
}

function apply_filters( string $hook, mixed $value ): mixed {
	return $value;
}

function wp_schedule_event( int $timestamp, string $recurrence, string $hook ): bool {
	$GLOBALS['dmbc_theme_test_state']['scheduled'][ $hook ] = compact( 'timestamp', 'recurrence' );
	return true;
}

function did_action( string $hook ): int {
	return 0;
}

require_once dirname( __DIR__ ) . '/functions.php';
function wp_get_global_stylesheet(): string {
	return ':root { --wp--preset--font-size--medium: 12pt; }';
}

function wp_kses_uri_attributes(): array {
	return array( 'href', 'src', 'poster' );
}

$wordpress_root = getenv( 'WP_CORE_DIR' ) ?: dirname( __DIR__, 4 );
if ( is_readable( $wordpress_root . '/wp-includes/html-api/class-wp-html-tag-processor.php' ) ) {
	foreach ( array(
		'class-wp-token-map.php',
		'utf8.php',
		'html-api/html5-named-character-references.php',
		'html-api/class-wp-html-attribute-token.php',
		'html-api/class-wp-html-span.php',
		'html-api/class-wp-html-doctype-info.php',
		'html-api/class-wp-html-text-replacement.php',
		'html-api/class-wp-html-decoder.php',
		'html-api/class-wp-html-tag-processor.php',
	) as $core_file ) {
		require_once $wordpress_root . '/wp-includes/' . $core_file;
	}
}