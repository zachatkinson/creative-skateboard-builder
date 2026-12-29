<?php
/**
 * The deck's guides, the bleed, the cut line, the safe area and the truck holes, as the editor and the proof draw them
 * (D-2154, D-2203): one partial, so the two never drift (the 1.14.0 whole read's FRT-503, M23's F7-4). Each is a
 * span, not a div: wp-admin's common.css takes every div's outline (`a, div { outline: 0 }`), which is the guide's
 * light line (D-2827). Styled by assets/src/inline/graphic-deck.css.
 *
 * Where the builder's store draws them, it is given the state path whose styles they bind to; on an order it is
 * given the styles as the server drew them, and prints them as they are.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var string|null          $cbuild_guides_bound The store's path to the styles, or null where they are printed.
 * @var array<string, mixed> $cbuild_guides_drawn The styles as drawn, where they are printed.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// Each guide's class written whole, so a search for it finds it here (StylesheetClassesTest).
$cbuild_guides       = array(
	'bleed' => 'cbuild-graphic__guide--bleed',
	'cut'   => 'cbuild-graphic__guide--cut',
	'safe'  => 'cbuild-graphic__guide--safe',
);
$cbuild_guides_holes = is_array( $cbuild_guides_drawn['holes'] ?? null ) ? $cbuild_guides_drawn['holes'] : array();
?>
<?php if ( null !== $cbuild_guides_bound ) : ?>
	<?php foreach ( $cbuild_guides as $cbuild_guide => $cbuild_class ) : ?>
		<span class="cbuild-graphic__guide <?php echo esc_attr( $cbuild_class ); ?>" data-wp-bind--style="<?php echo esc_attr( $cbuild_guides_bound . '.' . $cbuild_guide ); ?>"></span>
	<?php endforeach; ?>
	<template data-wp-each--hole="<?php echo esc_attr( $cbuild_guides_bound . '.holes' ); ?>" data-wp-each-key="context.hole.key">
		<span class="cbuild-graphic__guide cbuild-graphic__guide--hole" data-wp-bind--style="context.hole.style"></span>
	</template>
<?php else : ?>
	<?php foreach ( $cbuild_guides as $cbuild_guide => $cbuild_class ) : ?>
		<span class="cbuild-graphic__guide <?php echo esc_attr( $cbuild_class ); ?>" style="<?php echo esc_attr( (string) ( $cbuild_guides_drawn[ $cbuild_guide ] ?? '' ) ); ?>"></span>
	<?php endforeach; ?>
	<?php foreach ( $cbuild_guides_holes as $cbuild_hole ) : ?>
		<span class="cbuild-graphic__guide cbuild-graphic__guide--hole" style="<?php echo esc_attr( is_array( $cbuild_hole ) ? (string) ( $cbuild_hole['style'] ?? '' ) : '' ); ?>"></span>
	<?php endforeach; ?>
<?php endif; ?>
