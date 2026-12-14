<?php
/**
 * Where a Part specs value in use comes from, as a sentence.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\ChartSize;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Origin;
use CreativeBranding\SkateboardBuilder\Domain\Spec\Reading;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Port\SpecSource;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sentence under a field whose value in use is not the part's own: a mapped attribute, the parent product's
 * attribute, a maker's chart, or the parent product (D-1176, D-1180).
 *
 * @since 1.9.0 Until 1.8.0, InUseNotes::source() (TEST-1, D-2141).
 */
final class InUseWords {

	/**
	 * Where a value in use comes from.
	 *
	 * @since 1.9.0
	 *
	 * @param Reading                                                      $reading The value kept.
	 * @param Closure(): array<int, array{name: string, table: SpecTable}> $tables  The makers' charts, by ID, asked only
	 *                                                                     for a chart's value.
	 * @param Closure(string): string                                      $label   An attribute's name, from its taxonomy.
	 */
	public static function of( Reading $reading, Closure $tables, Closure $label ): string {
		$value = Labels::value( $reading->key, $reading->text );
		if ( Origin::Attribute === $reading->origin ) {
			if ( str_starts_with( $reading->ref, SpecSource::PARENT_ATTRIBUTE ) ) {
				/* translators: 1: a spec's value with its unit, such as 32 in. 2: a product attribute's name, such as Length. */
				return sprintf( __( 'In use: %1$s, from the parent product\'s %2$s attribute.', 'creative-skateboard-builder' ), $value, $label( substr( $reading->ref, strlen( SpecSource::PARENT_ATTRIBUTE ) ) ) );
			}
			/* translators: 1: a spec's value with its unit, such as 8.25 in. 2: a product attribute's name, such as Width. */
			return sprintf( __( 'In use: %1$s, from the %2$s attribute.', 'creative-skateboard-builder' ), $value, $label( $reading->ref ) );
		}
		if ( Origin::Table === $reading->origin ) {
			$named = ChartSize::read( $reading->ref );
			$chart = $tables()[ $named['table'] ]['name'] ?? $named['table'];
			if ( '' === $named['size'] ) {
				// A chart's value with no size names none, so the sentence has no hole (the 1.11.0 release audit's ALL-K3-6).
				/* translators: 1: a spec's value with its unit, such as 8.5 in. 2: a truck maker's name, such as Independent. */
				return sprintf( __( 'In use: %1$s, from %2$s\'s chart.', 'creative-skateboard-builder' ), $value, $chart );
			}
			/* translators: 1: a spec's value with its unit, such as 8.5 in. 2: a truck maker's name, such as Independent. 3: a size in the maker's chart, such as 149. */
			return sprintf( __( 'In use: %1$s, from %2$s\'s chart, size %3$s.', 'creative-skateboard-builder' ), $value, $chart, $named['size'] );
		}
		/* translators: %s: a spec's value with its unit, such as 8.25 in. */
		return sprintf( __( 'In use: %s, from the parent product.', 'creative-skateboard-builder' ), $value );
	}
}
