<?php
/**
 * What is said of the disk's free space for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceState;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shopper's words for a graphic refused for the space, and Site Health's (D-2493, D-2549). A class of its own, as
 * `GraphicWords`, a 1.9.0 class, gains no static method (D-1351).
 *
 * @since 1.10.0
 */
final class SpaceWords {

	/**
	 * What the shopper is told.
	 *
	 * @since 1.10.0
	 */
	public static function refused(): string {
		return __( 'This shop has no room to keep your graphic right now. Try again later.', 'creative-skateboard-builder' );
	}

	/**
	 * Site Health's heading.
	 *
	 * @since 1.10.0
	 *
	 * @param SpaceState $state The free space against the margin.
	 */
	public static function heading( SpaceState $state ): string {
		return match ( $state ) {
			SpaceState::Good     => __( 'There is room on the disk for shoppers\' graphics', 'creative-skateboard-builder' ),
			SpaceState::Low      => __( 'The disk is running low on space for shoppers\' graphics', 'creative-skateboard-builder' ),
			SpaceState::Critical => __( 'Shoppers\' graphics are refused: the disk is nearly full', 'creative-skateboard-builder' ),
			SpaceState::Unknown  => __( 'The free space for shoppers\' graphics could not be read', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Site Health's paragraph.
	 *
	 * @since 1.10.0
	 *
	 * @param SpaceState $state  The free space against the margin.
	 * @param string     $free   The free space, as `size_format()` writes it.
	 * @param string     $margin The margin, as `size_format()` writes it.
	 */
	public static function says( SpaceState $state, string $free, string $margin ): string {
		return match ( $state ) {
			SpaceState::Critical => sprintf(
				/* translators: 1: the free space, such as 99 MB. 2: the space the shop keeps free, such as 500 MB. */
				__( 'Only %1$s is free on the disk that holds the uploads folder. A graphic would leave less than the %2$s the shop keeps free, so shoppers\' graphics are refused until there is more.', 'creative-skateboard-builder' ),
				$free,
				$margin
			),
			SpaceState::Unknown  => __( 'This host does not let WordPress read the free space on its disk, so shoppers\' graphics are taken without checking it.', 'creative-skateboard-builder' ),
			default              => sprintf(
				/* translators: 1: the free space, such as 2 GB. 2: the space the shop keeps free, such as 500 MB. */
				__( '%1$s is free on the disk that holds the uploads folder. Shoppers\' graphics are refused when less than %2$s would be left after one.', 'creative-skateboard-builder' ),
				$free,
				$margin
			),
		};
	}

	/**
	 * What to do, where the space is low or short, escaped. Kept, and still escaped, for 1.12.0's `SpaceHealth`, which
	 * writes it as it comes; from 1.13.0 Site Health reads `SpaceActionWords::action()`, the sentence's one home, and
	 * escapes it where it writes it (D-3913).
	 *
	 * @since 1.10.0
	 */
	public static function actions(): string {
		return esc_html( SpaceActionWords::action() );
	}
}
