<?php
/**
 * One size of a maker's chart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use DateTimeImmutable;

use function is_array;
use function is_string;
use function strlen;
use function trim;

/**
 * A row of a spec table: a size as the maker names it (Independent's 149, Venture's 5.2), a value for each spec the
 * chart gives, where the row was read and on which day (spec: Admin, Spec tables). The values are text as the index
 * stores it; `Reading::from()` checks each when the row is used, so a row a newer version wrote still reads.
 *
 * @since 0.3.0
 */
final readonly class TableRow {

	/**
	 * The longest size kept.
	 */
	public const int MAX_SIZE = 40;

	/**
	 * The longest source kept.
	 */
	public const int MAX_SOURCE = 200;

	/**
	 * Constructor.
	 *
	 * @param string                $size   The size's name.
	 * @param array<string, string> $values Each spec's value, by the spec's key.
	 * @param string                $source Where the row was read, '' when not said.
	 * @param string                $readOn The day it was read, as `2026-11-10`, '' when not said.
	 */
	private function __construct( public string $size, public array $values, public string $source, public string $readOn ) {}

	/**
	 * A row as it was saved, or null when it is not one: no size, or a size too long. A value that is not text, or
	 * is blank, is left out; a source too long or a day that is not one reads as not said.
	 *
	 * @since 0.3.0
	 *
	 * @param mixed $row What was stored: `size`, `specs`, `source` and `read_on`.
	 */
	public static function read( mixed $row ): ?self {
		if ( ! is_array( $row ) ) {
			return null;
		}
		$size = $row['size'] ?? null;
		$size = is_string( $size ) ? trim( $size ) : '';
		if ( '' === $size || strlen( $size ) > self::MAX_SIZE ) {
			return null;
		}
		// The row's values read as a part's own are (the 1.6.0 audit's S1-13).
		$values = StoredSpecs::fields( $row['specs'] ?? null );
		$source = $row['source'] ?? null;
		$source = is_string( $source ) && strlen( trim( $source ) ) <= self::MAX_SOURCE ? trim( $source ) : '';
		$readOn = $row['read_on'] ?? null;
		$readOn = is_string( $readOn ) && self::isDay( $readOn ) ? $readOn : '';
		return new self( $size, $values, $source, $readOn );
	}

	/**
	 * Whether a text is a day of the calendar written YYYY-MM-DD: read as one and written back, it is the same text,
	 * which 2026-02-30, 2026-99-99 and 2026-11-1 are not (the 1.10.0 audit's ALL-B-8, D-2984).
	 *
	 * @param string $text The text.
	 */
	private static function isDay( string $text ): bool {
		$day = DateTimeImmutable::createFromFormat( '!Y-m-d', $text );
		return false !== $day && $text === $day->format( 'Y-m-d' );
	}

	/**
	 * The row for the store.
	 *
	 * @since 0.3.0
	 *
	 * @return array{size: string, specs: array<string, string>, source: string, read_on: string}
	 */
	public function toArray(): array {
		return array(
			'size'    => $this->size,
			'specs'   => $this->values,
			'source'  => $this->source,
			'read_on' => $this->readOn,
		);
	}
}
