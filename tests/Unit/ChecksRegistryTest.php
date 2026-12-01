<?php
/**
 * Checks registry tests.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Tests\Unit;

use Cokama\Core\Checks\Check;
use Cokama\Core\Checks\Registry;
use Cokama\Core\Checks\Result;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\Core\Checks\Registry
 */
final class ChecksRegistryTest extends TestCase {

	public function test_add_get_group() {
		$reg = new Registry();
		$c   = new class() implements Check {
			public function id() {
				return 't1';
			}
			public function label() {
				return 'T1';
			}
			public function group() {
				return 'g';
			}
			public function run() {
				return Result::good( 'T1', 'ok' );
			}
		};
		$reg->add( $c );
		$this->assertSame( $c, $reg->get( 't1' ) );
		$this->assertArrayHasKey( 'g', $reg->by_group() );
		$this->assertCount( 1, $reg->all() );
	}
}
