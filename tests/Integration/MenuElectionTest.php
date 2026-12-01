<?php
/**
 * Integration: menu ownership with both example plugins.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Tests\Integration;

use WP_UnitTestCase;

/**
 * @group integration
 */
final class MenuElectionTest extends WP_UnitTestCase {

	public function test_single_top_level_menu_owned_by_example_two() {
		set_current_screen( 'dashboard' );
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );

		do_action( 'admin_menu' );

		global $menu, $submenu;
		$found = 0;
		foreach ( (array) $menu as $item ) {
			if ( isset( $item[2] ) && 'cokama-tools' === $item[2] ) {
				++$found;
			}
		}
		$this->assertSame( 1, $found, 'Exactly one cokama-tools top-level menu' );
		$this->assertSame( 'cokama-example-two', $GLOBALS['cokama_tools_menu_owner'] ?? '' );

		$this->assertArrayHasKey( 'cokama-tools', $submenu );
		$slugs = array();
		foreach ( $submenu['cokama-tools'] as $entry ) {
			$slugs[] = $entry[2];
		}
		$this->assertContains( 'cokama-tools', $slugs );
		$this->assertContains( 'cokama-example-one', $slugs );
		$this->assertContains( 'cokama-example-two', $slugs );
	}
}
