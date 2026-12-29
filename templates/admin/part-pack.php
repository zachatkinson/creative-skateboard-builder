<?php
/**
 * The Part specs panel's Mixed pack card (D-1901): WooCommerce's own product search, sorted by dragging, and the tick,
 * in the admin kit's pack form's mount; drawn by `part-specs.php` (the 1.14.0 audit's FRT-518).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{id: string, name: string, marker: string, label: string, note: string, placeholder: string, own: int, open: bool, wheels: list<array{id: int, label: string}>, order: array{label: string, up: string, down: string, moved: string}, mixed: array{id: string, name: string, checked: bool, label: string, note: string}}|null $pack The Mixed pack card. 1.7.0's panel sets none.
 * @var array{specs: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null, pack?: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null, builder: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null} $kit The admin kit's forms.
 * @var string $cbuild_row The row's classes, the tab's or a variation's.
 * @var callable(?\CreativeBranding\SkateboardBuilder\Admin\Form\Form): void $cbuild_open Opens a form's mount.
 * @var callable(?\CreativeBranding\SkateboardBuilder\Admin\Form\Form): void $cbuild_close Closes it.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php // The Mixed pack card (D-1901): WooCommerce's own product search, as its Linked Products tab draws it, sorted by dragging, and the tick; null for a part that takes none. ?>
<?php $cbuild_pack = $pack; ?>
<?php if ( null !== $cbuild_pack ) : ?>
	<?php $cbuild_open( $kit['pack'] ?? null ); ?>
	<details class="cbuild-pack"<?php echo $cbuild_pack['open'] ? ' open' : ''; ?>>
		<summary><?php echo esc_html( \CreativeBranding\SkateboardBuilder\Admin\PartSpecs\CardNames::pack() ); ?></summary>
		<input type="hidden" name="<?php echo esc_attr( $cbuild_pack['marker'] ); ?>" value="1" />
		<p class="<?php echo esc_attr( $cbuild_row ); ?>" id="<?php echo esc_attr( $cbuild_pack['id'] . '-field' ); ?>">
			<label for="<?php echo esc_attr( $cbuild_pack['id'] ); ?>" id="<?php echo esc_attr( $cbuild_pack['id'] . '-label' ); ?>"><?php echo esc_html( $cbuild_pack['label'] ); ?></label>
			<?php // Half the row with no script, as WooCommerce's own product searches are, by the stylesheet's class; once the kit draws it in its card, selectWoo's data-width spans the card, even a closed one (D-2065). ?>
			<select
				class="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Admin\ProductSearch::CLASS_NAME ); ?> cbuild-pack__wheels"
				multiple="multiple"
				data-width="100%"
				id="<?php echo esc_attr( $cbuild_pack['id'] ); ?>"
				name="<?php echo esc_attr( $cbuild_pack['name'] ); ?>"
				data-sortable="true"
				data-placeholder="<?php echo esc_attr( $cbuild_pack['placeholder'] ); ?>"
				data-action="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Admin\ProductSearch::ACTION ); ?>"
				data-exclude="<?php echo esc_attr( (string) $cbuild_pack['own'] ); ?>"
				<?php
				$cbuild_describes = $cbuild_pack['id'] . '-note';
				$cbuild_invalid   = false;
				require __DIR__ . '/field.php';
				?>
			>
				<?php foreach ( $cbuild_pack['wheels'] as $cbuild_wheel ) : ?>
					<option value="<?php echo esc_attr( (string) $cbuild_wheel['id'] ); ?>" selected="selected"><?php echo esc_html( $cbuild_wheel['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="description" id="<?php echo esc_attr( $cbuild_pack['id'] . '-note' ); ?>"><?php echo esc_html( $cbuild_pack['note'] ); ?></span>
			<?php // Each wheel with Move up and Move down, beside dragging its chip (WCAG 2.5.7; UX-2, D-2059): drawn by pack-order.ts, as the order is the select's, which the search changes. ?>
			<span
				class="cbuild-pack-order"
				role="list"
				aria-label="<?php echo esc_attr( $cbuild_pack['order']['label'] ); ?>"
				data-cbuild-pack-order="<?php echo esc_attr( $cbuild_pack['id'] ); ?>"
				data-cbuild-up="<?php echo esc_attr( $cbuild_pack['order']['up'] ); ?>"
				data-cbuild-down="<?php echo esc_attr( $cbuild_pack['order']['down'] ); ?>"
				data-cbuild-up-named="<?php echo esc_attr( $cbuild_pack['order']['upNamed'] ); ?>"
				data-cbuild-down-named="<?php echo esc_attr( $cbuild_pack['order']['downNamed'] ); ?>"
				data-cbuild-moved="<?php echo esc_attr( $cbuild_pack['order']['moved'] ); ?>"
				hidden
			></span>
		</p>
		<?php
		$cbuild_class = 'cbuild-pack-mixed';
		$cbuild_box   = $cbuild_pack['mixed'];
		require __DIR__ . '/checkbox-row.php';
		?>
	</details>
	<?php $cbuild_close( $kit['pack'] ?? null ); ?>
<?php endif; ?>
