<?php
/**
 * What the Build box and the assembly ticket show of an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\Mismatch;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Service\OrderedPick;
use CreativeBranding\SkateboardBuilder\Service\OrderReading;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order's builds as the workshop reads them (spec: Admin, On orders; Pricing, stock, assembly and returns,
 * Assembly): each slot's label, the part and its SKU as sold, how many, its specs as sold from `_cbuild_snapshot`,
 * the picture's layers, the mismatch in sentences and the ticket's steps. The Build box and the ticket print this and
 * decide nothing.
 *
 * A slot's label is the kit's own, in the admin's language through `cbuild_slot_label`, where the kit still has the
 * slot; otherwise the one the shopper read, from the snapshot. The picture is laid out from the specs as sold, with
 * the kit's picture settings where the kit is still there and each part's layer image as it is now.
 *
 * @since 0.8.0
 *
 * @phpstan-type Spec array{label: string, value: string}
 * @phpstan-type Row array{slot: string, label: string, name: string, sku: string, quantity: int, specs: list<Spec>, ticket: list<Spec>}
 * @phpstan-type Board array{style: string, layers: list<array{slot: string, style: string, src: string, width: int, height: int, sources: list<array{type: string, srcset: string}>}>}
 * @phpstan-type Graphic array{src: string, said: string}
 * @phpstan-type Shown array{id: string, title: string, boards: int, assembly: bool, assembled: string, rows: list<Row>, problems: list<string>, board: Board|null, graphic: Graphic|null, description: string, steps: list<string>}
 * @phpstan-type View array{order: int, number: string, customer: string, note: string, problems: list<string>, builds: list<Shown>, assembles: bool}
 */
final class WorkshopView {

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @param Kits         $kits     The shop's kits, for a slot's label and the picture's settings.
	 * @param LayerArtwork $artwork  The parts' layer images.
	 * @param PageRenderer $renderer Draws the layout as layers.
	 */
	public function __construct( private Kits $kits, private LayerArtwork $artwork, private PageRenderer $renderer ) {}

	/**
	 * The orders' graphics, from 1.10.0's container alone (D-208); null in a copy an earlier release built, which shows
	 * each build's picture as before.
	 *
	 * @var GraphicReviews|null
	 */
	private ?GraphicReviews $reviews = null;

	/**
	 * A copy that shows a build whose deck carries the shopper's own graphic by the graphic, in place of the board's
	 * stock picture (#288, D-2815).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews $reviews The orders' graphics.
	 */
	public function withGraphics( GraphicReviews $reviews ): self {
		$copy          = clone $this;
		$copy->reviews = $reviews;
		return $copy;
	}

	/**
	 * An order's builds, read from its lines as they are now.
	 *
	 * @since 0.8.0
	 *
	 * @param WC_Order $order The order.
	 * @return View
	 */
	public function of( WC_Order $order ): array {
		return $this->shown( $order, OrderLines::read( $order ) );
	}

	/**
	 * What the box and the ticket show, from a reading of the order.
	 *
	 * @since 0.8.0
	 *
	 * @param WC_Order     $order   The order.
	 * @param OrderReading $reading Its builds.
	 * @return View
	 */
	public function shown( WC_Order $order, OrderReading $reading ): array {
		$builds = array();
		$count  = count( $reading->builds );
		foreach ( $reading->builds as $at => $build ) {
			$builds[] = $this->build( $order, $reading, $build, $at + 1, $count );
		}
		$customer = $order->get_formatted_billing_full_name();
		return array(
			'order'     => $order->get_id(),
			'number'    => (string) $order->get_order_number(),
			'customer'  => '' === trim( $customer ) ? $order->get_formatted_shipping_full_name() : $customer,
			'note'      => $order->get_customer_note(),
			'problems'  => array_map( static fn( Mismatch $mismatch ): string => WorkshopWords::mismatch( $mismatch, '' ), $reading->about( '' ) ),
			'builds'    => $builds,
			'assembles' => $reading->toAssemble() > 0,
		);
	}

	/**
	 * One build.
	 *
	 * @param WC_Order     $order   The order.
	 * @param OrderReading $reading The order's builds.
	 * @param OrderedBuild $build   The build.
	 * @param int          $at      Which build, from 1.
	 * @param int          $of      How many builds the order holds.
	 * @return Shown
	 */
	private function build( WC_Order $order, OrderReading $reading, OrderedBuild $build, int $at, int $of ): array {
		$kit    = $build->kit > 0 ? $this->kits->kit( $build->kit ) : null;
		$labels = $this->labels( $build );
		$rows   = array();
		$parts  = array();
		foreach ( $build->picks as $slot => $pick ) {
			$rows[]         = array(
				'slot'     => $slot,
				'label'    => $labels[ $slot ],
				'name'     => $pick->name,
				'sku'      => $pick->sku,
				'quantity' => $pick->quantity,
				'specs'    => self::said( $pick->specs ),
				'ticket'   => self::said( self::chosen( $pick->specs, TicketSpecs::of( $slot, $build->kit ) ) ),
			);
			$parts[ $slot ] = $pick->part;
		}
		$problems = array();
		foreach ( $reading->about( $build->id ) as $mismatch ) {
			$problems[] = WorkshopWords::mismatch( $mismatch, $labels[ $mismatch->slot ] ?? $mismatch->slot, $build->picks[ $mismatch->slot ]->name ?? '' );
		}
		$line    = $build->item > 0 ? $order->get_item( $build->item ) : false;
		$graphic = BuildGraphic::of( $this->reviews, $order, $build );
		return array(
			'id'          => $build->id,
			'title'       => WorkshopWords::title( $at, $of, false === $line ? '' : $line->get_name() ),
			'boards'      => $build->boards,
			'assembly'    => $build->assembly,
			'assembled'   => WorkshopWords::assembled( $build->assembly, $build->boards, self::deck( $build ) ),
			'rows'        => $rows,
			'problems'    => $problems,
			// The graphic stands in the board's place: the board draws the stock deck (#288, D-2815).
			'board'       => $build->read && null === $graphic ? $this->board( $build, $kit?->picture ) : null,
			// What the workshop is told of it: custom printed, and where its review stands (D-2818), paid back by hand
			// on a day once marked (#331, D-3252).
			'graphic'     => null === $graphic ? null : array(
				'src'  => GraphicShown::address( $graphic['line']->token, $order->get_id() ),
				'said' => ReviewWords::workshop( $graphic['review']->state, $graphic['review']->refunded, '' !== $graphic['print'], $graphic['review']->byHand, PaidBackLine::dayOf( $order, $build ) ),
			),
			'description' => WorkshopWords::described( $this->named( $build ) ),
			'steps'       => WorkshopWords::steps( $parts, $build->assembly, $build->kit, $order->get_id() ),
		);
	}

	/**
	 * Whether the build is a deck sold alone: nothing besides the deck picked, so nothing to assemble (D-2825, D-3135).
	 *
	 * @param OrderedBuild $build The build.
	 */
	private static function deck( OrderedBuild $build ): bool {
		$picked = array_keys( array_filter( $build->picks, static fn( OrderedPick $pick ): bool => $pick->part > 0 ) );
		return ! $build->assembly && array( SlotKey::DECK ) === $picked;
	}

	/**
	 * Each spec as the workshop reads it; one it does not say is left out.
	 *
	 * @param array<string, string> $specs The specs, by key.
	 * @return list<array{label: string, value: string}>
	 */
	private static function said( array $specs ): array {
		$said = array();
		foreach ( $specs as $key => $value ) {
			$one = WorkshopWords::spec( $key, $value );
			if ( null !== $one ) {
				$said[] = $one;
			}
		}
		return $said;
	}

	/**
	 * The specs a list of keys names, in its order, where the pick has them.
	 *
	 * @param array<string, string> $specs The pick's specs, by key.
	 * @param list<string>          $keys  The keys, in their order.
	 * @return array<string, string>
	 */
	private static function chosen( array $specs, array $keys ): array {
		$chosen = array();
		foreach ( $keys as $key ) {
			if ( isset( $specs[ $key ] ) ) {
				$chosen[ $key ] = $specs[ $key ];
			}
		}
		return $chosen;
	}

	/**
	 * A build's parts by their slots, in step order, as the Build box, the ticket and the emails name them: each slot's
	 * label as the kit calls it now, in the language of the page or email being written, or as the shopper read it
	 * where the kit no longer has the slot; each part's name as sold, as WooCommerce keeps its own lines' names.
	 *
	 * @since 0.8.0
	 *
	 * @param OrderedBuild $build The build.
	 * @return list<array{0: string, 1: string}>
	 */
	public function named( OrderedBuild $build ): array {
		$named = array();
		foreach ( $this->labels( $build ) as $slot => $label ) {
			$name = $build->picks[ $slot ]->name;
			if ( '' !== $name ) {
				$named[] = array( $label, $name );
			}
		}
		return $named;
	}

	/**
	 * Each slot's label: the kit's now, through the slot label filter, or the one sold where the kit has no such slot.
	 *
	 * @param OrderedBuild $build The build.
	 * @return array<string, string>
	 */
	private function labels( OrderedBuild $build ): array {
		$labels = array();
		foreach ( $build->picks as $slot => $pick ) {
			$labels[ $slot ] = OrderSlotLabel::of( $this->kits, $build->kit, $slot, $pick->label );
		}
		return $labels;
	}

	/**
	 * The build's picture, laid out from its specs as sold and drawn from each part's layer image as it is now; null
	 * where nothing is drawn: no deck with a width, or no layer image.
	 *
	 * @param OrderedBuild         $build    The build, read from its snapshot.
	 * @param PictureSettings|null $settings The kit's picture settings, where the kit is still there.
	 * @return Board|null
	 */
	private function board( OrderedBuild $build, ?PictureSettings $settings ): ?array {
		$picks = Picks::none();
		$parts = array();
		foreach ( $build->picks as $slot => $pick ) {
			$parts[ $slot ] = new Part( $pick->part, '', Specs::fromIndex( $pick->specs ), 0, true );
			$picks          = $picks->with( $slot, $parts[ $slot ] );
		}
		$layout = Layout::of( $picks, $settings );
		return OrderBoard::placed( $this->renderer->render( $layout, $this->artwork->of( $layout, $parts ) ) );
	}
}
