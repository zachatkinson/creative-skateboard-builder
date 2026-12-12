<?php
/**
 * The usual shop's kit with a graphic placed on its deck.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Fakes;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use DateTimeImmutable;

/**
 * One kit of the usual shop's parts that offers the shopper's own graphic, one graphic on record and placed on the
 * kit's deck, and the placing over them: what a test of a build with a graphic starts from.
 */
final class PlacedShop {

	public const KIT = 900;

	public const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	/** Where the graphic sits: fitted across an 8.5 in deck. */
	public const AT = '0,0,215900,0';

	public InMemoryKits $kits;

	public InMemoryGraphics $graphics;

	public InMemoryPlacedArts $placed;

	public BuildState $states;

	public function __construct() {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->states             = new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() );
		$this->graphics           = new InMemoryGraphics();
		$this->graphics->offering = array( self::KIT );
		$this->graphics->add( new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2550, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 ) );
		$this->placed = new InMemoryPlacedArts();
		$this->placed->keep( self::KIT, self::TOKEN, self::AT );
	}

	/**
	 * The placing, over the fakes as they stand.
	 */
	public function placing(): ArtPlacing {
		$own = new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) );
		return new ArtPlacing( $this->states, $own, $this->graphics, $this->placed );
	}
}
