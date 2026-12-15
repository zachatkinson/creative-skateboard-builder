<?php
/**
 * What the Build tab's cards share: the names of their controls, and how a document's values are shown.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BoardView;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Service\KitEditor\Codes;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;
use WP_Term;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Build tab's shared helpers (D-895, D-1061): each card of the tab is a class of its own in this folder, and what
 * more than one of them reads is here, once.
 *
 * @since 1.6.0
 */
final class Cards {

	/**
	 * The prefix of every control's ID. After it come the document's name and the field's path in the document, so
	 * a problem's path leads to its field.
	 */
	public const string IDS = 'cbuild-kit';

	/**
	 * The name the tab's fields are sent under.
	 */
	public const string FIELD = BuildTab::FIELD;

	/**
	 * The board's views that include the 3D view, as the admin kit names them for a field shown only with it (D-690).
	 */
	public const array SOLID = array( BoardView::Solid->value, BoardView::Both->value );

	/**
	 * The width guide's section, which is kept in the settings document (1.2.0, #114, D-354): its name after the prefix
	 * of every control's ID, as a problem's path gives it.
	 */
	public const string GUIDE = 'settings-width_guide';

	/**
	 * The wheel guide's section, kept in the settings document (1.3.0, #134): its name after the prefix of every
	 * control's ID, as a problem's path gives it.
	 */
	public const string WHEELS = 'settings-wheel_guide';

	/**
	 * The assembly time's field, kept in the settings document (1.2.0, #142) and shown in the Assembly section beside
	 * the lead time: its name after the prefix of every control's ID.
	 */
	public const string DAYS = 'settings-lead_days';

	/**
	 * A group of a section's fields, as the template draws it.
	 *
	 * @param string                     $id     The group's ID.
	 * @param list<array<string, mixed>> $fields Its fields.
	 * @param string                     $legend Its legend; none for a group the section's heading names.
	 * @return array{id: string, legend: string, moves: bool, fold: string, open: bool, fields: list<array<string, mixed>>, more: list<array<string, mixed>>}
	 */
	public static function group( string $id, array $fields, string $legend = '' ): array {
		return array(
			'id'     => $id,
			'legend' => $legend,
			'moves'  => false,
			'fold'   => '',
			'open'   => true,
			'fields' => $fields,
			'more'   => array(),
		);
	}

	/**
	 * A field's name in the form from its path: `rules.r1.enabled` is `cbuild_kit[rules][r1][enabled]`.
	 *
	 * @param string $path The field's path.
	 */
	public static function name( string $path ): string {
		return self::FIELD . '[' . str_replace( '.', '][', $path ) . ']';
	}

	/**
	 * A control's ID from its path: `rules.r1.enabled` is `cbuild-kit-rules-r1-enabled`.
	 *
	 * @param string $path The field's path.
	 */
	public static function at( string $path ): string {
		return self::IDS . '-' . str_replace( '.', '-', $path );
	}

	/**
	 * A text field of the admin kit's form, a measure or an amount shown as its control shows it, writing into the
	 * control the tab drew for its path.
	 *
	 * @param string $field The field's id in the form.
	 * @param string $path  Its path among the tab's fields.
	 * @param string $label Its label.
	 * @param mixed  $value The document's value.
	 */
	public static function typed( string $field, string $path, string $label, mixed $value ): Field {
		return Field::of( $field, self::name( $path ), $label, 'text' )->value( self::measure( $value ) )->at( self::at( $path ) );
	}

	/**
	 * A switch of the admin kit's form, writing into the box the tab drew for its path.
	 *
	 * @param string $field The field's id in the form.
	 * @param string $path  Its path among the tab's fields.
	 * @param string $label Its label.
	 * @param string $value `1` where it is on.
	 */
	public static function toggle( string $field, string $path, string $label, string $value ): Field {
		return Field::of( $field, self::name( $path ), $label, 'boolean' )->control( 'toggle' )->value( $value )->at( self::at( $path ) );
	}

	/**
	 * A field shown while a switch is on.
	 *
	 * @param Field  $field The field.
	 * @param string $on    The switch's id in the form.
	 */
	public static function when( Field $field, string $on ): Field {
		return $field->visibleWhen( $on, array( 'true' ) );
	}

	/**
	 * A box's value: `1` for true, and empty for anything else.
	 *
	 * @param mixed $value The document's value.
	 */
	public static function ticked( mixed $value ): string {
		return true === $value ? '1' : '';
	}

	/**
	 * A control's ID from its document and its path there: `slots[2].units` is `cbuild-kit-slots-2-units`.
	 *
	 * @param string $document The document's name.
	 * @param string $path     The field's path in the document.
	 */
	public static function id( string $document, string $path ): string {
		$path = str_starts_with( $path, $document . '[' ) || $path === $document ? substr( $path, strlen( $document ) ) : $path;
		$tail = trim( (string) preg_replace( '/[\[\].]+/', '-', $path ), '-' );
		return self::IDS . '-' . $document . ( '' === $tail ? '' : '-' . $tail );
	}

	/**
	 * The section a settings field is shown in, by its control's ID: Width guide, Wheel guide, Assembly or Layout.
	 *
	 * @param string $field The control's ID.
	 */
	public static function home( string $field ): string {
		return match ( true ) {
			str_starts_with( $field, self::IDS . '-' . self::GUIDE ) => self::GUIDE,
			str_starts_with( $field, self::IDS . '-' . self::WHEELS ) => self::WHEELS,
			self::IDS . '-' . self::DAYS === $field => Codes::ASSEMBLY,
			default => Codes::LAYOUT,
		};
	}

	/**
	 * The kinds of part the rules read, by slot key.
	 *
	 * @return array<string, string>
	 */
	public static function kinds(): array {
		return array(
			SlotKey::DECK     => __( 'Deck', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Trucks', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Wheels', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Risers', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Bearings', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Hardware', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Grip tape', 'creative-skateboard-builder' ),
			SlotKey::SPACERS  => __( 'Spacers', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * A slot's label, or its key where it has none.
	 *
	 * @param array<string, array<mixed>|null> $shown The kit's documents as the tab will show them.
	 * @param string                           $key   The slot's key.
	 */
	public static function slotLabel( array $shown, string $key ): string {
		foreach ( self::rows( $shown[ Codes::SLOTS ] ?? null, 'slots' ) as $slot ) {
			if ( self::text( $slot, 'key' ) === $key && '' !== self::text( $slot, 'label' ) ) {
				return self::text( $slot, 'label' );
			}
		}
		return $key;
	}

	/**
	 * A document's list of rows, each a row; none where the document has no such list.
	 *
	 * @param mixed  $document The document.
	 * @param string $named    The list's name.
	 * @return list<array<mixed>>
	 */
	public static function rows( mixed $document, string $named ): array {
		$rows = is_array( $document ) && is_array( $document[ $named ] ?? null ) ? $document[ $named ] : array();
		return array_values( array_filter( $rows, 'is_array' ) );
	}

	/**
	 * A field of a row as text; a number as its digits.
	 *
	 * @param array<mixed> $row  The row.
	 * @param string       $name The field.
	 */
	public static function text( array $row, string $name ): string {
		$value = $row[ $name ] ?? '';
		return is_string( $value ) || is_int( $value ) ? (string) $value : '';
	}

	/**
	 * A measure or an amount as its field shows it: a decimal takes the shop's separator, anything else is as typed.
	 *
	 * @param mixed $value The document's value.
	 */
	public static function measure( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		return 1 === preg_match( '/\A\d+(\.\d+)?\z/', $value ) ? Labels::typed( $value ) : $value;
	}

	/**
	 * The names of the terms a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	public static function terms( mixed $ids ): array {
		return self::named(
			$ids,
			static function ( array $ids ): void {
				Primed::terms( $ids );
			},
			static function ( int $id ): ?string {
				$term = get_term( $id );
				return $term instanceof WP_Term ? $term->name : null;
			}
		);
	}

	/**
	 * The names of the products a list of IDs holds, by ID; one that is gone shows its number.
	 *
	 * @param mixed $ids The IDs.
	 * @return array<int, string>
	 */
	public static function products( mixed $ids ): array {
		return self::named(
			$ids,
			static function ( array $ids ): void {
				Primed::posts( $ids, true, true );
			},
			static function ( int $id ): ?string {
				$product = wc_get_product( $id );
				return $product instanceof WC_Product ? wp_strip_all_tags( $product->get_formatted_name() ) : null;
			}
		);
	}

	/**
	 * The names a list of IDs holds, by ID: the IDs that are whole and above 0, read together where there are several,
	 * so a slot's long list asks no query an ID (the M9 audit's minor 11), and one that is gone shown by its number (the
	 * 1.11.0 release audit's D-7, D-3566).
	 *
	 * @param mixed                        $ids   The IDs.
	 * @param callable(list<int>): void    $prime Reads them together.
	 * @param callable(int): (string|null) $name One's name, or null where it is gone.
	 * @return array<int, string>
	 */
	private static function named( mixed $ids, callable $prime, callable $name ): array {
		$names = array();
		$ids   = is_array( $ids ) ? array_values( array_filter( $ids, static fn( mixed $id ): bool => is_int( $id ) && $id > 0 ) ) : array();
		if ( count( $ids ) > 1 ) {
			$prime( $ids );
		}
		foreach ( $ids as $id ) {
			$names[ $id ] = $name( $id ) ?? '#' . $id;
		}
		return $names;
	}
}
