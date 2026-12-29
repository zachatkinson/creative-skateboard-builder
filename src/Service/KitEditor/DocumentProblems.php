<?php
/**
 * What the domain and the schemas find wrong with the kit's documents.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service\KitEditor;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Assembly;
use CreativeBranding\SkateboardBuilder\Domain\Kit\CommonWidth;
use CreativeBranding\SkateboardBuilder\Domain\Kit\DocumentError;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Fields;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitLayout;
use CreativeBranding\SkateboardBuilder\Domain\Kit\KitSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SettingsDocumentKeys;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slots;
use CreativeBranding\SkateboardBuilder\Domain\Picture\PictureSettings;
use CreativeBranding\SkateboardBuilder\Port\DocumentSchemas;
use CreativeBranding\SkateboardBuilder\Service\SentFields;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is wrong with each document the editor builds: the domain reads it and says what is wrong and where, and then
 * its schema holds it (S2-1, D-1174). The settings' paths are named as the tab sends them (the 1.6.0 cohesion review's
 * §1.5, D-1182).
 *
 * @since 1.7.0 From 1.7.0's first split, part of `KitEditor\Reading`.
 */
final class DocumentProblems {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param DocumentSchemas $schemas The documents' schemas.
	 */
	public function __construct( private DocumentSchemas $schemas ) {}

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
		return null === $refusal ? array() : array( self::problem( $key, Codes::SCHEMA, '', array( 'schema' => $refusal ) ) );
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
				$found[] = self::problem( $key, self::code( $key, $refused ), $refused->path );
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
		if ( Codes::SLOTS === $key ) {
			$found = self::rows( $key, $document, 'slots', static fn( Fields $row ): Slot => Slot::fromFields( $row ) );
			if ( array() !== $found ) {
				return $found;
			}
		}
		try {
			match ( $key ) {
				Codes::SLOTS => Slots::fromDocument( $document ),
				Codes::RULES => RuleSettings::fromDocument( $document ),
				Codes::PICTURE => PictureSettings::fromDocument( $document ),
				Codes::LAYOUT => KitLayout::fromDocument( $document ),
				Codes::SETTINGS => KitSettings::fromDocument( $document ),
				default                 => Assembly::fromDocument( $document ),
			};
		} catch ( InvalidDocument $refused ) {
			$path = Codes::SETTINGS === $key ? self::styled( $document, $refused->path ) : $refused->path;
			return array( self::problem( $key, self::code( $key, $refused ), $path ) );
		}
		return array();
	}

	/**
	 * The code a refusal is named by. Only the settings document has a width guide and an assembly time, so neither
	 * needs a check of the key. A count, or a slot's units, out of range is named by its own bound (S11-2, D-1193). The
	 * keys written into the patterns are word characters alone, which a pattern reads as themselves, so none is quoted
	 * (`DocumentProblemsTest` holds them so).
	 *
	 * @since 1.7.0
	 *
	 * @param string          $key     The document's name.
	 * @param InvalidDocument $refused What the domain refused.
	 */
	public static function code( string $key, InvalidDocument $refused ): string {
		return match ( true ) {
			SettingsDocumentKeys::LEAD_DAYS === $refused->path => DocumentError::OutOfRange === $refused->reason ? Codes::LEAD_DAYS_RANGE : Codes::LEAD_DAYS_FORM,
			Codes::SETTINGS === $key && DocumentError::Duplicate === $refused->reason && str_starts_with( $refused->path, SettingsDocumentKeys::WIDTH_GUIDE ) => Codes::GUIDE_SHOE_TWICE,
			DocumentError::OutOfRange !== $refused->reason => $refused->reason->value,
			Codes::PICTURE === $key => Codes::WHEELBASE_RANGE,
			Codes::SLOTS === $key && Codes::SLOTS === $refused->path => Codes::SLOTS_COUNT,
			Codes::PRESETS === $key && Codes::PRESETS === $refused->path => Codes::PRESETS_COUNT,
			Codes::SLOTS === $key && 1 === preg_match( '/\Aslots\[\d+\]\.units\z/', $refused->path ) => Codes::UNITS_RANGE,
			(bool) preg_match( '/\A(' . SettingsDocumentKeys::WIDTH_GUIDE . '\.rows\[\d+\]\.(from|to)|' . CommonWidth::KEY . ')\z/', $refused->path ) => Codes::GUIDE_WIDTH,
			(bool) preg_match( '/\A' . SettingsDocumentKeys::WHEEL_GUIDE . '\.rows\[\d+\]\.(from|to)\z/', $refused->path ) => Codes::WHEEL_SIZE,
			default => $refused->reason->value,
		};
	}

	/**
	 * A wheel guide row's path by the style it is for, as the tab sends it: `wheel_guide.rows[1].to` is
	 * `wheel_guide.cruising.to` where the second row stored is cruising's (#134). The tab draws a row a style, and the
	 * stored rows hold only the styles given sizes, so a row's place there is no field's. Any other path is as it was.
	 * The rows are `WheelGuideSection`'s, made from the tab's fields, so each row named holds a riding style's code.
	 *
	 * @param array<string, mixed> $document The settings.
	 * @param string               $path     A problem's path in them.
	 */
	private static function styled( array $document, string $path ): string {
		if ( 1 !== preg_match( '/\A' . SettingsDocumentKeys::WHEEL_GUIDE . '\.rows\[(\d+)\](.*)\z/', $path, $found ) ) {
			return $path;
		}
		$rows  = SentFields::map( SentFields::map( $document[ SettingsDocumentKeys::WHEEL_GUIDE ] ?? null )['rows'] ?? null );
		$style = SentFields::map( $rows[ $found[1] ] ?? null )['style'] ?? null;
		return is_string( $style ) ? SettingsDocumentKeys::WHEEL_GUIDE . '.' . $style . $found[2] : $path;
	}
}
