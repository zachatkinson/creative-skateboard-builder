<?php
/**
 * A list's choices as the admin kit's elements.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field's choices and a table's filter each made the same elements from a map of values and labels (the 1.14.0
 * audit's ADM-305). A class of its own, as `Field` and `Table` are 1.13.0's (D-1351).
 *
 * @since 1.14.0
 */
final class Elements {

	/**
	 * Each value and its label, in order, as DataForm and DataViews read them: a value PHP holds as a number is sent as
	 * text.
	 *
	 * @since 1.14.0
	 *
	 * @param array<array-key, string> $choices Each value and its label, translated.
	 * @return list<array{value: string, label: string}>
	 */
	public static function of( array $choices ): array {
		$elements = array();
		foreach ( $choices as $value => $label ) {
			$elements[] = array(
				'value' => (string) $value,
				'label' => $label,
			);
		}
		return $elements;
	}
}
