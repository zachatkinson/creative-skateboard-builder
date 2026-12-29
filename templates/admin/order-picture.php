<?php
/**
 * A build's picture on an order, shared by the Build box and the assembly ticket: the shopper's own graphic where the
 * deck carries one, never the stock deck (#288, D-2815), else the board's layers, each described by the build in one
 * sentence.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{graphic?: array{src: string, said: string}|null, board: array{style: string, layers: list<array{slot: string, style: string, sizes?: string, src: string, width: int, height: int, sources: list<array{type: string, srcset: string}>}>}|null, description: string} $cbuild_build The build.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cbuild_graphic   = $cbuild_build['graphic'] ?? null;
$cbuild_described = $cbuild_build['description'];
if ( null !== $cbuild_graphic ) :
	?>
	<figure class="cbuild-order__picture cbuild-order__graphic">
		<?php echo \CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown::img( $cbuild_graphic['src'], '', 'cbuild-order__graphic-image', 192, 192 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by GraphicShown::img(). ?>
		<figcaption><?php echo esc_html( $cbuild_described ); ?></figcaption>
	</figure>
	<?php
elseif ( null !== $cbuild_build['board'] ) :
	$cbuild_board = $cbuild_build['board'];
	require __DIR__ . '/order-board.php';
endif;
