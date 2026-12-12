<?php
/**
 * What My builds shows of each saved build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer\Amounts;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\SavedBuildCheck;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\ShopDate;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each of a customer's saved builds as My builds lists it (roadmap, milestone 8): its picture, its name, its total
 * today and the date it was saved, with Open, Rename and Delete. The build is checked again as it is listed, so a part
 * that is gone or no longer fits says so here, and Open takes the customer to the builder, which names it (D-217).
 *
 * @since 0.8.0
 */
final class MyBuildsView {

	/**
	 * The query parameter a build opened from My builds carries: its UUID. Only its owner's page reads it, and no build
	 * link, Copy link or `og:url` carries it (spec: Share links).
	 *
	 * @since 0.8.0
	 */
	public const string PARAM = 'cbuild_saved';

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @param SavedBuilds      $saved    The customer's builds.
	 * @param BuildState       $builds   Checks and prices each one today.
	 * @param Kits             $kits     The kits: each build's, read together for the page.
	 * @param Money            $money    Writes an amount as the shop does.
	 * @param ShareCard        $cards    Names a build its customer did not name.
	 * @param ComposedPictures $pictures The builds' pictures.
	 */
	public function __construct(
		private SavedBuilds $saved,
		BuildState $builds,
		private Kits $kits,
		private Money $money,
		private ShareCard $cards,
		private ComposedPictures $pictures
	) {
		$this->check = new SavedBuildCheck( $builds, $money );
	}

	/**
	 * Prices each build today as the builder does, none where the shop's currency cannot (C-109, D-1133).
	 *
	 * @var SavedBuildCheck
	 */
	private SavedBuildCheck $check;

	/**
	 * Where each kit's builder is, as its Build tab chose (1.2.0, #113): none in a copy an earlier release's container
	 * built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 *
	 * @var BuilderAddress|null
	 */
	private ?BuilderAddress $address = null;

	/**
	 * The same, sending shoppers to the Builder page each kit's Build tab chose (#113, D-348). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function withAddress( BuilderAddress $address ): self {
		$copy          = clone $this;
		$copy->address = $address;
		return $copy;
	}

	/**
	 * Reads the builds' parts' meta together (1.2.0); null in a container of an earlier release (D-208).
	 *
	 * @var ProductMeta|null
	 */
	private ?ProductMeta $meta = null;

	/**
	 * A copy that reads the page's builds' parts, and their products, in one query before the rows are made,
	 * so "Not offered in the builder" asks no query a part (#116, D-351). Called only from the container's additions.
	 *
	 * @since 1.2.0
	 *
	 * @param ProductMeta $meta Reads several products' meta in one query.
	 */
	public function withMeta( ProductMeta $meta ): self {
		$copy       = clone $this;
		$copy->meta = $meta;
		return $copy;
	}

	/**
	 * The shopper's graphics, to show a build's kept graphic as its picture; null in a container of an earlier release
	 * (D-208).
	 *
	 * @var OwnGraphics|null
	 */
	private ?OwnGraphics $graphics = null;

	/**
	 * A copy that shows a build's own graphic, where the shop still keeps it, as the build's picture (#288, D-2502).
	 * Called only from the container's additions.
	 *
	 * @since 1.10.0
	 *
	 * @param OwnGraphics $graphics The shopper's graphics.
	 */
	public function withGraphics( OwnGraphics $graphics ): self {
		$copy           = clone $this;
		$copy->graphics = $graphics;
		return $copy;
	}

	/**
	 * Until when a build's graphic is kept, from 1.10.0, or none (#299).
	 *
	 * @var SavedGraphicLine|null
	 */
	private ?SavedGraphicLine $kept = null;

	/**
	 * A copy that says beside a build until when its graphic is kept, or that it is gone (#299, D-2738). Called only
	 * from the container's additions.
	 *
	 * @since 1.10.0
	 *
	 * @param SavedGraphicLine $kept What a saved build says of its graphic.
	 */
	public function withKept( SavedGraphicLine $kept ): self {
		$copy       = clone $this;
		$copy->kept = $kept;
		return $copy;
	}

	/**
	 * Until when each graphic of the page's builds is kept, read together, by token; null outside `rows()`, where a
	 * build's graphic is read by itself.
	 *
	 * @var array<string, \DateTimeImmutable|false|null>|null
	 */
	private ?array $page = null;

	/**
	 * A copy that has read the graphics of these builds together: one read of the shopper's graphics and one of their
	 * orders, however many builds keep one (the 1.10.0 audit's ALL-D-1, D-2978). A view with no line to say of a
	 * graphic reads none.
	 *
	 * @since 1.10.0
	 *
	 * @param list<SavedBuild> $builds The page's builds.
	 */
	public function withPage( array $builds ): self {
		$tokens = array();
		foreach ( $builds as $build ) {
			if ( null !== $build->art ) {
				$tokens[] = $build->art->token;
			}
		}
		if ( null === $this->kept || array() === $tokens ) {
			return $this;
		}
		$copy       = clone $this;
		$copy->page = $this->kept->read( $tokens );
		return $copy;
	}

	/**
	 * A build's graphic: its display copy's address where the shop still keeps it, and what the row says of it. From
	 * the page's one read where there was one, else found by itself, as before.
	 *
	 * @param SavedArt|null $art The graphic the build keeps, or null.
	 * @return array{string|null, string}
	 */
	private function graphic( ?SavedArt $art ): array {
		if ( null === $art ) {
			return array( null, '' );
		}
		if ( null === $this->page || ! array_key_exists( $art->token, $this->page ) ) {
			return array( GraphicShown::saved( $this->graphics, $art ), $this->kept?->row( $art ) ?? GraphicWords::saved() );
		}
		$until = $this->page[ $art->token ];
		return array( false === $until || null === $this->graphics ? null : GraphicShown::address( $art->token ), SavedGraphicLine::said( $until ) );
	}

	/**
	 * The customer's builds, the last saved first, as the template prints them.
	 *
	 * @since 0.8.0
	 *
	 * @param int $user The customer's user ID.
	 * @return list<array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null, graphic: string}>
	 */
	public function rows( int $user ): array {
		// The builds share their kits' slots: each slot's parts are read once for the page (audit of milestone 8).
		return $this->kits->together(
			function () use ( $user ): array {
				$builds = $this->saved->of( $user );
				BuildPartsMeta::prime( $this->meta, $builds );
				// The page's graphics and their orders, read together before a row is made (ALL-D-1, D-2978).
				$view = $this->withPage( $builds );
				$rows = array();
				foreach ( $builds as $build ) {
					$rows[] = $view->row( $build );
				}
				return $rows;
			}
		);
	}

	/**
	 * The address that opens a saved build in its builder, at the review, with its UUID for its owner's Save build to
	 * update it. Null where the shop no longer has the kit.
	 *
	 * @since 0.8.0
	 *
	 * @param SavedBuild $build The build.
	 */
	public function open( SavedBuild $build ): ?string {
		$kit = $this->kits->kit( $build->kit );
		if ( null === $kit || ! $this->kits->isPublic( $build->kit ) ) {
			return null;
		}
		$query = ( new BuildLink( $build->picks, null, State::REVIEW, $build->assembly, saved: $build->uuid ) )->query( $kit->slots );
		return add_query_arg(
			array(
				BuildLink::PARAM => urlencode_deep( $query ),
				self::PARAM      => $build->uuid,
			),
			KitAddress::of( $this->address, $build->kit, $kit )
		);
	}

	/**
	 * When a build was last saved, as the shop writes dates, in its own time zone (D-2744).
	 *
	 * @param SavedBuild $build The build.
	 */
	private static function when( SavedBuild $build ): string {
		return ShopDate::of( $build->updated );
	}

	/**
	 * A build's name as My builds shows it: the one the customer gave, or, for an unnamed build, its parts' title.
	 *
	 * @since 0.9.0
	 *
	 * @param SavedBuild $build The build.
	 */
	public function name( SavedBuild $build ): string {
		return $this->named( $build, $this->check->priced( $build->kit, $build->picks, $build->assembly ) );
	}

	/**
	 * The name, given the build's state: My builds' compare names its columns as the list names its rows (#136).
	 *
	 * @since 1.3.0
	 *
	 * @param SavedBuild $build The build.
	 * @param State|null $state Its state, or null where it could not be priced.
	 */
	public function named( SavedBuild $build, ?State $state ): string {
		if ( '' !== $build->name ) {
			return $build->name;
		}
		return null === $state ? __( 'A saved build', 'creative-skateboard-builder' ) : $this->cards->title( $state->counted() );
	}

	/**
	 * One build's row, as WordPress dates it and draws its deck's photo.
	 *
	 * @param SavedBuild $build The build.
	 * @return array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null, graphic: string}
	 */
	private function row( SavedBuild $build ): array {
		return $this->entry( $build, $this->check->priced( $build->kit, $build->picks, $build->assembly ), self::when( $build ), self::photo( ... ) );
	}

	/**
	 * One build's row, from its state: its name, its picture or else its deck's photo, its total where it is ready,
	 * when it was saved and where it opens.
	 *
	 * @since 1.9.0 Until 1.8.0, part of `row()` (TEST-1, D-2141).
	 *
	 * @param SavedBuild           $build The build.
	 * @param State|null           $state Its state, priced, or null where it does not read.
	 * @param string               $saved When it was saved, as the shop writes it.
	 * @param Closure(int): string $photo A deck's photo, by its ID.
	 * @return array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null, graphic: string}
	 */
	public function entry( SavedBuild $build, ?State $state, string $saved, Closure $photo ): array {
		$ready = null !== $state && $state->ready();
		// The shopper's own graphic, where the shop still keeps it, is the build's picture, as the builder draws it
		// (#288, D-2502). Else a picture not made yet is asked for as a page asks, once a request, for the next visit
		// (D-205; C-104).
		[ $shown, $kept ] = $this->graphic( $build->art );
		$picture          = $shown ?? ( $ready ? $this->pictures->wanted( $build->kit, $build->picks, ComposedPictures::CART ) : null );
		// The deck's photo stands in only where another plugin draws it as it is in the cart's picture (D-309).
		$deck = $build->picks[ SlotKey::DECK ] ?? null;
		return array(
			'uuid'    => $build->uuid,
			'name'    => $this->named( $build, $state ),
			'picture' => $picture,
			'photo'   => null === $picture && null !== $deck && $deck > 0 && $this->pictures->shown( $build->kit, SlotKey::DECK, $deck, ComposedPictures::CART ) ? $photo( $deck ) : '',
			'total'   => $ready ? Amounts::shops( $this->money )->text( $state->quote->total ) : '',
			'ready'   => $ready,
			'saved'   => $saved,
			'open'    => $this->open( $build ),
			// The shopper's own graphic, kept with the build and put back as it opens (D-2150, D-2268): from 1.10.0
			// until when, or that it is gone (#299, D-2738).
			'graphic' => $kept,
		);
	}

	/**
	 * A deck's photo, as the gallery's thumbnail, or none.
	 *
	 * @param int $deck The deck's ID.
	 */
	private static function photo( int $deck ): string {
		$product = wc_get_product( $deck );
		return $product instanceof \WC_Product ? $product->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ) : '';
	}
}
