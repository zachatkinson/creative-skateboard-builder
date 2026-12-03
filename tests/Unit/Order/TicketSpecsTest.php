<?php
/**
 * Which specs the assembly ticket shows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\TicketSpecs;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The specs that matter at the bench, by slot, and the filter a workshop answers (C-97).
 */
#[CoversClass( TicketSpecs::class )]
final class TicketSpecsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
	}

	public function test_the_ticket_shows_the_specs_that_matter_for_each_slot_and_a_filter_changes_them(): void {
		self::assertSame( array( 'deck_width' ), TicketSpecs::of( 'deck', 77 ) );
		self::assertSame( array( 'axle_width' ), TicketSpecs::of( 'trucks', 77 ) );
		self::assertSame( array( 'wheel_diameter' ), TicketSpecs::of( 'wheels', 77 ) );
		self::assertSame( array( 'riser_thickness' ), TicketSpecs::of( 'risers', 77 ) );
		self::assertSame( array( 'bolt_length' ), TicketSpecs::of( 'hardware', 77 ) );
		self::assertSame( array(), TicketSpecs::of( 'grip', 77 ) );
		self::assertSame( array(), TicketSpecs::of( 'bearings', 77 ) );

		$asked                                               = array();
		$GLOBALS['cbuild_test_filters']['cbuild_ticket_specs'] = static function ( array $specs, string $slot, int $kit ) use ( &$asked ): mixed {
			$asked[] = array( $specs, $slot, $kit );
			return match ( $slot ) {
				'deck'   => array( 'deck_width', 'deck_length', 3, 'deck_width', array() ),
				'wheels' => array( 'wheel_diameter', 'wheel_diameter', 'wheel_width' ),
				default  => 'nothing',
			};
		};
		self::assertSame( array( 'deck_width', 'deck_length' ), TicketSpecs::of( 'deck', 77 ), 'what is no text is left out, and each key is said once' );
		self::assertSame( array( 'wheel_diameter', 'wheel_width' ), TicketSpecs::of( 'wheels', 77 ), 'a list, numbered from 0, after a key said twice' );
		self::assertSame( array(), TicketSpecs::of( 'trucks', 78 ), 'an answer that is no list shows none' );
		self::assertSame( array( array( array( 'deck_width' ), 'deck', 77 ), array( array( 'wheel_diameter' ), 'wheels', 77 ), array( array( 'axle_width' ), 'trucks', 78 ) ), $asked );
	}
}
