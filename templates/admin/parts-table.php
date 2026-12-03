<?php
/**
 * A build's parts, a row each by slot: its name, SKU, how many a board takes and its specs (spec: Admin, On orders).
 * Shared by the Build box and the assembly ticket, which name the last two columns and choose the specs each lists
 * (the 1.6.0 audit's S6-5, D-1218).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{slot: string, label: string, name: string, sku: string, quantity: int, specs: list<array{label: string, value: string}>, ticket: list<array{label: string, value: string}>}> $cbuild_rows    The build's rows.
 * @var array{class: string, quantity: string, specs: string, list: 'specs'|'ticket', list_class: string, none: bool}                                                                       $cbuild_columns How the table is drawn: its class, the last two headings, which specs it lists and in what list, and whether a part with none says so.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<table<?php echo '' === $cbuild_columns['class'] ? '' : ' class="' . esc_attr( $cbuild_columns['class'] ) . '"'; ?>>
	<thead>
		<tr>
			<th scope="col"><?php esc_html_e( 'Slot', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Part', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php esc_html_e( 'SKU', 'creative-skateboard-builder' ); ?></th>
			<th scope="col"><?php echo esc_html( $cbuild_columns['quantity'] ); ?></th>
			<th scope="col"><?php echo esc_html( $cbuild_columns['specs'] ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $cbuild_rows as $cbuild_row ) : ?>
			<?php $cbuild_specs = $cbuild_row[ $cbuild_columns['list'] ]; ?>
			<tr>
				<th scope="row"><?php echo esc_html( $cbuild_row['label'] ); ?></th>
				<td><?php echo esc_html( $cbuild_row['name'] ); ?></td>
				<td><?php echo esc_html( $cbuild_row['sku'] ); ?></td>
				<td><?php echo esc_html( number_format_i18n( $cbuild_row['quantity'] ) ); ?></td>
				<td>
					<?php if ( $cbuild_columns['none'] && array() === $cbuild_specs ) : ?>
						<?php /* translators: in the Build box's Specs as sold column, for a part with no spec the build reads. */ ?>
						<?php esc_html_e( 'No specs', 'creative-skateboard-builder' ); ?>
					<?php else : ?>
						<ul class="<?php echo esc_attr( $cbuild_columns['list_class'] ); ?>">
							<?php foreach ( $cbuild_specs as $cbuild_spec ) : ?>
								<li><?php /* translators: 1: a spec's name, such as Deck width. 2: its value, such as 8.5″. */ echo esc_html( sprintf( _x( '%1$s: %2$s', 'a spec and its value', 'creative-skateboard-builder' ), $cbuild_spec['label'], $cbuild_spec['value'] ) ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
