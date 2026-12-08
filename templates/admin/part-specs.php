<?php
/**
 * The Part specs panel: a tab of the product data box, or a group of fields in a variation.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{label: string, open: bool, fields: list<array{key?: string, id: string, name: string, label: string, value: string, note: string, options: array<int|string, string>|null, charts: array<string, array<string, string>>}>}> $groups The groups of fields. None on the tab of a product no kit takes.
 * @var bool $whole Whether this is the tab's panel (true) or a variation's fields (false).
 * @var array{id: string, name: string, value: string, open: bool, note: string, src: string, box: array{int, int}|null, caption: string, choose: string, remove: string, title: string, types: list<string>}|null $layer The Layer image field (from 0.7.0). None where the panel has no groups.
 * @var array{id: string, name: string, checked: bool, label: string, note: string}|null $offer "Not offered in the builder" (from 1.2.0). None where the panel has no groups and it is not ticked.
 * @var array{id: string, name: string, value: string, open: bool, label: string, note: string}|null $rank The part's rank in its slot (from 1.3.0), a group open where the part has one. None where the panel has no groups and the part has no rank.
 * @var list<string> $scripts The addresses of the admin kit's scripts for the panel, in the order they run, which the screen's script loads once the panel is opened (from 1.5.0, D-621): the script every screen on the kit shares, then the panel's own (D-681). None for a variation, or a build without them.
 * @var array{specs: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null, pack?: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null, builder: \CreativeBranding\SkateboardBuilder\Admin\Form\Form|null} $kit The admin kit's forms (from 1.5.0, D-621): the specs' groups, the Mixed pack card (from 1.8.0, D-1901), and "In the builder", which DataForm stands in front of. Each mount holds the server's own controls, which are the page with no script. None where the panel draws none of a form's fields.
 * @var array{id: string, name: string, checked: bool, label: string, note: string}|null $graphic "Takes your own graphic" (from 1.9.0, D-2111), on a deck product's tab. 1.8.0's panel sets none.
 * @var array<string, string> $problems What the last save refused, by spec key, each as a sentence (from 1.9.0, D-2398). 1.8.0's panel sets none.
 * @var array{id: string, name: string, marker: string, label: string, note: string, placeholder: string, own: int, open: bool, wheels: list<array{id: int, label: string}>, order: array{label: string, up: string, down: string, moved: string}, mixed: array{id: string, name: string, checked: bool, label: string, note: string}}|null $pack The Mixed pack card (from 1.8.0, D-1901): "Wheels in this pack" and the tick, on a wheel product's tab. 1.7.0's panel sets none.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_row = $whole ? 'form-field' : 'form-row form-row-full';
// A request that began on 1.8.0 sets no $problems (D-1611).
$cbuild_problems = $problems ?? array();
// The admin kit's mounts (D-621), which escape the forms' descriptions and their summaries.
$cbuild_open  = static function ( ?\CreativeBranding\SkateboardBuilder\Admin\Form\Form $form ): void {
	if ( null !== $form ) {
		echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::open( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Mount escapes the form's description and its summary.
	}
};
$cbuild_close = static function ( ?\CreativeBranding\SkateboardBuilder\Admin\Form\Form $form ): void {
	if ( null !== $form ) {
		echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Two closing tags.
	}
};
?>
<?php if ( $whole ) : ?>
<div id="cbuild_part_specs" class="panel woocommerce_options_panel hidden"<?php echo array() === $scripts ? '' : ' data-cbuild-kit="' . esc_attr( implode( ' ', array_map( 'esc_url', $scripts ) ) ) . '"'; ?>>
	<div class="options_group">
<?php endif; ?>
<?php if ( $whole ) : ?>
<div class="cbuild-part-specs">
<?php else : ?>
<fieldset class="cbuild-part-specs">
	<legend><strong><?php esc_html_e( 'Part specs', 'creative-skateboard-builder' ); ?></strong></legend>
<?php endif; ?>
	<p class="<?php echo esc_attr( $cbuild_row ); ?>">
		<?php if ( array() === $groups ) : ?>
			<?php esc_html_e( 'No kit takes this product, so the builder needs nothing of it. To make it a part, put it in a category or brand that a kit\'s slot takes, or name it in a slot, then save. Its fields appear here.', 'creative-skateboard-builder' ); ?>
		<?php elseif ( $whole ) : ?>
			<?php esc_html_e( 'What the builder needs to know of this part to check that it fits. Fill in the group that matches it and leave the rest. A measurement takes a decimal or a fraction: 8.25 or 8 1/4. On a variable product, each variation takes these values unless it has its own.', 'creative-skateboard-builder' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'A field left blank takes the parent product\'s value.', 'creative-skateboard-builder' ); ?>
		<?php endif; ?>
	</p>
	<?php $cbuild_open( $kit['specs'] ); ?>
	<?php // A closed group holds nothing, so its fields are disabled and add nothing to the product's form; the screen's script enables them when the group opens (issue #23). ?>
	<?php foreach ( $groups as $cbuild_group ) : ?>
		<details<?php echo $cbuild_group['open'] ? ' open' : ''; ?>>
			<summary><?php echo esc_html( $cbuild_group['label'] ); ?></summary>
			<?php foreach ( $cbuild_group['fields'] as $cbuild_field ) : ?>
				<?php
				// Tied to its note and to what the last save refused, as every admin form's controls are (field.php, D-2398).
				$cbuild_problem   = $cbuild_problems[ $cbuild_field['key'] ?? '' ] ?? '';
				$cbuild_describes = trim( ( '' !== $cbuild_problem ? $cbuild_field['id'] . '-problem ' : '' ) . ( '' !== $cbuild_field['note'] ? $cbuild_field['id'] . '-note' : '' ) );
				$cbuild_invalid   = '' !== $cbuild_problem;
				?>
				<p class="<?php echo esc_attr( $cbuild_row ); ?>">
					<label for="<?php echo esc_attr( $cbuild_field['id'] ); ?>"><?php echo esc_html( $cbuild_field['label'] ); ?></label>
					<?php if ( null === $cbuild_field['options'] ) : ?>
						<input
							type="text"
							class="short"
							id="<?php echo esc_attr( $cbuild_field['id'] ); ?>"
							name="<?php echo esc_attr( $cbuild_field['name'] ); ?>"
							value="<?php echo esc_attr( $cbuild_field['value'] ); ?>"
							autocomplete="off"
							<?php disabled( ! $cbuild_group['open'] ); ?>
							<?php require __DIR__ . '/field.php'; ?>
						/>
					<?php else : ?>
						<select
							class="short"
							id="<?php echo esc_attr( $cbuild_field['id'] ); ?>"
							name="<?php echo esc_attr( $cbuild_field['name'] ); ?>"
							<?php disabled( ! $cbuild_group['open'] ); ?>
							<?php require __DIR__ . '/field.php'; ?>
						>
							<?php if ( ! isset( $cbuild_field['options'][''] ) ) : ?>
								<option value=""><?php esc_html_e( 'Not set', 'creative-skateboard-builder' ); ?></option>
							<?php endif; ?>
							<?php foreach ( $cbuild_field['options'] as $cbuild_value => $cbuild_label ) : ?>
								<option value="<?php echo esc_attr( (string) $cbuild_value ); ?>" <?php selected( $cbuild_field['value'], (string) $cbuild_value ); ?>><?php echo esc_html( $cbuild_label ); ?></option>
							<?php endforeach; ?>
							<?php foreach ( $cbuild_field['charts'] as $cbuild_chart => $cbuild_sizes ) : ?>
								<optgroup label="<?php echo esc_attr( $cbuild_chart ); ?>">
									<?php foreach ( $cbuild_sizes as $cbuild_value => $cbuild_label ) : ?>
										<option value="<?php echo esc_attr( (string) $cbuild_value ); ?>" <?php selected( $cbuild_field['value'], (string) $cbuild_value ); ?>><?php echo esc_html( $cbuild_label ); ?></option>
									<?php endforeach; ?>
								</optgroup>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<?php // What the save refused, then the note, each read with the field. ?>
					<?php if ( '' !== $cbuild_problem ) : ?>
						<span class="cbuild-part-problem" id="<?php echo esc_attr( $cbuild_field['id'] . '-problem' ); ?>"><?php echo esc_html( $cbuild_problem ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $cbuild_field['note'] ) : ?>
						<span class="description" id="<?php echo esc_attr( $cbuild_field['id'] . '-note' ); ?>"><?php echo esc_html( $cbuild_field['note'] ); ?></span>
					<?php endif; ?>
				</p>
			<?php endforeach; ?>
		</details>
	<?php endforeach; ?>
	<?php if ( null !== $layer ) : ?>
		<?php // The buttons open WordPress's media modal and take its image off; without the script the field takes an attachment's ID, and they stay hidden. From 1.6.0 the body is the admin kit's Picture card (D-1066). ?>
		<?php $cbuild_captioned = ( null !== $layer['box'] || '' !== $layer['src'] ) && '' !== $layer['caption']; ?>
		<details class="cbuild-layer"<?php echo $layer['open'] ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Picture', 'creative-skateboard-builder' ); ?></summary>
			<div class="cbuild-layer__body" id="<?php echo esc_attr( $layer['id'] . '-picture' ); ?>">
				<p class="<?php echo esc_attr( $cbuild_row ); ?> cbuild-layer__field">
					<label for="<?php echo esc_attr( $layer['id'] ); ?>"><?php esc_html_e( 'Layer image', 'creative-skateboard-builder' ); ?></label>
					<input
						type="text"
						inputmode="numeric"
						class="short cbuild-layer__id"
						id="<?php echo esc_attr( $layer['id'] ); ?>"
						name="<?php echo esc_attr( $layer['name'] ); ?>"
						value="<?php echo esc_attr( $layer['value'] ); ?>"
						autocomplete="off"
						aria-describedby="<?php echo esc_attr( $layer['id'] . '-id-note ' . $layer['id'] . '-note' . ( $cbuild_captioned ? ' ' . $layer['id'] . '-caption' : '' ) ); ?>"
						<?php disabled( ! $layer['open'] ); ?>
					/>
					<span class="description" id="<?php echo esc_attr( $layer['id'] . '-id-note' ); ?>"><?php esc_html_e( 'The image\'s attachment ID in the Media Library.', 'creative-skateboard-builder' ); ?></span>
				</p>
				<?php if ( null !== $layer['box'] || '' !== $layer['src'] ) : ?>
					<figure class="cbuild-layer__preview" id="<?php echo esc_attr( $layer['id'] . '-preview' ); ?>">
						<div class="cbuild-layer__box"<?php echo null === $layer['box'] ? '' : ' style="' . esc_attr( sprintf( 'inline-size:%dpx;block-size:%dpx', $layer['box'][0], $layer['box'][1] ) ) . '"'; ?>>
							<img alt="" src="<?php echo esc_url( $layer['src'] ); ?>"<?php echo '' === $layer['src'] ? ' hidden' : ''; ?>>
						</div>
						<?php if ( $cbuild_captioned ) : ?>
							<figcaption class="description" id="<?php echo esc_attr( $layer['id'] . '-caption' ); ?>"><?php echo esc_html( $layer['caption'] ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>
				<p class="cbuild-layer__actions">
					<button type="button" class="button cbuild-layer__choose" data-cbuild-layer="<?php echo esc_attr( $layer['id'] ); ?>" data-cbuild-title="<?php echo esc_attr( $layer['title'] ); ?>" data-cbuild-types="<?php echo esc_attr( implode( ',', $layer['types'] ) ); ?>" aria-describedby="<?php echo esc_attr( $layer['id'] . '-note' ); ?>" hidden><?php echo esc_html( $layer['choose'] ); ?></button>
					<button type="button" class="button-link cbuild-layer__remove" data-cbuild-remove-layer="<?php echo esc_attr( $layer['id'] ); ?>" hidden><?php echo esc_html( $layer['remove'] ); ?></button>
				</p>
				<p class="description cbuild-layer__note" id="<?php echo esc_attr( $layer['id'] . '-note' ); ?>"><?php echo esc_html( $layer['note'] ); ?></p>
			</div>
		</details>
	<?php endif; ?>
	<?php $cbuild_close( $kit['specs'] ); ?>
	<?php // The Mixed pack card (D-1901): WooCommerce's own product search, as its Linked Products tab draws it, sorted by dragging, and the tick. A request that began on 1.7.0 sets no $pack. ?>
	<?php $cbuild_pack = $pack ?? null; ?>
	<?php if ( null !== $cbuild_pack ) : ?>
		<?php $cbuild_open( $kit['pack'] ?? null ); ?>
		<details class="cbuild-pack"<?php echo $cbuild_pack['open'] ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Wheel pack', 'creative-skateboard-builder' ); ?></summary>
			<input type="hidden" name="<?php echo esc_attr( $cbuild_pack['marker'] ); ?>" value="1" />
			<p class="<?php echo esc_attr( $cbuild_row ); ?>" id="<?php echo esc_attr( $cbuild_pack['id'] . '-field' ); ?>">
				<label for="<?php echo esc_attr( $cbuild_pack['id'] ); ?>" id="<?php echo esc_attr( $cbuild_pack['id'] . '-label' ); ?>"><?php echo esc_html( $cbuild_pack['label'] ); ?></label>
				<?php // Half the row with no script, as WooCommerce's own product searches are, by the stylesheet's class; once the kit draws it in its card, selectWoo's data-width spans the card, even a closed one (D-2065). ?>
				<select
					class="wc-product-search cbuild-pack__wheels"
					multiple="multiple"
					data-width="100%"
					id="<?php echo esc_attr( $cbuild_pack['id'] ); ?>"
					name="<?php echo esc_attr( $cbuild_pack['name'] ); ?>"
					data-sortable="true"
					data-placeholder="<?php echo esc_attr( $cbuild_pack['placeholder'] ); ?>"
					data-action="woocommerce_json_search_products_and_variations"
					data-exclude="<?php echo esc_attr( (string) $cbuild_pack['own'] ); ?>"
					aria-describedby="<?php echo esc_attr( $cbuild_pack['id'] . '-note' ); ?>"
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
					data-cbuild-moved="<?php echo esc_attr( $cbuild_pack['order']['moved'] ); ?>"
					hidden
				></span>
			</p>
			<?php // The label first, as woocommerce_wp_checkbox() writes it (M12's walkthrough). ?>
			<p class="<?php echo esc_attr( $cbuild_row ); ?> cbuild-pack-mixed">
				<label for="<?php echo esc_attr( $cbuild_pack['mixed']['id'] ); ?>"><?php echo esc_html( $cbuild_pack['mixed']['label'] ); ?></label>
				<input
					type="checkbox"
					class="checkbox"
					id="<?php echo esc_attr( $cbuild_pack['mixed']['id'] ); ?>"
					name="<?php echo esc_attr( $cbuild_pack['mixed']['name'] ); ?>"
					value="1"
					<?php checked( $cbuild_pack['mixed']['checked'] ); ?>
					aria-describedby="<?php echo esc_attr( $cbuild_pack['mixed']['id'] . '-note' ); ?>"
				/>
				<span class="description" id="<?php echo esc_attr( $cbuild_pack['mixed']['id'] . '-note' ); ?>"><?php echo esc_html( $cbuild_pack['mixed']['note'] ); ?></span>
			</p>
		</details>
		<?php $cbuild_close( $kit['pack'] ?? null ); ?>
	<?php endif; ?>
	<?php // In the builder, last (D-621): Not offered, a deck's Takes your own graphic and the rank. ?>
	<?php $cbuild_open( $kit['builder'] ); ?>
	<?php if ( null !== $offer ) : ?>
		<?php // A box not ticked sends nothing, so it adds no field to a page of variations (issue #23). ?>
		<?php // The label first, as woocommerce_wp_checkbox() writes it: the panel floats both, and a label after the box lay over it (M12's walkthrough). ?>
		<p class="<?php echo esc_attr( $cbuild_row ); ?> cbuild-not-offered">
			<label for="<?php echo esc_attr( $offer['id'] ); ?>"><?php echo esc_html( $offer['label'] ); ?></label>
			<input
				type="checkbox"
				class="checkbox"
				id="<?php echo esc_attr( $offer['id'] ); ?>"
				name="<?php echo esc_attr( $offer['name'] ); ?>"
				value="1"
				<?php checked( $offer['checked'] ); ?>
				aria-describedby="<?php echo esc_attr( $offer['id'] . '-note' ); ?>"
			/>
			<span class="description" id="<?php echo esc_attr( $offer['id'] . '-note' ); ?>"><?php echo esc_html( $offer['note'] ); ?></span>
		</p>
	<?php endif; ?>
	<?php // A deck's Takes your own graphic (D-2111). A request that began on 1.8.0 sets no $graphic. ?>
	<?php $cbuild_graphic = $graphic ?? null; ?>
	<?php if ( null !== $cbuild_graphic ) : ?>
		<p class="<?php echo esc_attr( $cbuild_row ); ?> cbuild-takes-graphic">
			<label for="<?php echo esc_attr( $cbuild_graphic['id'] ); ?>"><?php echo esc_html( $cbuild_graphic['label'] ); ?></label>
			<input
				type="checkbox"
				class="checkbox"
				id="<?php echo esc_attr( $cbuild_graphic['id'] ); ?>"
				name="<?php echo esc_attr( $cbuild_graphic['name'] ); ?>"
				value="1"
				<?php checked( $cbuild_graphic['checked'] ); ?>
				aria-describedby="<?php echo esc_attr( $cbuild_graphic['id'] . '-note' ); ?>"
			/>
			<span class="description" id="<?php echo esc_attr( $cbuild_graphic['id'] . '-note' ); ?>"><?php echo esc_html( $cbuild_graphic['note'] ); ?></span>
		</p>
	<?php endif; ?>
	<?php if ( null !== $rank ) : ?>
		<?php // The shop's rank for smart swaps' "better" (#135, D-395): a whole number, higher being better. Closed, its field is disabled, as every group's (issue #23). ?>
		<details class="cbuild-rank"<?php echo $rank['open'] ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'Rank', 'creative-skateboard-builder' ); ?></summary>
			<p class="<?php echo esc_attr( $cbuild_row ); ?>">
				<label for="<?php echo esc_attr( $rank['id'] ); ?>"><?php echo esc_html( $rank['label'] ); ?></label>
				<input
					type="number"
					class="short"
					min="0"
					max="999999999"
					step="1"
					inputmode="numeric"
					id="<?php echo esc_attr( $rank['id'] ); ?>"
					name="<?php echo esc_attr( $rank['name'] ); ?>"
					value="<?php echo esc_attr( $rank['value'] ); ?>"
					autocomplete="off"
					aria-describedby="<?php echo esc_attr( $rank['id'] . '-note' ); ?>"
					<?php disabled( ! $rank['open'] ); ?>
				/>
				<span class="description" id="<?php echo esc_attr( $rank['id'] . '-note' ); ?>"><?php echo esc_html( $rank['note'] ); ?></span>
			</p>
		</details>
	<?php endif; ?>
	<?php $cbuild_close( $kit['builder'] ); ?>
<?php if ( $whole ) : ?>
</div>
	</div>
</div>
<?php else : ?>
</fieldset>
<?php endif; ?>
