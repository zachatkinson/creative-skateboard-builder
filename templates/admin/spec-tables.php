<?php
/**
 * WooCommerce > Builder: the makers' charts, and the form that adds one.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{id: int, name: string, sizes: int, parts: int, read_on: string, read?: string, url: string, delete: string, question: string, lose: string}> $charts The charts, by name.
 * @var \CreativeBranding\SkateboardBuilder\Admin\Form\Form $adding The form that adds a chart, for the admin kit.
 * @var string                                             $notice  What happened, '' when nothing did.
 * @var bool                                               $failed  Whether the notice is of something refused.
 * @var string                                             $name    The name typed for a new chart, when it was refused.
 * @var string                                             $problem What was wrong with it, '' when nothing was.
 * @var string                                             $nonce   The forms' nonce action.
 * @var string                                             $back    The page's own address.
 * @var list<array{label: string, url: string, current: bool}> $tabs The page's tabs.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<?php
	// The header's Add chart goes to the form under the list, which a script opens in a modal (D-1021).
	$cbuild_header = array(
		'title'    => __( 'Builder', 'creative-skateboard-builder' ),
		'sentence' => __( 'A truck maker\'s size chart: for each size, the axle width, the decks it fits and the rest. A truck that names its size in a chart, on its Part specs, takes that row\'s figures.', 'creative-skateboard-builder' ),
		'crumbs'   => array(),
		'tabs'     => $tabs,
		'action'   => array(
			'label' => __( 'Add a chart', 'creative-skateboard-builder' ),
			'link'  => '#cbuild-add',
		),
	);
	require __DIR__ . '/builder-header.php';
	?>
	<?php if ( '' !== $notice ) : ?>
		<div class="notice <?php echo $failed ? 'notice-error' : 'notice-success'; ?>"><p><?php echo esc_html( $notice ); ?></p></div>
	<?php endif; ?>
	<?php
	// The admin kit's table, as every list in the admin is drawn (the 1.6.0 audit's S6-1, D-1826): the server's table
	// is the page with no script, and its Delete is a link to the page that asks first. With one, each row's Delete
	// asks in a modal and posts the form under the table.
	$cbuild_table = \CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartTable::of( $charts );
	echo $cbuild_table->open(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's mount: its attribute escaped and its JSON written with JSON_HEX_TAG.
	?>
			<?php if ( array() === $charts ) : ?>
				<p><?php esc_html_e( 'There are no charts yet.', 'creative-skateboard-builder' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Maker', 'creative-skateboard-builder' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Sizes', 'creative-skateboard-builder' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Parts using it', 'creative-skateboard-builder' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Read on', 'creative-skateboard-builder' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'creative-skateboard-builder' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $charts as $cbuild_chart ) : ?>
							<tr>
								<th scope="row"><a href="<?php echo esc_url( $cbuild_chart['url'] ); ?>"><?php echo esc_html( $cbuild_chart['name'] ); ?></a></th>
								<td><?php echo esc_html( number_format_i18n( $cbuild_chart['sizes'] ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( $cbuild_chart['parts'] ) ); ?></td>
								<?php // 1.6.0's SpecTablesScreen gives `read_on` alone (D-1762, D-1611). ?>
								<td><?php echo esc_html( $cbuild_chart['read'] ?? $cbuild_chart['read_on'] ); ?></td>
								<td>
									<a class="button-link button-link-delete" href="<?php echo esc_url( $cbuild_chart['delete'] ); ?>">
										<?php
										/* translators: %s: a truck maker's name, such as Independent. */
										echo esc_html( sprintf( __( 'Delete the chart %s', 'creative-skateboard-builder' ), $cbuild_chart['name'] ) );
										?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
	<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The kit's own closing tags. ?>
	<form method="post" action="<?php echo esc_url( $back ); ?>" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartTable::DELETE_FORM ); ?>" hidden>
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( $nonce ) ); ?>" />
		<?php wp_referer_field(); ?>
		<input type="hidden" name="cbuild_action" value="delete" />
		<input type="hidden" name="cbuild_table" value="" />
	</form>

	<div id="cbuild-add" class="cbuild-add" data-cbuild-cancel="<?php esc_attr_e( 'Cancel', 'creative-skateboard-builder' ); ?>">
	<h2><?php esc_html_e( 'Add a chart', 'creative-skateboard-builder' ); ?></h2>
	<form method="post" action="<?php echo esc_url( $back ); ?>">
		<?php wp_nonce_field( $nonce ); ?>
		<input type="hidden" name="cbuild_action" value="add" />
		<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::open( $adding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Mount escapes the form's description and its summary. ?>
		<?php if ( '' !== $problem ) : ?>
			<div class="notice notice-error inline" id="cbuild-name-problem"><p><?php echo esc_html( $problem ); ?></p></div>
		<?php endif; ?>
		<p>
			<label for="cbuild-name"><?php esc_html_e( 'Maker\'s name', 'creative-skateboard-builder' ); ?></label><br />
			<input
				type="text"
				class="regular-text"
				id="cbuild-name"
				name="cbuild_name"
				value="<?php echo esc_attr( $name ); ?>"
				autocomplete="off"
				<?php
				$cbuild_invalid   = '' !== $problem;
				$cbuild_describes = $cbuild_invalid ? 'cbuild-name-problem' : '';
				require __DIR__ . '/field.php';
				?>
			/>
		</p>
		<?php echo \CreativeBranding\SkateboardBuilder\Admin\Form\Mount::close(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Two closing tags. ?>
		<?php submit_button( __( 'Add chart', 'creative-skateboard-builder' ), 'secondary', 'submit', true ); ?>
	</form>
	</div>
</div>
