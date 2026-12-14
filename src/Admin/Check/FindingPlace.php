<?php
/**
 * Where the Catalogue check sends a finding to be put right.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PackForm;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelFields;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelPlaces;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\StockPlace;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a finding is about and the place that fixes it, from plain values: FindingRows reads the part through
 * WooCommerce's CRUD and asks this, so the choosing is unit tested apart from the product (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `FindingRows::about()` and `::fixedAt()`.
 */
final class FindingPlace {

	/**
	 * Failed background work is seen on Action Scheduler's list of failed jobs, where it names no page of its own.
	 */
	private const string FAILED_JOBS = 'admin.php?page=wc-status&tab=action-scheduler&status=failed';

	/**
	 * A part's row: its name with its SKU in brackets on the page with no script, its name and SKU apart in the kit's
	 * table, and where it is put right.
	 *
	 * @since 1.9.0
	 *
	 * @param string $name The part's name, as plain text.
	 * @param string $sku  The part's SKU, or ''.
	 * @param string $link Where it is put right.
	 * @return array{about: string, name: string, sku: string, link: string}
	 */
	public static function named( string $name, string $sku, string $link ): array {
		return array(
			/* translators: 1: a part's name. 2: its SKU. */
			'about' => '' === $sku ? $name : sprintf( _x( '%1$s (%2$s)', 'a part\'s name and its SKU', 'creative-skateboard-builder' ), $name, $sku ),
			'name'  => $name,
			'sku'   => $sku,
			'link'  => $link,
		);
	}

	/**
	 * The anchor on the part's edit screen that fixes a finding about it: the field of its Part specs, its stock, or
	 * the variation that holds them (the M15 walkthrough's #5, D-791). A variation is reached by its row; one kept out
	 * by its product's box, on the product's.
	 *
	 * @since 1.9.0
	 *
	 * @param CheckFinding $finding The finding.
	 * @param int          $owner   The product whose screen edits the part: the part's own, or its parent's.
	 * @param int          $part    The part.
	 */
	public static function anchor( CheckFinding $finding, int $owner, int $part ): string {
		if ( CatalogueCheck::LOOK_SHARED === $finding->code ) {
			// The variations' own photos tell them apart: the first of them, on the Variations tab.
			$first = (int) strtok( $finding->values['parts'] ?? '', ', ' );
			return '#' . ( $first > 0 ? PanelPlaces::variation( $first ) : PanelPlaces::PANEL );
		}
		if ( $owner !== $part && PartsKeptOut::PRODUCT !== ( $finding->values['from'] ?? '' ) ) {
			return '#' . PanelPlaces::variation( $part );
		}
		$reason = $finding->values['reason'] ?? '';
		// Each field by the ID its panel draws it with (COH-B-10, D-2345).
		$inputs = Inputs::product();
		return match ( true ) {
			CatalogueCheck::PRESET === $finding->code => '#' . StockPlace::ANCHOR,
			CatalogueCheck::LAYER_MISSING === $finding->code => '#' . $inputs->id( PanelFields::LAYER ),
			CatalogueCheck::NOT_OFFERED === $finding->code => '#' . $inputs->id( PanelFields::NOT_OFFERED ),
			PackFaces::FALLS_BACK === $finding->code => '#' . $inputs->id( PackForm::WHEELS ),
			// The product's featured photo, in its box on the product's screen (#266, D-2197).
			WheelFaceFindings::REFUSED === $finding->code => '#postimagediv',
			in_array( $reason, array( StoredSpecs::TABLE_MISSING, StoredSpecs::SIZE_MISSING ), true ) => '#' . $inputs->id( PanelFields::TABLE ),
			'' !== $finding->spec => '#' . $inputs->id( $finding->spec ),
			default => '#' . PanelPlaces::PANEL,
		};
	}

	/**
	 * A finding with no product that reads: the part's ID where it is gone, the background work, or the kit's slots.
	 *
	 * @since 1.9.0
	 *
	 * @param CheckFinding $finding The finding.
	 * @param string       $build   The kit's edit link, or ''.
	 * @param string       $back    The Catalogue check's address, where a failed reindex is started again.
	 * @return array{about: string, name: string, sku: string, link: string}
	 */
	public static function unread( CheckFinding $finding, string $build, string $back ): array {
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
				CatalogueCheck::REINDEX_FAILED => $back . '#cbuild-reindex',
				CatalogueCheck::IMPORT_FAILED  => ImportScreen::url(),
			)[ $finding->code ] ?? admin_url( self::FAILED_JOBS );
		} else {
			// A slot with no parts, or none in stock: what fills it is chosen on the kit's Slots card (the walkthrough's #6).
			$row['about'] = __( 'The kit\'s slots', 'creative-skateboard-builder' );
			$row['link']  = $build . '#' . Cards::IDS . '-' . Codes::SLOTS;
		}
		return $row;
	}
}
