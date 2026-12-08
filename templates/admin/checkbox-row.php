<?php
/**
 * A checkbox row of Part specs: the label first, as woocommerce_wp_checkbox() writes it, since the panel floats both
 * and a label after the box lay over it (M12's walkthrough); its note tied to it through field.php (COH-D-13,
 * D-2363). A box not ticked sends nothing, so it adds no field to a page of variations (issue #23).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var string                                                                       $cbuild_row   The row's classes, the panel's own.
 * @var string                                                                       $cbuild_class The row's own class.
 * @var array{id: string, name: string, label: string, checked: bool, note: string} $cbuild_box   The box.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<p class="<?php echo esc_attr( $cbuild_row . ' ' . $cbuild_class ); ?>">
	<label for="<?php echo esc_attr( $cbuild_box['id'] ); ?>"><?php echo esc_html( $cbuild_box['label'] ); ?></label>
	<input
		type="checkbox"
		class="checkbox"
		id="<?php echo esc_attr( $cbuild_box['id'] ); ?>"
		name="<?php echo esc_attr( $cbuild_box['name'] ); ?>"
		value="1"
		<?php
		checked( $cbuild_box['checked'] );
		$cbuild_describes = $cbuild_box['id'] . '-note';
		$cbuild_invalid   = false;
		require __DIR__ . '/field.php';
		?>
	/>
	<span class="description" id="<?php echo esc_attr( $cbuild_box['id'] . '-note' ); ?>"><?php echo esc_html( $cbuild_box['note'] ); ?></span>
</p>
