<?php
/**
 * A guide row's span.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * A guide row's span, read from its fields. A class of its own, as 1.6.0's `Fields` has no such method, and a request
 * that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class RowSpan {

	/**
	 * A row's span: its `from`, and its `to` where it gives one, each an amount from $least to $most, and the `to` no
	 * less than the `from`. The width guide's and the wheel guide's rows read so (the 1.6.0 audit's S1-13).
	 *
	 * @since 1.7.0
	 *
	 * @param Fields $row   The row.
	 * @param int    $least The smallest either may be, in ten-thousandths.
	 * @param int    $most  The largest either may be.
	 * @return array{int, ?int}
	 *
	 * @throws InvalidDocument When either is not an amount or is out of range, or the `to` is below the `from`.
	 */
	public static function of( Fields $row, int $least, int $most ): array {
		$from = $row->amount( 'from' );
		$to   = $row->amountOrNull( 'to' );
		foreach ( array(
			'from' => $from,
			'to'   => $to,
		) as $key => $size ) {
			if ( null !== $size && ( $size < $least || $size > $most ) ) {
				$refused = InvalidDocument::because( DocumentError::OutOfRange, $row->path( $key ) );
				throw $refused;
			}
		}
		if ( null !== $to && $to < $from ) {
			$refused = InvalidDocument::because( DocumentError::OutOfOrder, $row->path( 'to' ) );
			throw $refused;
		}
		return array( $from, $to );
	}
}
