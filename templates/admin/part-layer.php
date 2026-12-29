<?php
/**
 * The Part specs panel's Picture card: the Layer image field, the admin kit's Picture card's body (D-1066), drawn by
 * `part-specs.php` inside its specs form's mount (the 1.14.0 audit's FRT-518).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{id: string, name: string, value: string, open: bool, note: string, src: string, box: array{int, int}|null, caption: string, choose: string, remove: string, title: string, types: list<string>}|null $layer The Layer image field. None where the panel has no groups.
 * @var string $cbuild_row The row's classes, the tab's or a variation's.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( null !== $layer ) : ?>
	<?php // The buttons open WordPress's media modal and take its image off; without the script the field takes an attachment's ID, and they stay hidden. From 1.6.0 the body is the admin kit's Picture card (D-1066). ?>
	<?php $cbuild_captioned = ( null !== $layer['box'] || '' !== $layer['src'] ) && '' !== $layer['caption']; ?>
	<details class="cbuild-layer"<?php echo $layer['open'] ? ' open' : ''; ?>>
		<summary><?php echo esc_html( \CreativeBranding\SkateboardBuilder\Admin\PartSpecs\CardNames::picture() ); ?></summary>
		<div class="cbuild-layer__body" id="<?php echo esc_attr( $layer['id'] . '-picture' ); ?>">
			<p class="<?php echo esc_attr( $cbuild_row ); ?> cbuild-layer__field">
				<label for="<?php echo esc_attr( $layer['id'] ); ?>"><?php echo esc_html( $layer['title'] ); ?></label>
				<input
					type="text"
					inputmode="numeric"
					class="short cbuild-layer__id"
					id="<?php echo esc_attr( $layer['id'] ); ?>"
					name="<?php echo esc_attr( $layer['name'] ); ?>"
					value="<?php echo esc_attr( $layer['value'] ); ?>"
					autocomplete="off"
					<?php
					$cbuild_describes = \CreativeBranding\SkateboardBuilder\Admin\Described::by( $layer['id'] . '-id-note', $layer['id'] . '-note', $cbuild_captioned ? $layer['id'] . '-caption' : '' );
					$cbuild_invalid   = false;
					require __DIR__ . '/field.php';
					?>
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
				<button
					type="button"
					class="button cbuild-layer__choose"
					data-cbuild-layer="<?php echo esc_attr( $layer['id'] ); ?>"
					data-cbuild-title="<?php echo esc_attr( $layer['title'] ); ?>"
					data-cbuild-types="<?php echo esc_attr( implode( ',', $layer['types'] ) ); ?>"
					<?php
					$cbuild_describes = $layer['id'] . '-note';
					$cbuild_invalid   = false;
					require __DIR__ . '/field.php';
					?>
					hidden
				><?php echo esc_html( $layer['choose'] ); ?></button>
				<button type="button" class="button-link cbuild-layer__remove" data-cbuild-remove-layer="<?php echo esc_attr( $layer['id'] ); ?>" hidden><?php echo esc_html( $layer['remove'] ); ?></button>
			</p>
			<p class="description cbuild-layer__note" id="<?php echo esc_attr( $layer['id'] . '-note' ); ?>"><?php echo esc_html( $layer['note'] ); ?></p>
		</div>
	</details>
<?php endif; ?>
