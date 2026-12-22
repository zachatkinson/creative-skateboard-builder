<?php
/**
 * The Build tab save's notices of its own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The notices a save gives of its own, apart from what the kit's documents refused (the cohesion review's C-95). A
 * class of its own, as 1.6.0's `Refusals` has no such methods (D-1351).
 *
 * @since 1.7.0
 */
final class SaveNotices {

	/**
	 * The width guide's notice where rows were typed while the builder's own are ticked (the cohesion review's C-95).
	 *
	 * @since 1.7.0
	 */
	public static function typedOver(): string {
		/* translators: %s: the box's label, Use the builder's rows. */
		return sprintf( __( 'Width guide: the rows you typed were not saved, since "%s" is ticked. Untick it and save again to keep them.', 'creative-skateboard-builder' ), WidthGuideCard::label( 'width_guide.plugins' ) );
	}

	/**
	 * A preset's notice where it holds a part its slot no longer offers.
	 *
	 * @since 1.7.0
	 *
	 * @param string $preset The preset's name.
	 * @param string $part   The product's name.
	 * @param string $slot   The slot's label.
	 */
	public static function unoffered( string $preset, string $part, string $slot ): string {
		/* translators: 1: a preset's name. 2: a product's name. 3: a slot's label, such as Trucks. */
		return sprintf( __( '%1$s holds %2$s, which the %3$s slot doesn\'t offer now. The preset is kept, hidden from shoppers until the part is offered again, and the Catalogue check lists it.', 'creative-skateboard-builder' ), $preset, $part, $slot );
	}

	/**
	 * A slot's notice where parts it takes have no set size, which the builder does not offer.
	 *
	 * @since 1.7.0
	 *
	 * @param int    $count How many parts.
	 * @param string $slot  The slot's label.
	 */
	public static function unsized( int $count, string $slot ): string {
		return sprintf(
			/* translators: 1: a number of parts. 2: a slot's label, such as Wheels. */
			_n(
				'%1$s part the %2$s slot takes has no set size, so the builder cannot tell how many a build needs and does not offer it. Fill in Number in a set on its Part specs.',
				'%1$s parts the %2$s slot takes have no set size, so the builder cannot tell how many a build needs and does not offer them. Fill in Number in a set on their Part specs.',
				$count,
				'creative-skateboard-builder'
			),
			number_format_i18n( $count ),
			$slot
		);
	}
}
