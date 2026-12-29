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
			$description['kit'] = KitWords::list();
		}
		return MountShell::open( 'cbuild-form', $form->id, $description, self::summary( $form ) );
	}

	/**
	 * The kit's own words for a list, as `KitWords::list()` says them.
	 *
	 * @since 1.5.0
	 * @api The previous release calls it from outside the class, which its container is checked for (D-208, D-1271).
	 *
	 * @return array{actions: string, edit: string, remove: string, moveUp: string, moveDown: string, moveUpNamed: string, moveDownNamed: string, moves: string, removed: string, undo: string, cancel: string, done: string}
	 */
	public static function words(): array {
		return KitWords::list();
	}

	/**
	 * The words that name each row's menu, as `KitWords::menu()` says them.
	 *
	 * @since 1.5.0
	 * @api The previous release calls it from outside the class, which its container is checked for (D-208, D-1271).
	 */
	public static function menu(): string {
		return KitWords::menu();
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
				esc_html( Labelled::with( $one['label'], $one['message'] ) )
			);
		}
		$count = count( $refused );
		$lead  = sprintf(
			/* translators: %s: how many fields were refused. */
			_n( '%s field needs a change before the form can be saved.', '%s fields need a change before the form can be saved.', $count, 'creative-skateboard-builder' ),
			number_format_i18n( $count )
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
	 * A form's or a table's mount's end.
	 *
	 * @since 1.5.0
	 */
	public static function close(): string {
		return '</div></div>';
	}
}
