<?php
/**
 * What a build's line says in its item data.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says in a line's item data, which every cart prints, what the line is of a build: a part says what it is part of,
 * with its slot in a span a row whose name starts with it hides, and a kit's line gives its assembly and Edit build
 * (`KitLineData`). The Mini-Cart runs no line filter, so this is how its rows say it (the 1.6.0 audit's S4-4, S4-15 and
 * S2-26, D-1217).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class ItemData {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param BuildLine   $line What a line is of a build.
	 * @param KitLineData $edit A kit's line's assembly and Edit build.
	 */
	public function __construct( private BuildLine $line, private KitLineData $edit ) {}

	/**
	 * A line's item data, with what it is of a build.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $data The line's data so far.
	 * @param mixed $item The cart item.
	 */
	public function data( mixed $data, mixed $item = null ): mixed {
		$told = is_array( $data ) && is_array( $item ) ? $this->line->told( $item ) : null;
		if ( null === $told || ! is_array( $data ) || ! is_array( $item ) ) {
			return $data;
		}
		if ( Options::ROLE_KIT === $told['role'] ) {
			return $this->edit->entries( $data, $item );
		}
		/* translators: %s: a slot's label, such as Deck, in brackets after the kit's name. */
		$slot = sprintf( _x( '(%s)', 'the slot a part fills, after its kit', 'creative-skateboard-builder' ), $told['label'] );
		/* translators: 1: the kit's name, such as Street complete; 2: the slot a part fills, in brackets, such as (Deck). */
		$pattern = _x( '%1$s %2$s', 'a part is part of: its kit, then its slot', 'creative-skateboard-builder' );
		$data[]  = array(
			'key'     => __( 'Part of', 'creative-skateboard-builder' ),
			'value'   => sprintf( $pattern, $told['kit'], $slot ),
			// The slot in a span of its own, which a row whose name starts with it hides.
			'display' => '<span class="' . ThemeClasses::CLASS_PART . '">' . sprintf( $pattern, esc_html( $told['kit'] ), '<span class="' . ThemeClasses::CLASS_PART_SLOT . '">' . esc_html( $slot ) . '</span>' ) . '</span>',
			'raw_key' => Options::CART_SLOT,
		);
		return $data;
	}
}
