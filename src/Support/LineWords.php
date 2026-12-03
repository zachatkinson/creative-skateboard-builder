<?php
/**
 * The words a build's lines are said in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words a build's lines the same wherever they are read, in the carts and on the order: a part named with its slot,
 * and what the kit's line charges for assembly, by what `AssemblyChoice::said()` says of it (the cohesion review's
 * C-76 and C-90, D-1225). `Front\BuilderView\SummaryView::assembly()` still words the builder's own "Assembly:" line,
 * and is the last to move here.
 *
 * @since 1.7.0
 */
final class LineWords {

	/**
	 * A part's name with its slot's label.
	 *
	 * @since 1.7.0 From `Cart\BuildLine::named()`.
	 *
	 * @param string $label The slot's label.
	 * @param string $name  The part's name, which may be a link.
	 */
	public static function named( string $label, string $name ): string {
		/* translators: 1: a slot's label, such as Deck; 2: the product's name, which may be a link. */
		return sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $label, $name );
	}

	/**
	 * What the build's assembly costs, as HTML: "not added", "free" or the fee, and nothing for a kit that never
	 * assembles (#204).
	 *
	 * @since 1.7.0
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as HTML.
	 */
	public static function assembly( string $said, string $fee ): string {
		return match ( $said ) {
			'unsaid' => '',
			'none'   => esc_html__( 'not added', 'creative-skateboard-builder' ),
			'free'   => esc_html__( 'free', 'creative-skateboard-builder' ),
			'fee'    => $fee,
		};
	}

	/**
	 * The same, said with what it is for: "Assembly: $15.00", "Assembly: free" or "Assembly: not added", and nothing
	 * for a kit that never assembles (Cowork's review, should-fix 3; #204).
	 *
	 * @since 1.7.0
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as HTML.
	 */
	public static function assemblyLine( string $said, string $fee ): string {
		return match ( $said ) {
			'unsaid' => '',
			'none'   => esc_html__( 'Assembly: not added', 'creative-skateboard-builder' ),
			'free'   => esc_html__( 'Assembly: free', 'creative-skateboard-builder' ),
			/* translators: %s: the assembly fee, such as $15.00. */
			'fee'    => sprintf( esc_html__( 'Assembly: %s', 'creative-skateboard-builder' ), $fee ),
		};
	}
}
