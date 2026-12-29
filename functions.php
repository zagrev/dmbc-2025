<?php
/**
 * Theme setup.
 *
 * @package Dmbc2025
 */

declare(strict_types=1);

namespace Dmbc\DaytonMetro2025;

use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\ThemeUpdateChecker;
use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\GitHubApi;

require_once __DIR__ . '/includes/dmbc-tools.php';

/**
 * Register the theme specifics.
 *
 * @return void
 */
function init(): void {

	$autoload = __DIR__ . '/vendor/autoload.php';
	if ( \is_readable( $autoload ) ) {
		require_once $autoload;
	}

	if ( \class_exists( ThemeUpdateChecker::class ) && \class_exists( GitHubApi::class ) ) {
		$github_api = new GitHubApi( 'https://github.com/zagrev/dmbc-2025' );
		$github_api->enableReleaseAssets();
		$update_checker = new ThemeUpdateChecker( $github_api, \basename( __DIR__ ), 'dmbc-2025' );
	}

	\add_action(
		'wp_enqueue_scripts',
		static function (): void {
			\wp_enqueue_style(
				'dmbc-2025-style',
				\get_stylesheet_uri(),
				array(),
				(string) \filemtime( \get_stylesheet_directory() . '/style.css' )
			);
		}
	);

	\add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_tools_styles' );
	\add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_tools_admin_styles' );
	\add_filter( 'dmbc_tools_email_html', __NAMESPACE__ . '\style_tools_email' );

	\add_filter( 'tec_views_v2_subscribe_link_ics_visibility', function ( $show ) {
    	return is_singular( 'tribe_events' ) ? true : $show;
	}, 20 );

}

init();
