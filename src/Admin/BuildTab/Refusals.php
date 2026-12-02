<?php
/**
 * What the Build tab says of what was not saved.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;
use CreativeBranding\SkateboardBuilder\Domain\Guide\RidingStyle;
use CreativeBranding\SkateboardBuilder\Front\Words;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;
use WC_Admin_Meta_Boxes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The tab's refusal wording (D-895): a problem as a sentence that names its field, that a section or a field of the
 * settings was not saved, where each notice leads, and where the admin kit's summary shows each.
 *
 * @since 1.6.0
 */
final class Refusals {

	/**
	 * The switches a notice names by their own labels (`Switches::label()`).
	 */
	private const SWITCHES = array( 'guide', 'picks', 'ratings', 'board_view', 'tricks', 'ar', 'save_build', 'build_link' );

	/**
	 * What was not saved, each on the field of the form that holds it: the field whose control it names, or the list
	 * or the part the server drew that the control is in, or for a whole section the section's first field. The field's
	 * own control is named by its sentence without the field's name, which the summary says itself; anything deeper,
	 * such as a row of a list, keeps its whole sentence (D-609).
	 *
	 * @since 1.6.0
	 *
	 * @param Form                                                   $form The form, as yet with none.
	 * @param list<array{field: string, text: string, said: string}> $kept What was not saved, as the tab read it.
	 */
	public static function onForm( Form $form, array $kept ): Errors {
		$homes = array();
		foreach ( $form->ids() as $field ) {
			$control = $form->control( $field );
			if ( null !== $control ) {
				$homes[ $control ] = $field;
			}
		}
		// The lists and the sections, by the start their controls share.
		$homes += array(
			Cards::IDS . '-rules-r3-risers'           => 'r3_risers',
			Cards::IDS . '-picture-layers'            => 'layers',
			Cards::IDS . '-' . Cards::GUIDE . '-rows' => 'guide_rows',
			Cards::IDS . '-' . Cards::GUIDE           => 'guide_shown',
			Cards::IDS . '-' . Cards::WHEELS          => 'wheels_' . RidingStyle::Street->value . '_from',
			Cards::IDS . '-' . KitEditor::RULES       => 'r1_on',
			Cards::IDS . '-' . KitEditor::ASSEMBLY    => 'default_on',
			Cards::IDS . '-' . KitEditor::PICTURE     => 'layers',
			Cards::IDS . '-' . KitEditor::LAYOUT      => 'stage_side',
			Cards::IDS . '-' . KitEditor::SETTINGS    => 'stage_side',
		);
		$errors = Errors::none();
		foreach ( $kept as $problem ) {
			$best = '';
			foreach ( array_keys( $homes ) as $control ) {
				if ( ( $problem['field'] === $control || str_starts_with( $problem['field'], $control . '-' ) ) && strlen( $control ) > strlen( $best ) ) {
					$best = $control;
				}
			}
			if ( '' !== $best ) {
				$errors = $errors->with( $homes[ $best ], $problem['field'] === $best ? $problem['said'] : $problem['text'] );
			}
		}
		return $errors;
	}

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
				'slot'    => Cards::slotLabel( $shown, $values['slot'] ?? '' ),
				'part'    => $part > 0 ? ( Cards::products( array( $part ) )[ $part ] ?? '' ) : '',
				'rule'    => strtoupper( $values['rule'] ?? '' ),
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
		$named = self::named( $problem['document'], $problem['path'], $shown );
		$text  = self::problem( $problem, $shown );
		if ( ! str_starts_with( $text, $named ) ) {
			return $text;
		}
		// The colon, after a no-break space in French.
		return (string) preg_replace( '/\A[\s\x{00A0}]*:\s*/u', '', substr( $text, strlen( $named ) ) );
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
			KitEditor::SLOTS   => __( 'The kit\'s slots were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::RULES   => __( 'The kit\'s rules were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::PRESETS => __( 'The kit\'s presets were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::PICTURE => __( 'The kit\'s picture settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::LAYOUT  => __( 'The kit\'s layout was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			KitEditor::SETTINGS => __( 'The kit\'s Builder page, the button on its parts\' pages, its width guide and its assembly time in business days were not saved. The Build tab shows them as you chose them, with what to put right.', 'creative-skateboard-builder' ),
			default            => __( 'The kit\'s assembly settings were not saved. The Build tab shows them as you typed them, with what to put right.', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * The settings' fields refused, each with the path of its first problem (D-385).
	 *
	 * @since 1.6.0
	 *
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 * @return array<string, string>
	 */
	public static function refusedFields( array $problems ): array {
		$fields = array();
		foreach ( $problems as $problem ) {
			if ( KitEditor::SETTINGS === $problem['document'] ) {
				$fields[ KitEditor::fieldOf( $problem['path'] ) ] ??= $problem['path'];
			}
		}
		return $fields;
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
			'builder_page' => __( 'The kit\'s Builder page was not saved. The Build tab shows it as you chose it, with what to put right.', 'creative-skateboard-builder' ),
			'width_guide'  => __( 'The kit\'s width guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'wheel_guide'  => __( 'The kit\'s wheel guide was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'lead_days'    => __( 'The kit\'s assembly time in business days was not saved. The Build tab shows it as you typed it, with what to put right.', 'creative-skateboard-builder' ),
			'slot_questions' => __( 'The slots\' questions were not saved. The Build tab shows them as you typed them.', 'creative-skateboard-builder' ),
			// A field the editor never refuses alone: the sentence for the whole settings is true of it.
			default        => self::refused( KitEditor::SETTINGS ),
		};
	}

	/**
	 * The section a document's notice leads to. The settings document (D-354) is shown in three: the Width guide where
	 * each of its problems is the guide's, Assembly where each is the assembly time's (#142), and Layout otherwise.
	 *
	 * @since 1.6.0
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	public static function section( string $document, array $problems = array() ): string {
		if ( KitEditor::SETTINGS !== $document ) {
			return Cards::IDS . '-' . $document;
		}
		$paths = array_column( array_filter( $problems, static fn( array $problem ): bool => KitEditor::SETTINGS === $problem['document'] ), 'path' );
		$homes = array_unique( array_map( static fn( string $path ): string => Cards::home( Cards::id( KitEditor::SETTINGS, $path ) ), $paths ) );
		return Cards::IDS . '-' . ( 1 === count( $homes ) ? $homes[ array_key_first( $homes ) ] : KitEditor::LAYOUT );
	}

	/**
	 * Where a section's notice leads: its first refused field, which the tab shows as typed (the walkthrough of M15,
	 * finding 7; D-772), or the section where none is named. The section itself is the server's, behind the admin kit,
	 * and a link to it led nowhere.
	 *
	 * @since 1.6.0
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	public static function first( string $document, array $problems ): string {
		foreach ( $problems as $problem ) {
			if ( $document === $problem['document'] ) {
				return Cards::id( $document, $problem['path'] );
			}
		}
		return self::section( $document, $problems );
	}

	/**
	 * A notice after the save, which leads to its field.
	 *
	 * @since 1.6.0
	 *
	 * @param string $field The field's ID.
	 * @param string $text  The sentence.
	 */
	public static function notice( string $field, string $text ): void {
		// WooCommerce prints its notices through wp_kses_post(), and what was typed is in these.
		WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $text ) ) );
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
			$label = 'from' === $found[2] ? __( 'Smallest wheel', 'creative-skateboard-builder' ) : __( 'Largest wheel', 'creative-skateboard-builder' );
			/* translators: 1: a riding style, such as Street. 2: a field's label, such as Smallest wheel. */
			return sprintf( __( 'Wheel guide, %1$s, %2$s', 'creative-skateboard-builder' ), Words::style( RidingStyle::from( $found[1] ) ), $label );
		}
		if ( 1 === preg_match( '/\Awidth_guide\.rows\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			return self::widthRow( (int) $found[1], $found[2] );
		}
		if ( 1 === preg_match( '/\A(slots|presets)\[(\d+)\]\.?(.*)\z/', $path, $found ) ) {
			$at    = (int) $found[2];
			$field = (string) preg_replace( '/\[\d+\].*\z/', '', $found[3] );
			if ( 'presets' === $found[1] ) {
				return self::preset( $at, str_starts_with( $field, 'picks.' ) ? Cards::slotLabel( $shown, substr( $field, 6 ) ) : ( self::labels()[ $field ] ?? '' ) );
			}
			return self::slot( $at, Cards::text( Cards::rows( $shown[ $document ] ?? null, $found[1] )[ $at ] ?? array(), 'label' ), self::labels()[ $field ] ?? '' );
		}
		if ( 1 === preg_match( '/\A(r[1-6])\.(.+)\z/', $path, $found ) ) {
			$field = (string) preg_replace( '/\Arisers\[\d+\]\./', '', $found[2] );
			/* translators: 1: a rule's name, such as Wheels clear the trucks. 2: a setting's label. */
			return sprintf( __( '%1$s, %2$s', 'creative-skateboard-builder' ), Rules::name( $found[1] ), self::labels()[ $field ] ?? $found[2] );
		}
		return self::labels()[ $path ] ?? self::title( $document );
	}

	/**
	 * A row of the width guide's name, with its field's where it has one.
	 *
	 * @param int    $at    The row's place.
	 * @param string $field The field's key in the row.
	 */
	private static function widthRow( int $at, string $field ): string {
		$label = array(
			'shoe' => __( 'Shoe size', 'creative-skateboard-builder' ),
			'from' => __( 'Deck width from', 'creative-skateboard-builder' ),
			'to'   => __( 'Deck width to', 'creative-skateboard-builder' ),
		)[ $field ] ?? '';
		if ( '' === $label ) {
			/* translators: %d: a row's number in the width guide, 1 to 12. */
			return sprintf( __( 'Width guide, row %d', 'creative-skateboard-builder' ), $at + 1 );
		}
		/* translators: 1: a row's number in the width guide, 1 to 12. 2: a field's label, such as Shoe size. */
		return sprintf( __( 'Width guide, row %1$d, %2$s', 'creative-skateboard-builder' ), $at + 1, $label );
	}

	/**
	 * A preset's name in a notice, with its field's or its slot's where it has one.
	 *
	 * @param int    $at    The preset's place.
	 * @param string $label The field's label, or the slot's.
	 */
	private static function preset( int $at, string $label ): string {
		if ( '' === $label ) {
			/* translators: %d: a preset's number, 1 to 6. */
			return sprintf( __( 'Preset %d', 'creative-skateboard-builder' ), $at + 1 );
		}
		/* translators: 1: a preset's number. 2: a field's label, such as Name, or a slot's, such as Trucks. */
		return sprintf( __( 'Preset %1$d, %2$s', 'creative-skateboard-builder' ), $at + 1, $label );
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
				/* translators: %d: a slot's place in the list. */
				return sprintf( __( 'Slot %d', 'creative-skateboard-builder' ), $at + 1 );
			}
			/* translators: 1: a slot's place in the list. 2: a field's label, such as Units per build. */
			return sprintf( __( 'Slot %1$d, %2$s', 'creative-skateboard-builder' ), $at + 1, $label );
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
		return array(
			'key'                => __( 'Kind of part', 'creative-skateboard-builder' ),
			'label'              => __( 'Label', 'creative-skateboard-builder' ),
			'help'               => __( 'Help text', 'creative-skateboard-builder' ),
			'question'           => __( 'Question', 'creative-skateboard-builder' ),
			'units'              => __( 'Units per build', 'creative-skateboard-builder' ),
			'default'            => __( 'Default part', 'creative-skateboard-builder' ),
			'sources.categories' => __( 'Categories', 'creative-skateboard-builder' ),
			'sources.brands'     => __( 'Brands', 'creative-skateboard-builder' ),
			'sources.products'   => __( 'Products', 'creative-skateboard-builder' ),
			'sources.attributes' => __( 'Attribute values', 'creative-skateboard-builder' ),
			'name'               => __( 'Name', 'creative-skateboard-builder' ),
			'description'        => __( 'Description', 'creative-skateboard-builder' ),
			'fee'                => __( 'Fee', 'creative-skateboard-builder' ),
			'lead_time'          => __( 'Lead time', 'creative-skateboard-builder' ),
			'lead_days'          => __( 'Assembly time in business days', 'creative-skateboard-builder' ),
			'returns_notice'     => __( 'Returns notice', 'creative-skateboard-builder' ),
			'range_tolerance'    => __( 'Allowed outside the maker\'s deck range', 'creative-skateboard-builder' ),
			'axle_fit'           => __( 'The axle fits within', 'creative-skateboard-builder' ),
			'axle_warn'          => __( 'The axle warns within', 'creative-skateboard-builder' ),
			'limits.low'         => __( 'Largest wheel on a low truck', 'creative-skateboard-builder' ),
			'limits.mid'         => __( 'Largest wheel on a mid truck', 'creative-skateboard-builder' ),
			'limits.high'        => __( 'Largest wheel on a high truck', 'creative-skateboard-builder' ),
			'over'               => __( 'Wheel over the limit by up to', 'creative-skateboard-builder' ),
			'riser'              => __( 'The riser to suggest', 'creative-skateboard-builder' ),
			'wheelbase'          => __( 'Wheelbase where a deck gives none', 'creative-skateboard-builder' ),
			'start_button'       => Layout::label( 'start_button' ),
			'builder_page'       => __( 'Builder page', 'creative-skateboard-builder' ),
			'swaps'              => Layout::label( 'swaps' ),
			'stage_side'         => Layout::label( 'stage_side' ),
			'board_size'         => Layout::label( 'board_size' ),
			'search'             => Layout::label( 'search' ),
			'motion'             => Layout::label( 'motion' ),
			'show_presets'       => __( 'Show ready builds', 'creative-skateboard-builder' ),
			'width_guide'        => __( 'Width guide', 'creative-skateboard-builder' ),
			'width_guide.rows'   => __( 'Width guide', 'creative-skateboard-builder' ),
			'width_guide.shown'  => __( 'Show the width guide', 'creative-skateboard-builder' ),
			'wheel_guide'        => __( 'Wheel guide', 'creative-skateboard-builder' ),
			'wheel_guide.rows'   => __( 'Wheel guide', 'creative-skateboard-builder' ),
			'view_3d'            => __( '3D view', 'creative-skateboard-builder' ),
			'assembly'           => __( 'Who chooses assembly', 'creative-skateboard-builder' ),
		) + array_combine( self::SWITCHES, array_map( array( Switches::class, 'label' ), self::SWITCHES ) );
	}

	/**
	 * A section's name.
	 *
	 * @param string $document The document's name.
	 */
	private static function title( string $document ): string {
		return match ( $document ) {
			KitEditor::SLOTS   => __( 'Slots', 'creative-skateboard-builder' ),
			KitEditor::RULES   => __( 'Rules', 'creative-skateboard-builder' ),
			KitEditor::PRESETS => __( 'Presets', 'creative-skateboard-builder' ),
			KitEditor::PICTURE => __( 'Picture', 'creative-skateboard-builder' ),
			KitEditor::LAYOUT, KitEditor::SETTINGS => __( 'Layout', 'creative-skateboard-builder' ),
			default            => __( 'Assembly', 'creative-skateboard-builder' ),
		};
	}
}
