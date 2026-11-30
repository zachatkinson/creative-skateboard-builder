<?php
/**
 * WooCommerce > Builder: the page's header, one band in core 7.x's style (docs/research/admin-styling-2026.md, Must 2;
 * D-1020). The page's one h1, after breadcrumbs where it has them; the screen's sentence under it in grey; the
 * screen's main action at its end; and the tabs under it, underlined. The tabs are separate pages, so a nav of links
 * with the current one marked, not ARIA tabs, and they need no script. The action is a link, which a screen's script
 * may stand in front of (Spec tables' Add chart, spec-tables-add.ts), or a form posted with its nonce (the Catalogue
 * check's Run the check). The rule after it is where core's common.js puts other plugins' notices.
 *
 * @package CreativeBranding\SkateboardBuilder
 *
 * @var array{title: string, sentence: string, crumbs: list<array{label: string, url: string}>, tabs: list<array{label: string, url: string, current: bool}>, action: array{label: string, link?: string, post?: string, nonce?: string, do?: string}|null} $cbuild_header The header.
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$cbuild_action = $cbuild_header['action'];
?>
<div class="cbuild-header">
	<div class="cbuild-header__bar">
		<div class="cbuild-header__titles">
			<div class="cbuild-header__heading">
				<?php if ( array() !== $cbuild_header['crumbs'] ) : ?>
					<nav class="cbuild-header__crumbs" aria-label="<?php esc_attr_e( 'Breadcrumbs', 'creative-skateboard-builder' ); ?>">
						<ol>
							<?php foreach ( $cbuild_header['crumbs'] as $cbuild_crumb ) : ?>
								<li><a href="<?php echo esc_url( $cbuild_crumb['url'] ); ?>"><?php echo esc_html( $cbuild_crumb['label'] ); ?></a><span aria-hidden="true">/</span></li>
							<?php endforeach; ?>
						</ol>
					</nav>
				<?php endif; ?>
				<h1 class="cbuild-header__title"><?php echo esc_html( $cbuild_header['title'] ); ?></h1>
			</div>
			<?php if ( '' !== $cbuild_header['sentence'] ) : ?>
				<p class="cbuild-header__subtitle"><?php echo esc_html( $cbuild_header['sentence'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( null !== $cbuild_action ) : ?>
			<div class="cbuild-header__actions">
				<?php if ( isset( $cbuild_action['link'] ) ) : ?>
					<a class="button button-primary cbuild-header__action" href="<?php echo esc_url( $cbuild_action['link'] ); ?>"><?php echo esc_html( $cbuild_action['label'] ); ?></a>
				<?php elseif ( isset( $cbuild_action['post'], $cbuild_action['nonce'], $cbuild_action['do'] ) ) : ?>
					<form method="post" action="<?php echo esc_url( $cbuild_action['post'] ); ?>" class="cbuild-header__form">
						<?php wp_nonce_field( $cbuild_action['nonce'] ); ?>
						<input type="hidden" name="cbuild_action" value="<?php echo esc_attr( $cbuild_action['do'] ); ?>" />
						<?php submit_button( $cbuild_action['label'], 'primary cbuild-header__action', 'submit', false ); ?>
					</form>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( array() !== $cbuild_header['tabs'] ) : ?>
		<nav class="cbuild-tabs" aria-label="<?php esc_attr_e( 'Builder', 'creative-skateboard-builder' ); ?>">
			<?php foreach ( $cbuild_header['tabs'] as $cbuild_tab ) : ?>
				<a
					class="cbuild-tabs__tab"
					href="<?php echo esc_url( $cbuild_tab['url'] ); ?>"
					<?php if ( $cbuild_tab['current'] ) : ?>
						aria-current="page"
					<?php endif; ?>
				><?php echo esc_html( $cbuild_tab['label'] ); ?></a>
			<?php endforeach; ?>
		</nav>
	<?php endif; ?>
</div>
<hr class="wp-header-end" />
