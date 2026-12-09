<?php
/**
 * Where a shopper's graphic is placed on each kit's deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphic a shopper placed on a kit's deck and where, kept with their visit as the server checked it (spec: The
 * editor (A2), The server decides): one a kit. Read again and checked again on every use.
 *
 * @since 1.9.0
 */
interface PlacedArts {

	/**
	 * The graphic placed on a kit's deck and its placement as written, or null where none is.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 * @return array{token: string, at: string}|null
	 */
	public function of( int $kit ): ?array;

	/**
	 * Keep a graphic's placement on a kit's deck, in place of any before it.
	 *
	 * @since 1.9.0
	 *
	 * @param int    $kit   The kit product's ID.
	 * @param string $token The graphic's token.
	 * @param string $at    Its placement, as `Placement::written()` writes it.
	 */
	public function keep( int $kit, string $token, string $at ): void;

	/**
	 * Take the graphic off a kit's deck. The graphic itself is kept.
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function forget( int $kit ): void;
}
