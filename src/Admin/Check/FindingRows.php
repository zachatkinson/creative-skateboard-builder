<?php
/**
 * The Catalogue check's findings as rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\RefusalPlaces;
use CreativeBranding\SkateboardBuilder\Admin\SlotName;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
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
	 * Each finding's row, once built: the page asks for a finding's row for its list and again for the kit's table (the
	 * 1.10.0 audit's ALL-A-6, D-3025). Kept by the finding itself, so a finding let go lets its row go.
	 *
	 * @var \WeakMap<CheckFinding, Row>|null
	 */
	private ?\WeakMap $built = null;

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
		return array_map( $this->once( ... ), $found );
	}

	/**
	 * A finding's row, built the first time it is asked for.
	 *
	 * @param CheckFinding $finding The finding.
	 * @return Row
	 */
	private function once( CheckFinding $finding ): array {
		$this->built ??= new \WeakMap();
		if ( ! isset( $this->built[ $finding ] ) ) {
			$this->built[ $finding ] = $this->row( $finding );
		}
		return $this->built[ $finding ];
	}

	/**
	 * The label of the slot a finding names, as the kit's Slots card shows it, or its key where the kit has none.
	 *
	 * @since 1.7.0
	 *
	 * @param CheckFinding $finding The finding.
	 */
	public function slot( CheckFinding $finding ): string {
		$label = isset( $this->kits[ $finding->kit ] ) ? $this->kits[ $finding->kit ]['kit']->slots->get( $finding->slot )?->label : null;
		return SlotName::of( $label, $finding->slot );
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
		if ( CatalogueCheck::PRESET === $finding->code && Problem::PartSoldOut->value !== ( $finding->values['problem'] ?? '' ) && '' !== $build ) {
			$row['link'] = $build . '#' . RefusalPlaces::section( Codes::PRESETS );
			if ( 0 === $finding->part ) {
				// With no part to name, the words name where the link leads, as FindingPlace's name the Slots card (the
				// 1.11.0 release audit's ALL-K2-2).
				$row['about'] = __( 'The kit\'s presets', 'creative-skateboard-builder' );
				$row['name']  = '';
			}
		}
		$kit = $this->kits[ $finding->kit ]['name'] ?? '';
		if ( 0 !== $finding->kit && '' === $kit ) {
			// A kit that does not read has no name among those that do: its product's, and a link to its Build tab.
			// Plain, as a kit that reads is named (`get_name()`): the title's filters write entities, and the rows are JSON
			// (the 1.10.0 audit's ALL-A-5, D-2984).
			$kit = PlainText::of( get_the_title( $finding->kit ) );
			$row = array(
				'about' => __( 'The kit\'s Build tab', 'creative-skateboard-builder' ),
				'name'  => '',
				'sku'   => '',
				'link'  => $build . '#' . BuildTab::PANEL,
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
	 * What a finding is about, and where it is put right: its part, read through WooCommerce's CRUD, or what
	 * FindingPlace says of a finding with no product that reads.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param string       $build   The kit's edit link, or ''.
	 * @return array{about: string, name: string, sku: string, link: string}
	 */
	private function about( CheckFinding $finding, string $build ): array {
		$product = 0 === $finding->part ? null : wc_get_product( $finding->part );
		if ( ! $product instanceof \WC_Product ) {
			return FindingPlace::unread( $finding, $build, $this->back );
		}
		// The name is plain text, as the builder's cards read it: a variation's holds its title's curly quotes as
		// entities, which the table, printing text, showed as written (#243).
		$owner = Owners::of( $product );
		return FindingPlace::named(
			PlainText::of( $product->get_name() ),
			$product->get_sku(),
			(string) get_edit_post_link( $owner, 'raw' ) . FindingPlace::anchor( $finding, $owner, $product->get_id() )
		);
	}
}
