<?php
/**
 * A maker's chart as it was typed, read into rows and problems.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TextLength;
use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a chart's typed rows as a chart holds them: each figure read as the index reads it and kept as the index
 * writes it, a row with nothing in it no row, and each thing wrong a problem by its row from 1 and its field, with
 * `SpecTableEditor`'s codes (D-1186).
 *
 * @phpstan-type Problem array{row: int, field: string, code: string}
 * @phpstan-type Kept array{size: string, specs: array<string, string>, source: string, read_on: string}
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, inside `SpecTableEditor::save()`.
 */
final readonly class TypedChart {

	/**
	 * A chart read.
	 *
	 * @param list<Kept>    $rows     Its rows, the empty ones left out.
	 * @param list<Problem> $problems What is wrong.
	 */
	private function __construct( public array $rows, public array $problems ) {}

	/**
	 * Reads the rows as typed.
	 *
	 * @since 1.7.0
	 *
	 * @param array<mixed> $typed     The rows as typed, each with `size`, `source`, `read_on` and `specs`.
	 * @param string       $separator The shop's decimal separator.
	 */
	public static function read( array $typed, string $separator ): self {
		$rows     = array();
		$problems = array();
		$sizes    = array();
		$line     = 0;
		foreach ( $typed as $row ) {
			++$line;
			$read = self::row( is_array( $row ) ? $row : array(), $line, $separator, $sizes );
			if ( null === $read ) {
				continue;
			}
			$sizes[]  = $read['row']['size'];
			$rows[]   = $read['row'];
			$problems = array_merge( $problems, $read['problems'] );
		}
		if ( count( $rows ) > SpecTableEditor::MAX_ROWS ) {
			$problems[] = self::problem( 0, SpecTableEditor::SIZE, SpecTableEditor::TOO_MANY );
		}
		return new self( $rows, $problems );
	}

	/**
	 * One row and what is wrong with it, or null for a row with nothing in it.
	 *
	 * @param array<mixed> $row       The row as typed.
	 * @param int          $line      Its place, from 1.
	 * @param string       $separator The shop's decimal separator.
	 * @param list<string> $sizes     The sizes of the rows above.
	 * @return array{row: Kept, problems: list<Problem>}|null
	 */
	private static function row( array $row, int $line, string $separator, array $sizes ): ?array {
		$size    = self::text( $row[ SpecTableEditor::SIZE ] ?? null );
		$from    = self::text( $row[ SpecTableEditor::SOURCE ] ?? null );
		$read    = self::text( $row[ SpecTableEditor::READ ] ?? null );
		$figures = self::figures( is_array( $row['specs'] ?? null ) ? $row['specs'] : array(), $line, $separator );
		if ( '' === $size && '' === $from && '' === $read && array() === $figures['values'] ) {
			return null;
		}
		$problems = $figures['problems'];
		$wrong    = array_column( $problems, 'field' );
		// Only where both read: a figure that did not is named above, and is not a width to compare.
		if ( ! in_array( SpecKey::DeckMin->value, $wrong, true ) && ! in_array( SpecKey::DeckMax->value, $wrong, true )
			&& SpecWriter::reversed( $figures['values'][ SpecKey::DeckMin->value ] ?? '', $figures['values'][ SpecKey::DeckMax->value ] ?? '' ) ) {
			$problems[] = self::problem( $line, SpecKey::DeckMin->value, SpecTableEditor::RANGE );
		}
		$code = match ( true ) {
			'' === $size => SpecTableEditor::SIZE_MISSING,
			TextLength::over( $size, TableRow::MAX_SIZE ) => SpecTableEditor::SIZE_LONG,
			in_array( $size, $sizes, true ) => SpecTableEditor::SIZE_DUPLICATE,
			default => null,
		};
		if ( null !== $code ) {
			$problems[] = self::problem( $line, SpecTableEditor::SIZE, $code );
		}
		if ( TextLength::over( $from, TableRow::MAX_SOURCE ) ) {
			$problems[] = self::problem( $line, SpecTableEditor::SOURCE, SpecTableEditor::SOURCE_LONG );
		}
		if ( '' !== $read && ! self::isDay( $read ) ) {
			$problems[] = self::problem( $line, SpecTableEditor::READ, SpecTableEditor::DATE_INVALID );
		}
		return array(
			'row'      => array(
				'size'    => $size,
				'specs'   => $figures['values'],
				'source'  => $from,
				'read_on' => $read,
			),
			'problems' => $problems,
		);
	}

	/**
	 * A row's figures, each read as the index reads it; one that does not read is kept as typed, with its problem.
	 *
	 * @param array<mixed> $specs     The figures as typed, by spec key.
	 * @param int          $line      The row's place, from 1.
	 * @param string       $separator The shop's decimal separator.
	 * @return array{values: array<string, string>, problems: list<Problem>}
	 */
	private static function figures( array $specs, int $line, string $separator ): array {
		$values   = array();
		$problems = array();
		foreach ( SpecKey::cases() as $key ) {
			$typed = self::text( $specs[ $key->value ] ?? null );
			if ( '' === $typed ) {
				continue;
			}
			$reading               = Reading::typed( $key, UnitSigns::typed( $key, $typed ), Origin::Table, '', $separator );
			$values[ $key->value ] = $reading instanceof Reading ? $reading->text : $typed;
			if ( ! $reading instanceof Reading ) {
				$problems[] = self::problem( $line, $key->value, $reading->reason );
			}
		}
		return array(
			'values'   => $values,
			'problems' => $problems,
		);
	}

	/**
	 * A field as text, trimmed; '' for anything but a string.
	 *
	 * @param mixed $value What was typed.
	 */
	private static function text( mixed $value ): string {
		return is_string( $value ) ? trim( $value ) : '';
	}

	/**
	 * Whether the text is a day, as YYYY-MM-DD.
	 *
	 * @param string $text The text.
	 */
	private static function isDay( string $text ): bool {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $text );
		return false !== $day && $day->format( 'Y-m-d' ) === $text;
	}

	/**
	 * A problem.
	 *
	 * @param int    $row   The row, from 1; 0 for the table.
	 * @param string $field The field.
	 * @param string $code  The code.
	 * @return Problem
	 */
	private static function problem( int $row, string $field, string $code ): array {
		return array(
			'row'   => $row,
			'field' => $field,
			'code'  => $code,
		);
	}
}
