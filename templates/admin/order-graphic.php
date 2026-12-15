<?php
/**
 * The order screen's Your own graphic box (spec: Proof, rights, approval and the print file (A3); D-2206): for each deck
 * with the shopper's own graphic, the proof as the shopper confirmed it, the original, where its review stands, and the
 * controls to approve it, or refuse it with a reason, which refunds the deck; once approved, the print file; once
 * refused and owed by hand, Mark as paid back (D-3176). The box sits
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

use CreativeBranding\SkateboardBuilder\Order\ReviewForms;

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
		// The decisions the line offers, the forms order-graphic-forms.php prints (the 1.11.0 audit's ALL-D-3, D-3410);
		// from the line's state where the previous release's view, which a request begun on it still runs, gives none.
		$cbuild_forms = $cbuild_line['forms'] ?? \CreativeBranding\SkateboardBuilder\Order\ReviewForms::of( (bool) $cbuild_line['decided'], (bool) $cbuild_line['printable'], ! empty( $cbuild_line['owed'] ) );
		?>
		<section class="cbuild-review-graphic" aria-labelledby="<?php echo esc_attr( $cbuild_id ); ?>">
			<?php if ( null !== $cbuild_art ) : ?>
				<div class="cbuild-review-graphic__proof">
					<?php
					// The shopper's proof, drawn by the one partial (walkthrough D-8, D-2827).
					$cbuild_proof       = array(
						'src'    => (string) $cbuild_line['shown'],
						'white'  => (bool) $cbuild_line['white'],
						'styles' => (array) $cbuild_art['styles'],
					);
					$cbuild_proof_label = __( 'Proof: the shopper\'s graphic as it prints on the deck, nose up, with the cut line, the bleed, the safe area and the truck holes', 'creative-skateboard-builder' );
					require __DIR__ . '/../graphic/proof-deck.php';
					?>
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
						// What it prints at once approved, what it would print at while it waits, and none once refused,
						// as nothing prints (Cowork's 1.10.0 review, #348, D-3256), and in the soft band that the shopper
						// confirmed it (D-3293), as the view words it (ALL-D-7, D-3409; the 1.11.0 release audit's A-6). Where the
						// previous release's view gives no words (D-1611), worded here with the line's band, which that view
						// does not give either, as it ordered no soft graphic (the after-fixes review's N-5, D-3624).
						echo esc_html( (string) ( $cbuild_line['prints'] ?? \CreativeBranding\SkateboardBuilder\Words\PrintsAtWords::of( (bool) $cbuild_line['approved'], (bool) $cbuild_line['decided'], (int) $cbuild_line['dpi'], (bool) ( $cbuild_line['soft'] ?? false ) ) ) );
						?>
						<?php // Named with its deck, as the buttons are, and said to open a new tab (the 1.10.0 audit's UX-6, D-2922). ?>
						<a id="<?php echo esc_attr( $cbuild_id . '-original' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-original ' . $cbuild_id ); ?>" href="<?php echo esc_url( (string) $cbuild_line['original'] ); ?>" target="_blank" rel="noopener">
							<?php esc_html_e( 'Open the original', 'creative-skateboard-builder' ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'creative-skateboard-builder' ); ?></span>
						</a>
					</p>
				<?php endif; ?>
				<?php if ( in_array( ReviewForms::APPROVE, $cbuild_forms, true ) ) : ?>
					<?php if ( '' !== ( $cbuild_line['unpaid'] ?? '' ) ) : ?>
						<?php // Before the button: an order not paid is warned of, and the button says so too (#349, D-3255). ?>
						<div class="notice notice-warning inline"><p><?php echo esc_html( (string) $cbuild_line['unpaid'] ); ?></p></div>
					<?php endif; ?>
					<p><button class="button button-primary" type="submit" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::APPROVE ); ?>" id="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::APPROVE . '-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::APPROVE . '-button ' . $cbuild_id ); ?>" name="decision" value="<?php echo esc_attr( ReviewForms::APPROVE ); ?>"><?php echo esc_html( (string) ( $cbuild_line[ ReviewForms::APPROVE ] ?? __( 'Approve for print', 'creative-skateboard-builder' ) ) ); ?></button></p>
					<p>
						<?php // Named with its deck, as the buttons are, where an order has two (the 1.11.0 release audit's U-3, D-3558). ?>
						<label id="<?php echo esc_attr( $cbuild_id . '-reason-label' ); ?>" for="<?php echo esc_attr( $cbuild_id . '-reason' ); ?>"><?php esc_html_e( 'Reason to refuse', 'creative-skateboard-builder' ); ?></label><br>
						<select id="<?php echo esc_attr( $cbuild_id . '-reason' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-reason-label ' . $cbuild_id ); ?>" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::REFUSE ); ?>" name="reason" required>
							<option value=""><?php esc_html_e( 'Choose a reason', 'creative-skateboard-builder' ); ?></option>
							<?php foreach ( (array) $cbuild_line['reasons'] as $cbuild_key => $cbuild_reason ) : ?>
								<option value="<?php echo esc_attr( (string) $cbuild_key ); ?>"><?php echo esc_html( (string) $cbuild_reason ); ?></option>
							<?php endforeach; ?>
						</select>
						<button class="button" type="submit" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::REFUSE ); ?>" id="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::REFUSE . '-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::REFUSE . '-button ' . $cbuild_id ); ?>" name="decision" value="<?php echo esc_attr( ReviewForms::REFUSE ); ?>"><?php echo esc_html( (string) $cbuild_line[ ReviewForms::REFUSE ] ); ?></button>
					</p>
				<?php endif; ?>
				<?php if ( in_array( ReviewForms::PAID_BACK, $cbuild_forms, true ) ) : ?>
					<?php // Once staff have paid the shopper back, the refund is recorded (#330, #331, D-3176). ?>
					<?php // Confirmed first, as WooCommerce's own refund asks before it records one, here with no script (D-2208, D-3295). ?>
					<p>
						<input type="checkbox" id="<?php echo esc_attr( $cbuild_id . '-paid' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-paid-label ' . $cbuild_id ); ?>" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::PAID_BACK ); ?>" name="paid" value="1" required>
						<label id="<?php echo esc_attr( $cbuild_id . '-paid-label' ); ?>" for="<?php echo esc_attr( $cbuild_id . '-paid' ); ?>"><?php echo esc_html( (string) $cbuild_line['confirm'] ); ?></label>
					</p>
					<p>
						<button class="button" type="submit" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::PAID_BACK ); ?>" id="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::PAID_BACK . '-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::PAID_BACK . '-button ' . $cbuild_id ); ?>" name="decision" value="<?php echo esc_attr( ReviewForms::PAID_BACK ); ?>"><?php esc_html_e( 'Mark as paid back', 'creative-skateboard-builder' ); ?></button>
						<?php // A refund staff record themselves marks the deck only where it refunds the deck's line (the 1.11.0 release audit's A-10, D-3559). ?>
						<span class="description"><?php esc_html_e( 'Press it once you have paid the shopper back for the deck. It records the deck\'s refund in WooCommerce. A refund you record yourself marks it only when it refunds the deck\'s line.', 'creative-skateboard-builder' ); ?></span>
					</p>
				<?php endif; ?>
				<?php if ( in_array( ReviewForms::AGAIN, $cbuild_forms, true ) ) : ?>
					<?php if ( '' !== $cbuild_line['download'] ) : ?>
						<p><a class="button" id="<?php echo esc_attr( $cbuild_id . '-download' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-download ' . $cbuild_id ); ?>" href="<?php echo esc_url( (string) $cbuild_line['download'] ); ?>"><?php esc_html_e( 'Download the print file', 'creative-skateboard-builder' ); ?></a></p>
					<?php elseif ( $cbuild_line['making'] ) : ?>
						<p><?php esc_html_e( 'The print file is being made. Reload the order in a minute.', 'creative-skateboard-builder' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'The print file was not made. The order\'s notes say why where the server could say. Make it again below.', 'creative-skateboard-builder' ); ?></p>
					<?php endif; ?>
					<p><button class="button" type="submit" form="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::AGAIN ); ?>" id="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::AGAIN . '-button' ); ?>" aria-labelledby="<?php echo esc_attr( $cbuild_id . '-' . ReviewForms::AGAIN . '-button ' . $cbuild_id ); ?>" name="decision" value="<?php echo esc_attr( ReviewForms::AGAIN ); ?>"><?php esc_html_e( 'Make the print file again', 'creative-skateboard-builder' ); ?></button></p>
				<?php endif; ?>
			</div>
		</section>
	<?php endforeach; ?>
</div>
