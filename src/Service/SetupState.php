<?php
/**
 * How far the shop has set the builder up.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupFacts;
use CreativeBranding\SkateboardBuilder\Domain\Setup\SetupStep;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4066, D-4071): the one read of the shop's setup, which the Overview's "Set up the builder" and
 * WooCommerce Home's task both ask, so the two never disagree. Each fact is read from the shop's state as it is now;
 * `SetupStep` judges them. Read once a request.
 *
 * @since 1.14.0
 */
final class SetupState {

	/**
	 * The facts, once read.
	 *
	 * @var SetupFacts|null
	 */
	private ?SetupFacts $facts = null;

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Kits         $kits     The kits.
	 * @param GraphicDecks $decks    Whether a kit offers the shopper's graphic.
	 * @param CheckRuns    $runs     The Catalogue check's last run.
	 * @param ShopStanding $standing The decks that take a graphic and the stored settings.
	 */
	public function __construct( private Kits $kits, private GraphicDecks $decks, private CheckRuns $runs, private ShopStanding $standing ) {}

	/**
	 * What the shop's state says of each step.
	 *
	 * @since 1.14.0
	 */
	public function facts(): SetupFacts {
		if ( null === $this->facts ) {
			$kits        = $this->kits->ids();
			$last        = $this->runs->last();
			$codes       = array_map( static fn( array $finding ): mixed => $finding['code'] ?? null, $last['findings'] ?? array() );
			$this->facts = new SetupFacts(
				array() !== $kits,
				null !== $last,
				in_array( CatalogueCheck::SLOT_EMPTY, $codes, true ),
				true === ( $last['fresh'] ?? false ),
				array() !== array_filter( $kits, $this->decks->offered( ... ) ),
				$this->standing->decks() > 0,
				$this->standing->lead(),
				array() !== array_filter( $kits, $this->kits->isPublic( ... ) )
			);
		}
		return $this->facts;
	}

	/**
	 * Whether every step is done.
	 *
	 * @since 1.14.0
	 */
	public function done(): bool {
		return count( SetupStep::cases() ) === SetupStep::count( $this->facts() );
	}

	/**
	 * Whether the shop hid "Set up the builder", which is the setup's as its steps are (the 1.14.0 audit's ADM-106).
	 *
	 * @since 1.14.0
	 */
	public function hidden(): bool {
		return $this->standing->hidden();
	}

	/**
	 * Hide "Set up the builder" for the site, or show it again.
	 *
	 * @since 1.14.0
	 *
	 * @param bool $hidden Whether it is hidden.
	 */
	public function hide( bool $hidden ): void {
		$this->standing->hide( $hidden );
	}
}
