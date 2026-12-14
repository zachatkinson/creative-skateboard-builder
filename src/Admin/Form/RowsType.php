<?php
/**
 * A list's field type.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A list's field type. A holder of its own, as 1.6.0's `Field::ROWS` was private, and a request that began on 1.6.0
 * can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class RowsType {

	/**
	 * A list's type: rows of columns, drawn as a table with a modal (docs/ADMIN-KIT.md), not one of DataForm's.
	 */
	public const string NAME = 'rows';
}
