<?php
/**
 * ToApproveKeys: the one read of the orders with a graphic to approve.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's SRV-1 and DOM-6 (D-4143): the Overview's count and the Orders list's view, HPOS on and off, read
 * the flag through one helper, so they cannot drift apart.
 */
final class ToApproveKeysTest extends TestCase {

	public function test_the_query_is_the_statuses_given_and_the_flag(): void {
		self::assertSame( '1', ToApproveKeys::YES );
		self::assertSame(
			array(
				'status'       => array( 'wc-processing' ),
				'meta_key'     => '_cbuild_graphic_to_approve', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- A test's expected arguments.
				'meta_value'   => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
				'meta_compare' => '=',
			),
			ToApproveKeys::query( array( 'wc-processing' ) )
		);
		self::assertSame(
			array(
				'key'   => '_cbuild_graphic_to_approve',
				'value' => '1',
			),
			ToApproveKeys::clause()
		);
	}

	public function test_only_the_writer_names_the_flag_outside_its_keys(): void {
		self::assertSame( array( 'Adapter/WooWaitingMark.php' ), SourceCode::holding( 'ToApproveKeys::META' ) );
	}
}
