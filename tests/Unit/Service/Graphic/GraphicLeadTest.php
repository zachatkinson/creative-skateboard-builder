<?php
/**
 * GraphicLead.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicLead;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * The 1.10.0 audit's ALL-S-1 (D-2904): the days a shopper's own graphic adds to a build are the shop's setting where a
 * graphic is placed on the build's deck, whatever the step and whether or not the build is assembled, and 0 where
 * none is, so a plugin that dates a build through the delivery filters counts them.
 */
final class GraphicLeadTest extends TestCase {

	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private const KIT = 900;

	/** The shop's 8.5 in deck. */
	private const DECK = 103;

	private InMemoryKits $kits;

	private InMemoryPrintTerms $terms;

	private InMemoryPlacedArts $placed;

	private BuildState $states;

	/** Whether the kit offers the shopper's own graphic. */
	private bool $offered = true;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->states = new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() );
		$this->terms  = new InMemoryPrintTerms();
		$this->placed = new InMemoryPlacedArts();
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
	}

	public function test_the_shops_days_are_its_setting_and_21_where_it_sets_none(): void {
		self::assertSame( 21, $this->lead()->shop() );
		$this->terms->settings = array( 'graphic_lead_days' => 7 );
		self::assertSame( 7, $this->lead()->shop() );
		$this->terms->settings = array( 'graphic_lead_days' => 0 );
		self::assertSame( 0, $this->lead()->shop() );
	}

	public function test_a_build_with_a_graphic_placed_adds_the_shops_days_at_any_step_assembled_or_not(): void {
		self::assertSame( 21, $this->lead()->of( $this->state() ) );
		self::assertSame( 21, $this->lead()->of( $this->state( SlotKey::DECK ) ), 'on the deck\'s own step' );
		self::assertSame( 21, $this->lead()->of( $this->state( null, false ) ), 'a build the shop does not assemble' );
		$this->terms->settings = array( 'graphic_lead_days' => 7 );
		self::assertSame( 7, $this->lead()->of( $this->state() ), 'the setting as it is now' );
		$this->terms->settings = array( 'graphic_lead_days' => 0 );
		self::assertSame( 0, $this->lead()->of( $this->state() ), 'a shop whose one-off decks add none' );
	}

	public function test_a_build_with_none_placed_adds_none(): void {
		$this->placed->forget( self::KIT );
		self::assertSame( 0, $this->lead()->of( $this->state() ), 'nothing placed' );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		self::assertSame( 0, $this->lead()->of( $this->state( null, true, array() ) ), 'no deck picked' );
		$this->offered = false;
		self::assertSame( 0, $this->lead()->of( $this->state() ), 'a kit that offers no graphic' );
	}

	// The state route's answer asks for the days as it makes the delivery lines, and gives them to both filters after
	// 1.4.0's key. An answer nothing was given to, as an earlier release's container makes, says 0.
	public function test_the_state_answer_gives_both_delivery_filters_the_days(): void {
		$seen                           = array();
		$GLOBALS['cbuild_test_filters'] = array(
			'cbuild_arrival_estimate' => static function ( string $said, array $context ) use ( &$seen ): string {
				$seen['arrival'] = $context['graphic_lead_days'] ?? null;
				return $said;
			},
			'cbuild_delivery_line'    => static function ( string $said, array $context ) use ( &$seen ): string {
				$seen['line'] = $context['graphic_lead_days'] ?? null;
				return $said;
			},
		);
		try {
			$bare  = new StateAnswer( new InMemoryPartCards(), new FakeMoney(), new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( new FakeMoney() ) ), new PageRenderer() );
			$lead  = $this->lead();
			$asked = 0;
			$given = $bare->withLead(
				static function () use ( $lead, &$asked ): GraphicLead {
					++$asked;
					return $lead;
				}
			);
			self::assertSame( 0, $asked, 'not asked until an answer is made' );
			$given->of( $this->state() );
			self::assertSame( array( 'arrival' => 21, 'line' => 21 ), $seen );
			self::assertSame( 1, $asked );
			$this->placed->forget( self::KIT );
			$given->of( $this->state() );
			self::assertSame( array( 'arrival' => 0, 'line' => 0 ), $seen, 'none placed' );

			$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
			$bare->of( $this->state() );
			self::assertSame( array( 'arrival' => 0, 'line' => 0 ), $seen, 'the answer it was given to is a copy' );
		} finally {
			unset( $GLOBALS['cbuild_test_filters'] );
		}
	}

	/**
	 * The build's state: the 8.5 in deck picked, unless told otherwise.
	 *
	 * @param string|null     $step     The step shown, or null for the first.
	 * @param bool            $assembly Whether the shop assembles it.
	 * @param array<int>|null $picks    The picks, or null for the deck alone.
	 */
	private function state( ?string $step = null, bool $assembly = true, ?array $picks = null ): State {
		$state = $this->states->of( self::KIT, $picks ?? array( SlotKey::DECK => self::DECK ), null, $step, $assembly );
		self::assertNotNull( $state );
		return $state;
	}

	/**
	 * The days, over the fakes as they stand.
	 */
	private function lead(): GraphicLead {
		$graphics = new InMemoryGraphics();
		$graphics->add( new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2550, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 ) );
		$own   = new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) );
		$decks = new class( $this->offered ) implements GraphicDecks {

			public function __construct( private bool $offered ) {}

			public function offered( int $kit ): bool {
				return $this->offered;
			}

			public function takes( int $part ): bool {
				return true;
			}

			public function taking( int ...$decks ): array {
				return array_values( $decks );
			}
		};
		return new GraphicLead( new ArtPlacing( $this->states, $own, $decks, $this->placed ), $this->terms );
	}
}
