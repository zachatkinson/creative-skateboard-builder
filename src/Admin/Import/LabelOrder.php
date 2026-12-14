<?php
/**
 * Labels in the reader's alphabetical order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use Collator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translated labels in the order the reader's language sorts them. `sort()` compares bytes, so an accented label such
 * as "Écartement" fell after every one from A to Z (the 1.11.0 audit's ALL-A-12, D-3319). With the intl extension the
 * site's locale collates them; without it, they are compared by their letters without accents, ignoring case.
 *
 * @since 1.11.0
 */
final class LabelOrder {

	/**
	 * The labels in the site's locale's order.
	 *
	 * @since 1.11.0
	 *
	 * @param array<string> $labels The labels, by any keys.
	 * @return list<string>
	 */
	public static function sorted( array $labels ): array {
		return self::by( class_exists( Collator::class ) ? Collator::create( determine_locale() ) : null, $labels );
	}

	/**
	 * The labels in a collator's order, or by their letters without accents where there is none.
	 *
	 * @since 1.11.0
	 *
	 * @param Collator|null $collator The locale's collator, or null without the intl extension.
	 * @param array<string> $labels   The labels, by any keys.
	 * @return list<string>
	 */
	public static function by( ?Collator $collator, array $labels ): array {
		if ( null !== $collator ) {
			$collator->asort( $labels );
			return array_values( $labels );
		}
		usort( $labels, static fn( string $one, string $other ): int => strcasecmp( remove_accents( $one ), remove_accents( $other ) ) );
		return $labels;
	}
}
