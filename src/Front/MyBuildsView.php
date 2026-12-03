<?php
/**
 * What My builds shows of each saved build.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Port\Money;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\State;
use WC_DateTime;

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
	 * @param Kits             $kits     The kits, for their slots and the shop's decimals.
	 * @param Money            $money    Writes an amount as the shop does.
	 * @param ShareCard        $cards    Names a build its customer did not name.
	 * @param ComposedPictures $pictures The builds' pictures.
	 */
	public function __construct(
		private SavedBuilds $saved,
		private BuildState $builds,
		private Kits $kits,
		private Money $money,
		private ShareCard $cards,
		private ComposedPictures $pictures
	) {}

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
	 * Whether this page may still ask for pictures: it stops at the first refusal.
	 *
	 * @var bool
	 */
	private bool $asking = true;

	/**
	 * The pictures this page asked for, by kit and parts: two builds of the same parts ask once.
	 *
	 * @var array<string, true>
	 */
	private array $asked = array();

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
	 * Where My builds with nothing saved sends the customer: the builder of the first kit a visitor may see, by menu
	 * order and then ID, as the start button chooses; null where there is none (the 1.6.0 audit's S11-21).
	 *
	 * @since 1.7.0
	 */
	public function start(): ?string {
		$every = $this->kits->all();
		$open  = array();
		foreach ( array_keys( $every ) as $kit ) {
			if ( $this->kits->isPublic( $kit ) ) {
				$open[ $kit ] = array( (int) get_post_field( 'menu_order', $kit ), $kit );
			}
		}
		if ( array() === $open ) {
			return null;
		}
		asort( $open );
		$kit = (int) array_key_first( $open );
		return $this->address?->of( $kit, $every[ $kit ]['kit'] ) ?? BuilderUrl::of( $kit );
	}

	/**
	 * The customer's builds, the last saved first, as the template prints them.
	 *
	 * @since 0.8.0
	 *
	 * @param int $user The customer's user ID.
	 * @return list<array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null}>
	 */
	public function rows( int $user ): array {
		$this->asking = true;
		$this->asked  = array();
		// The builds share their kits' slots: each slot's parts are read once for the page (audit of milestone 8).
		return $this->kits->together(
			function () use ( $user ): array {
				$builds = $this->saved->of( $user );
				self::prime( $this->meta, $builds );
				$rows = array();
				foreach ( $builds as $build ) {
					$rows[] = $this->row( $build );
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
			$this->address?->of( $build->kit, $kit ) ?? BuilderUrl::of( $build->kit )
		);
	}

	/**
	 * When a build was last saved, as the shop writes dates, in its own time zone: WooCommerce's formatting, as its
	 * Orders list in My account writes an order's date.
	 *
	 * @param SavedBuild $build The build.
	 */
	private static function when( SavedBuild $build ): string {
		$date = new WC_DateTime( '@' . $build->updated->getTimestamp() );
		$date->setTimezone( wp_timezone() );
		return wc_format_datetime( $date );
	}

	/**
	 * A build's name as My builds shows it: the one the customer gave, or, for an unnamed build, its parts' title.
	 *
	 * @since 0.9.0
	 *
	 * @param SavedBuild $build The build.
	 */
	public function name( SavedBuild $build ): string {
		try {
			$state = $this->builds->of( $build->kit, $build->picks, null, State::REVIEW, $build->assembly );
		} catch ( InvalidMoney ) {
			$state = null;
		}
		return $this->named( $build, $state );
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
	 * Read the meta of the builds' parts and of the parts their kits name, with their products, in one query. Each
	 * row reads its slots' parts one slot at a time, so "Not offered in the builder" would otherwise ask a query a
	 * part (#116, D-351). The compare reads its builds through it too (S3-12).
	 *
	 * @since 1.7.0
	 *
	 * @param ProductMeta|null $meta   Reads meta in one query, or none where the page has none.
	 * @param list<SavedBuild> $builds The page's builds.
	 */
	public static function prime( ?ProductMeta $meta, array $builds ): void {
		if ( null === $meta ) {
			return;
		}
		$products = array();
		foreach ( $builds as $build ) {
			$products = array( ...$products, $build->kit, ...array_values( $build->picks ) );
		}
		$meta->primeWithParents( ...$products );
	}

	/**
	 * One build's row.
	 *
	 * @param SavedBuild $build The build.
	 * @return array{uuid: string, name: string, picture: string|null, photo: string, total: string, ready: bool, saved: string, open: string|null}
	 */
	private function row( SavedBuild $build ): array {
		try {
			$state = $this->builds->of( $build->kit, $build->picks, null, State::REVIEW, $build->assembly );
		} catch ( InvalidMoney ) {
			$state = null;
		}
		$ready   = null !== $state && $state->ready();
		$name    = $this->named( $build, $state );
		$picture = null;
		$photo   = '';
		if ( $ready ) {
			$picture = $this->pictures->url( $build->kit, $build->picks, ComposedPictures::CART );
		}
		if ( null === $picture ) {
			$key = $build->kit . ':' . implode( ',', $build->picks );
			if ( $ready && $this->asking && ! isset( $this->asked[ $key ] ) ) {
				$this->asked[ $key ] = true;
				// Made in the background for the next visit, as a page asks (D-205), so carts keep their room; once
				// the page's share is taken, the rest wait for another visit.
				$this->asking = $this->pictures->ask( $build->kit, $build->picks, ComposedPictures::FROM_PAGE );
			}
			// The deck's photo stands in only where another plugin draws it as it is in the cart's picture (D-309).
			$id    = $build->picks[ SlotKey::DECK ] ?? 0;
			$deck  = $id > 0 && $this->pictures->shown( $build->kit, SlotKey::DECK, $id, ComposedPictures::CART ) ? wc_get_product( $id ) : null;
			$photo = $deck instanceof \WC_Product ? $deck->get_image( 'woocommerce_gallery_thumbnail', array( 'alt' => '' ) ) : '';
		}
		return array(
			'uuid'    => $build->uuid,
			'name'    => $name,
			'picture' => $picture,
			'photo'   => $photo,
			'total'   => $ready ? $this->money->text( $state->quote->total, $this->kits->decimals() ) : '',
			'ready'   => $ready,
			'saved'   => self::when( $build ),
			'open'    => $this->open( $build ),
		);
	}
}
