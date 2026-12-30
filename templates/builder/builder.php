<?php
/**
 * The builder: its root, the status region, the rail, then the stage and the panel with its footer (spec: The layout). Every changing word and
 * address is bound to the view (Front\BuilderView); the words written here never change with the build.
 *
 * @var string $root The root's classes, from the kit's layout (BuilderPage::root()).
 * @var array{state: \CreativeBranding\SkateboardBuilder\Service\State, answer: array<string, mixed>, view: array<string, mixed>} $shown The build as `BuilderPage::shown()` gives it: its state, the state route's answer and the view the template binds.
 * @var array{shop: string, title: string} $head The panel's head: the shop's address, and the product's name where the builder prints the page's h1, or empty.
 * @var bool|null $graphic Whether the kit offers the shopper's own graphic, so the editor's markup is drawn (#304); null, as the previous release's template declares it, which the update checks take for its caller's type (D-2584), and drawn.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<?php
// The root is no region: each piece in it is one of its own, so the browser hydrates the builder a piece at a task, and
// no one task holds the page for long (D-296). What the root shows is the kit's, so it is written here, its classes
// from the kit's layout (BuilderPage::root()); the store keeps aria-busy.
?>
<div class="<?php echo esc_attr( $root ); ?>" data-kit="<?php echo esc_attr( (string) $shown['view']['kit'] ); ?>" aria-busy="false">
	<?php // The builder's first stop: past the rail to the step, seen once focused (spec: Accessibility, keyboard order). ?>
	<a class="cbuild__skip" href="#cbuild-heading"><?php esc_html_e( 'Skip to the step', 'creative-skateboard-builder' ); ?></a>
	<p class="cbuild__status screen-reader-text" role="status" aria-live="polite" data-wp-interactive="creative-skateboard-builder" data-wp-init="callbacks.init" data-wp-watch="callbacks.busy" data-wp-on-window--popstate="actions.back" data-wp-on-window--resize="actions.fit" data-wp-text="state.status"></p>
	<?php // The rail first: a row across the top on a desktop (D-268), the sheet's head on a tablet or a phone. ?>
	<?php require __DIR__ . '/progress.php'; ?>
	<div class="cbuild__layout">
		<?php
		// The stage: the board, which stays in view as the panel scrolls (spec: Desktop, Tablet, Phone). A region named
		// by the picture's title, which is no heading, so the page's first heading is the panel's h1 (S9-12, D-1290).
		?>
		<?php
		// In the deck step's artwork state the editor holds the stage, drawn once here in the 3D view's or the board's
		// place, a phone's first block at its full height; the picture comes back while Preview in 3D shows it, and once
		// the state ends (#375, D-3880). Which shows is the stage's class's, the server's state or the store's preview.
		?>
		<section class="cbuild__stage" aria-labelledby="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::PICTURE_HEADING ); ?>" data-wp-bind--aria-labelledby="state.view.step.stage" data-wp-interactive="creative-skateboard-builder" data-wp-class--cbuild__stage--bare="!state.view.picture.captioned" data-wp-class--cbuild__stage--held="state.view.picture.held" data-wp-class--cbuild__stage--artwork="state.view.step.artwork" data-wp-class--cbuild__stage--preview="state.graphicPreview">
			<?php require __DIR__ . '/picture.php'; ?>
			<?php // The shopper's own graphic, outside the step's form, only for a kit that offers it (#304). ?>
			<?php if ( $graphic ?? true ) : ?>
				<?php require __DIR__ . '/graphic.php'; ?>
			<?php endif; ?>
			<?php // The stage's markup ends here: once read, the stage shows before the panel's markup is (D-4050). ?>
			<span class="cbuild__stage-end" hidden></span>
		</section>
		<?php // The panel: the step, scrolling inside itself on a desktop. ?>
		<div class="cbuild__panel">
			<div class="cbuild__body">
				<?php // The panel's head: the way back to the shop, and the product's name where the builder holds the page's h1. ?>
				<div class="cbuild__head">
					<a class="cbuild__back" href="<?php echo esc_url( $head['shop'] ); ?>"><?php esc_html_e( 'Back to the shop', 'creative-skateboard-builder' ); ?></a>
					<?php if ( '' !== $head['title'] ) : ?>
						<h1 class="cbuild__title"><?php echo esc_html( $head['title'] ); ?></h1>
					<?php endif; ?>
				</div>
				<?php require __DIR__ . '/errors.php'; ?>
				<?php // A saved build that opens without the graphic it was saved with says so, once, at the top of the review or the change panel it opens on, with a link to the deck step (D-2150, D-2268): a link into a state, as the rail's, so crawlers are asked not to follow it and the store follows it in place (COH-T-8, D-3103). ?>
				<p class="cbuild-graphic-gone" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.graphic.gone"><span data-wp-text="state.view.graphic.gone"></span> <a rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.graphic.again.url" data-wp-text="state.view.graphic.again.text"></a></p>
				<h2 class="cbuild__heading" id="cbuild-heading" tabindex="-1" data-wp-interactive="creative-skateboard-builder"><span class="screen-reader-text" data-wp-text="state.view.count"></span> <span data-wp-text="state.view.heading"></span></h2>
				<p class="cbuild-step__lead" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.step.hasLead" data-wp-text="state.view.step.lead"></p>
				<?php require __DIR__ . '/swapped.php'; ?>
				<?php require __DIR__ . '/step.php'; ?>
				<?php if ( $graphic ?? true ) : ?>
					<?php // Outside the editor, which a deck that takes no graphic hides: the shopper's graphic waits for one that does (D-2267), said with the cards. ?>
					<p class="cbuild-graphic-kept" data-wp-interactive="creative-skateboard-builder" data-wp-bind--hidden="!state.view.graphic.kept" data-wp-text="state.view.graphic.kept"></p>
					<?php
					// Deck-alone mode's choice, once a graphic is placed: the step's own end, in the panel (#374, D-3813; #375,
					// D-3880), on a page opened in the mode alone: the mode is entered and left by a page load, so no other page
					// holds a second proof or second confirmations beside the review's.
					if ( true === $shown['view']['alone']['on'] ) {
						require __DIR__ . '/alone.php';
					}
					?>
				<?php endif; ?>
				<?php // The ready builds after the step's question, as another way in (spec: Ways in), at the start alone, as the guided start is (D-4002). ?>
				<?php if ( true === $shown['view']['presets']['shown'] ) : ?>
					<?php require __DIR__ . '/presets.php'; ?>
				<?php else : ?>
					<template data-cbuild-left="presets"></template>
				<?php endif; ?>
				<?php
				// The guided start, at the start alone (#134), after the step's question and the ready builds, as the other
				// way in to a build: between the step's heading and its question it read as help with the width (#428,
				// D-4241). None where the kit turns it off (D-409), and none where the page opens with it hidden, past the
				// start, which no press brings back without a page load, so the page does not send markup it can never
				// show (D-4002).
				?>
				<?php if ( true === $shown['view']['guide']['shown'] ) : ?>
					<?php require __DIR__ . '/guide.php'; ?>
				<?php else : ?>
					<?php // Where it was left out, which the store reads to load the page for a view that shows it (drawn.ts). ?>
					<template data-cbuild-left="guide"></template>
				<?php endif; ?>
				<?php require __DIR__ . '/changes.php'; ?>
				<?php require __DIR__ . '/review.php'; ?>
			</div>
		</div>
		<?php
		// The footer after the panel, not in it: under the panel on a desktop, and on a tablet or a phone one of the
		// builder's own rows, so its sticky foot may rise as high as the builder's top, not only the panel's (D-382).
		?>
		<?php require __DIR__ . '/bar.php'; ?>
	</div>
	<?php // The builder's markup ends here: until a browser has read this far, the builder stays unseen, so a page painted half read shows nothing that the rest then moves (#370, D-3786). ?>
	<span class="cbuild__end" hidden></span>
</div>
