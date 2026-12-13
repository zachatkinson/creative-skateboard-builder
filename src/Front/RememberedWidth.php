<?php
/**
 * A signed-in customer's deck width, from their saved builds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LastSavedBuild;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The width a signed-in customer rides, for the deck step's question (spec: The deck's width first, "Remembered"):
 * the width of the deck in the build they saved last, where this kit offers that deck. Nothing is stored for it, on
 * the server or the device (D-242): it is read from the saved build each time.
 *
 * @since 1.0.0
 */
final class RememberedWidth {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 *
	 * @param SavedBuilds $saved The customers' saved builds.
	 * @param Kits        $kits  The kits and their parts.
	 */
	public function __construct( private SavedBuilds $saved, private Kits $kits ) {}

	/**
	 * The build a customer saved last, read alone, from 1.10.0; none in a copy the previous release's container built,
	 * which reads the customer's list for its first (the release audit's ALL-D-4, D-3026).
	 *
	 * @var LastSavedBuild|null
	 */
	private ?LastSavedBuild $last = null;

	/**
	 * A copy that reads the one build it asks for, from 1.10.0. Called only from the container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param LastSavedBuild $last The build a customer saved last.
	 */
	public function withLast( LastSavedBuild $last ): self {
		$copy       = clone $this;
		$copy->last = $last;
		return $copy;
	}

	/**
	 * The width, as a size is named (`8.25in`), or empty: for a visitor signed out, one with no saved build, or one
	 * whose last saved build holds no deck this kit offers.
	 *
	 * @since 1.0.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function of( int $kit ): string {
		$deck = $this->lastSaved( get_current_user_id() )?->picks[ SlotKey::DECK ] ?? null;
		$slot = null === $deck ? null : $this->kits->kit( $kit )?->slots->get( SlotKey::DECK );
		if ( null === $deck || null === $slot ) {
			return '';
		}
		$width = ( $this->kits->picked( array( SlotKey::DECK => array( $slot, $deck ) ) )[ SlotKey::DECK ] ?? null )?->specs->measure( SpecKey::DeckWidth );
		return null === $width ? '' : SizeName::of( $width );
	}

	/**
	 * The build the customer saved last, or null: for a visitor signed out, and for a customer with none.
	 *
	 * @param int $user The customer's user ID, 0 for a visitor.
	 */
	private function lastSaved( int $user ): ?SavedBuild {
		if ( null === $this->last ) {
			return $this->saved->of( $user )[0] ?? null;
		}
		return $user > 0 ? $this->last->last( $user ) : null;
	}
}
