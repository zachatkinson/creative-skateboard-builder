<?php
/**
 * The kits that set a feature of their own, under WooCommerce > Settings > Builder (1.10.0, D-2492): the shop's
 * defaults do not reach those features. Each kit is linked to its Build tab.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var list<array{name: string, edit: string, own: string}> $rows Each kit: its name, its Build tab's address and the
 *                                                                 features it sets, in words.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="cbuild-kits-own" aria-labelledby="cbuild-kits-own-title">
	<h2 id="cbuild-kits-own-title"><?php esc_html_e( 'Kits that set their own features', 'creative-skateboard-builder' ); ?></h2>
	<p><?php esc_html_e( 'The shop\'s defaults do not reach these features. To put every feature of a kit on them, tick Use the shop\'s defaults in the Layout card of its Build tab, then update the kit. To put one feature on them, choose Shop default for it.', 'creative-skateboard-builder' ); ?></p>
	<ul>
		<?php foreach ( $rows as $cbuild_kit ) : ?>
			<li>
				<?php
				printf(
					/* translators: 1: a kit's name, linked to its Build tab. 2: the features the kit sets itself, such as Help me choose and See it at real size. */
					esc_html_x( '%1$s: %2$s', 'a kit and the features it sets itself', 'creative-skateboard-builder' ),
					'<a href="' . esc_url( $cbuild_kit['edit'] ) . '">' . esc_html( $cbuild_kit['name'] ) . '</a>',
					esc_html( $cbuild_kit['own'] )
				);
				?>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
