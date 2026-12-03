<?php
/**
 * The markup the admin kit's script finds: the server's form, with its description beside it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A screen prints its form's controls as it always has, between open() and close(). The script reads the description,
 * draws DataForm beside the server's controls and hides them, and writes each value back into them, so the page works
 * the same with no script (M15's principle 1, docs/ADMIN-KIT.md).
 *
 *     <div class="cbuild-form" data-cbuild-form="{id}">
 *       {the refusals' summary, where the server refused anything}
 *       <script type="application/json" class="cbuild-form__description">{description}</script>
 *       <div class="cbuild-form__server">{the server's controls}</div>
 *     </div>
 *
 * @since 1.5.0
 */
final class Mount {

	/**
	 * The mount's start, with the form's description.
	 *
	 * @since 1.5.0
	 *
	 * @param Form $form The form.
	 */
	public static function open( Form $form ): string {
		$description = $form->toArray();
		if ( $form->hasList() ) {
			$description['kit'] = self::words();
		}
		return self::shell( 'cbuild-form', $form->id, $description, self::summary( $form ) );
	}

	/**
	 * The kit's own words for a list: its row actions, the snackbar after a removal and the modal's buttons.
	 *
	 * @since 1.5.0
	 *
	 * @return array{actions: string, edit: string, remove: string, moveUp: string, moveDown: string, moveUpNamed: string, moveDownNamed: string, removed: string, undo: string, cancel: string, done: string}
	 */
	public static function words(): array {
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
	 * @since 1.5.0
	 */
	public static function menu(): string {
		/* translators: %s: the words in a row's first column, such as a size or a maker's name. Names the row's menu of actions. */
		return __( 'Actions for %s', 'creative-skateboard-builder' );
	}

	/**
	 * The id a screen gives a field's own control, which the summary's link goes to on a page with no script: the one
	 * the field names (`Field::at()`), or the kit's.
	 *
	 * @since 1.5.0
	 *
	 * @param Form   $form  The form.
	 * @param string $field The field's id.
	 */
	public static function controlId( Form $form, string $field ): string {
		return $form->control( $field ) ?? 'cbuild-form-' . $form->id . '-' . $field;
	}

	/**
	 * One notice naming every refusal, a link to each field (M15's research, recommendation 13): inline, so core's
	 * common.js leaves it in the form, and focusable, so the script can move focus to it as the page loads. None where
	 * nothing was refused. A message that starts with its field's label, as Part specs' "Deck width was not saved: …"
	 * does, is listed as it is, not after the label again; and where the page's own notice lists each refusal, the
	 * summary is printed hidden, its links kept for the notice's (D-772).
	 *
	 * @param Form $form The form.
	 */
	private static function summary( Form $form ): string {
		$refused = $form->refusals();
		if ( array() === $refused ) {
			return '';
		}
		$items = '';
		foreach ( $refused as $one ) {
			$items .= sprintf(
				'<li><a href="#%1$s" data-cbuild-field="%2$s">%3$s</a></li>',
				esc_attr( self::controlId( $form, $one['id'] ) ),
				esc_attr( $one['id'] ),
				esc_html(
					/* translators: 1: a field's label, 2: why the server refused its value. */
					str_starts_with( $one['message'], $one['label'] . ' ' ) ? $one['message'] : sprintf( __( '%1$s: %2$s', 'creative-skateboard-builder' ), $one['label'], $one['message'] )
				)
			);
		}
		$count = count( $refused );
		$lead  = sprintf(
			/* translators: %d: how many fields were refused. */
			_n( '%d field needs a change before the form can be saved.', '%d fields need a change before the form can be saved.', $count, 'creative-skateboard-builder' ),
			$count
		);
		return wp_get_admin_notice(
			'<p>' . esc_html( $lead ) . '</p><ul>' . $items . '</ul>',
			array(
				'type'               => 'error',
				'additional_classes' => array( 'inline', 'cbuild-form__summary' ),
				// A bare attribute is a value under a number (wp-includes/functions.php, wp_get_admin_notice()).
				'attributes'         => array( 'tabindex' => '-1' ) + ( $form->listed ? array( 'hidden' ) : array() ),
				'paragraph_wrap'     => false,
			)
		);
	}

	/**
	 * A DataViews table's mount's start, with the table's description; `close()` ends it (the cohesion review's C-46,
	 * D-1229).
	 *
	 * @since 1.7.0 From `Table::open()` (1.5.0).
	 * @api Called by name from `templates/admin/check.php` and `templates/admin/import-list.php`, which the dead-code
	 *      detector does not read (D-1196, D-1194).
	 *
	 * @param Table $table The table.
	 */
	public static function table( Table $table ): string {
		return self::shell( 'cbuild-table', $table->id, $table->toArray(), '' );
	}

	/**
	 * A mount's start: its box, named by its kind and its ID, what is said before the description, the description as
	 * JSON in a script that is not run, and the box for the server's own controls.
	 *
	 * @param string       $kind        The mount's class: `cbuild-form` or `cbuild-table`.
	 * @param string       $id          The form's or the table's ID.
	 * @param array<mixed> $description What the kit draws.
	 * @param string       $before      HTML said before the description, already escaped.
	 */
	private static function shell( string $kind, string $id, array $description, string $before ): string {
		// JSON_HEX_TAG writes < and > as \u003C and \u003E, so no field's or row's words can end the script early.
		$json = wp_json_encode( $description, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES );
		return sprintf(
			'<div class="%1$s" data-%1$s="%2$s">%4$s<script type="application/json" class="%1$s__description">%3$s</script><div class="%1$s__server">',
			$kind,
			esc_attr( $id ),
			false === $json ? '{}' : $json,
			$before
		);
	}

	/**
	 * A form's or a table's mount's end.
	 *
	 * @since 1.5.0
	 */
	public static function close(): string {
		return '</div></div>';
	}
}
