<?php
/**
 * An amount a document gave, held between two ends.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * An amount a document's field gave, refused as out of range below its least or above its most, both ends kept: the
 * settings' common width and each end of a guide's row read so, where each wrote the check and the refusal itself (the
 * 1.14.0 whole read's DOM-28). A class of its own, as `Fields` shipped before 1.14.0 takes no new method (D-1352).
 *
 * @since 1.14.0
 */
final class AmountRange {

	/**
	 * Refuse an amount outside the range; an amount left out passes.
	 *
	 * @since 1.14.0
	 *
	 * @param Fields   $fields The document the amount is a field of.
	 * @param string   $key    The field.
	 * @param int|null $amount The amount it gave, or null where it gave none.
	 * @param int      $least  The least it may be.
	 * @param int      $most   The most it may be.
	 *
	 * @throws InvalidDocument When it is below the least or above the most.
	 */
	public static function hold( Fields $fields, string $key, ?int $amount, int $least, int $most ): void {
		if ( null !== $amount && ( $amount < $least || $amount > $most ) ) {
			$refused = InvalidDocument::because( DocumentError::OutOfRange, $fields->path( $key ) );
			throw $refused;
		}
	}
}
