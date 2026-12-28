<?php
/**
 * The panel's field a spec key is shown in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The table's field is the maker's chart: a control's id and a refusal's place each said so (the 1.14.0 audit's
 * ADM-308). Every other key is its own field.
 *
 * @since 1.14.0
 */
final class ChartField {

	/**
	 * The field a key is shown in: the chart's for the table, else the key.
	 *
	 * @since 1.14.0
	 *
	 * @param string $key A spec key, or `PanelFields::TABLE`.
	 */
	public static function of( string $key ): string {
		return PanelFields::TABLE === $key ? Chart::KEY : $key;
	}
}
