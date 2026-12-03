<?php
/**
 * Where the Build tab's refusals are shown.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\Form\Errors;
use CreativeBranding\SkateboardBuilder\Admin\Form\Form;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use WC_Admin_Meta_Boxes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Places the Build tab's refusals: the field of the admin kit's form each is summed up on, the section or the field
 * each notice leads to, and the notice itself, while `Refusals` words them (the cohesion review's C-92, D-1232).
 *
 * @since 1.7.0
 */
final class RefusalPlaces {

	/**
	 * What was not saved, each on the field of the form that holds it: the field whose control it names, or the list
	 * or the part the server drew that the control is in, or for a whole section the section's first field. The field's
	 * own control is named by its sentence without the field's name, which the summary says itself; anything deeper,
	 * such as a row of a list, keeps its whole sentence (D-609).
	 *
	 * @since 1.7.0 From `Refusals` (1.6.0).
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
		// The lists and the sections, by the start their controls share, each on the field its card names.
		$homes += array(
			Cards::IDS . '-rules-r3-risers'           => NoticeFields::RISERS,
			Cards::IDS . '-picture-layers'            => NoticeFields::PICTURE,
			Cards::IDS . '-' . Cards::GUIDE . '-rows' => WidthGuideCard::ROWS,
			Cards::IDS . '-' . Cards::GUIDE           => WidthGuideCard::FIRST,
			Cards::IDS . '-' . Cards::WHEELS          => WheelGuideCard::FIRST,
			Cards::IDS . '-' . Codes::RULES           => NoticeFields::RULES,
			Cards::IDS . '-' . Codes::ASSEMBLY        => NoticeFields::ASSEMBLY,
			Cards::IDS . '-' . Codes::PICTURE         => NoticeFields::PICTURE,
			Cards::IDS . '-' . Codes::LAYOUT          => NoticeFields::LAYOUT,
			Cards::IDS . '-' . Codes::SETTINGS        => NoticeFields::LAYOUT,
		);
		// The longest start first, so a list's row is summed up on the list and not on its section.
		$controls = array_keys( $homes );
		usort( $controls, static fn( string $one, string $other ): int => strlen( $other ) <=> strlen( $one ) );
		$errors = Errors::none();
		foreach ( $kept as $problem ) {
			foreach ( $controls as $control ) {
				if ( $problem['field'] === $control || str_starts_with( $problem['field'], $control . '-' ) ) {
					$errors = $errors->with( $homes[ $control ], $problem['field'] === $control ? $problem['said'] : $problem['text'] );
					break;
				}
			}
		}
		return $errors;
	}

	/**
	 * The section a document's notice leads to. The settings document (D-354) is shown in three: the Width guide where
	 * each of its problems is the guide's, Assembly where each is the assembly time's (#142), and Layout otherwise.
	 *
	 * @since 1.7.0 From `Refusals` (1.6.0).
	 *
	 * @param string                                                                                   $document The document's name.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 */
	public static function section( string $document, array $problems = array() ): string {
		if ( Codes::SETTINGS !== $document ) {
			return Cards::IDS . '-' . $document;
		}
		$paths = array_column( array_filter( $problems, static fn( array $problem ): bool => Codes::SETTINGS === $problem['document'] ), 'path' );
		$homes = array_unique( array_map( static fn( string $path ): string => Cards::home( Cards::id( Codes::SETTINGS, $path ) ), $paths ) );
		return Cards::IDS . '-' . ( 1 === count( $homes ) ? $homes[ array_key_first( $homes ) ] : Codes::LAYOUT );
	}

	/**
	 * Where a section's notice leads: its first refused field, which the tab shows as typed (the walkthrough of M15,
	 * finding 7; D-772), or the section where none is named. The section itself is the server's, behind the admin kit,
	 * and a link to it led nowhere.
	 *
	 * @since 1.7.0 From `Refusals` (1.6.0).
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
	 * The settings' fields refused, each with the path of its first problem (D-385).
	 *
	 * @since 1.7.0 From `Refusals` (1.6.0).
	 *
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $problems What the save found.
	 * @return array<string, string>
	 */
	public static function refusedFields( array $problems ): array {
		$fields = array();
		foreach ( $problems as $problem ) {
			if ( Codes::SETTINGS === $problem['document'] ) {
				$fields[ Codes::fieldOf( $problem['path'] ) ] ??= $problem['path'];
			}
		}
		return $fields;
	}

	/**
	 * A notice after the save, which leads to its field.
	 *
	 * @since 1.7.0 From `Refusals` (1.6.0).
	 *
	 * @param string $field The field's ID.
	 * @param string $text  The sentence.
	 */
	public static function notice( string $field, string $text ): void {
		// WooCommerce prints its notices through wp_kses_post(), and what was typed is in these.
		WC_Admin_Meta_Boxes::add_error( sprintf( '<a href="#%s">%s</a>', esc_attr( $field ), esc_html( $text ) ) );
	}
}
