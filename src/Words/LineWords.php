<?php
/**
 * The words a build's lines are said in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words a build's lines the same wherever they are read, in the carts, on the order and in the builder's summary: a
 * part named with its slot, and what the kit's line charges for assembly, by what `AssemblyChoice::said()` says of it
 * (the cohesion review's C-76 and C-90, D-1225). It moved from Support, which holds no words, beside the builder's
 * other words (the 1.7.0 release audit's COH-7, D-1738).
 *
 * @since 1.8.0 Replaces `Front\Words\LineWords`, its 1.7.0 name, an alias of this class from 1.10.0 until 1.12.0, when the alias was removed (D-2001, D-2581, D-3686).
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
		/* translators: 1: a slot's label, such as Deck. 2: the part's name. */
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
		return self::line( $said, $fee, 'esc_html' );
	}

	/**
	 * The same words as text, for the builder's summary, which its template and the store escape (C-90).
	 *
	 * @since 1.7.0 From `Front\BuilderView\SummaryView::assembly()`.
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said What the kit's rule says of the build's assembly.
	 * @param string                       $fee  The fee, as text.
	 */
	public static function assemblyText( string $said, string $fee ): string {
		return self::line( $said, $fee, static fn( string $text ): string => $text );
	}

	/**
	 * Assembly's line, its words passed through `$escape` and the fee put in as given.
	 *
	 * @param 'unsaid'|'none'|'free'|'fee' $said   What the kit's rule says of the build's assembly.
	 * @param string                       $fee    The fee.
	 * @param callable(string): string     $escape Escapes the words.
	 */
	private static function line( string $said, string $fee, callable $escape ): string {
		return match ( $said ) {
			'unsaid' => '',
			'none'   => $escape( __( 'Assembly: not added', 'creative-skateboard-builder' ) ),
			'free'   => $escape( __( 'Assembly: free', 'creative-skateboard-builder' ) ),
			/* translators: %s: the assembly fee, such as $15.00. */
			'fee'    => sprintf( $escape( __( 'Assembly: %s', 'creative-skateboard-builder' ) ), $fee ),
		};
	}
}
