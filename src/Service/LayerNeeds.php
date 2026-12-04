<?php
/**
 * What the picture needs of parts' layer images.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Picture\Layout;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Specs;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the picture needs of parts' layer images, for many parts at once: the import's layer column asks it of a page,
 * and `LayerCheck` of one part. A class of its own, as 1.6.0's `LayerCheck` has no such method, and a request that
 * began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class LayerNeeds {

	/**
	 * The parts whose specs are resolved together, as a batch of the index's jobs.
	 */
	private const RESOLVED = 100;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param SpecIndexer $indexer The specs in use, for the size the picture draws a part at.
	 * @param Kits        $kits    The kits, for the slots a part fills.
	 */
	public function __construct( private SpecIndexer $indexer, private Kits $kits ) {}

	/**
	 * What the picture needs of each part's layer image: the size it draws the part at, as `LayerCheck::size()` says, and whether
	 * the image must be a cut-out, as `LayerCheck::cutOut()` says. The kits are read once and each part's slots worked out once,
	 * so an import's sheet of 2,000 new images asks no kit a row (the 1.6.0 audit's S2-4, D-1178).
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return array<int, array{size: array{int, int}|null, cutOut: bool}> By part, every part asked for.
	 */
	public function of( int ...$parts ): array {
		// Read on each call, not kept: one process runs many queued jobs, and a kit may change between them.
		$kits = array_column( $this->kits->all(), 'kit' );
		// Every part's slots in one product read where the kits can (PERF-12, D-1774).
		$slots = PartSlotsOf::each( $this->kits, array_values( $parts ), array_values( $kits ) );
		$drawn = array();
		foreach ( $parts as $part ) {
			$first = array_values( array_intersect( Layout::DRAWN, $slots[ $part ] ) )[0] ?? null;
			if ( null !== $first && $part > 0 ) {
				$drawn[ $part ] = $first;
			}
		}
		$sizes = array();
		foreach ( array_chunk( array_keys( $drawn ), self::RESOLVED, true ) as $chunk ) {
			foreach ( $this->indexer->resolve( ...$chunk ) as $part => $sourced ) {
				$texts = array();
				foreach ( $sourced->resolution->rows() as $row ) {
					$texts[ $row->key->value ] = $row->text;
				}
				$sizes[ $part ] = Layout::drawn( $drawn[ $part ], Specs::fromIndex( $texts ) );
			}
		}
		$needs = array();
		foreach ( $slots as $part => $in ) {
			$needs[ $part ] = array(
				'size'   => $sizes[ $part ] ?? null,
				'cutOut' => LayerCheck::cutOutIn( $in ),
			);
		}
		return $needs;
	}
}
