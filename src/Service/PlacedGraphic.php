<?php
/**
 * A shopper's graphic placed on a deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A graphic on the deck it is placed on, with what the server made of its placement: the editor, the picture and the
 * 3D view draw it, and the cart refuses it until A3 (spec: Your own graphic, Until A3).
 *
 * @since 1.9.0
 */
final readonly class PlacedGraphic {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int       $kit     The kit product's ID.
	 * @param int       $deck    The deck's part ID.
	 * @param Graphic   $graphic The graphic.
	 * @param DeckSize  $size    The deck's sizes.
	 * @param PlacedArt $placed  The placement, checked.
	 */
	public function __construct( public int $kit, public int $deck, public Graphic $graphic, public DeckSize $size, public PlacedArt $placed ) {}
}
