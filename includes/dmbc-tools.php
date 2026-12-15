<?php
/**
 * Theme-owned presentation for DMBC Tools.
 *
 * @package Dmbc2025
 */

declare(strict_types=1);

namespace Dmbc\DaytonMetro2025;

/**
 * Load the public plugin presentation, including shortcode output.
 *
 * @return void
 */
function enqueue_tools_styles(): void {
	\wp_enqueue_style(
		'dmbc-2025-tools',
		\get_stylesheet_directory_uri() . '/assets/css/dmbc-tools.css',
		array( 'dmbc-2025-style' ),
		(string) \filemtime( __DIR__ . '/../assets/css/dmbc-tools.css' )
	);
}

/**
 * Load scoped presentation for the plugin's admin pages and widgets.
 *
 * @return void
 */
function enqueue_tools_admin_styles(): void {
	\wp_enqueue_style(
		'dmbc-2025-tools-admin',
		\get_stylesheet_directory_uri() . '/assets/css/dmbc-tools-admin.css',
		array(),
		(string) \filemtime( __DIR__ . '/../assets/css/dmbc-tools-admin.css' )
	);
}

/**
 * Inline theme-owned email styles without changing content or links.
 *
 * @param string $html Plugin email markup.
 * @return string Styled email markup.
 */
function style_tools_email( string $html ): string {
	$styles       = array(
		'dmbc-songlist-email'          => 'max-width:720px; margin:0 auto; padding:24px; font-family:Arial, sans-serif; font-size:16px; line-height:1.6; color:#222222; background-color:#ffffff;',
		'dmbc-songlist-email-title'    => 'margin:0 0 20px; font-size:24px; line-height:1.3; font-weight:600;',
		'dmbc-songlist-email-download' => 'margin:0 0 24px;',
		'dmbc-songlist-email-link'     => 'color:#2271b1; text-decoration:underline;',
		'dmbc-songlist-email-heading'  => 'margin:0 0 12px; font-size:20px; line-height:1.4;',
		'dmbc-songlist-email-items'    => 'margin:0 0 24px; padding-left:24px;',
		'dmbc-songlist-email-item'     => 'margin-bottom:8px;',
		'dmbc-songlist-email-note'     => 'white-space:pre-line;',
		'dmbc-member-email'            => 'margin:0; padding:0; background:#ffffff; color:#111111; font-family:Manrope, Arial, sans-serif; font-size:20px; font-weight:400; line-height:1.65;',
		'dmbc-member-email-table'      => 'border-collapse:collapse;',
		'dmbc-member-email-padding'    => 'padding:24px;',
		'dmbc-member-email-layout'     => 'width:100%; max-width:760px; border-collapse:collapse;',
		'dmbc-member-email-title'      => 'margin:0 0 24px; color:#111111; font-family:Manrope, Arial, sans-serif; font-size:40px; font-weight:400; line-height:1.15;',
		'dmbc-member-email-date'       => 'margin:0 0 24px; color:#111111; font-size:20px; line-height:1.65;',
		'dmbc-member-email-content'    => 'color:#111111; font-family:Manrope, Arial, sans-serif; font-size:20px; line-height:1.65;',
	);
	$processor    = new \WP_HTML_Tag_Processor( $html );
	$member_email = false;
	while ( $processor->next_tag() ) {
		$tag_styles = array();
		foreach ( $styles as $class => $style ) {
			if ( $processor->has_class( $class ) ) {
				$tag_styles[] = $style;
			}
		}
		if ( ! empty( $tag_styles ) ) {
			$existing = $processor->get_attribute( 'style' );
			if ( is_string( $existing ) ) {
				$tag_styles[] = $existing;
			}
			$processor->set_attribute( 'style', implode( ' ', $tag_styles ) );
		}
		if ( $processor->has_class( 'dmbc-member-email-table' ) ) {
			$processor->set_attribute( 'width', '100%' );
			$processor->set_attribute( 'cellpadding', '0' );
			$processor->set_attribute( 'cellspacing', '0' );
		}
		if ( $processor->has_class( 'dmbc-member-email-padding' ) ) {
			$processor->set_attribute( 'align', 'center' );
		}
		$member_email = $member_email || $processor->has_class( 'dmbc-member-email' );
	}
	$html = $processor->get_updated_html();
	if ( $member_email ) {
		$html = str_replace( '</head>', '<style>' . \wp_get_global_stylesheet() . '</style>' . "\n</head>", $html );
	}
	return $html;
}
