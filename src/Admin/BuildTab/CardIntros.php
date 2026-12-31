<?php
/**
 * Each Build tab card's introduction.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Words\WidthHelpWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each Build tab card's introduction, the sentences under its title, said beside the titles (`CardTitles`), so the
 * tab orders its cards and a card's words are in one place (the 1.11.0 audit's ALL-A-9, D-3317). A class of its own,
 * `CardTitles` being 1.7.0's (D-1351).
 *
 * @since 1.11.0
 */
final class CardIntros {

	/**
	 * A card's introduction, by the document it edits or the guide it shows; the wheel guide's is the last.
	 *
	 * @since 1.11.0
	 *
	 * @param string $card The card: a document's name, one of `Codes`', or `Cards::GUIDE` or `Cards::WHEELS`.
	 */
	public static function of( string $card ): string {
		return match ( $card ) {
			Codes::SLOTS    => __( 'The parts a build is made of, in the order the builder asks for them. The deck comes first, since every other part is checked against it. What may fill a slot: a product in every category and brand named here that also has each attribute value named, and any product named itself. A slot\'s key is made when it is first saved and does not change, since builds and orders store it.', 'creative-skateboard-builder' ),
			/* translators: %s: a decimal measurement written as the shop's field takes it, such as 0.25 (a comma in a shop that writes one). It is a value the field reads, so keep it as given. */
			Codes::RULES    => sprintf( __( 'What the builder checks before it offers a part. A rule that is off checks nothing. A measurement takes a decimal or a fraction: %s or 1/4.', 'creative-skateboard-builder' ), Labels::typed( '0.25' ) ),
			Codes::PRESETS  => __( 'Up to six builds a shopper can start from. Each is saved only when its parts are ones its slots take and the rules let them go together. Leave a preset\'s name and parts empty to have none.', 'creative-skateboard-builder' ),
			Codes::ASSEMBLY => __( 'What the shop charges to put a build together, and what the shopper is told of it.', 'creative-skateboard-builder' ),
			Codes::PICTURE  => __( 'How the picture of a build stacks its parts, seen from underneath with the nose up. Layer 1 is drawn first, at the bottom. A part with no layer image shows its labelled photo instead.', 'creative-skateboard-builder' ),
			Codes::LAYOUT   => __( 'How the builder is laid out on a desktop, which search its steps use, and where shoppers find it. A phone always shows the board above the step.', 'creative-skateboard-builder' ),
			/* translators: 1: the deck step's question, What width do you ride? 2: the choice beside its widths, I don't know. 3: the sizing chart's button, I don't know the size. Each as the builder says it. */
			Cards::GUIDE    => sprintf( __( 'Beside the widths of the deck step\'s question "%1$s", "%2$s" opens a sizing chart: a table of shoe sizes and the deck widths each rides, and a width suggested by shoe size, by height or, for "%3$s", the most common adult width below.', 'creative-skateboard-builder' ), WidthHelpWords::question(), WidthHelpWords::summary(), WidthHelpWords::unknown() ),
			default         => __( 'After the deck step\'s question, "Find a build for you" asks where the shopper skates and recommends wheels in these sizes, and its suggested builds have them. Leave a style empty for the builder\'s sizes, from published wheel guides.', 'creative-skateboard-builder' ),
		};
	}
}
