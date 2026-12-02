<?php
/**
 * What the domain and the schemas find wrong with the kit's documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitLayout;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Service\KitEditor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each document the editor builds is read by the domain, which says what is wrong and where, and then held to its
 * schema. The settings are read field by field, so a wrong one is refused alone (D-385; S2-1, D-1174).
 *
 * @since 1.7.0
 */
final class Reading {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param DocumentSchemas $schemas The documents' schemas.
	 * @param list<string>    $own     The settings' fields refused alone where wrong (D-385).
	 */
	public function __construct( private DocumentSchemas $schemas, private array $own ) {}

	/**
	 * What is wrong with a document: what the domain finds, or its schema's refusal where the domain found nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param string               $key      The document's name.
	 * @param array<string, mixed> $document The document.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	public function problems( string $key, array $document ): array {
		return $this->held( $key, $document, self::read( $key, $document ) );
	}

	/**
	 * A document's problems, with its schema's refusal when the domain found nothing.
	 *
	 * @since 1.7.0
	 *
	 * @param string                                                                                   $key      The document's name.
	 * @param array<string, mixed>                                                                     $document The document.
	 * @param list<array{document: string, code: string, path: string, values: array<string, string>}> $found    What the domain found.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	public function held( string $key, array $document, array $found ): array {
		if ( array() !== $found ) {
			return $found;
		}
		$refusal = $this->schemas->refusal( $key, $document );
		return null === $refusal ? array() : array( self::problem( $key, KitEditor::SCHEMA, '', array( 'schema' => $refusal ) ) );
	}

	/**
	 * The settings to save, and what is wrong with them. The settings hold four things shown in three sections (D-354):
	 * the Builder page, the start button, the width guide and the assembly time. A field that is wrong is refused
	 * alone and keeps what the kit has, and the rest is saved (D-385). The domain names one problem at a time, so each
	 * wrong field is put back in turn until the rest reads. A problem that is no one field's refuses them all.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>      $built  The settings as sent.
	 * @param array<string, mixed>|null $stored The settings as stored.
	 * @param list<int>|null            $pages  The pages the Builder page may be; null checks none.
	 * @return array{0: array<string, mixed>|null, 1: list<array{document: string, code: string, path: string, values: array<string, string>}>}
	 */
	public function settled( array $built, ?array $stored, ?array $pages ): array {
		$saving   = $built;
		$problems = array();
		$back     = array();
		while ( true ) {
			$found = $this->problems( KitEditor::SETTINGS, $saving );
			if ( array() === $found ) {
				break;
			}
			$field = KitEditor::fieldOf( $found[0]['path'] );
			// What the kit has for a field put back fails too: the problem is the field's, named once already.
			if ( in_array( $field, $back, true ) ) {
				return array( null, $problems );
			}
			// The domain names one problem at a time, and the schema's refusal is one.
			$problems[] = $found[0];
			if ( ! in_array( $field, $this->own, true ) ) {
				return array( null, $problems );
			}
			$back[] = $field;
			$saving = self::kept( $saving, $stored, $field );
		}
		$page = $saving['builder_page'] ?? null;
		// The page the kit has is kept while the owner leaves it, though it may be one the tab offers no longer: it is
		// checked again each time it is used.
		$has = $stored['builder_page'] ?? null;
		if ( null !== $pages && is_int( $page ) && $has !== $page && ! in_array( $page, $pages, true ) ) {
			$problems[] = self::problem( KitEditor::SETTINGS, KitEditor::BUILDER_PAGE, 'builder_page' );
			$saving     = self::kept( $saving, $stored, 'builder_page' );
		}
		return array( $saving, $problems );
	}

	/**
	 * The settings with one field as the kit has it, in its place, or without it where the kit has none.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, mixed>      $settings The settings.
	 * @param array<string, mixed>|null $stored   The settings as stored.
	 * @param string                    $field    The field.
	 * @return array<string, mixed>
	 */
	public static function kept( array $settings, ?array $stored, string $field ): array {
		if ( is_array( $stored ) && array_key_exists( $field, $stored ) ) {
			$settings[ $field ] = $stored[ $field ];
		} else {
			unset( $settings[ $field ] );
		}
		return $settings;
	}

	/**
	 * What is wrong with each row of a document's list, a problem per row at most.
	 *
	 * @since 1.7.0
	 *
	 * @param string                  $key      The document's name.
	 * @param array<string, mixed>    $document The document.
	 * @param string                  $rows     The list's name.
	 * @param callable(Fields): mixed $read     Reads a row, or throws.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	public static function rows( string $key, array $document, string $rows, callable $read ): array {
		$found = array();
		foreach ( Fields::document( $document )->rows( $rows, PHP_INT_MAX ) as $row ) {
			try {
				$read( $row );
			} catch ( InvalidDocument $refused ) {
				$found[] = self::problem( $key, $refused->reason->value, $refused->path );
			}
		}
		return $found;
	}

	/**
	 * A problem.
	 *
	 * @since 1.7.0
	 *
	 * @param string                $document The document's name.
	 * @param string                $code     Its code.
	 * @param string                $path     The field's path in the document.
	 * @param array<string, string> $values   What the words need.
	 * @return array{document: string, code: string, path: string, values: array<string, string>}
	 */
	public static function problem( string $document, string $code, string $path, array $values = array() ): array {
		return array(
			'document' => $document,
			'code'     => $code,
			'path'     => $path,
			'values'   => $values,
		);
	}

	/**
	 * What the domain finds wrong with the slots, the rules or assembly. The slots' rows are read one by one, so
	 * each wrong row is named; what is wrong with them together is named once every row reads.
	 *
	 * @param string               $key      The document's name.
	 * @param array<string, mixed> $document The document.
	 * @return list<array{document: string, code: string, path: string, values: array<string, string>}>
	 */
	private static function read( string $key, array $document ): array {
		if ( KitEditor::SLOTS === $key ) {
			$found = self::rows( $key, $document, 'slots', static fn( Fields $row ): Slot => Slot::fromFields( $row ) );
			if ( array() !== $found ) {
				return $found;
			}
		}
		try {
			match ( $key ) {
				KitEditor::SLOTS => Slots::fromDocument( $document ),
				KitEditor::RULES => RuleSettings::fromDocument( $document ),
				KitEditor::PICTURE => PictureSettings::fromDocument( $document ),
				KitEditor::LAYOUT => KitLayout::fromDocument( $document ),
				KitEditor::SETTINGS => KitSettings::fromDocument( $document ),
				default                 => Assembly::fromDocument( $document ),
			};
		} catch ( InvalidDocument $refused ) {
			$path = KitEditor::SETTINGS === $key ? self::styled( $document, $refused->path ) : $refused->path;
			return array( self::problem( $key, self::code( $key, $refused ), $path ) );
		}
		return array();
	}

	/**
	 * The code a refusal is named by. Only the settings document has a width guide and an assembly time, so neither
	 * needs a check of the key.
	 *
	 * @param string          $key     The document's name.
	 * @param InvalidDocument $refused What the domain refused.
	 */
	private static function code( string $key, InvalidDocument $refused ): string {
		return match ( true ) {
			'lead_days' === $refused->path => DocumentError::OutOfRange === $refused->reason ? KitEditor::LEAD_DAYS_RANGE : KitEditor::LEAD_DAYS_FORM,
			KitEditor::SETTINGS === $key && DocumentError::Duplicate === $refused->reason && str_starts_with( $refused->path, 'width_guide' ) => KitEditor::GUIDE_SHOE_TWICE,
			DocumentError::OutOfRange !== $refused->reason => $refused->reason->value,
			KitEditor::PICTURE === $key => KitEditor::WHEELBASE_RANGE,
			(bool) preg_match( '/\Awidth_guide\.rows\[\d+\]\.(from|to)\z/', $refused->path ) => KitEditor::GUIDE_WIDTH,
			(bool) preg_match( '/\Awheel_guide\.rows\[\d+\]\.(from|to)\z/', $refused->path ) => KitEditor::WHEEL_SIZE,
			default => $refused->reason->value,
		};
	}

	/**
	 * A wheel guide row's path by the style it is for, as the tab sends it: `wheel_guide.rows[1].to` is
	 * `wheel_guide.cruising.to` where the second row stored is cruising's (#134). The tab draws a row a style, and the
	 * stored rows hold only the styles given sizes, so a row's place there is no field's. Any other path is as it was.
	 * The rows are `WheelsDocument`'s, made from the tab's fields, so each row named holds a riding style's code.
	 *
	 * @param array<string, mixed> $document The settings.
	 * @param string               $path     A problem's path in them.
	 */
	private static function styled( array $document, string $path ): string {
		if ( 1 !== preg_match( '/\Awheel_guide\.rows\[(\d+)\](.*)\z/', $path, $found ) ) {
			return $path;
		}
		$rows  = Typed::map( Typed::map( $document['wheel_guide'] ?? null )['rows'] ?? null );
		$style = Typed::map( $rows[ $found[1] ] ?? null )['style'] ?? null;
		return is_string( $style ) ? 'wheel_guide.' . $style . $found[2] : $path;
	}
}
