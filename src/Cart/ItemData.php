<?php
/**
 * What a build's line says in its item data.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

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
		return ( new LineShown( $this->line->told( ... ) ) )->data( $data, $item, $this->edit->entries( ... ) );
	}
}
