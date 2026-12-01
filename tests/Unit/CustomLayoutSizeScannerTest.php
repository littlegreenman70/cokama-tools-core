<?php
/**
 * SizeScanner walks allowed roots that sit outside ABSPATH.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\Core\Filesystem\SizeScanner;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\Core\Filesystem\SizeScanner
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CustomLayoutSizeScannerTest extends TestCase {

	/** @var string */
	private $base;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_normalize_path' )->alias(
			static function ( $path ) {
				return str_replace( '\\', '/', (string) $path );
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );

		$this->base = sys_get_temp_dir() . '/iwt-layout-' . uniqid( '', true );
		mkdir( $this->base . '/html', 0755, true );
		mkdir( $this->base . '/content/themes/demo', 0755, true );
		mkdir( $this->base . '/plugins', 0755, true );
		mkdir( $this->base . '/uploads', 0755, true );
		file_put_contents( $this->base . '/html/index.php', 'html' );
		file_put_contents( $this->base . '/content/keep.txt', str_repeat( 'c', 40 ) );
		file_put_contents( $this->base . '/content/themes/demo/style.css', str_repeat( 't', 80 ) );
		file_put_contents( $this->base . '/plugins/seed.bin', str_repeat( 'p', 200 ) );
		file_put_contents( $this->base . '/uploads/seed.bin', str_repeat( 'u', 400 ) );

		define( 'ABSPATH', $this->base . '/html/' );
		define( 'WP_CONTENT_DIR', $this->base . '/content' );
		define( 'WP_PLUGIN_DIR', $this->base . '/plugins' );
		Functions\when( 'wp_upload_dir' )->justReturn(
			array(
				'basedir' => $this->base . '/uploads',
			)
		);
		Functions\when( 'get_theme_root' )->justReturn( $this->base . '/content/themes' );
	}

	protected function tearDown(): void {
		$this->rrmdir( $this->base );
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_empty_root_scans_uploads_plugins_and_content() {
		$scanner = new SizeScanner();
		$state   = $scanner->start( array() );
		$guard   = 0;
		while ( empty( $state['done'] ) && $guard < 200 ) {
			$state = $scanner->step( $state, 2.0 );
			++$guard;
		}
		$this->assertTrue( ! empty( $state['done'] ) );
		$result = $scanner->finish( $state );
		$paths  = $this->collect_paths( $result['tree'] );
		$this->assertTrue( $this->paths_contain( $paths, '/uploads' ) );
		$this->assertTrue( $this->paths_contain( $paths, '/plugins' ) );
		$this->assertTrue( $this->paths_contain( $paths, '/content' ) );
		$uploads = realpath( $this->base . '/uploads' );
		$plugins = realpath( $this->base . '/plugins' );
		$content = realpath( $this->base . '/content' );
		$this->assertNotFalse( $uploads );
		$this->assertNotFalse( $plugins );
		$this->assertNotFalse( $content );
		$this->assertGreaterThanOrEqual( 400, $this->node_bytes( $result['tree'], $uploads ) );
		$this->assertGreaterThanOrEqual( 200, $this->node_bytes( $result['tree'], $plugins ) );
		$this->assertGreaterThanOrEqual( 40, $this->node_bytes( $result['tree'], $content ) );
	}

	/**
	 * step() still walks uploads if extra_roots was dropped from saved state.
	 *
	 * @return void
	 */
	public function test_step_rescues_extra_roots_stripped_from_state() {
		$scanner = new SizeScanner();
		$state   = $scanner->start( array() );
		$html    = realpath( $this->base . '/html' );
		$this->assertNotFalse( $html );
		$state['stack']       = array( str_replace( '\\', '/', $html ) );
		$state['extra_roots'] = array();
		$state['estimated']   = 1;
		$guard                = 0;
		while ( empty( $state['done'] ) && $guard < 200 ) {
			$state = $scanner->step( $state, 2.0 );
			++$guard;
		}
		$this->assertTrue( ! empty( $state['done'] ) );
		$result  = $scanner->finish( $state );
		$uploads = realpath( $this->base . '/uploads' );
		$this->assertNotFalse( $uploads );
		$this->assertGreaterThanOrEqual( 400, $this->node_bytes( $result['tree'], $uploads ) );
	}

	/**
	 * step() still walks uploads after extras_enqueued skipped the first rescue.
	 *
	 * @return void
	 */
	public function test_step_rescues_extra_roots_after_extras_enqueued() {
		$scanner = new SizeScanner();
		$state   = $scanner->start( array() );
		$html    = realpath( $this->base . '/html' );
		$this->assertNotFalse( $html );
		$state['stack']           = array( str_replace( '\\', '/', $html ) );
		$state['extra_roots']     = array();
		$state['estimated']       = 1;
		$state['extras_enqueued'] = true;
		$guard                    = 0;
		while ( empty( $state['done'] ) && $guard < 200 ) {
			$state = $scanner->step( $state, 2.0 );
			++$guard;
		}
		$this->assertTrue( ! empty( $state['done'] ) );
		$result  = $scanner->finish( $state );
		$uploads = realpath( $this->base . '/uploads' );
		$this->assertNotFalse( $uploads );
		$this->assertGreaterThanOrEqual( 400, $this->node_bytes( $result['tree'], $uploads ) );
	}

	/**
	 * @param array<string,mixed> $tree Tree.
	 * @return array<int,string>
	 */
	private function collect_paths( array $tree ) {
		$out = array( isset( $tree['path'] ) ? (string) $tree['path'] : '' );
		if ( ! empty( $tree['children'] ) && is_array( $tree['children'] ) ) {
			foreach ( $tree['children'] as $child ) {
				if ( is_array( $child ) ) {
					$out = array_merge( $out, $this->collect_paths( $child ) );
				}
			}
		}
		return $out;
	}

	/**
	 * @param array<int,string> $paths Paths.
	 * @param string            $needle Suffix to find.
	 * @return bool
	 */
	private function paths_contain( array $paths, $needle ) {
		foreach ( $paths as $path ) {
			if ( false !== strpos( str_replace( '\\', '/', (string) $path ), $needle ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string,mixed> $tree Tree.
	 * @param string              $want Absolute path.
	 * @return int
	 */
	private function node_bytes( array $tree, $want ) {
		$want = str_replace( '\\', '/', rtrim( $want, '/\\' ) );
		$path = str_replace( '\\', '/', rtrim( isset( $tree['path'] ) ? (string) $tree['path'] : '', '/\\' ) );
		if ( $path === $want ) {
			return isset( $tree['bytes'] ) ? (int) $tree['bytes'] : 0;
		}
		if ( empty( $tree['children'] ) || ! is_array( $tree['children'] ) ) {
			return 0;
		}
		foreach ( $tree['children'] as $child ) {
			if ( is_array( $child ) ) {
				$found = $this->node_bytes( $child, $want );
				if ( $found > 0 ) {
					return $found;
				}
			}
		}
		return 0;
	}

	/**
	 * @param string $dir Directory.
	 * @return void
	 */
	private function rrmdir( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$items = scandir( $dir );
		if ( false === $items ) {
			return;
		}
		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}
			$path = $dir . '/' . $item;
			if ( is_dir( $path ) ) {
				$this->rrmdir( $path );
			} else {
				unlink( $path );
			}
		}
		rmdir( $dir );
	}
}
