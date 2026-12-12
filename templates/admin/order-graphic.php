<?php
/**
 * The order screen's Your own graphic box (spec: Proof, rights, approval and the print file (A3); D-2206): for each deck
 * with the shopper's own graphic, the proof as the shopper confirmed it, the original, where its review stands, and the
 * controls to approve it, or refuse it with a reason, which refunds the deck; once approved, the print file. The box sits
 * inside the order's own form, where a form cannot nest, so its controls name their forms, which order-graphic-forms.php
 * prints after the order's form (D-2208).
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array<string, mixed>>         $lines Each line's part, as GraphicReviewView makes it.
 * @var array{text: string, error: bool}   $said  How the last decision went.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<div class="cbuild-review-graphics">
	<?php if ( '' !== $said['text'] ) : ?>
		<div id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox::SAID_ID ); ?>" class="notice inline <?php echo $said['error'] ? 'notice-error' : 'notice-success'; ?>" tabindex="-1"><p><?php echo esc_html( $said['text'] ); ?></p></div>
	<?php endif; ?>
	<?php foreach ( $lines as $cbuild_line ) : ?>
		<?php
		$cbuild_item = (int) $cbuild_line['item'];
		$cbuild_art  = is_array( $cbuild_line['art'] ) ? $cbuild_line['art'] : null;
		$cbuild_id   = 'cbuild-review-graphic-' . $cbuild_item;
		?>
		<section class="cbuild-review-graphic" aria-labelledby="<?php echo esc_attr( $cbuild_id ); ?>">
			<?php if ( null !== $cbuild_art ) : ?>
				<div class="cbuild-review-graphic__proof" role="img" aria-label="<?php esc_attr_e( 'Proof: the graphic on the deck, nose up, with the cut line, the bleed and the safe area', 'creative-skateboard-builder' ); ?>" style="<?php echo esc_attr( (string) $cbuild_art['styles']['frame'] ); ?>">
					<div class="cbuild-review-graphic__bleed" style="<?php echo esc_attr( (string) $cbuild_art['styles']['bleed'] ); ?>">
						<img class="cbuild-review-graphic__art" alt="" src="<?php echo esc_url( (string) $cbuild_line['shown'] ); ?>" style="<?php echo esc_attr( (string) $cbuild_art['styles']['art'] ); ?>">
					</div>
					<div class="cbuild-review-graphic__guide cbuild-review-graphic__guide--bleed" style="<?php echo esc_attr( (string) $cbuild_art['styles']['bleed'] ); ?>"></div>
					<div class="cbuild-review-graphic__guide" style="<?php echo esc_attr( (string) $cbuild_art['styles']['cut'] ); ?>"></div>
					<div class="cbuild-review-graphic__guide cbuild-review-graphic__guide--safe" style="<?php echo esc_attr( (string) $cbuild_art['styles']['safe'] ); ?>"></div>
				</div>
			<?php endif; ?>
			<div class="cbuild-review-graphic__facts">
				<h3 id="<?php echo esc_attr( $cbuild_id ); ?>"><?php echo esc_html( (string) $cbuild_line['deck'] ); ?></h3>
				<p><strong><?php echo esc_html( (string) $cbuild_line['state'] ); ?></strong></p>
				<?php if ( '' !== $cbuild_line['reason'] ) : ?>
					<p><?php echo esc_html( (string) $cbuild_line['reason'] ); ?></p>
				<?php endif; ?>
				<?php if ( null === $cbuild_art ) : ?>
					<p><?php esc_html_e( 'The shopper\'s graphic is gone from the server.', 'creative-skateboard-builder' ); ?></p>
				<?php else : ?>
					<p>
						<?php
						/* translators: %s: the graphic's resolution at its printed size, such as 300. */
						echo esc_html( sprintf( __( 'Printed at %s DPI at its placed size.', 'creative-skateboard-builder' ), number_format_i18n( (int) $cbuild_line['dpi'] ) ) );
						?>
						<a href="<?php echo esc_url( (string) $cbuild_line['original'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the original', 'creative-skateboard-builder' ); ?></a>
					</p>
				<?php endif; ?>
				<?php if ( ! $cbuild_line['decided'] ) : ?>
					<p><button class="button button-primary" type="submit" form="<?php echo esc_attr( $cbuild_id . '-approve' ); ?>" id="<?php echo esc_attr( $cbuild_id . '-approve-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-approve-button ' . $cbuild_id ); ?>" name="decision" value="approve"><?php esc_html_e( 'Approve for print', 'creative-skateboard-builder' ); ?></button></p>
					<p>
						<label for="<?php echo esc_attr( $cbuild_id . '-reason' ); ?>"><?php esc_html_e( 'Reason to refuse', 'creative-skateboard-builder' ); ?></label><br>
						<select id="<?php echo esc_attr( $cbuild_id . '-reason' ); ?>" form="<?php echo esc_attr( $cbuild_id . '-refuse' ); ?>" name="reason" required>
							<option value=""><?php esc_html_e( 'Choose a reason', 'creative-skateboard-builder' ); ?></option>
							<?php foreach ( (array) $cbuild_line['reasons'] as $cbuild_key => $cbuild_reason ) : ?>
								<option value="<?php echo esc_attr( (string) $cbuild_key ); ?>"><?php echo esc_html( (string) $cbuild_reason ); ?></option>
							<?php endforeach; ?>
						</select>
						<button class="button" type="submit" form="<?php echo esc_attr( $cbuild_id . '-refuse' ); ?>" id="<?php echo esc_attr( $cbuild_id . '-refuse-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-refuse-button ' . $cbuild_id ); ?>" name="decision" value="refuse"><?php esc_html_e( 'Refuse and refund the deck', 'creative-skateboard-builder' ); ?></button>
					</p>
				<?php endif; ?>
				<?php if ( $cbuild_line['printable'] ) : ?>
					<?php if ( '' !== $cbuild_line['download'] ) : ?>
						<p><a class="button" id="<?php echo esc_attr( $cbuild_id . '-download' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-download ' . $cbuild_id ); ?>" href="<?php echo esc_url( (string) $cbuild_line['download'] ); ?>"><?php esc_html_e( 'Download the print file', 'creative-skateboard-builder' ); ?></a></p>
					<?php elseif ( $cbuild_line['making'] ) : ?>
						<p><?php esc_html_e( 'The print file is being made. Reload the order in a minute.', 'creative-skateboard-builder' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'The print file was not made. The order\'s notes say why where the server could say. Make it again below.', 'creative-skateboard-builder' ); ?></p>
					<?php endif; ?>
					<p><button class="button" type="submit" form="<?php echo esc_attr( $cbuild_id . '-again' ); ?>" id="<?php echo esc_attr( $cbuild_id . '-again-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-again-button ' . $cbuild_id ); ?>" name="decision" value="again"><?php esc_html_e( 'Make the print file again', 'creative-skateboard-builder' ); ?></button></p>
				<?php endif; ?>
			</div>
		</section>
	<?php endforeach; ?>
</div>
