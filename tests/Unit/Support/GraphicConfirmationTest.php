<?php
/**
 * The one confirmation of the shopper's own graphic, as an add sends it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\GraphicConfirmation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * #442 (D-4270): one box in place of up to three. It posts `proof`, which answers for the rights where they are not
 * sent; a 1.15.0 page's three fields are read as they were; `soft` goes with the box in the soft band.
 */
#[CoversClass( GraphicConfirmation::class )]
final class GraphicConfirmationTest extends TestCase {

	protected function tearDown(): void {
		$_POST = array();
	}

	public function test_the_one_box_answers_for_the_rights_where_they_are_not_sent(): void {
		self::assertSame(
			array(
				'proof'  => true,
				'rights' => true,
				'soft'   => false,
			),
			GraphicConfirmation::read( array( 'proof' => '1' ) )
		);
		self::assertSame(
			array(
				'proof'  => true,
				'rights' => true,
				'soft'   => true,
			),
			GraphicConfirmation::read( array( 'proof' => true, 'soft' => true ) ),
			'the soft band\'s sentence, its field with the box'
		);
	}

	public function test_a_box_not_ticked_confirms_nothing(): void {
		$none = array(
			'proof'  => false,
			'rights' => false,
			'soft'   => false,
		);
		self::assertSame( $none, GraphicConfirmation::read( array() ) );
		self::assertSame( $none, GraphicConfirmation::read( 'no add' ) );
		self::assertSame( array_merge( $none, array( 'soft' => true ) ), GraphicConfirmation::read( array( 'soft' => '1' ) ) );
		self::assertSame( array_merge( $none, array( 'rights' => true ) ), GraphicConfirmation::read( array( 'rights' => '1' ) ), 'the rights alone are not the box' );
	}

	public function test_a_previous_releases_three_fields_are_read_as_sent(): void {
		self::assertSame(
			array(
				'proof'  => true,
				'rights' => true,
				'soft'   => true,
			),
			GraphicConfirmation::read( array( 'proof' => '1', 'rights' => '1', 'soft' => '1' ) )
		);
		self::assertSame(
			array(
				'proof'  => true,
				'rights' => false,
				'soft'   => false,
			),
			GraphicConfirmation::read( array( 'proof' => true, 'rights' => false ) ),
			'rights sent as not given are not given'
		);
	}

	public function test_the_post_is_read_only_for_the_kits_own_add(): void {
		$_POST = array(
			'add-to-cart' => '900',
			'cbuild'      => array( 'proof' => '1' ),
		);
		self::assertSame(
			array(
				'proof'  => true,
				'rights' => true,
				'soft'   => false,
			),
			GraphicConfirmation::posted( 900 )
		);
		self::assertNull( GraphicConfirmation::posted( 901 ), 'another product\'s add' );
		$_POST = array( 'cbuild' => array( 'picks' => array( 'deck' => '12' ) ) );
		self::assertNull( GraphicConfirmation::posted( 900 ), 'Save build\'s post, which adds nothing' );
		$_POST = array( 'add-to-cart' => '900' );
		self::assertSame(
			array(
				'proof'  => false,
				'rights' => false,
				'soft'   => false,
			),
			GraphicConfirmation::posted( 900 ),
			'an add with no box'
		);
	}
}
