<?php
/**
 * The IDs a control's aria-describedby names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The IDs of a control's note and problem, put together once for every admin template, which field.php prints (S6-5,
 * D-1218; COH-D-16, D-2363).
 *
 * @since 1.9.0
 */
final class Described {

	/**
	 * The IDs with a space between them, each one empty left out; empty for none.
	 *
	 * @since 1.9.0
	 * @api Called by name from `templates/admin/part-specs.php`, `settings-terms.php`, `settings-mapping.php` and
	 *      `build-tab.php`, which the dead-code detector does not read (D-1196).
	 *
	 * @param string ...$ids The IDs, in the order they are read: the note before the problem.
	 */
	public static function by( string ...$ids ): string {
		return implode( ' ', array_filter( $ids, static fn( string $id ): bool => '' !== $id ) ); // An aria-describedby list of IDs.
	}
}
