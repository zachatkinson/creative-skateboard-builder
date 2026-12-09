<?php
/**
 * A DataViews table's mount.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A table's mount's start, with its description: `TableMount` opens a plain table's and `TableExtras` one with what
 * its rows keep beside their words. Each wrote the call and the mount's class (the 1.9.0 release audit's COH-B2-15,
 * D-2348).
 *
 * @since 1.9.0
 */
final class TableShell {

	/**
	 * The mount's class, which the admin kit's script finds a table by.
	 *
	 * @since 1.9.0
	 */
	public const string CLASS_NAME = 'cbuild-table';

	/**
	 * The mount's start.
	 *
	 * @since 1.9.0
	 *
	 * @param string       $id          The table's ID.
	 * @param array<mixed> $description What the kit draws.
	 */
	public static function open( string $id, array $description ): string {
		return MountShell::open( self::CLASS_NAME, $id, $description, '' );
	}
}
