<?php
/**
 * What the Part specs panel looks up for the parts it draws, once a request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\TakesSets;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Service\EveryKit;
use CreativeBranding\SkateboardBuilder\Service\PartSlotsOf;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Part specs panel looks up for the parts it draws, each read once for a screen of variations: the kits and
 * the slots that take a part, the values its sources give, the source order and the makers' charts (D-1176, D-1180).
 *
 * @since 1.7.0
 */
final class PanelLookups {

	/**
	 * How many variations of one product the sources are asked for together.
	 *
	 * @since 1.7.0
	 */
	public const int TOGETHER = 50;

	/**
	 * What the sources come to for the parts drawn so far, by part. Emptied by a save.
	 *
	 * @var array<int, \CreativeBranding\SkateboardBuilder\Service\Sourced>
	 */
	private array $sourced = array();

	/**
	 * The tables, asked for once per request.
	 *
	 * @var array<int, array{name: string, table: \CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable}>|null
	 */
	private ?array $tables = null;

	/**
	 * The slots that take each part drawn so far, by part (the 1.11.0 audit's ALL-A-7, D-3315). Emptied by a save.
	 *
	 * @var array<int, list<string>>
	 */
	private array $slotted = array();

	/**
	 * The shop's kits, once read.
	 *
	 * @var list<\CreativeBranding\SkateboardBuilder\Domain\Kit\Kit>|null
	 */
	private ?array $read = null;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecIndexer $indexer Says which value is in use, and from where.
	 * @param SpecTables  $charts  The makers' charts.
	 * @param Kits        $kits    The kits, for the slot a product fills.
	 */
	public function __construct( private SpecIndexer $indexer, private SpecTables $charts, private Kits $kits ) {}

	/**
	 * Forget what the sources gave: a save changes it.
	 *
	 * @since 1.7.0
	 */
	public function forget(): void {
		$this->sourced = array();
		$this->slotted = array();
	}

	/**
	 * Whether the shop has no kits, so there is no telling what a part is.
	 *
	 * @since 1.7.0
	 */
	public function noKits(): bool {
		return array() === $this->kits();
	}

	/**
	 * The slots, in any kit, that take this product. The kits are read once for a screen of variations, and a part's
	 * slots once a draw, which asks for them five times: a variation's with its siblings', in batches of TOGETHER,
	 * where the kits can say them for several parts together (the 1.11.0 audit's ALL-A-7, D-3315).
	 *
	 * @since 1.7.0
	 *
	 * @param int $product The product's or variation's ID.
	 * @return list<string>
	 */
	public function slots( int $product ): array {
		if ( ! isset( $this->slotted[ $product ] ) ) {
			$kits = $this->kits();
			// The page's parts in one go where the kits can, else this part alone (`PartSlotsOf::each()`, SRV-28).
			$asked         = null === PartSlotsOf::kits( $this->kits ) ? array( $product ) : self::page( $product );
			$this->slotted = array_replace( $this->slotted, PartSlotsOf::each( $this->kits, $asked, $kits ) );
		}
		return $this->slotted[ $product ] ?? array();
	}

	/**
	 * The batch of a variation's siblings that holds it, or the part alone.
	 *
	 * @param int $product The product's or variation's ID.
	 * @return list<int>
	 */
	private static function page( int $product ): array {
		$found = wc_get_product( $product );
		return self::batch( $product, $found instanceof WC_Product ? self::siblings( $found ) : array() );
	}

	/**
	 * The batch of TOGETHER among a part's siblings that holds it, or the part alone.
	 *
	 * @param int       $id       The product's or variation's ID.
	 * @param list<int> $siblings The variations of its product, or none.
	 * @return list<int>
	 */
	private static function batch( int $id, array $siblings ): array {
		$together = array( $id );
		foreach ( array_chunk( $siblings, self::TOGETHER ) as $batch ) {
			if ( in_array( $id, $batch, true ) ) {
				$together = $batch;
			}
		}
		return $together;
	}

	/**
	 * Whether a kit slot that takes the part takes more than one unit of it, so R7 needs its Number in a set.
	 *
	 * @since 1.7.0
	 *
	 * @param list<string> $slots The keys of the slots that take the part.
	 */
	public function inSets( array $slots ): bool {
		foreach ( $this->kits() as $kit ) {
			foreach ( $kit->slots->all() as $slot ) {
				if ( TakesSets::slot( $slot ) && in_array( $slot->key, $slots, true ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * What the sources come to for one part, resolved alone where the page's batch did not hold it.
	 *
	 * @since 1.7.0
	 *
	 * @param int $id The product's or variation's ID.
	 */
	public function sourced( int $id ): \CreativeBranding\SkateboardBuilder\Service\Sourced {
		$this->sourced[ $id ] ??= $this->indexer->resolve( $id )[ $id ];
		return $this->sourced[ $id ];
	}

	/**
	 * For each spec whose value in use is not the part's own field: the reading kept.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation; one not saved yet has nothing in use.
	 * @return array<string, Reading>
	 */
	public function elsewhere( WC_Product $product ): array {
		return $this->kept( $product->get_id(), static fn(): array => self::siblings( $product ) );
	}

	/**
	 * For each spec whose value in use is not the part's own field: the reading kept. WooCommerce draws a page of
	 * variations one after another, so the first one asks the sources for it and its siblings together, in batches of
	 * TOGETHER, and each source loads the batch once and not once per variation.
	 *
	 * @since 1.9.0 Until 1.8.0, elsewhere() and together() decided it from the product (TEST-1, D-2141).
	 *
	 * @param int                  $id       The product's or variation's ID; 0 for one not saved yet, which has
	 *                                       nothing in use.
	 * @param Closure(): list<int> $siblings The variations of its product, a variation's siblings and itself, or none.
	 * @return array<string, Reading>
	 */
	public function kept( int $id, Closure $siblings ): array {
		if ( $id <= 0 ) {
			return array();
		}
		if ( ! isset( $this->sourced[ $id ] ) ) {
			$this->sourced = array_replace( $this->sourced, $this->indexer->resolve( ...self::batch( $id, $siblings() ) ) );
		}
		$found = array();
		foreach ( $this->sourced[ $id ]->resolution->kept as $reading ) {
			if ( Origin::Field !== $reading->origin || '' !== $reading->ref ) {
				$found[ $reading->key->value ] = $reading;
			}
		}
		return $found;
	}

	/**
	 * A variation's siblings and itself, through WooCommerce's CRUD; none for a product that is no variation.
	 *
	 * @param WC_Product $product The product or variation.
	 * @return list<int>
	 */
	private static function siblings( WC_Product $product ): array {
		$parent = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : null;
		return $parent instanceof WC_Product ? Cast::ints( $parent->get_children() ) : array();
	}

	/**
	 * Which source wins where several give a spec.
	 *
	 * @since 1.7.0
	 */
	public function order(): \CreativeBranding\SkateboardBuilder\Domain\Spec\SourceOrder {
		return $this->indexer->order();
	}

	/**
	 * The makers' charts, asked for once however many variations are drawn.
	 *
	 * @since 1.7.0
	 *
	 * @return array<int, array{name: string, table: \CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable}>
	 */
	public function tables(): array {
		$this->tables ??= $this->charts->all();
		return $this->tables;
	}

	/**
	 * The shop's kits, read once.
	 *
	 * @return list<\CreativeBranding\SkateboardBuilder\Domain\Kit\Kit>
	 */
	private function kits(): array {
		$this->read ??= EveryKit::of( $this->kits );
		return $this->read;
	}
}
