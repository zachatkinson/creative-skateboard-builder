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
		$cbuild_item = (int) $cbuild_line['item'];
		// The line's decisions, as the view lists them (the 1.11.0 audit's ALL-D-3, D-3410); from the line's state where
		// the previous release's view, which a request begun on it still runs, gives none.
		$cbuild_forms = $cbuild_line['forms'] ?? \CreativeBranding\SkateboardBuilder\Order\ReviewForms::of( (bool) $cbuild_line['decided'], (bool) $cbuild_line['printable'], ! empty( $cbuild_line['owed'] ) );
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
