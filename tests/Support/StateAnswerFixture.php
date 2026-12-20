<?php
/**
 * The state route's answer: the shop, the kit and the fakes the answer's tests build it from, and the helpers that read it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\LookFact;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;

/**
 * The state route's answer: the shop, the kit and the fakes the answer's tests build it from, and the helpers that read it.
 */
trait StateAnswerFixture {

	private InMemoryLayerImages $layers;

	private InMemoryLayerRenditions $renditions;

	private const int KIT = 77;

	private const array STREET = Shop::STREET;

	private const array PARK = Shop::COMPLETE;

	/**
	 * Picks as the answer lists them.
	 *
	 * @param array<string, int> $picks Slot key to part ID.
	 * @return list<array{slot: string, part: int}>
	 */
	private static function listed( array $picks ): array {
		$listed = array();
		foreach ( $picks as $slot => $part ) {
			$listed[] = compact( 'slot', 'part' );
		}
		return $listed;
	}

	/**
	 * A complete of the shop's parts that fits: an 8.5 deck on 149s with 54 mm wheels.
	 */

	private InMemoryKits $kits;

	private InMemoryShopSettings $settings;

	private FakeLogger $logger;

	private InMemoryPartCards $cards;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->money      = new FakeMoney();
		$this->layers     = new InMemoryLayerImages();
		$this->renditions = new InMemoryLayerRenditions();
		$this->kits       = new InMemoryKits();
		$this->settings   = new InMemoryShopSettings();
		$this->logger     = new FakeLogger();
		$this->cards      = new InMemoryPartCards();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
	}

	/**
	 * The answer for a build of the usual kit.
	 *
	 * @param array<mixed>      $picks    The picks.
	 * @param array<mixed>|null $previous The picks before.
	 * @return array<string, mixed>
	 */
	private function answer( array $picks = array(), ?string $step = null, ?array $previous = null, ?bool $assembly = null, ?BuildLink $link = null, bool $artwork = true ): array {
		$state = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, $picks, $previous, $step, $assembly );
		self::assertNotNull( $state );
		$answer = new StateAnswer( $this->cards, $this->money, new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( new FakeMoney() ) ), new PageRenderer() );
		$drawn = $answer->withArtwork( new LayerArtwork( $this->layers, $this->renditions ) );
		// Without artwork, the answer withArtwork() was called on, as 0.6.0's container's is: a copy took the artwork.
		return ( $artwork ? $drawn : $answer )->of( $state, $link );
	}

	/**
	 * The answer's shelf for a build of the usual kit, with each part a look of its own product unless set.
	 *
	 * @param array<mixed>         $picks The picks.
	 * @param array<int, LookFact> $looks Looks by part, beside the usual.
	 * @return array<string, mixed>|null
	 */
	private function shelf( array $picks = array(), ?string $step = null, ?BuildLink $link = null, array $looks = array(), ?ShelfQuery $query = null ): ?array {
		$state = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, $picks, null, $step );
		self::assertNotNull( $state );
		$facts = new InMemoryPartLooks();
		foreach ( Shop::parts() as $parts ) {
			foreach ( $parts as $part ) {
				$facts->facts[ $part->id ] = $looks[ $part->id ] ?? InMemoryPartLooks::plain( $part );
			}
		}
		// A part of the test's own, beside the usual.
		$facts->facts += $looks;
		$answer = ( Answers::state( $this->kits, $this->cards ) )
			->withShelf( Answers::shelf( $facts, $this->cards, $this->settings ) )
			->of( $state, $link, $query );
		self::assertArrayHasKey( 'shelf', $answer );
		$shelf = $answer['shelf'];
		self::assertTrue( null === $shelf || is_array( $shelf ) );
		return $shelf;
	}

	/**
	 * A list's IDs.
	 *
	 * @param mixed $options Options, as the answer lists them.
	 * @return list<int>
	 */
	private static function ids( mixed $options ): array {
		self::assertIsArray( $options );
		return array_values( array_column( $options, 'id' ) );
	}

	/**
	 * A step of the answer, by its slot.
	 *
	 * @param array<string, mixed> $answer The answer.
	 * @return array<string, mixed>
	 */
	private static function step( array $answer, string $slot ): array {
		foreach ( $answer['steps'] as $step ) {
			if ( $slot === $step['slot'] ) {
				return $step;
			}
		}
		self::fail( "The answer has no step {$slot}." );
	}

	private static function money( int $amount, string $text ): array {
		return compact( 'amount', 'text' );
	}

	/**
	 * A kit with words of the owner's own: help on the trucks, two presets, a lead time and a returns notice.
	 */
	private function worded( ?int $image = null ): void {
		$slots                     = KitDocuments::slots();
		$slots['slots'][1]['help'] = 'Sold in pairs.';
		$this->kits->add(
			self::KIT,
			KitDocuments::kit(
				$slots,
				null,
				array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'        => 'Street',
							'description' => 'For ledges and stairs.',
							'picks'       => self::STREET,
						) + ( null === $image ? array() : array( 'image' => $image ) ),
						array(
							'name'  => 'Park',
							'picks' => self::PARK,
						),
					),
				),
				array(
					'schema_version' => 1,
					'default_on'     => false,
					'fee'            => '15',
					'lead_time'      => 'Two working days.',
					'returns_notice' => 'An assembled board goes back whole.',
				)
			),
			Shop::parts()
		);
	}

	/**
	 * A shop with many decks: IDs 1001 up, all 8.5″, the ones named sold out.
	 *
	 * @param list<int> $soldOut The decks the shop has none of.
	 */
	private function decks( int $many, array $soldOut = array() ): void {
		$parts = Shop::parts();
		$decks = array();
		for ( $id = 1001; $id <= 1000 + $many; $id++ ) {
			$decks[] = Shop::priced( Builds::deck( '8.5', $id ), 7000, ! in_array( $id, $soldOut, true ) );
		}
		$parts[ SlotKey::DECK ] = $decks;
		$this->kits->add( self::KIT, Shop::kit(), $parts );
	}
}
