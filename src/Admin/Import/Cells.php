<?php
/**
 * A spec sheet's columns and values, as a person reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Names a spec sheet's column, and says a value in it, as the Import tab shows them (D-1189).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `ImportScreen::column()` and `shown()`.
 */
final class Cells {

	/**
	 * A column's name as a person reads it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The column.
	 */
	public static function column( string $name ): string {
		$key = SpecKey::tryFrom( $name );
		if ( null !== $key ) {
			return Labels::spec( $key );
		}
		$columns = array(
			SpecSheet::ID    => __( 'ID', 'creative-skateboard-builder' ),
			SpecSheet::SKU   => __( 'SKU', 'creative-skateboard-builder' ),
			SpecSheet::TABLE => __( 'Maker\'s chart', 'creative-skateboard-builder' ),
			SpecSheet::SIZE  => __( 'Size in the chart', 'creative-skateboard-builder' ),
			SpecSheet::LAYER => __( 'Layer image', 'creative-skateboard-builder' ),
		);
		return $columns[ $name ] ?? $name;
	}

	/**
	 * A value as a person reads it, and a word for none.
	 *
	 * @since 1.7.0
	 *
	 * @param string $name The column.
	 * @param string $text The value.
	 */
	public static function shown( string $name, string $text ): string {
		if ( '' === $text ) {
			return __( 'Nothing', 'creative-skateboard-builder' );
		}
		$key = SpecKey::tryFrom( $name );
		return null === $key ? $text : Labels::value( $key, $text );
	}
}
