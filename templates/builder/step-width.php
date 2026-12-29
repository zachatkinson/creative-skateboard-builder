<?php
/**
 * The deck step's width question, a fieldset of the step's form (spec: The deck's width first): open while the step
 * asks, its summary with Change once a width is chosen, the way past it to every width, and "I don't know", which opens
 * the sizing chart (#420, D-4124). Drawn by `step.php`, a piece of its own as the step outgrew one file (the 1.14.0
 * audit's FRT-502).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
	<fieldset class="cbuild-width" data-wp-bind--hidden="!state.view.step.shelf.width.shown" data-wp-class--cbuild-width--asking="state.view.step.shelf.width.asking">
		<legend class="cbuild-width__legend" data-wp-text="state.view.step.shelf.width.legend"></legend>
		<?php // Open while the step asks; once a width is chosen, its summary is that width with Change (spec: The deck's width first). ?>
		<details class="cbuild-width__pick" data-wp-bind--open="state.view.step.shelf.width.asking">
			<summary class="cbuild-width__chosen" data-wp-bind--hidden="state.view.step.shelf.width.asking"><span class="cbuild-width__text" data-wp-text="state.view.step.shelf.width.chosen"></span> <span class="cbuild-width__change" data-wp-text="state.view.step.shelf.width.change"></span></summary>
			<?php // With a deck picked, Change says first what a new width does to it (#381, D-3966). ?>
			<p class="cbuild-width__clears" data-wp-bind--hidden="!state.view.step.shelf.width.clears" data-wp-text="state.view.step.shelf.width.clears"></p>
			<div class="cbuild-width__options">
				<template data-wp-each--width="state.view.step.shelf.width.options" data-wp-each-key="context.width.value">
					<button class="cbuild-chip cbuild-width__option" type="submit" data-wp-bind--name="state.view.step.shelf.width.name" data-wp-bind--value="context.width.value" data-wp-bind--aria-label="context.width.said" data-wp-bind--aria-pressed="context.width.pressed" data-wp-bind--disabled="context.width.disabled"><span class="cbuild-chip__text" data-wp-text="context.width.text"></span> <span class="cbuild-chip__count" data-wp-text="context.width.count"></span></button>
				</template>
				<?php
				// "I don't know", a choice beside the widths (#420, D-4124): a link to the sizing chart open, which the store
				// follows in place and a page without the script loads (D-4000). Shown while the chart is open, for focus to
				// come back to.
				?>
				<span class="cbuild-width__ask" data-wp-bind--hidden="!state.view.step.shelf.width.guide.ask.shown"><a class="cbuild-chip" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.step.shelf.width.guide.ask.url" data-wp-text="state.view.step.shelf.width.guide.summary"></a></span>
			</div>
			<?php // One way past the width for a shopper who knows the deck: every width's decks, at the search (#381, D-3801). ?>
			<p class="cbuild-width__search" data-wp-bind--hidden="!state.view.step.shelf.width.search.shown"><span data-wp-text="state.view.step.shelf.width.search.text"></span> <a rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.step.shelf.width.search.url" data-wp-text="state.view.step.shelf.width.search.link"></a></p>
			<?php
			// The sizing chart, drawn only open (D-4000): a dialog, open in the markup for a page without the script, which
			// the store opens as a modal, so focus stays in it and Escape closes it (#420, D-4124). Its Close is a link to the
			// step with it closed. Inside the step's form, so its buttons are the form's.
			?>
			<div class="cbuild-width__sizing" data-wp-bind--hidden="!state.view.step.shelf.width.guide.open">
			<dialog class="cbuild-width__guide" open aria-labelledby="cbuild-width-sizing" data-wp-watch="callbacks.sizing" data-wp-on--close="actions.sizingClosed">
				<?php // The chart's own status: as a modal it makes the builder's, outside it, inert. It says the builder's words only while the chart is a modal, so no second copy sits in the page (RR-J-1, D-4214, D-4227, as D-1073). ?>
				<p class="cbuild-width__status screen-reader-text" role="status" data-wp-text="state.sizingStatus"></p>
				<a class="cbuild-width__close" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.step.shelf.width.guide.close.url" data-wp-text="state.view.step.shelf.width.guide.close.text"></a>
				<h3 class="cbuild-width__heading" id="cbuild-width-sizing" data-wp-text="state.view.step.shelf.width.guide.heading"></h3>
				<table class="cbuild-width__table">
					<caption class="screen-reader-text" data-wp-text="state.view.step.shelf.width.guide.caption"></caption>
					<thead>
						<tr>
							<th scope="col" data-wp-text="state.view.step.shelf.width.guide.shoe"></th>
							<th scope="col" data-wp-text="state.view.step.shelf.width.guide.width"></th>
						</tr>
					</thead>
					<tbody>
						<template data-wp-each--row="state.view.step.shelf.width.guide.rows" data-wp-each-key="context.row.shoe">
							<tr>
								<th scope="row" data-wp-text="context.row.shoe"></th>
								<td data-wp-text="context.row.width"></td>
							</tr>
						</template>
					</tbody>
				</table>
				<?php // "Help me pick a width": a button of the step's form for each row, and the server's answer (#381, D-3885). ?>
				<p data-wp-text="state.view.step.shelf.width.guide.help.intro"></p>
				<template data-wp-each--chart="state.view.step.shelf.width.guide.help.charts" data-wp-each-key="context.chart.key">
					<fieldset class="cbuild-width__help">
						<legend class="cbuild-width__legend" data-wp-text="context.chart.legend"></legend>
						<div class="cbuild-width__fits">
							<template data-wp-each--fit="context.chart.options" data-wp-each-key="context.fit.value">
								<button class="cbuild-chip" type="submit" data-wp-bind--name="state.view.step.shelf.width.guide.help.name" data-wp-bind--value="context.fit.value" data-wp-bind--aria-pressed="context.fit.pressed" data-wp-text="context.fit.text"></button>
							</template>
						</div>
					</fieldset>
				</template>
				<p class="cbuild-width__fits"><button class="cbuild-chip" type="submit" data-wp-bind--name="state.view.step.shelf.width.guide.help.name" data-wp-bind--value="state.view.step.shelf.width.guide.help.common.value" data-wp-bind--aria-pressed="state.view.step.shelf.width.guide.help.common.pressed" data-wp-text="state.view.step.shelf.width.guide.help.common.text"></button></p>
				<?php // The answer takes the page's focus where the page is drawn with it, as a reply without the script is (D-3885). ?>
				<div class="cbuild-width__said" data-wp-bind--hidden="!state.view.step.shelf.width.guide.help.said.shown">
					<p class="cbuild-width__why" tabindex="-1" data-wp-bind--autofocus="state.view.step.shelf.width.guide.help.said.shown" data-wp-text="state.view.step.shelf.width.guide.help.said.text"></p>
					<p data-wp-text="state.view.step.shelf.width.guide.help.said.nearest"></p>
					<div class="cbuild-width__fits">
						<template data-wp-each--near="state.view.step.shelf.width.guide.help.said.widths" data-wp-each-key="context.near.value">
							<?php require __DIR__ . '/width-button.php'; ?>
						</template>
					</div>
				</div>
			</dialog>
			</div>
		</details>
	</fieldset>
