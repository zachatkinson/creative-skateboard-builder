<?php
/**
 * What the Build tab says of what was not saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Labelled;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Service\AssemblyKeys;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Words\GuideWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Words the tab's refusals (D-895): a problem as a sentence that names its field, and that a section or a field of
 * the settings was not saved. Where each notice leads and where the admin kit's summary shows each are
 * `RefusalPlaces`' (the cohesion review's C-92, D-1232).
 *
 * @since 1.6.0
 */
final class Refusals {

	/**
	 * A problem as a sentence that names its field.
	 *
	 * @since 1.6.0
	 *
	 * @param array{document: string, code: string, path: string, values: array<string, string>} $problem The problem.
	 * @param array<string, array<mixed>|null>                                                   $shown   The kit's documents as the tab will show them.
	 */
	public static function problem( array $problem, array $shown ): string {
		$values = $problem['values'];
		$part   = (int) ( $values['part'] ?? 0 );
		return Sentences::kit(
			$problem['code'],
			self::named( $problem['document'], $problem['path'], $shown ),
			array(
				'preset'  => $values['preset'] ?? '',
				'slot'    => SlotLabel::of( $shown, $values['slot'] ?? '' ),
				'part'    => $part > 0 ? ( ChosenNames::products( array( $part ) )[ $part ] ?? '' ) : '',
				'rule'    => $values['rule'] ?? '',
				'message' => $values['message'] ?? '',
			)
		);
	}

	/**
	 * A problem's sentence without the field's name it starts with, for the admin kit's summary, which says the field's
	 * label before it (D-609). Every sentence of a kit's problems starts with the field's name and a colon, or names no
	 * field.
	 *
	 * @since 1.6.0
	 *
	 * @param array{document: string, code: string, path: string, values: array<string, string>} $problem The problem.
	 * @param array<string, array<mixed>|null>                                                   $shown   The kit's documents as the tab will show them.
	 */
	public static function said( array $problem, array $shown ): string {
		return Labelled::without( self::named( $problem['document'], $problem['path'], $shown ), self::problem( $problem, $shown ) );
	}

	/**
	 * That a section was not saved.
	 *
	 * @since 1.6.0
	 *
	 * @param string $document The document's name.
	 */
	public static function refused( string $document ): string {
		return match ( $document ) {
			Codes::SLOTS   => __( 'The kit\'s slots were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			Codes::RULES   => __( 'The kit\'s rules were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			Codes::PRESETS => __( 'The kit\'s presets were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			Codes::PICTURE => __( 'The kit\'s picture settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			Codes::LAYOUT  => __( 'The kit\'s layout was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			Codes::SETTINGS => __( 'Nothing on the kit\'s Layout and 3D view cards was saved, nor its width guide, wheel guide, slots\' questions or assembly time in business days. The Build tab shows them as you chose them, with what to put right.', 'creative-skateboard-builder' ),
			default            => __( 'The kit\'s assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * That one of the settings' fields was not saved, while the rest was (D-385).
	 *
	 * @since 1.6.0
	 *
	 * @param string $field The field's key in the settings.
	 */
	public static function refusedField( string $field ): string {
		return match ( $field ) {
			SettingsDocumentKeys::BUILDER_PAGE => __( 'The kit\'s Builder page was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			SettingsDocumentKeys::WIDTH_GUIDE  => __( 'The kit\'s width guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			SettingsDocumentKeys::WHEEL_GUIDE  => __( 'The kit\'s wheel guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			SettingsDocumentKeys::LEAD_DAYS    => __( 'The kit\'s assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			SettingsDocumentKeys::SLOT_QUESTIONS => __( 'The slots\' questions were not saved. The Build tab shows them as you typed them.', 'creative-skateboard-builder' ),
			CommonWidth::KEY => __( 'The kit\'s most common adult width was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			// A field the editor never refuses alone: the sentence for the whole settings is true of it.
			default        => self::refused( Codes::SETTINGS ),
		};
	}

	/**
	 * As `RefusalPlaces::first()` says it.
	 *
	 * @since 1.6.0
	 * @api The previous release calls it from outside the class, which its container is checked for (D-208, D-1271).
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	public static function first( string $document, array $problems ): string {
		return RefusalPlaces::first( $document, $problems );
	}

	/**
	 * A field's name as the notices say it: where it is, then its label.
	 *
	 * @param string                           $document The document's name.
	 * @param string                           $path     The field's path in the document.
	 * @param array<string, array<mixed>|null> $shown    The kit's documents as the tab will show them.
	 */
	private static function named( string $document, string $path, array $shown ): string {
		$found = array();
		if ( 1 === preg_match( '/\Awheel_guide\.([a-z]+)\.(from|to)\z/', $path, $found ) && null !== RidingStyle::tryFrom( $found[1] ) ) {
			$label = WheelGuideCard::label( $found[2] );
			/* translators: 1: a riding style, such as Street. 2: a field's label, such as Smallest wheel. */
			return sprintf( __( 'Wheel guide, %1$s, %2$s', 'creative-skateboard-builder' ), GuideWords::style( RidingStyle::from( $found[1] ) ), $label );
		}
		if ( 1 === preg_match( '/\Awidth_guide\.rows\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			return self::widthRow( (int) $found[1], $found[2] );
		}
		if ( 1 === preg_match( '/\A(slots|presets)\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			$at    = (int) $found[2];
			$field = (string) preg_replace( '/\[\d+\].*\z/', '', $found[3] );
			if ( 'presets' === $found[1] ) {
				return self::preset( $at, str_starts_with( $field, 'picks.' ) ? SlotLabel::of( $shown, substr( $field, 6 ) ) : ( self::labels()[ $field ] ?? '' ) );
			}
			return self::slot( $at, Cards::text( Cards::rows( $shown[ $document ] ?? null, $found[1] )[ $at ] ?? array(), 'label' ), self::labels()[ $field ] ?? '' );
		}
		if ( 1 === preg_match( '/\A(' . implode( '|', RuleKeys::all() ) . ')\.(.+)\z/', $path, $found ) ) {
			$field = (string) preg_replace( '/\Arisers\[\d+\]\./', '', $found[2] );
			/* translators: 1: a rule's name, such as Wheels clear the trucks. 2: a setting's label. */
			return sprintf( _x( '%1$s, %2$s', 'a rule and one of its settings', 'creative-skateboard-builder' ), Rules::name( $found[1] ), self::labels()[ $field ] ?? $found[2] );
		}
		return self::labels()[ $path ] ?? CardTitles::of( $document );
	}

	/**
	 * A row of the width guide's name, with its field's where it has one.
	 *
	 * @param int    $at    The row's place.
	 * @param string $field The field's key in the row.
	 */
	private static function widthRow( int $at, string $field ): string {
		$label = in_array( $field, array( 'shoe', 'from', 'to' ), true ) ? WidthGuideCard::label( $field ) : '';
		if ( '' === $label ) {
			/* translators: %s: a row's number in the width guide, 1 to 12. */
			return sprintf( __( 'Width guide, row %s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) );
		}
		/* translators: 1: a row's number in the width guide, 1 to 12. 2: a field's label, such as Shoe size. */
		return sprintf( __( 'Width guide, row %1$s, %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ), $label );
	}

	/**
	 * A preset's name in a notice, with its field's or its slot's where it has one.
	 *
	 * @param int    $at    The preset's place.
	 * @param string $label The field's label, or the slot's.
	 */
	private static function preset( int $at, string $label ): string {
		if ( '' === $label ) {
			return PresetLegend::of( $at );
		}
		/* translators: 1: a preset's number. 2: a field's label, such as Name, or a slot's, such as Trucks. */
		return sprintf( __( 'Preset %1$s, %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ), $label );
	}

	/**
	 * A slot's name in a notice: its label, or its place where it has none, with its field's where it has one.
	 *
	 * @param int    $at    The slot's place.
	 * @param string $slot  The slot's label.
	 * @param string $label The field's label.
	 */
	private static function slot( int $at, string $slot, string $label ): string {
		if ( '' === $slot ) {
			if ( '' === $label ) {
				/* translators: %s: a slot's place in the list. */
				return sprintf( __( 'Slot %s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ) );
			}
			/* translators: 1: a slot's place in the list. 2: a field's label, such as Units per build. */
			return sprintf( __( 'Slot %1$s, %2$s', 'creative-skateboard-builder' ), PlainNumber::of( $at + 1 ), $label );
		}
		if ( '' === $label ) {
			/* translators: %s: a slot's label, such as Trucks. */
			return sprintf( __( 'The %s slot', 'creative-skateboard-builder' ), $slot );
		}
		/* translators: 1: a slot's label, such as Trucks. 2: a field's label, such as Units per build. */
		return sprintf( __( 'The %1$s slot, %2$s', 'creative-skateboard-builder' ), $slot, $label );
	}

	/**
	 * Each field's label as the notices say it, by its path in its document.
	 *
	 * @return array<string, string>
	 */
	private static function labels(): array {
		$slots    = array( 'key', 'label', 'help', 'question', 'units', 'default', 'sources.categories', 'sources.brands', 'sources.products', 'sources.attributes' );
		$rules    = array( 'range_tolerance', 'axle_fit', 'axle_warn', 'limits.low', 'limits.mid', 'limits.high', 'over', 'riser' );
		$assembly = array( AssemblyKeys::FEE, AssemblyKeys::LEAD_TIME, SettingsDocumentKeys::LEAD_DAYS, AssemblyKeys::RETURNS_NOTICE, 'assembly' );
		$layout   = array( 'start_button', 'swaps', 'stage_side', 'board_size', 'search', 'motion' );
		$switches = array( ...Switches::ids(), 'view_3d' );
		$three    = ThreeCard::ids();
		return array_combine( $slots, array_map( array( ControlLabels::class, 'slot' ), $slots ) )
			+ array_combine( $rules, array_map( array( ControlLabels::class, 'rule' ), $rules ) )
			+ array_combine( $assembly, array_map( array( AssemblyFields::class, 'label' ), $assembly ) )
			+ array_combine( $layout, array_map( array( Layout::class, 'label' ), $layout ) )
			+ array_combine( $switches, array_map( array( Switches::class, 'label' ), $switches ) )
			+ array_combine( $three, array_map( array( ThreeCard::class, 'label' ), $three ) )
			+ array(
				'name'                             => ControlLabels::preset( 'name' ),
				'description'                      => ControlLabels::preset( 'description' ),
				// A preset's photo, as its field is labelled (the 1.11.0 audit's ALL-A-13, D-3320).
				'image'                            => ControlLabels::preset( 'photo' ),
				'show_presets'                     => ControlLabels::preset( 'show_presets' ),
				'wheelbase'                        => ControlLabels::picture( 'wheelbase' ),
				SettingsDocumentKeys::BUILDER_PAGE => ControlLabels::page(),
				SettingsDocumentKeys::WIDTH_GUIDE  => WidthGuideCard::title(),
				SettingsDocumentKeys::WIDTH_GUIDE . '.rows' => WidthGuideCard::title(),
				SettingsDocumentKeys::WIDTH_GUIDE . '.shown' => WidthGuideCard::label( SettingsDocumentKeys::WIDTH_GUIDE . '.shown' ),
				CommonWidth::KEY                   => WidthGuideCard::label( CommonWidth::KEY ),
				SettingsDocumentKeys::WHEEL_GUIDE  => WheelGuideCard::title(),
				SettingsDocumentKeys::WHEEL_GUIDE . '.rows' => WheelGuideCard::title(),
			);
	}
}
