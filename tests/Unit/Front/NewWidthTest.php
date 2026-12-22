<?php
/**
 * A new width's deck: the picked deck's look in it, cleared where the builder's form asked a width it is not made in,
 * or kept where an address names it (D-4032, D-301).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Look\Listing;
use CreativeBranding\SkateboardBuilder\Domain\Look\Look;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfLook;
use CreativeBranding\SkateboardBuilder\Domain\Look\Variant;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Front\NewWidth;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\TestCase;

/**
 * Each card of the listing at the width asked is read until the picked deck's look is found, whichever place it has.
 */
final class NewWidthTest extends TestCase {

	/**
	 * A deck of this width.
	 *
	 * @param int    $id    The part.
	 * @param string $width The width, such as 8.5in.
	 */
	private static function deck( int $id, string $width ): Part {
		return Parts::of( array( 'deck_width' => $width ), $id );
	}

	/**
	 * The listing at 8.5 in: each look given as its product and its parts, the first part its card's.
	 *
	 * @param array<int, list<Part>> $looks Product to parts.
	 * @param array<int, string>     $names Product to name.
	 */
	private static function listed( array $looks, array $names ): ShelfView {
		$cards = array();
		foreach ( $looks as $product => $parts ) {
			$look    = new Look( (string) $product, $product, array_map( static fn( Part $part ): Variant => new Variant( $part, $product, 0, 0, array() ), $parts ) );
			$cards[] = new ShelfLook( $look, new Option( $parts[0], array(), null ), array() );
		}
		return new ShelfView( new Listing( $cards, array(), array(), array(), count( $cards ), count( $cards ), null ), array(), array(), '', 'recommended', '8.5in', array(), $names );
	}

	public function test_the_picked_decks_look_moves_to_its_width_where_another_look_is_listed_first(): void {
		$picked = self::deck( 101, '8in' );
		$view   = self::listed(
			array(
				800 => array( self::deck( 201, '8.5in' ) ),
				900 => array( self::deck( 103, '8.5in' ), $picked ),
			),
			array(
				800 => 'Ponies',
				900 => 'Hard Hat',
			)
		);
		self::assertSame(
			array(
				'part' => 103,
				'said' => 'Hard Hat is now 8.5″.',
			),
			NewWidth::of( $view, new Option( $picked, array(), null ), Measure::inches( 85000 ), true )
		);
	}

	public function test_a_look_not_made_in_the_width_is_cleared_where_the_form_asked_it_and_kept_where_an_address_names_it(): void {
		$picked = self::deck( 102, '8.25in' );
		$view   = self::listed( array( 800 => array( self::deck( 201, '8.5in' ) ) ), array( 800 => 'Ponies' ) );
		$option = new Option( $picked, array(), null );
		self::assertSame(
			array(
				'part' => null,
				'said' => '',
			),
			NewWidth::of( $view, $option, Measure::inches( 85000 ), true ),
			'cleared; not listed, so not named'
		);
		self::assertNull( NewWidth::of( $view, $option, Measure::inches( 85000 ), false ), 'kept, as D-301 draws it' );
		self::assertNull( NewWidth::of( null, $option, Measure::inches( 85000 ), false ), 'no shelf: kept' );
	}
}
