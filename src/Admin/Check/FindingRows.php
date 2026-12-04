<?php
/**
 * The Catalogue check's findings as rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Support\PlainText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each finding as a row of the tab's lists and of the kit's table: what it is about, its kit, the sentence that says
 * it, and the link to where it is put right (the M15 walkthrough's #5 and #6, D-791). The parts are read together
 * first, so the rows ask no query a row (the M9 audit's minor 11).
 *
 * @phpstan-type Row array{kit: string, about: string, name: string, sku: string, link: string, says: string, part: int}
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `CheckScreen::rows()`.
 */
final class FindingRows {

	/**
	 * Failed background work is seen on Action Scheduler's list of failed jobs, where it names no page of its own.
	 */
	private const FAILED_JOBS = 'admin.php?page=wc-status&tab=action-scheduler&status=failed';

	/**
	 * The rows' kits, and the Catalogue check's own address.
	 *
	 * @param array<int, array{name: string, kit: Kit}> $kits The kits that read, by ID.
	 * @param string                                    $back The Catalogue check's address, where a failed reindex is
	 *                                                        started again by its own button.
	 */
	public function __construct( private array $kits, private string $back ) {}

	/**
	 * Findings as rows, in their order.
	 *
	 * @since 1.7.0
	 *
	 * @param list<CheckFinding> $found The findings.
	 * @return list<Row>
	 */
	public function of( array $found ): array {
		Owners::prime( array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ) );
		return array_map( $this->row( ... ), $found );
	}

	/**
	 * The label of the slot a finding names, as the kit's Slots card shows it, or its key where the kit has none.
	 *
	 * @since 1.7.0
	 *
	 * @param CheckFinding $finding The finding.
	 */
	public function slot( CheckFinding $finding ): string {
		if ( '' === $finding->slot ) {
			return '';
		}
		$label = isset( $this->kits[ $finding->kit ] ) ? $this->kits[ $finding->kit ]['kit']->slots->get( $finding->slot )?->label : null;
		return null === $label || '' === $label ? $finding->slot : $label;
	}

	/**
	 * A finding as a row.
	 *
	 * @param CheckFinding $finding The finding.
	 * @return Row
	 */
	private function row( CheckFinding $finding ): array {
		$build = 0 === $finding->kit ? '' : (string) get_edit_post_link( $finding->kit, 'raw' );
		$row   = $this->about( $finding, $build );
		// A preset that names a part no longer in its slot, or that no longer fits, is put right on the kit's Presets
		// card; one that names a part sold out, on the part's stock (#5).
		if ( CatalogueCheck::PRESET === $finding->code && 'part_sold_out' !== ( $finding->values['problem'] ?? '' ) && '' !== $build ) {
			$row['link'] = $build . '#cbuild-kit-presets';
		}
		$kit = 0 === $finding->kit ? '' : ( $this->kits[ $finding->kit ]['name'] ?? '' );
		if ( 0 !== $finding->kit && '' === $kit ) {
			// A kit that does not read has no name among those that do: its product's, and a link to its Build tab.
			$kit = get_the_title( $finding->kit );
			$row = array(
				'about' => __( 'The kit\'s Build tab', 'creative-skateboard-builder' ),
				'name'  => '',
				'sku'   => '',
				'link'  => $build . '#cbuild_build',
			);
		}
		return array(
			'kit'   => $kit,
			'about' => $row['about'],
			'name'  => '' === $row['name'] ? $row['about'] : $row['name'],
			'sku'   => $row['sku'],
			'link'  => $row['link'],
			'says'  => FindingSentence::of( $finding, $this->slot( $finding ) ),
			'part'  => $finding->part,
		);
	}

	/**
	 * What a finding is about, and where it is put right: its part, the part's ID where it is gone, the background
	 * work, or the kit's slots.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param string       $build   The kit's edit link, or ''.
	 * @return array{about: string, name: string, sku: string, link: string}
	 */
	private function about( CheckFinding $finding, string $build ): array {
		$product = 0 === $finding->part ? null : wc_get_product( $finding->part );
		if ( $product instanceof \WC_Product ) {
			// The page with no script names a part with its SKU in brackets; the kit's table, its SKU under its name. The
			// name is plain text, as the builder's cards read it: a variation's holds its title's curly quotes as
			// entities, which the table, printing text, showed as written (#243).
			$name = PlainText::of( $product->get_name() );
			$sku  = $product->get_sku();
			return array(
				'about' => '' === $sku ? $name : $name . ' (' . $sku . ')',
				'name'  => $name,
				'sku'   => $sku,
				'link'  => self::fixedAt( $finding, $product ),
			);
		}
		$row = array(
			'about' => '',
			'name'  => '',
			'sku'   => '',
			'link'  => '',
		);
		if ( 0 !== $finding->part ) {
			/* translators: %s: a product's ID. */
			$row['about'] = sprintf( __( 'Product %s', 'creative-skateboard-builder' ), (string) $finding->part );
		} elseif ( 0 === $finding->kit ) {
			$row['about'] = __( 'Background work', 'creative-skateboard-builder' );
			$row['link']  = array(
				// Started again from this page, by its own button.
				CatalogueCheck::REINDEX_FAILED => $this->back . '#cbuild-reindex',
				CatalogueCheck::IMPORT_FAILED  => ImportScreen::url(),
			)[ $finding->code ] ?? admin_url( self::FAILED_JOBS );
		} else {
			// A slot with no parts, or none in stock: what fills it is chosen on the kit's Slots card (the walkthrough's #6).
			$row['about'] = __( 'The kit\'s slots', 'creative-skateboard-builder' );
			$row['link']  = $build . '#cbuild-kit-slots';
		}
		return $row;
	}

	/**
	 * Where a finding about a part is put right: the field of its Part specs that fixes it, its stock, or the variation
	 * that holds them (the M15 walkthrough's #5, D-791). A variation is reached by its row; one kept out by its
	 * product's box, on the product's.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param \WC_Product  $product The part.
	 */
	private static function fixedAt( CheckFinding $finding, \WC_Product $product ): string {
		$owner = Owners::of( $product );
		$edit  = (string) get_edit_post_link( $owner, 'raw' );
		if ( CatalogueCheck::LOOK_SHARED === $finding->code ) {
			// The variations' own photos tell them apart: the first of them, on the Variations tab.
			$first = (int) strtok( $finding->values['parts'] ?? '', ', ' );
			return $edit . ( $first > 0 ? '#cbuild_variation_' . $first : '#cbuild_part_specs' );
		}
		if ( $owner !== $product->get_id() && PartsKeptOut::PRODUCT !== ( $finding->values['from'] ?? '' ) ) {
			return $edit . '#cbuild_variation_' . $product->get_id();
		}
		$reason = $finding->values['reason'] ?? '';
		return $edit . match ( true ) {
			CatalogueCheck::PRESET === $finding->code => '#cbuild_stock',
			CatalogueCheck::LAYER_MISSING === $finding->code => '#cbuild-spec-layer',
			CatalogueCheck::NOT_OFFERED === $finding->code => '#cbuild-spec-not-offered',
			PackFaces::FALLS_BACK === $finding->code => '#cbuild-spec-pack-wheels',
			in_array( $reason, array( StoredSpecs::TABLE_MISSING, StoredSpecs::SIZE_MISSING ), true ) => '#cbuild-spec-chart',
			'' !== $finding->spec => '#cbuild-spec-' . str_replace( '_', '-', $finding->spec ),
			default => '#cbuild_part_specs',
		};
	}
}
