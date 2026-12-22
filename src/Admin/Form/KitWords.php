<?php
/**
 * The admin kit's own words, translated.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Translates the words the admin kit says the same on every screen: a list's row actions, the snackbar after a
 * removal and the modal's buttons, each row's menu, and how many rows a table holds past those it shows (the cohesion
 * review's C-49 and C-50, D-1231).
 *
 * @since 1.7.0 From `Mount` (1.5.0).
 */
final class KitWords {

	/**
	 * The kit's own words for a list: its row actions, the snackbar after a removal and the modal's buttons.
	 *
	 * @since 1.7.0
	 *
	 * @return array{actions: string, edit: string, remove: string, moveUp: string, moveDown: string, moveUpNamed: string, moveDownNamed: string, moves: string, removed: string, undo: string, cancel: string, done: string}
	 */
	public static function list(): array {
		return array(
			'actions'       => self::menu(),
			'edit'          => __( 'Edit', 'creative-skateboard-builder' ),
			'remove'        => __( 'Remove', 'creative-skateboard-builder' ),
			'moveUp'        => __( 'Move up', 'creative-skateboard-builder' ),
			'moveDown'      => __( 'Move down', 'creative-skateboard-builder' ),
			/* translators: %s: the words in a row's first column, such as a layer's slot. Names the row's arrow. */
			'moveUpNamed'   => __( 'Move up %s', 'creative-skateboard-builder' ),
			/* translators: %s: the words in a row's first column, such as a layer's slot. Names the row's arrow. */
			'moveDownNamed' => __( 'Move down %s', 'creative-skateboard-builder' ),
			// The heading of a fixed set's column of arrows (#400, D-4080).
			'moves'         => __( 'Actions', 'creative-skateboard-builder' ),
			'removed'       => __( 'Row removed.', 'creative-skateboard-builder' ),
			'undo'          => __( 'Undo', 'creative-skateboard-builder' ),
			'cancel'        => __( 'Cancel', 'creative-skateboard-builder' ),
			'done'          => __( 'Done', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * The words that name each row's menu of actions in the kit's lists and tables, by the row's first cell: DataViews
	 * names every one "Actions" (D-801).
	 *
	 * @since 1.7.0
	 */
	public static function menu(): string {
		/* translators: %s: the words in a row's first column, such as a size or a maker's name. Names the row's menu of actions. */
		return __( 'Actions for %s', 'creative-skateboard-builder' );
	}

	/**
	 * How many more rows a table has than it shows, such as "And 5 more.".
	 *
	 * @since 1.7.0
	 *
	 * @param int $count How many more.
	 */
	public static function more( int $count ): string {
		// The footnote is text in the table's JSON, so French's `&nbsp;` is the character. The kit may not use the plugin's
		// `Words\PlainNumber` (deptrac's AdminKit layer), so it decodes as that does.
		$number = html_entity_decode( number_format_i18n( $count ), ENT_QUOTES, 'UTF-8' );
		/* translators: %s: how many more rows a list has than it shows. */
		return sprintf( _n( 'And %s more.', 'And %s more.', $count, 'creative-skateboard-builder' ), $number );
	}
}
