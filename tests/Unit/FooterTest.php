<?php
/**
 * Shared admin footer rendering.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\Core\Admin\Page;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\Core\Admin\Page
 */
final class FooterTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'esc_html' )->returnArg( 1 );
		Functions\when( 'esc_url' )->returnArg( 1 );
		Functions\when( 'trailingslashit' )->alias(
			static function ( $url ) {
				return rtrim( (string) $url, '/' ) . '/';
			}
		);
		Functions\when( 'add_query_arg' )->alias(
			static function ( $args, $url ) {
				$join = false !== strpos( (string) $url, '?' ) ? '&' : '?';
				return (string) $url . $join . http_build_query( $args );
			}
		);
		// Do not stub translate(): Brain\Monkey would leave the symbol defined and
		// break later unit tests that call Strings::get() without a translate mock.
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_footer_includes_listing_service_line_and_utm() {
		$html = $this->render_footer(
			array(
				'slug'          => 'cokama-health-check',
				'site_page_url' => 'https://iworks.ie/wp-tools/health-check/',
				'service_line'  => 'Rather someone fixed these for you? iWorks Ireland can look after your site on a yearly plan →',
				'wporg_url'     => 'https://wordpress.org/plugins/cokama-health-check/',
			)
		);

		$this->assertStringContainsString( 'More free Cokama plugins by iWorks Ireland →', $html );
		$this->assertStringContainsString( 'https://iworks.ie/wp-tools/?utm_source=wp-plugin&utm_medium=cokama-health-check&utm_campaign=footer', $html );
		$this->assertStringContainsString( 'https://iworks.ie/wp-tools/health-check/?utm_source=wp-plugin&utm_medium=cokama-health-check&utm_campaign=footer', $html );
		$this->assertStringContainsString( 'Rather someone fixed these for you?', $html );
		$this->assertStringContainsString( 'Rate this plugin', $html );
		$this->assertStringNotContainsString( 'Need a custom plugin', $html );
		$this->assertStringNotContainsString( 'button-primary', $html );
	}

	public function test_footer_skips_service_line_when_config_missing() {
		$html = $this->render_footer(
			array(
				'slug'          => 'cokama-migrate',
				'site_page_url' => '',
				'service_line'  => '',
				'wporg_url'     => '',
			)
		);

		$this->assertStringContainsString( 'https://iworks.ie/wp-tools/?utm_source=wp-plugin&utm_medium=cokama-migrate&utm_campaign=footer', $html );
		$this->assertStringNotContainsString( 'wp-tools/migrate', $html );
		$this->assertStringNotContainsString( 'Rate this plugin', $html );
	}

	/**
	 * @param array<string,string> $config Footer-relevant config.
	 * @return string
	 */
	private function render_footer( array $config ) {
		$core = new class( $config ) {
			/** @var array<string,string> */
			private $config;

			/**
			 * @param array<string,string> $config Config.
			 */
			public function __construct( array $config ) {
				$this->config = $config;
			}

			/**
			 * @param string     $key            Key.
			 * @param mixed|null $fallback_value Fallback.
			 * @return mixed
			 */
			public function config( $key, $fallback_value = null ) {
				return array_key_exists( $key, $this->config ) ? $this->config[ $key ] : $fallback_value;
			}
		};

		$ref  = new \ReflectionClass( Page::class );
		$page = $ref->newInstanceWithoutConstructor();
		$prop = $ref->getProperty( 'core' );
		$prop->setAccessible( true );
		$prop->setValue( $page, $core );

		$method = $ref->getMethod( 'render_footer' );
		$method->setAccessible( true );
		ob_start();
		$method->invoke( $page );
		return (string) ob_get_clean();
	}
}
