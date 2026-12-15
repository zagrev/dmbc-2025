<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase {
	protected function setUp(): void {
		$GLOBALS['dmbc_theme_test_state']['enqueued'] = array();
		$GLOBALS['dmbc_theme_test_state']['enqueued_scripts'] = array();
		$GLOBALS['dmbc_theme_test_state']['logged_in'] = false;
		$GLOBALS['dmbc_theme_test_state']['current_roles'] = array();
	}

	public function test_header_contains_members_submenu_with_all_six_links_in_order(): void {
		$header = file_get_contents( dirname( __DIR__ ) . '/parts/header.html' );
		$this->assertSame( 1, preg_match( '/<!-- wp:navigation-submenu (.*?)-->(.*?)<!-- \/wp:navigation-submenu -->/s', $header, $matches ) );
		$this->assertStringContainsString( '"label":"Members Only"', $matches[1] );
		$this->assertStringContainsString( '"className":"dmbc-nav-members"', $matches[1] );
		preg_match_all( '/<!-- wp:navigation-link (\{.*?\}) \/-->/', $matches[2], $links );
		$attributes = array_map( static fn( string $json ): array => json_decode( $json, true, 512, JSON_THROW_ON_ERROR ), $links[1] );
		$this->assertSame( array( 'Learning Tracks', 'Song Lists', 'Member News', 'Roster', 'Admin', 'Logoff' ), array_column( $attributes, 'label' ) );
		$this->assertSame( array( '/learning-tracks/', '/songlists/', '/category/members-only/', '/members/' ), array_slice( array_column( $attributes, 'url' ), 0, 4 ) );
		$this->assertSame( array_fill( 0, 6, false ), array_column( $attributes, 'isTopLevelLink' ) );
	}

	public function test_theme_enqueues_its_stylesheet_with_a_file_version(): void {
		$callback = $GLOBALS['dmbc_theme_test_state']['actions']['wp_enqueue_scripts'][0]['callback'];
		$callback();

		$this->assertSame(
			array(
				'handle'  => 'dmbc-2025-style',
				'src'     => get_stylesheet_uri(),
				'deps'    => array(),
				'version' => (string) filemtime( dirname( __DIR__ ) . '/style.css' ),
				'media'   => 'all',
			),
			$GLOBALS['dmbc_theme_test_state']['enqueued'][0]
		);
		$this->assertEmpty( $GLOBALS['dmbc_theme_test_state']['enqueued_scripts'] );
		foreach ( array( 'render_block_core/navigation-link', 'render_block_core/navigation-submenu', 'render_block_data' ) as $hook ) {
			$this->assertArrayNotHasKey( $hook, $GLOBALS['dmbc_theme_test_state']['filters'] );
		}
	}

	public function test_theme_setup_does_not_leak_updater_variables_into_global_scope(): void {
		$this->assertArrayNotHasKey( 'github_api', $GLOBALS );
		$this->assertArrayNotHasKey( 'update_checker', $GLOBALS );
	}

	public function test_theme_loads_tools_presentation_in_frontend_and_admin_contexts(): void {
		$frontend = $GLOBALS['dmbc_theme_test_state']['actions']['wp_enqueue_scripts'][1]['callback'];
		$frontend();
		$admin = $GLOBALS['dmbc_theme_test_state']['actions']['admin_enqueue_scripts'][0]['callback'];
		$admin();
		$this->assertSame(
			array( 'dmbc-2025-tools', 'dmbc-2025-tools-admin' ),
			array_column( $GLOBALS['dmbc_theme_test_state']['enqueued'], 'handle' )
		);
		$this->assertSame( array( 'dmbc-2025-style' ), $GLOBALS['dmbc_theme_test_state']['enqueued'][0]['deps'] );
		foreach ( array( 'dmbc-tools.css', 'dmbc-tools-admin.css' ) as $index => $file ) {
			$this->assertSame( get_stylesheet_directory_uri() . '/assets/css/' . $file, $GLOBALS['dmbc_theme_test_state']['enqueued'][ $index ]['src'] );
			$this->assertSame( (string) filemtime( dirname( __DIR__ ) . '/assets/css/' . $file ), $GLOBALS['dmbc_theme_test_state']['enqueued'][ $index ]['version'] );
		}
	}

	public function test_theme_inlines_song_list_email_styles_and_preserves_links_and_note_overrides(): void {
		if ( ! class_exists( WP_HTML_Tag_Processor::class ) ) {
			$this->markTestSkipped( 'Set WP_CORE_DIR to exercise the real WordPress HTML parser.' );
		}
		$filter = $GLOBALS['dmbc_theme_test_state']['filters']['dmbc_tools_email_html'][0]['callback'];
		$html = '<div class="dmbc-songlist-email"><a class="dmbc-songlist-email-link" href="https://example.test/wp-admin/admin-post.php?action=dmbc_songlist_email_zip&amp;songlist_id=21">Download</a>'
			. '<ul><li class="dmbc-songlist-email-item dmbc-songlist-email-note" style="color:red;">Break</li></ul></div>';
		$result = $filter( $html );
		$tags = new WP_HTML_Tag_Processor( $result );
		$this->assertTrue( $tags->next_tag( 'DIV' ) );
		$this->assertStringContainsString( 'max-width:720px;', $tags->get_attribute( 'style' ) );
		$this->assertTrue( $tags->next_tag( 'A' ) );
		$this->assertSame( 'https://example.test/wp-admin/admin-post.php?action=dmbc_songlist_email_zip&songlist_id=21', $tags->get_attribute( 'href' ) );
		$this->assertStringContainsString( 'text-decoration:underline;', $tags->get_attribute( 'style' ) );
		$this->assertTrue( $tags->next_tag( 'LI' ) );
		$this->assertStringContainsString( 'margin-bottom:8px;', $tags->get_attribute( 'style' ) );
		$this->assertStringContainsString( 'white-space:pre-line;', $tags->get_attribute( 'style' ) );
		$this->assertStringContainsString( 'color:red;', $tags->get_attribute( 'style' ) );
		$this->assertSame( '<p><a href="/other/">Other</a></p>', $filter( '<p><a href="/other/">Other</a></p>' ) );
	}

	public function test_theme_preserves_member_email_table_layout_and_supplies_global_styles(): void {
		if ( ! class_exists( WP_HTML_Tag_Processor::class ) ) {
			$this->markTestSkipped( 'Set WP_CORE_DIR to exercise the real WordPress HTML parser.' );
		}
		$filter = $GLOBALS['dmbc_theme_test_state']['filters']['dmbc_tools_email_html'][0]['callback'];
		$result = $filter( '<!DOCTYPE html><html><head></head><body class="dmbc-member-email"><table role="presentation" class="dmbc-member-email-table dmbc-member-email-layout"><tr><td class="dmbc-member-email-padding"><h1 class="dmbc-member-email-title">Practice</h1></td></tr></table></body></html>' );
		$this->assertStringContainsString( '<style>' . wp_get_global_stylesheet() . '</style>', $result );
		$tags = new WP_HTML_Tag_Processor( $result );
		$this->assertTrue( $tags->next_tag( 'TABLE' ) );
		$this->assertSame( '100%', $tags->get_attribute( 'width' ) );
		$this->assertSame( '0', $tags->get_attribute( 'cellpadding' ) );
		$this->assertSame( '0', $tags->get_attribute( 'cellspacing' ) );
		$this->assertStringContainsString( 'max-width:760px;', $tags->get_attribute( 'style' ) );
		$this->assertTrue( $tags->next_tag( 'TD' ) );
		$this->assertSame( 'center', $tags->get_attribute( 'align' ) );
		$this->assertStringContainsString( 'padding:24px;', $tags->get_attribute( 'style' ) );
		$this->assertTrue( $tags->next_tag( 'H1' ) );
		$this->assertStringContainsString( 'font-size:40px;', $tags->get_attribute( 'style' ) );
		$this->assertStringContainsString( '>Practice</h1>', $result );
	}

	public function test_theme_registers_scheduled_updates_with_wordpress_theme_updates(): void {
		$filters = $GLOBALS['dmbc_theme_test_state']['filters'];
		$checker = $filters['site_transient_update_themes'][0]['callback'][0];

		$this->assertInstanceOf( \YahnisElsts\PluginUpdateChecker\v5p7\Vcs\ThemeUpdateChecker::class, $checker );
		$this->assertSame( 'dmbc-2025', $GLOBALS['dmbc_theme_test_state']['updater_stylesheet'] );
		$this->assertArrayNotHasKey( 'site_transient_update_plugins', $filters );
		$this->assertNotEmpty( $GLOBALS['dmbc_theme_test_state']['actions']['load-themes.php'] );
		$this->assertSame(
			'twicedaily',
			$GLOBALS['dmbc_theme_test_state']['scheduled'][ $checker->getUniqueName( 'cron_check_updates' ) ]['recurrence']
		);
	}

	public function test_manrope_is_registered_and_bundled(): void {
		$theme = json_decode( file_get_contents( dirname( __DIR__ ) . '/theme.json' ), true, 512, JSON_THROW_ON_ERROR );
		$families = $theme['settings']['typography']['fontFamilies'];
		$manrope = array_values( array_filter( $families, static fn( array $family ): bool => 'manrope' === $family['slug'] ) )[0];
		$this->assertSame( '200 800', $manrope['fontFace'][0]['fontWeight'] );
		$this->assertFileExists( dirname( __DIR__ ) . '/assets/fonts/manrope/Manrope-VariableFont_wght.woff2' );
	}

	public function test_front_page_and_header_contain_expected_chorus_content(): void {
		$front_page = file_get_contents( dirname( __DIR__ ) . '/templates/front-page.html' );
		$header = file_get_contents( dirname( __DIR__ ) . '/parts/header.html' );

		$this->assertStringContainsString( 'Welcome!', $front_page );
		$this->assertStringContainsString( 'Members wanted', $front_page );
		$this->assertStringContainsString( 'St. Paul’s Episcopal Church', $front_page );
		$this->assertStringContainsString( 'wp:query', $front_page );
		$this->assertStringContainsString( '"label":"Members Only"', $header );
	}

	public function test_event_templates_use_theme_parts_and_events_calendar_views(): void {
		foreach ( array( 'archive-events', 'single-event' ) as $view ) {
			$template = file_get_contents( dirname( __DIR__ ) . '/templates/' . $view . '.html' );
			$this->assertMatchesRegularExpression(
				'/<!-- wp:template-part \{"slug":"header"\} \/-->\\s*<!-- wp:tec\/' . preg_quote( $view, '/' ) . ' \/-->\\s*<!-- wp:template-part \{"slug":"footer"\} \/-->/',
				$template
			);
		}
	}

}