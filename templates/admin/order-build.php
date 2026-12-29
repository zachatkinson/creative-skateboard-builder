<?php
/**
 * The Build box on the order screen (spec: Admin, On orders): the mismatch first, so it is read before anyone prints,
 * then each build by slot as sold, its picture, the refund help and the link to the assembly ticket.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{order: int, number: string, customer: string, note: string, problems: list<string>, builds: list<array{id: string, title: string, boards: int, assembly: bool, assembled: string, rows: list<array{slot: string, label: string, name: string, sku: string, quantity: int, specs: list<array{label: string, value: string}>, ticket: list<array{label: string, value: string}>}>, problems: list<string>, board: array{style: string, layers: list<array{slot: string, style: string, sizes?: string, src: string, width: int, height: int, sources: list<array{type: string, srcset: string}>}>}|null, graphic?: array{src: string, said: string}|null, description: string, steps: list<string>}>, assembles: bool} $view   What the box shows.
 * @var list<string> $problems What no longer matches: the order's, then each build's.
 * @var string                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               $print  The ticket's address, empty where there is no build to print.
 * @var string                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               $refund The refund help, empty where no build is assembled.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="cbuild-order">
	<?php if ( array() !== $problems ) : ?>
		<div class="notice notice-warning inline cbuild-order__mismatch">
			<p><strong><?php esc_html_e( 'The order\'s lines no longer match the build. Check them before you print the assembly ticket.', 'creative-skateboard-builder' ); ?></strong></p>
			<ul>
				<?php foreach ( $problems as $cbuild_problem ) : ?>
					<li><?php echo esc_html( $cbuild_problem ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
	<?php foreach ( $view['builds'] as $cbuild_at => $cbuild_build ) : ?>
		<?php $cbuild_heading = 'cbuild-order-build-' . $cbuild_at; ?>
		<section class="cbuild-order__build" aria-labelledby="<?php echo esc_attr( $cbuild_heading ); ?>">
			<h3 id="<?php echo esc_attr( $cbuild_heading ); ?>"><?php echo esc_html( $cbuild_build['title'] ); ?></h3>
			<p><?php echo esc_html( $cbuild_build['assembled'] ); ?></p>
			<?php if ( null !== ( $cbuild_build['graphic'] ?? null ) ) : ?>
				<p class="cbuild-order__custom"><strong><?php echo esc_html( $cbuild_build['graphic']['said'] ); ?></strong></p>
			<?php endif; ?>
			<div class="cbuild-order__parts">
				<?php
				/* translators: %s: a build's title, such as Board 1 of 2. */
				$cbuild_parts = sprintf( __( 'Parts of %s', 'creative-skateboard-builder' ), $cbuild_build['title'] );
				// Named apart from the build's section, which its heading names (the 1.13.0 whole read's F7-11).
				?>
				<div class="cbuild-order__scroll" role="region" aria-label="<?php echo esc_attr( $cbuild_parts ); ?>" tabindex="0">
					<?php
					$cbuild_rows    = $cbuild_build['rows'];
					$cbuild_columns = array(
						'class'      => 'widefat striped',
						'quantity'   => __( 'A board takes', 'creative-skateboard-builder' ),
						'specs'      => __( 'Specs as sold', 'creative-skateboard-builder' ),
						'list'       => 'specs',
						'list_class' => 'cbuild-order__specs',
						'none'       => true,
					);
					require __DIR__ . '/parts-table.php';
					?>
				</div>
				<?php
				require __DIR__ . '/order-picture.php';
				?>
			</div>
		</section>
	<?php endforeach; ?>
	<?php if ( '' !== $refund ) : ?>
		<p class="description"><?php echo esc_html( $refund ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $print ) : ?>
		<p>
			<a class="button" href="<?php echo esc_url( $print ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Print assembly ticket', 'creative-skateboard-builder' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'creative-skateboard-builder' ); ?></span>
			</a>
		</p>
	<?php endif; ?>
</div>
