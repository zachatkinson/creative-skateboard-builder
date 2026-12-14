<?php
/**
 * The Your own graphic box's forms, printed after the order's own form (D-2208): one for each decision the box offers
 * on a line, each holding what admin-post needs, and named so the box's controls submit it.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array<int, list<array<string, mixed>>> $shown Each order's lines, as GraphicReviewView makes them.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;

foreach ( $shown as $cbuild_order => $cbuild_lines ) :
	foreach ( $cbuild_lines as $cbuild_line ) :
		$cbuild_item  = (int) $cbuild_line['item'];
		$cbuild_forms = array();
		if ( ! $cbuild_line['decided'] ) {
			$cbuild_forms = array( 'approve', 'refuse' );
		}
		if ( $cbuild_line['printable'] ) {
			$cbuild_forms[] = 'again';
		}
		if ( ! empty( $cbuild_line['owed'] ) ) {
			$cbuild_forms[] = 'paid_back';
		}
		foreach ( $cbuild_forms as $cbuild_form ) :
			?>
			<form id="<?php echo esc_attr( 'cbuild-review-graphic-' . $cbuild_item . '-' . $cbuild_form ); ?>" method="post" action="<?php echo esc_url( (string) $cbuild_line['action'] ); ?>" hidden>
				<input type="hidden" name="action" value="<?php echo esc_attr( GraphicReviewActions::ACTION ); ?>">
				<input type="hidden" name="order" value="<?php echo esc_attr( (string) $cbuild_order ); ?>">
				<input type="hidden" name="item" value="<?php echo esc_attr( (string) $cbuild_item ); ?>">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( (string) $cbuild_line['nonce'] ); ?>">
			</form>
			<?php
		endforeach;
	endforeach;
endforeach;
