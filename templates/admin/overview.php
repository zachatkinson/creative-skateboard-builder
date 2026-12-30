<?php
/**
 * WooCommerce > Builder, Overview (#391, D-4065): server markup with no script.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{label: string, url: string, current: bool}>                                   $tabs    The page's tabs.
 * @var list<array{step: string, label: string, done: bool, link: string, action: string}>        $steps   "Set up the builder", in order.
 * @var string                                                                                   $done    How many steps are done, in words.
 * @var bool                                                                                     $shows   Whether the list is shown.
 * @var bool                                                                                     $left    Whether the shop hid the list with a step left.
 * @var list<array{id: string, title: string, figure: string, line: string, note: string, link: string, action: string}> $tiles The four tiles.
 * @var list<array{number: string, edit: string, decks: string, placed: string}>                 $waiting The graphics to approve, the oldest first.
 * @var string                                                                                   $more    The link's words to every order with one, or ''.
 * @var string                                                                                   $orders  The Orders list's view of them.
 * @var list<array{status: string, said: string, label: string}>|null                            $health  The plugin's Site Health results, null for who may not view Site Health.
 * @var string                                                                                   $nonce   The form's nonce action.
 * @var string                                                                                   $back    The tab's own address.
 * @var string                                                                                   $add     Where a kit is added.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="wrap">
	<?php
	$cbuild_header = array(
		'title'    => __( 'Builder', 'creative-skateboard-builder' ),
		'sentence' => __( 'What needs you, and how the builder stands.', 'creative-skateboard-builder' ),
		'crumbs'   => array(),
		'tabs'     => $tabs,
		'action'   => array(
			'label' => __( 'Add a kit', 'creative-skateboard-builder' ),
			'link'  => $add,
		),
	);
	require __DIR__ . '/builder-header.php';
	?>
	<div class="cbuild-overview">
		<?php if ( $shows ) : ?>
			<section class="cbuild-overview__box cbuild-overview__setup" aria-labelledby="cbuild-overview-setup">
				<div class="cbuild-overview__head">
					<h2 id="cbuild-overview-setup"><?php esc_html_e( 'Set up the builder', 'creative-skateboard-builder' ); ?></h2>
					<p class="cbuild-overview__line"><?php echo esc_html( $done ); ?></p>
				</div>
				<ol class="cbuild-overview__steps">
					<?php foreach ( $steps as $cbuild_step ) : ?>
						<li class="cbuild-overview__step<?php echo $cbuild_step['done'] ? ' cbuild-overview__step--done' : ''; ?>" data-step="<?php echo esc_attr( $cbuild_step['step'] ); ?>">
							<span>
								<span class="cbuild-overview__mark" aria-hidden="true"><?php echo $cbuild_step['done'] ? '&#10003;' : '&#9675;'; ?></span>
								<?php echo esc_html( $cbuild_step['label'] ); ?>
								<span class="screen-reader-text"><?php echo $cbuild_step['done'] ? esc_html__( 'Done', 'creative-skateboard-builder' ) : esc_html__( 'Not done yet', 'creative-skateboard-builder' ); ?></span>
								<?php if ( '' !== $cbuild_step['note'] ) : ?>
									<span class="cbuild-overview__why"><?php echo esc_html( $cbuild_step['note'] ); ?></span>
								<?php endif; ?>
							</span>
							<?php if ( ! $cbuild_step['done'] ) : ?>
								<a href="<?php echo esc_url( $cbuild_step['link'] ); ?>"><?php echo esc_html( $cbuild_step['action'] ); ?></a>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
				<form method="post" action="<?php echo esc_url( $back ); ?>">
					<?php wp_nonce_field( $nonce ); ?>
					<input type="hidden" name="cbuild_action" value="hide" />
					<?php submit_button( __( 'Hide this list', 'creative-skateboard-builder' ), 'secondary', 'submit', false ); ?>
				</form>
			</section>
		<?php endif; ?>

		<ul class="cbuild-overview__tiles">
			<?php foreach ( $tiles as $cbuild_tile ) : ?>
				<li class="cbuild-overview__box" data-tile="<?php echo esc_attr( $cbuild_tile['id'] ); ?>">
					<h2><?php echo esc_html( $cbuild_tile['title'] ); ?></h2>
					<p class="cbuild-overview__line"><?php echo \CreativeBranding\SkateboardBuilder\Admin\Overview\Tiles::line( $cbuild_tile ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tiles::line() escapes its words and its number. ?></p>
					<?php if ( '' !== $cbuild_tile['note'] ) : ?>
						<p class="cbuild-overview__note"><?php echo esc_html( $cbuild_tile['note'] ); ?></p>
					<?php endif; ?>
					<a class="cbuild-overview__link" href="<?php echo esc_url( $cbuild_tile['link'] ); ?>"><?php echo esc_html( $cbuild_tile['action'] ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>

		<section class="cbuild-overview__box" aria-labelledby="cbuild-overview-waiting">
			<h2 id="cbuild-overview-waiting"><?php esc_html_e( 'Graphics waiting for your review', 'creative-skateboard-builder' ); ?></h2>
			<?php if ( array() === $waiting ) : ?>
				<p><?php esc_html_e( 'No graphic is waiting. An order with a shopper\'s own graphic shows here until staff approve or refuse it.', 'creative-skateboard-builder' ); ?></p>
			<?php else : ?>
				<div class="cbuild-overview__table">
					<table class="widefat striped">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Order', 'creative-skateboard-builder' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Decks', 'creative-skateboard-builder' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Placed', 'creative-skateboard-builder' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $waiting as $cbuild_order ) : ?>
								<tr>
									<th scope="row">
										<a href="<?php echo esc_url( $cbuild_order['edit'] ); ?>">
											<?php
											/* translators: %s: an order's number, such as 1042. */
											echo esc_html( sprintf( __( 'Order #%s', 'creative-skateboard-builder' ), $cbuild_order['number'] ) );
											?>
										</a>
									</th>
									<td><?php echo esc_html( $cbuild_order['decks'] ); ?></td>
									<td><?php echo esc_html( $cbuild_order['placed'] ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if ( '' !== $more ) : ?>
					<p><a href="<?php echo esc_url( $orders ); ?>"><?php echo esc_html( $more ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</section>

		<?php if ( null !== $health ) : ?>
			<section class="cbuild-overview__box" aria-labelledby="cbuild-overview-health">
				<h2 id="cbuild-overview-health"><?php esc_html_e( 'Site Health', 'creative-skateboard-builder' ); ?></h2>
				<?php if ( array() !== $health ) : ?>
					<ul class="cbuild-overview__health">
						<?php foreach ( $health as $cbuild_result ) : ?>
							<li data-status="<?php echo esc_attr( $cbuild_result['status'] ); ?>">
								<?php
								printf(
									/* translators: 1: a Site Health result, such as Good. 2: what the test says, such as The spec index is up to date. */
									esc_html_x( '%1$s: %2$s', 'a Site Health result and its label', 'creative-skateboard-builder' ),
									'<span class="cbuild-overview__status">' . esc_html( $cbuild_result['said'] ) . '</span>',
									esc_html( $cbuild_result['label'] )
								);
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p><a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'Open Site Health for every test', 'creative-skateboard-builder' ); ?></a></p>
			</section>
		<?php endif; ?>

		<?php if ( $left ) : ?>
			<form method="post" action="<?php echo esc_url( $back ); ?>">
				<?php wp_nonce_field( $nonce ); ?>
				<input type="hidden" name="cbuild_action" value="show" />
				<?php submit_button( __( 'Show the setup list', 'creative-skateboard-builder' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
</div>
