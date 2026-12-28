<?php
/**
 * A finding of the Catalogue check as a sentence, with what fixes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\IdList;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Admin\SlotName;
use CreativeBranding\SkateboardBuilder\Admin\SpecByName;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\AnyValueFindings;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\UnreadKitWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says a finding of the Catalogue check: what is wrong, then what fixes it, each sentence whole (the 1.6.0 audit's
 * S11-9, D-1191). A slot is named by its label where the caller knows it, as the kit's Slots card shows it, and by its
 * key where not (the M15 walkthrough's #6); a code with no sentence is said as itself.
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `Sentences::finding()`.
 */
final class FindingSentence {

	/**
	 * The finding as a sentence.
	 *
	 * @since 1.7.0
	 *
	 * @param CheckFinding $finding   The finding.
	 * @param string       $slotLabel The label of the slot it names, where known; its key is said otherwise.
	 */
	public static function of( CheckFinding $finding, string $slotLabel = '' ): string {
		$slot = SlotName::of( $slotLabel, $finding->slot );
		return match ( $finding->code ) {
			CatalogueCheck::DISAGREE, CatalogueCheck::UNREAD => self::sources( $finding ),
			CatalogueCheck::REINDEX_FAILED, CatalogueCheck::IMPORT_FAILED, CatalogueCheck::JOBS_FAILED, CatalogueCheck::KIT_UNREAD => self::work( $finding ),
			CatalogueCheck::SLOT_EMPTY, CatalogueCheck::SLOT_NO_STOCK, CatalogueCheck::SPEC_MISSING, CatalogueCheck::LAYER_MISSING, CatalogueCheck::LOOK_SHARED => self::slot( $finding, $slot ),
			CatalogueCheck::ASSUMED => self::assumed( $finding ),
			CatalogueCheck::NOT_OFFERED => self::keptOut( $finding ),
			AnyValueFindings::CODE => self::takesAny( $finding ),
			CatalogueCheck::PRESET => self::preset( $finding, $slot ),
			PackFaces::FALLS_BACK => __( 'The 3D view finds no face for each wheel in the wheels it lists, its gallery or its own photo, so it draws the pack\'s wheels with plain faces. List published wheels with face-on photos on its Part specs. Or tick Mixed pack, then add four photos to its gallery, one of each wheel, or give it a product photo of all four, face-on, in a square or a row.', 'creative-skateboard-builder' ),
			WheelFaceFindings::REFUSED => FaceSentence::of( $finding ),
			default => $finding->code,
		};
	}

	/**
	 * What the sources of a part's spec say: two that disagree, or one that cannot be read.
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function sources( CheckFinding $finding ): string {
		$spec   = SpecByName::label( $finding->spec );
		$values = $finding->values;
		$value  = static fn( string $name ): string => '' === ( $values[ $name ] ?? '' ) ? '' : SpecByName::value( $finding->spec, $values[ $name ] );
		$source = static fn( string $name ): string => Labels::source( Origin::tryFrom( $values[ $name ] ?? '' ) ?? Origin::Field );
		// A value left out is not named, so no sentence has a hole (the 1.11.0 release audit's ALL-K2-8).
		if ( CatalogueCheck::DISAGREE === $finding->code && in_array( '', array( $value( 'kept' ), $value( 'other' ) ), true ) ) {
			/* translators: %s: a spec's name. */
			return sprintf( __( '%s: two sources disagree. Correct the one that is wrong, or clear it.', 'creative-skateboard-builder' ), $spec );
		}
		if ( CatalogueCheck::DISAGREE === $finding->code ) {
			/* translators: 1: a spec's name. 2: a source, such as "The maker's chart". 3: a value. 4: another source. 5: its value. */
			return sprintf( __( '%1$s: two sources disagree. %2$s says %3$s, which is used. %4$s says %5$s. Correct the one that is wrong, or clear it.', 'creative-skateboard-builder' ), $spec, $source( 'kept_from' ), $value( 'kept' ), $source( 'other_from' ), $value( 'other' ) );
		}
		if ( StoredSpecs::TABLE_MISSING === ( $values['reason'] ?? '' ) ) {
			return __( 'It names a maker\'s chart that is no longer there. Choose another on its Part specs.', 'creative-skateboard-builder' );
		}
		if ( StoredSpecs::SIZE_MISSING === ( $values['reason'] ?? '' ) && '' === ( $values['text'] ?? '' ) ) {
			return __( 'It names a size its maker\'s chart does not have. Choose another size on its Part specs, or add the size to the chart under Spec tables.', 'creative-skateboard-builder' );
		}
		if ( StoredSpecs::SIZE_MISSING === ( $values['reason'] ?? '' ) ) {
			/* translators: %s: a size in a maker's chart. */
			return sprintf( __( 'It names the size "%s", which its maker\'s chart does not have. Choose another size on its Part specs, or add this one to the chart under Spec tables.', 'creative-skateboard-builder' ), $values['text'] ?? '' );
		}
		if ( '' === ( $values['text'] ?? '' ) ) {
			/* translators: 1: a spec's name. 2: a source. */
			return sprintf( __( '%1$s: %2$s holds a value that cannot be read. Correct it there.', 'creative-skateboard-builder' ), $spec, $source( 'from' ) );
		}
		/* translators: 1: a spec's name. 2: a source. 3: what the source holds. */
		return sprintf( __( '%1$s: %2$s holds "%3$s", which cannot be read as a value. Correct it there.', 'creative-skateboard-builder' ), $spec, $source( 'from' ), $values['text'] ?? '' );
	}

	/**
	 * Work that failed, or a kit that does not read.
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function work( CheckFinding $finding ): string {
		$count = (int) ( $finding->values['count'] ?? '0' );
		return match ( $finding->code ) {
			/* translators: %s: how many failures stop it, such as 5. */
			CatalogueCheck::REINDEX_FAILED => sprintf( _n( 'Reading every part again stopped after %1$s failure. Start it again with "%2$s" on this page; WooCommerce > Status > Logs has the reason.', 'Reading every part again stopped after %1$s failures. Start it again with "%2$s" on this page; WooCommerce > Status > Logs has the reason.', ReindexState::MAX_FAILURES, 'creative-skateboard-builder' ), number_format_i18n( ReindexState::MAX_FAILURES ), ReindexButton::label() ),
			CatalogueCheck::IMPORT_FAILED => __( 'The last specs import stopped before its end. Import the file again; WooCommerce > Status > Logs has the reason.', 'creative-skateboard-builder' ),
			CatalogueCheck::JOBS_FAILED => 0 === $count
				? sprintf( /* translators: %s: the Catalogue check's button, Read every part again. */ __( 'Background jobs of the builder have failed. Find the reason in WooCommerce > Status > Logs, then use "%s" on this page.', 'creative-skateboard-builder' ), ReindexButton::label() )
				: /* translators: 1: a number of jobs. 2: the Catalogue check's button, Read every part again. */ sprintf( _n( '%1$s background job of the builder has failed. Find the reason in WooCommerce > Status > Logs, then use "%2$s" on this page.', '%1$s background jobs of the builder have failed. Find the reason in WooCommerce > Status > Logs, then use "%2$s" on this page.', $count, 'creative-skateboard-builder' ), number_format_i18n( $count ), ReindexButton::label() ),
			default => UnreadKitWords::sentence(),
		};
	}

	/**
	 * What a kit's slot, or a part in it, lacks.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param string       $slot    The slot's label, or its key.
	 */
	private static function slot( CheckFinding $finding, string $slot ): string {
		$spec = SpecByName::label( $finding->spec );
		return match ( $finding->code ) {
			/* translators: %s: a slot's label, such as Trucks. */
			CatalogueCheck::SLOT_EMPTY => sprintf( __( 'The slot "%s" has no parts. Give it a category with parts in it, on the kit\'s Build tab under Slots.', 'creative-skateboard-builder' ), $slot ),
			/* translators: %s: a slot's label, such as Trucks. */
			CatalogueCheck::SLOT_NO_STOCK => sprintf( __( 'The slot "%s" has nothing in stock. Restock one of its parts, or give the slot more on the kit\'s Build tab under Slots.', 'creative-skateboard-builder' ), $slot ),
			/* translators: 1: a spec's name. 2: a slot's label. */
			CatalogueCheck::SPEC_MISSING => sprintf( __( '%1$s is missing, so the part is not offered in the slot "%2$s". Fill it in on its Part specs.', 'creative-skateboard-builder' ), $spec, $slot ),
			/* translators: %s: a slot's label, such as Trucks. */
			CatalogueCheck::LAYER_MISSING => sprintf( __( 'It has no layer image, so the picture shows its labelled photo in the slot "%s". Add one on its Part specs, under Picture.', 'creative-skateboard-builder' ), $slot ),
			/* translators: 1: a list of variations' IDs, such as 11, 12. 2: a slot's label, such as Deck. */
			default => sprintf( __( 'Its variations %1$s share a photo, so the builder shows them as one card in the slot "%2$s" and asks for the rest after the pick. To show each as a card of its own, give each its own photo.', 'creative-skateboard-builder' ), IdList::of( $finding->values['parts'] ?? '' ), $slot ),
		};
	}

	/**
	 * A part's sizes the builder or the 3D view assumed: two or more said as a list in the plugin's own words (D-460),
	 * one as itself, the screen's one row a part (F52, D-633).
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function assumed( CheckFinding $finding ): string {
		$spec  = SpecByName::label( $finding->spec );
		$names = array();
		foreach ( explode( ',', $finding->values['specs'] ?? '' ) as $name ) {
			if ( '' !== $name ) {
				$names[] = SpecByName::label( $name );
			}
		}
		$scene = CatalogueCheck::SCENE_ASSUMED === ( $finding->values['note'] ?? '' );
		if ( $scene && count( $names ) > 1 ) {
			/* translators: %s: two or more specs' names, such as Nose length, Tail length and Concave depth. */
			return sprintf( __( '%s are not filled in, so the 3D view draws the usual ones. The part is still offered. Fill them in on its Part specs to draw it as it is.', 'creative-skateboard-builder' ), ListWords::joined( $names ) );
		}
		if ( $scene ) {
			/* translators: %s: a spec's name, such as Nose length. */
			return sprintf( __( '%s is not filled in, so the 3D view draws the usual one. The part is still offered. Fill it in on its Part specs to draw it as it is.', 'creative-skateboard-builder' ), $spec );
		}
		/* translators: %s: a spec's name. */
		return sprintf( __( '%s is not filled in, so the builder assumes the usual one. Fill it in on its Part specs where the usual one is wrong.', 'creative-skateboard-builder' ), $spec );
	}

	/**
	 * A part the shop keeps out of the builder, itself or through its product.
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function keptOut( CheckFinding $finding ): string {
		return PartsKeptOut::PRODUCT === ( $finding->values['from'] ?? '' )
			? __( 'Not offered in the builder is ticked on its product\'s Part specs, so no kit offers it or the product\'s other variations. Untick it there to offer them.', 'creative-skateboard-builder' )
			: __( 'Not offered in the builder is ticked on its Part specs, so no kit offers it. Untick it there to offer it.', 'creative-skateboard-builder' );
	}

	/**
	 * A variation set to "Any" of one or more attributes (the 1.9.0 audit's ALL-E3, D-2377).
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function takesAny( CheckFinding $finding ): string {
		$names = explode( "\n", $finding->values['attributes'] ?? '' );
		return sprintf(
			/* translators: %s: one or more attributes' names, such as "Size" or "Size and Colour". */
			_n(
				'%s is set to Any on its product\'s Variations tab, and the cart needs a value of its own, so no kit offers it. Choose its value there to offer it.',
				'%s are set to Any on its product\'s Variations tab, and the cart needs a value of its own, so no kit offers it. Choose its values there to offer it.',
				count( $names ),
				'creative-skateboard-builder'
			),
			ListWords::joined( $names )
		);
	}

	/**
	 * What keeps a preset from the cart.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param string       $slot    The slot's label, or its key.
	 */
	private static function preset( CheckFinding $finding, string $slot ): string {
		$name = $finding->values['preset'] ?? '';
		if ( '' === $name ) {
			// A preset with no name is not named, so the sentence has no hole (the 1.11.0 release audit's ALL-K2-8).
			$problems = array(
				/* translators: %s: a slot's label. */
				Problem::PartNotInSlot->value => __( 'A preset names it for the slot "%s", and it is not one of that slot\'s parts now. Choose another on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' ),
				/* translators: %s: a slot's label. */
				Problem::PartSoldOut->value   => __( 'A preset names it for the slot "%s", and it is sold out. Restock it, or choose another on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' ),
			);
			/* translators: %s: a slot's label. */
			$fits = __( 'A preset names it for the slot "%s", and it no longer fits the preset\'s other parts. Choose parts that fit on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' );
			return sprintf( $problems[ $finding->values['problem'] ?? '' ] ?? $fits, $slot );
		}
		$problems = array(
			/* translators: 1: a preset's name. 2: a slot's label. */
			Problem::PartNotInSlot->value => __( 'The preset "%1$s" names it for the slot "%2$s", and it is not one of that slot\'s parts now. Choose another on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' ),
			/* translators: 1: a preset's name. 2: a slot's label. */
			Problem::PartSoldOut->value   => __( 'The preset "%1$s" names it for the slot "%2$s", and it is sold out. Restock it, or choose another on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' ),
		);
		/* translators: 1: a preset's name. 2: a slot's label. */
		$fits = __( 'The preset "%1$s" names it for the slot "%2$s", and it no longer fits the preset\'s other parts. Choose parts that fit on the kit\'s Build tab under Presets.', 'creative-skateboard-builder' );
		return sprintf( $problems[ $finding->values['problem'] ?? '' ] ?? $fits, $name, $slot );
	}
}
