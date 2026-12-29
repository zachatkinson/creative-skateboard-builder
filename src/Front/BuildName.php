<?php
/**
 * A build's name, from its parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\SizeWords;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Words\NameWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The name a build link's share card gives it (spec: SEO, D-212), which My builds and its compare give a build its
 * customer did not name. `ShareCard` worked out the card and named the build (the 1.14.0 whole read's FRT-208); its
 * `title()` stays, asking this, as 1.13.0's My builds calls it (D-208).
 *
 * @since 1.14.0
 */
final class BuildName {

	/**
	 * The slots a card names, in the order it names them: the parts a complete is known by.
	 */
	private const array NAMED = array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::WHEELS );

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param PartCards $cards The parts' brands' names.
	 */
	public function __construct( private PartCards $cards ) {}

	/**
	 * The build's name, as "8.25 in complete: Baker, Independent 8.5 in, and Spitfire 54 mm": the deck by its brand,
	 * since its width heads the name, the trucks and wheels by brand and size. A part with no brand is named by its
	 * product's name, which says more than a bare size (Cowork's M7 review, M1; D-212).
	 *
	 * @since 1.14.0 Until 1.13.0, `ShareCard::title()`, which asks it.
	 *
	 * @param array<string, \CreativeBranding\SkateboardBuilder\Domain\Kit\Part> $counted The parts, by slot.
	 */
	public function title( array $counted ): string {
		$slugs    = array_values( array_unique( array_filter( array_map( static fn( $part ): string => $part->brand, $counted ), static fn( string $slug ): bool => '' !== $slug ) ) );
		$brands   = array() === $slugs ? array() : $this->cards->brands( $slugs );
		$nameless = array();
		foreach ( self::NAMED as $slot ) {
			$part = $counted[ $slot ] ?? null;
			if ( null !== $part && null === BrandLabel::of( $brands, $part->brand ) ) {
				$nameless[] = $part->id;
			}
		}
		$cards = array() === $nameless ? array() : $this->cards->cards( $nameless );
		$named = array();
		foreach ( self::NAMED as $slot ) {
			$part = $counted[ $slot ] ?? null;
			if ( null === $part ) {
				continue;
			}
			$said = self::said( $slot, $part, BrandLabel::of( $brands, $part->brand ) ?? '', $cards[ $part->id ]['name'] ?? '' );
			// A part with no name is left out as it is met, so the names stay a list (D-2140).
			if ( '' !== $said ) {
				$named[] = $said;
			}
		}
		$deck  = $counted[ SlotKey::DECK ] ?? null;
		$width = null === $deck ? '' : ( SizeWords::size( SlotKey::DECK, $deck )['text'] ?? '' );
		return NameWords::complete( $width, $named );
	}

	/**
	 * A part as the title names it: its brand, with its size but for the deck's, or its card's name where its brand
	 * has none.
	 *
	 * @param string $slot  The slot.
	 * @param Part   $part  The part.
	 * @param string $brand The brand's name, or none.
	 * @param string $card  The card's name.
	 */
	private static function said( string $slot, Part $part, string $brand, string $card ): string {
		if ( '' === $brand ) {
			return wp_strip_all_tags( $card );
		}
		return NameWords::branded( $brand, SlotKey::DECK === $slot ? '' : ( SizeWords::size( $slot, $part )['text'] ?? '' ) );
	}
}
