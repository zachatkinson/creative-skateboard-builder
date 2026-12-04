<?php
/**
 * What the Part specs panel looks up for the parts it draws, once a request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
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
	public const TOGETHER = 50;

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
	 * The slots, in any kit, that take this product. The kits are read once for a screen of variations.
	 *
	 * @since 1.7.0
	 *
	 * @param int $product The product's or variation's ID.
	 * @return list<string>
	 */
	public function slots( int $product ): array {
		return $this->kits->slotsOf( $product, ...$this->kits() );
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
				if ( $slot->units > 1 && in_array( $slot->key, $slots, true ) ) {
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
		$id = $product->get_id();
		if ( $id <= 0 ) {
			return array();
		}
		if ( ! isset( $this->sourced[ $id ] ) ) {
			$this->sourced = array_replace( $this->sourced, $this->indexer->resolve( ...self::together( $product, $id ) ) );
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
	 * The products asked of the sources together. WooCommerce draws a page of variations one after another, so the
	 * first one asks the sources for it and its siblings together, and each source loads the batch once and not once
	 * per variation.
	 *
	 * @param WC_Product $product The product or variation.
	 * @param int        $id      Its ID.
	 * @return list<int>
	 */
	private static function together( WC_Product $product, int $id ): array {
		$parent   = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : null;
		$together = array( $id );
		foreach ( array_chunk( $parent instanceof WC_Product ? Cast::ints( $parent->get_children() ) : array(), self::TOGETHER ) as $siblings ) {
			if ( in_array( $id, $siblings, true ) ) {
				$together = $siblings;
			}
		}
		return $together;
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
		$this->read ??= array_values( array_column( $this->kits->all(), 'kit' ) );
		return $this->read;
	}
}
