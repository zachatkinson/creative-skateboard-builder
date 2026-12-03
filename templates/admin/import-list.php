<?php
/**
 * One of the import's lists of rows, the rows that cannot be read or what would change: its heading, its table in
 * the admin kit's mount, a row of text cells each, and how many more it does not list (the 1.6.0 audit's S6-5,
 * D-1218).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{id: string, heading: string, table: \CreativeBranding\SkateboardBuilder\Admin\Form\Table, columns: list<string>, rows: list<list<string>>, more: int} $cbuild_list The list.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h3 id="<?php echo esc_attr( $cbuild_list['id'] ); ?>"><?php echo esc_html( $cbuild_list['heading'] ); ?></h3>
<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::table( $cbuild_list['table'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's mount: its attribute escaped and its JSON written with JSON_HEX_TAG. ?>
<div class="cbuild-scroll" role="region" aria-labelledby="<?php echo esc_attr( $cbuild_list['id'] ); ?>" tabindex="0">
	<table class="widefat striped">
		<thead>
			<tr>
				<?php foreach ( $cbuild_list['columns'] as $cbuild_column ) : ?>
					<th scope="col"><?php echo esc_html( $cbuild_column ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $cbuild_list['rows'] as $cbuild_cells ) : ?>
				<tr>
					<?php foreach ( $cbuild_cells as $cbuild_cell ) : ?>
						<td><?php echo esc_html( $cbuild_cell ); ?></td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php if ( $cbuild_list['more'] > 0 ) : ?>
	<p>
		<?php
		/* translators: %s: how many more rows a list has than it shows. */
		echo esc_html( sprintf( _n( 'And %s more.', 'And %s more.', $cbuild_list['more'], 'creative-skateboard-builder' ), number_format_i18n( $cbuild_list['more'] ) ) );
		?>
	</p>
<?php endif; ?>
<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's own closing tags. ?>
