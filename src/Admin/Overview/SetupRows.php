<?php
/**
 * "Set up the builder": each step's words and link.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\CheckScreen;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupFacts;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupStep;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4071): each step is ticked from the shop's state, never by hand, and a step left links to the screen
 * that owns it, so there is one form for each field (D-830).
 *
 * @since 1.14.0
 */
final class SetupRows {

	/**
	 * The steps, in their order: the step's words, whether it is done, where to do it with the link's words, and a
	 * line on why, where one is owed. From 1.15.0 a check run before the shop's last change asks for it again and says
	 * why, as the Catalogue check's tile does (#433), where its words read as a check never run.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts What the shop's state says.
	 * @return list<array{step: string, label: string, done: bool, link: string, action: string, note: string}>
	 */
	public static function of( SetupFacts $facts ): array {
		$kits  = Links::kitsUrl();
		$words = array(
			SetupStep::Kit->value   => array( __( 'Make a kit', 'creative-skateboard-builder' ), Links::newProductUrl(), __( 'Add a product', 'creative-skateboard-builder' ) ),
			SetupStep::Parts->value => array( __( 'Give each slot its parts', 'creative-skateboard-builder' ), CheckScreen::url(), __( 'See what the check found', 'creative-skateboard-builder' ) ),
			SetupStep::Decks->value => array( __( 'Choose the decks that take a shopper\'s graphic', 'creative-skateboard-builder' ), Links::productsUrl(), __( 'Open the products', 'creative-skateboard-builder' ) ),
			SetupStep::Lead->value  => array( __( 'Set the print lead time', 'creative-skateboard-builder' ), Links::settingsUrl(), __( 'Open the setting', 'creative-skateboard-builder' ) ),
			SetupStep::Page->value  => array( __( 'Put the builder on a page', 'creative-skateboard-builder' ), $kits, __( 'Open the kits', 'creative-skateboard-builder' ) ),
			SetupStep::Check->value => array( __( 'Run the Catalogue check', 'creative-skateboard-builder' ), CheckScreen::url(), __( 'Open the check', 'creative-skateboard-builder' ) ),
		);
		if ( $facts->checked && ! $facts->fresh ) {
			$words[ SetupStep::Check->value ][0] = __( 'Run the Catalogue check again', 'creative-skateboard-builder' );
			$words[ SetupStep::Check->value ][3] = __( 'The shop has changed since its last run.', 'creative-skateboard-builder' );
		}
		$rows = array();
		foreach ( SetupStep::cases() as $step ) {
			$rows[] = array(
				'step'   => $step->value,
				'label'  => $words[ $step->value ][0],
				'done'   => $step->done( $facts ),
				'link'   => $words[ $step->value ][1],
				'action' => $words[ $step->value ][2],
				'note'   => $words[ $step->value ][3] ?? '',
			);
		}
		return $rows;
	}

	/**
	 * How many steps are done, as the list's heading says it.
	 *
	 * @since 1.14.0
	 *
	 * @param SetupFacts $facts What the shop's state says.
	 */
	public static function count( SetupFacts $facts ): string {
		return sprintf(
			// The count is of the steps done, and the noun is of the steps there are: "1 of 6 steps done" (D-2920, D-4147).
			/* translators: 1: how many steps are done, such as 3. 2: how many there are, such as 6. */
			_n( '%1$s of %2$s steps done', '%1$s of %2$s steps done', SetupStep::count( $facts ), 'creative-skateboard-builder' ),
			PlainNumber::of( SetupStep::count( $facts ) ),
			PlainNumber::of( count( SetupStep::cases() ) )
		);
	}
}
