<?php
/**
 * What a part's save refused, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\SpecProblem;
use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Words\BushingWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sentence that says one value of a part's specs was not saved, and why, as `SpecWriter` refused it.
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `PartSpecsPanel::problem()`.
 */
final class ProblemWords {

	/**
	 * What was wrong with one value, as a sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key  The spec key, or `SpecWriter::TABLE`.
	 * @param string $code The problem's code.
	 * @param string $text What was typed.
	 */
	public static function of( string $key, string $code, string $text ): string {
		if ( SpecWriter::TABLE === $key ) {
			return match ( $code ) {
				/* translators: %s: the size that was chosen. */
				SpecWriter::SIZE_MISSING => sprintf( __( 'The maker\'s chart was not saved: the chart has no size %s now. Choose again.', 'creative-skateboard-builder' ), $text ),
				SpecWriter::TABLE_MISSING => __( 'The maker\'s chart was not saved: that chart is no longer there. Choose again.', 'creative-skateboard-builder' ),
				default => __( 'The maker\'s chart was not saved. Choose again.', 'creative-skateboard-builder' ),
			};
		}
		if ( SpecWriter::RANGE === $code ) {
			// The two specs by their labels, so a label changed is changed here too (COH-B2-17, D-2339).
			/* translators: 1: the name of the narrowest deck a truck takes. 2: of the widest. 3: a deck's width with its unit, such as 8.6 in. 4: another, such as 8.375 in. */
			return sprintf( __( '%1$s and %2$s were not saved: the narrowest, %3$s, is wider than the widest, %4$s. Check the two widths.', 'creative-skateboard-builder' ), Labels::spec( SpecKey::DeckMin ), Labels::spec( SpecKey::DeckMax ), ...Sentences::ends( $text ) );
		}
		$spec = SpecKey::tryFrom( $key );
		$name = BushingColour::KEY === $key ? BushingWords::name() : $key;
		/* translators: 1: a spec's name. 2: why what was sent was refused, a sentence. */
		return sprintf( __( '%1$s was not saved: %2$s', 'creative-skateboard-builder' ), null === $spec ? $name : Labels::spec( $spec ), SpecProblem::sentence( $code, $text ) );
	}
}
