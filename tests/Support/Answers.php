<?php
/**
 * The builder's services wired with the fakes, for the unit tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\LayerImages;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Port\PartCards;
use CreativeBranding\SkateboardBuilder\Port\PartLooks;
use CreativeBranding\SkateboardBuilder\Port\PictureFiles;
use CreativeBranding\SkateboardBuilder\Port\Ranking;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\TextFolding;
use CreativeBranding\SkateboardBuilder\Port\Uuids;
use CreativeBranding\SkateboardBuilder\Service\BuildCart;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\StepShelf;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeRanking;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeTextFolding;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;

/**
 * The builder with its shelf, the state route's answer, a build's state, a step's shelf, the cart's builds and the saved builds, each wired once with the fakes a test leaves to
 * them, where each test wrote the wiring out (the 1.11.0 release audit's ALL-K4-2): a new constructor argument is one
 * edit here.
 */
final class Answers {

	/**
	 * The builder's page with a step's shelf, its parts' looks the test's own.
	 *
	 * @param Kits      $kits  The kits.
	 * @param PartLooks $looks The parts' looks.
	 */
	public static function shelvedBuilder( Kits $kits, PartLooks $looks ): Builder {
		$settings = new InMemoryShopSettings();
		$cards    = new InMemoryPartCards();
		$shelf    = self::shelf( $looks, $cards, $settings );
		return ( new Builder( self::buildState( $kits, $settings ), self::state( $kits, $cards )->withShelf( $shelf ), new BuilderView() ) )->withShelf( $shelf );
	}

	/**
	 * The state route's answer, with the delivery line worded from no shipping zone.
	 *
	 * @param Kits      $kits  The kits.
	 * @param PartCards $cards The parts' cards.
	 * @param Money     $money The shop's money.
	 */
	public static function state( Kits $kits, PartCards $cards = new InMemoryPartCards(), Money $money = new FakeMoney() ): StateAnswer {
		return new StateAnswer( $cards, $money, new Delivery( $kits, new FakeShippingZones(), new ShippingWords( $money ) ), new PageRenderer() );
	}

	/**
	 * A build's state, read by the standard fit engine.
	 *
	 * @param Kits         $kits     The kits.
	 * @param ShopSettings $settings The shop's settings.
	 * @param Logger       $logger   The log.
	 * @param Money        $money    The shop's money.
	 */
	public static function buildState( Kits $kits, ShopSettings $settings = new InMemoryShopSettings(), Logger $logger = new FakeLogger(), Money $money = new FakeMoney() ): BuildState {
		return new BuildState( $kits, $settings, $logger, $money, new ShopFit() );
	}

	/**
	 * A step's shelf, its search folded to lower case unless a test folds it otherwise.
	 *
	 * @param PartLooks        $looks    The parts' looks.
	 * @param PartCards        $cards    The parts' cards.
	 * @param ShopSettings     $settings The shop's settings.
	 * @param Ranking          $ranking  The parts' ranks.
	 * @param TextFolding|null $folding  How a search is folded, or lower case.
	 */
	public static function shelf( PartLooks $looks, PartCards $cards = new InMemoryPartCards(), ShopSettings $settings = new InMemoryShopSettings(), Ranking $ranking = new FakeRanking(), ?TextFolding $folding = null ): StepShelf {
		return new StepShelf( $looks, $cards, $ranking, $folding ?? FakeTextFolding::lower(), $settings, new ShopFit() );
	}

	/**
	 * The builds in the cart, priced in the shop's money.
	 *
	 * @param Kits         $kits     The kits.
	 * @param Cart         $cart     The cart.
	 * @param ShopSettings $settings The shop's settings.
	 * @param Uuids        $uuids    The builds' UUIDs.
	 * @param Money        $money    The shop's money.
	 */
	public static function buildCart( Kits $kits, Cart $cart, ShopSettings $settings = new InMemoryShopSettings(), Uuids $uuids = new CountingUuids(), Money $money = new FakeMoney() ): BuildCart {
		return new BuildCart( $kits, $cart, $settings, $uuids, $money, new ShopFit() );
	}

	/**
	 * The shop's usual kit, with the usual parts, under the ID given.
	 *
	 * @param int $kit The kit's ID.
	 */
	public static function shopKits( int $kit ): InMemoryKits {
		$kits = new InMemoryKits();
		$kits->add( $kit, Shop::kit(), Shop::parts() );
		return $kits;
	}

	/**
	 * The shopper's saved builds, each named by a counted UUID.
	 *
	 * @param SavedBuildStore $store  The store.
	 * @param Kits            $kits   The kits.
	 * @param Money|null      $money  The shop's money, or null where a save is not priced.
	 * @param BuildState|null $state  A build's state, or the kits' own read by `buildState()`.
	 * @param Clock           $clock  The clock.
	 * @param Logger          $logger The log.
	 */
	public static function savedBuilds( SavedBuildStore $store, Kits $kits, ?Money $money, ?BuildState $state = null, Clock $clock = new FakeClock(), Logger $logger = new FakeLogger() ): SavedBuilds {
		return new SavedBuilds( $store, $state ?? self::buildState( $kits ), new CountingUuids(), $clock, $logger, $money, $kits );
	}

	/**
	 * The builds' pictures over fakes, drawn from the layers given (the 1.14.0 audit's TUNIT-32).
	 *
	 * @param Kits         $kits   The kits.
	 * @param BuildState   $state  Works a build out.
	 * @param LayerImages  $layers The parts' layer images.
	 * @param PictureFiles $files  The pictures' files.
	 */
	public static function pictures( Kits $kits, BuildState $state, LayerImages $layers = new InMemoryLayerImages(), PictureFiles $files = new InMemoryPictureFiles() ): ComposedPictures {
		return new ComposedPictures( $kits, $state, new LayerArtwork( $layers, new InMemoryLayerRenditions() ), $files, new FakeQueue(), new FakeClock(), new FakeLogger() );
	}

	/**
	 * My builds' view of the builds given, its pictures the fakes' unless a test gives its own (TUNIT-32).
	 *
	 * @param SavedBuilds           $saved    The customer's builds.
	 * @param BuildState            $state    Checks and prices each one.
	 * @param Kits                  $kits     The kits.
	 * @param Money                 $money    Writes an amount.
	 * @param PartCards             $cards    The parts' cards, for a build's name.
	 * @param ComposedPictures|null $pictures The builds' pictures, or the fakes'.
	 */
	public static function myBuildsView( SavedBuilds $saved, BuildState $state, Kits $kits, Money $money = new FakeMoney(), PartCards $cards = new InMemoryPartCards(), ?ComposedPictures $pictures = null ): MyBuildsView {
		$pictures ??= self::pictures( $kits, $state );
		return new MyBuildsView( $saved, $state, $kits, $money, new ShareCard( $pictures, $cards ), $pictures );
	}
}
