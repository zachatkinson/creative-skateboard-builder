<?php
/**
 * A step (spec: A step; Without JavaScript): a GET form whose picks travel in the address, a fieldset of cards with
 * a native radio each, and Back and Next.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;
?>
<form class="cbuild-step" data-wp-interactive="creative-skateboard-builder" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields::STEP_FORM ); ?>" method="get" data-wp-on--submit="actions.submit" data-wp-on--change="actions.pick" data-wp-bind--action="state.view.action" data-wp-bind--hidden="!state.view.isStep">
	<?php
	// The form's default button, which Enter in the search presses: it sends the form as it is, so a search keeps the
	// width, where the first width button would send its own (the auditor's M10 review, 2). Out of sight and the tab
	// order, and named for no one.
	?>
	<button class="cbuild-step__default" type="submit" tabindex="-1" aria-hidden="true"></button>
	<?php
	$cbuild_carry = array( 'state.view.carry', 'state.view.step.before', 'state.view.step.after', 'state.view.step.tail' );
	require __DIR__ . '/carry.php';
	?>
	<?php // "Who's this board for?": optional, never a gate; one press answers, as a width does (#380, D-3803). ?>
	<fieldset class="cbuild-for" data-wp-bind--hidden="!state.view.step.for.shown">
		<legend class="cbuild-width__legend" data-wp-text="state.view.step.for.legend"></legend>
		<div class="cbuild-width__options">
			<?php
			// Always the same four answers (ForQuestion::question()), so each is drawn by its place, with no list template
			// beside them for the page to parse (D-4001).
			foreach ( array( 0, 1, 2, 3 ) as $cbuild_answer ) :
				$cbuild_answer = 'state.view.step.for.options.' . $cbuild_answer;
				?>
				<button class="cbuild-chip" type="submit" data-wp-bind--name="state.view.step.for.name" data-wp-bind--value="<?php echo esc_attr( $cbuild_answer . '.value' ); ?>" data-wp-text="<?php echo esc_attr( $cbuild_answer . '.text' ); ?>"></button>
			<?php endforeach; ?>
		</div>
	</fieldset>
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
			</div>
			<?php // One way past the width for a shopper who knows the deck: every width's decks, at the search (#381, D-3801). ?>
			<p class="cbuild-width__search" data-wp-bind--hidden="!state.view.step.shelf.width.search.shown"><span data-wp-text="state.view.step.shelf.width.search.text"></span> <a rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.step.shelf.width.search.url" data-wp-text="state.view.step.shelf.width.search.link"></a></p>
			<?php
			// "Not sure? Help me pick a width", by shoe size (spec: The deck's width first). Closed, a link to it open, which
			// the store follows in place and works without the script; its table and help are drawn only open, so a page
			// whose shopper never opens it does not send them (D-4000).
			?>
			<p class="cbuild-width__ask" data-wp-bind--hidden="!state.view.step.shelf.width.guide.ask.shown"><a rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--href="state.view.step.shelf.width.guide.ask.url" data-wp-text="state.view.step.shelf.width.guide.summary"></a></p>
			<details class="cbuild-width__guide" data-wp-bind--hidden="!state.view.step.shelf.width.guide.open" data-wp-bind--open="state.view.step.shelf.width.guide.open">
				<summary data-wp-text="state.view.step.shelf.width.guide.summary"></summary>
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
			</details>
		</details>
	</fieldset>
	<div class="cbuild-search" role="search" data-wp-bind--hidden="!state.view.step.shelf.search.shown">
		<label class="cbuild-search__label" for="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::SEARCH ); ?>" data-wp-text="state.view.step.shelf.search.label"></label>
		<span class="cbuild-search__row">
			<input class="cbuild-search__input" id="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::SEARCH ); ?>" type="search" maxlength="<?php echo esc_attr( (string) \CreativeBranding\SkateboardBuilder\Service\ShelfQuery::QUERY ); ?>" autocomplete="off" data-wp-bind--name="state.view.step.shelf.search.name" data-wp-bind--value="state.view.step.shelf.search.value" data-wp-bind--placeholder="state.view.step.shelf.search.hint" data-wp-bind--disabled="!state.view.step.shelf.search.shown" data-wp-on--input="actions.search">
			<button class="cbuild-button cbuild-search__go" type="submit" data-wp-bind--hidden="state.live" data-wp-text="state.view.step.shelf.search.button"></button>
		</span>
	</div>
	<?php // The chips and Sort: what narrows the list and what orders it, on one line on a desktop (#122). ?>
	<div class="cbuild-step__tools">
		<div class="cbuild-chips" data-wp-bind--hidden="!state.view.step.shelf.chips.shown" data-wp-class--cbuild-chips--folded="state.folded">
			<?php // On a phone the cards come first: the chips wait behind this button once the script runs (spec: Phone). ?>
			<button class="cbuild-button cbuild-chips__toggle" type="button" aria-controls="cbuild-chips-body" hidden data-wp-bind--hidden="!state.live" data-wp-bind--aria-expanded="!state.folded" data-wp-on--click="actions.filters" data-wp-text="state.view.step.shelf.chips.toggle"></button>
			<div class="cbuild-chips__body" id="cbuild-chips-body">
				<template data-wp-each--group="state.view.step.shelf.chips.groups" data-wp-each-key="context.group.key">
					<fieldset class="cbuild-chips__group">
						<legend class="cbuild-chips__legend" data-wp-text="context.group.legend"></legend>
						<?php
						// On a desktop the brand chips sit in one row, and "N more" opens the rest in place; without the script every
						// chip shows (#98). Until the store has laid out chips an answer brought, the row shows its first line alone (D-405).
						?>
						<div class="cbuild-chips__options" data-wp-bind--id="context.group.more.id" data-wp-class--cbuild-chips__options--row="context.group.more.shown" data-wp-class--cbuild-chips__options--laying="state.laying" data-wp-watch="callbacks.row">
							<template data-wp-each--chip="context.group.inputs" data-wp-each-key="context.chip.value">
								<span class="cbuild-chips__chip" data-wp-class--cbuild-chips__chip--past="state.past">
									<input class="cbuild-chips__control" type="checkbox" data-wp-bind--id="context.chip.id" data-wp-bind--name="context.chip.name" data-wp-bind--value="context.chip.value" data-wp-bind--checked="context.chip.checked" data-wp-bind--aria-label="context.chip.said" data-wp-on--change="actions.narrow">
									<label class="cbuild-chip" data-wp-bind--for="context.chip.id"><span class="cbuild-chip__text" data-wp-text="context.chip.text"></span> <span class="cbuild-chip__count" data-wp-text="context.chip.count"></span></label>
								</span>
							</template>
							<button class="cbuild-chips__more" type="button" hidden data-wp-bind--hidden="!state.rests" data-wp-class--cbuild-chips__more--idle="state.idle" data-wp-bind--aria-controls="context.group.more.id" data-wp-bind--aria-expanded="state.open" data-wp-on--click="actions.more" data-wp-text="state.rest"></button>
						</div>
					</fieldset>
				</template>
				<button class="cbuild-button cbuild-chips__apply" type="submit" data-wp-bind--hidden="state.live" data-wp-text="state.view.step.shelf.chips.apply"></button>
			</div>
		</div>
		<?php
		// Sort, on the chips' line on a desktop, the brands' on the deck step (#122). The count is said once, at the foot
		// beside Show more (spec: 30 at a time).
		?>
		<div class="cbuild-step__bar" data-wp-bind--hidden="!state.view.step.shelf.sort.shown">
			<label class="cbuild-sort">
				<span class="cbuild-sort__label" data-wp-text="state.view.step.shelf.sort.label"></span>
				<select class="cbuild-sort__select" data-wp-bind--name="state.view.step.shelf.sort.name" data-wp-bind--disabled="!state.view.step.shelf.sort.shown" data-wp-on--change="actions.narrow">
					<template data-wp-each--sort="state.view.step.shelf.sort.options" data-wp-each-key="context.sort.value">
						<option data-wp-bind--value="context.sort.value" data-wp-bind--selected="context.sort.selected" data-wp-text="context.sort.text"></option>
					</template>
				</select>
			</label>
			<button class="cbuild-button cbuild-sort__apply" type="submit" data-wp-bind--hidden="state.live" data-wp-text="state.view.step.shelf.sort.apply"></button>
		</div>
	</div>
	<details class="cbuild-filters" data-wp-bind--open="state.view.step.filters.open" data-wp-bind--hidden="!state.view.step.filters.shown">
		<summary class="cbuild-filters__heading" data-wp-text="state.view.step.filters.heading"></summary>
		<template data-wp-each--group="state.view.step.filters.groups" data-wp-each-key="context.group.key">
			<fieldset class="cbuild-filters__group">
				<legend data-wp-text="context.group.legend"></legend>
				<template data-wp-each--choice="context.group.options" data-wp-each-key="context.choice.value">
					<button class="cbuild-filters__option" type="submit" data-wp-bind--name="context.group.name" data-wp-bind--value="context.choice.value" data-wp-bind--aria-pressed="context.choice.pressed" data-wp-text="context.choice.text"></button>
				</template>
				<button class="cbuild-filters__clear" type="submit" value="" data-wp-bind--name="context.group.name" data-wp-bind--hidden="!context.group.clear.shown" data-wp-text="context.group.clear.text"></button>
			</fieldset>
		</template>
	</details>
	<?php
	// The step's heading names its group: the count and the question, one name for the eye and the ear (D-269). While
	// the deck step asks the width, there is nothing in it to show (spec: The deck's width first).
	?>
	<fieldset class="cbuild-step__fieldset" aria-labelledby="cbuild-heading" data-wp-bind--hidden="state.view.step.away">
		<p class="cbuild-step__help" data-wp-bind--hidden="!state.view.step.hasHelp" data-wp-text="state.view.step.help"></p>
		<p class="cbuild-step__empty" data-wp-bind--hidden="!state.view.step.empty" data-wp-text="state.view.step.emptyText"></p>
		<?php // A width with none in stock, reached by a link: the nearest widths that have decks, as the width help offers them for one (#414, D-4092). ?>
		<div class="cbuild-step__nearest" data-wp-bind--hidden="!state.view.step.shelf.width.nearest.shown">
			<p data-wp-text="state.view.step.shelf.width.nearest.nearest"></p>
			<div class="cbuild-width__fits">
				<template data-wp-each--near="state.view.step.shelf.width.nearest.widths" data-wp-each-key="context.near.value">
					<?php require __DIR__ . '/width-button.php'; ?>
				</template>
			</div>
		</div>
		<?php // A search that lists nothing says why and offers the way on (spec: Search, when nothing is found). ?>
		<div class="cbuild-found" data-wp-bind--hidden="!state.view.step.found.shown">
			<p class="cbuild-found__text" data-wp-text="state.view.step.found.text"></p>
			<p class="cbuild-found__ways">
				<template data-wp-each--width="state.view.step.found.widths" data-wp-each-key="context.width.value">
					<button class="cbuild-button cbuild-found__width" type="submit" name="<?php echo esc_attr( \CreativeBranding\SkateboardBuilder\Front\LinkKeys::field( \CreativeBranding\SkateboardBuilder\Front\BuilderView\FormFields::WIDTH ) ); ?>" data-wp-bind--value="context.width.value" data-wp-text="context.width.label"></button>
				</template>
				<a class="cbuild-found__why" href="#cbuild-hidden" data-wp-bind--hidden="!state.view.step.found.why.shown" data-wp-text="state.view.step.found.why.text"></a>
				<button class="cbuild-button cbuild-found__clear" type="submit" value="" data-wp-bind--name="state.view.step.found.clear.name" data-wp-bind--hidden="!state.view.step.found.clear.shown" data-wp-text="state.view.step.found.clear.text"></button>
			</p>
		</div>
		<?php
		// A place for another plugin's own element just above the cards, such as a notice about them, which comes in with
		// them (#151): rendered empty, with no directive, so the builder never draws into it (HOOKS.md).
		?>
		<div class="cbuild-step__above-cards"></div>
		<?php // The deck step's cards are compact: the deck small and upright beside its words, two columns on a desktop (F14, #99). ?>
		<?php // The room a pick's answer may need, its words held once for every card as custom properties (D-2616, D-2781). ?>
		<ul class="cbuild-cards" data-wp-class--cbuild-cards--compact="state.view.step.compact" data-wp-bind--style="state.view.step.room.style">
			<template data-wp-each--option="state.view.step.options" data-wp-each-key="context.option.id">
				<?php // A pointer resting on a deck's card fetches its board's image; a press asks for the pick at once (D-308). ?>
				<?php // In the artwork state the picked card is the step's summary, and every other gives way (#375, D-3804). ?>
				<li data-wp-bind--class="context.option.classes" data-wp-bind--hidden="context.option.away" data-wp-on--pointerenter="actions.point" data-wp-on--pointerdown="actions.point" data-wp-on--pointerleave="actions.leave">
					<input class="cbuild-card__control" type="radio" data-wp-bind--id="context.option.input" data-wp-bind--name="context.option.field" data-wp-bind--value="context.option.value" data-wp-bind--checked="context.option.checked" data-wp-bind--disabled="context.option.disabled" data-wp-bind--aria-label="context.option.choose" data-wp-bind--aria-describedby="context.option.describedby">
					<label class="cbuild-card__body" data-wp-bind--for="context.option.input">
						<?php require __DIR__ . '/card-head.php'; ?>
						<span class="cbuild-card__about" data-wp-bind--id="context.option.about">
							<?php // The full price large, and the change under it once the step has a pick (D-249). ?>
							<?php // Its rating beside the price where there is room, under it where there isn't (#137, D-392, D-393): the stars and the short score are seen, the sentence is said. ?>
							<span class="cbuild-card__priced">
								<span class="cbuild-card__price" data-wp-text="context.option.price"></span>
								<span class="cbuild-card__rating" data-wp-bind--hidden="!context.option.hasRating"><span class="cbuild-card__star" aria-hidden="true"></span><span class="cbuild-card__score" aria-hidden="true" data-wp-text="context.option.score"></span><span class="cbuild-card__rated screen-reader-text" data-wp-text="context.option.rated"></span></span>
							</span>
							<?php // From a pick's press to the next press, the room of the step's longest change, unseen (#228, D-2616). ?>
							<span class="cbuild-card__delta" data-wp-bind--hidden="!context.option.hasDelta" data-wp-class--cbuild-card__delta--held="context.option.deltaHeld"><span data-wp-text="context.option.delta"></span></span>
							<?php // The stock before a deck's other widths: on a deck's compact card it sits beside the price where there is room, and the widths take a line of their own (F31, D-399). ?>
							<span data-wp-bind--class="context.option.stockClass" data-wp-text="context.option.stock"></span>
							<span class="cbuild-card__also" data-wp-bind--hidden="!context.option.hasAlso" data-wp-text="context.option.also"></span>
							<span data-wp-bind--class="context.option.fitClass" data-wp-text="context.option.fit"></span>
							<span class="cbuild-card__recommended" data-wp-bind--hidden="!context.option.recommended" data-wp-text="context.option.recommendedAs"></span>
							<?php // The ready builds that pick it (#137, D-392). ?>
							<span class="cbuild-card__picked" data-wp-bind--hidden="!context.option.hasPickedFor" data-wp-text="context.option.pickedFor"></span>
							<?php // A deck that takes the shopper's own graphic, where the kit offers one (D-2267). ?>
							<span class="cbuild-card__graphic" data-wp-bind--hidden="!context.option.graphic" data-wp-text="context.option.graphic"></span>
						</span>
					</label>
					<ul class="cbuild-card__notes" data-wp-bind--id="context.option.notesId">
						<template data-wp-each--note="context.option.notes">
							<li data-wp-text="context.note.text"></li>
						</template>
					</ul>
					<a class="cbuild-card__page" data-wp-bind--hidden="!context.option.soldOut" data-wp-bind--href="context.option.url" data-wp-text="context.option.page"></a>
					<?php // The picked card's sizes, where the shopper chooses one: picks of the step, as the cards are (D-279). ?>
					<fieldset class="cbuild-sizes cbuild-chips__group" data-wp-bind--hidden="!context.option.hasSizes">
						<legend class="cbuild-sizes__legend cbuild-chips__legend" data-wp-text="context.option.sizeGroup.legend"></legend>
						<div class="cbuild-sizes__options cbuild-chips__options">
							<template data-wp-each--size="context.option.sizeGroup.inputs" data-wp-each-key="context.size.value">
								<span class="cbuild-sizes__size cbuild-chips__chip">
									<input class="cbuild-sizes__control cbuild-chips__control" type="radio" data-wp-bind--id="context.size.id" data-wp-bind--name="context.size.name" data-wp-bind--value="context.size.value" data-wp-bind--checked="context.size.checked" data-wp-bind--disabled="context.size.disabled">
									<label class="cbuild-chip" data-wp-bind--for="context.size.id" data-wp-text="context.size.label"></label>
								</span>
							</template>
						</div>
					</fieldset>
					<?php // The pick's smart swaps, on its card alone (#135, D-397): links, so they work without the script. From a pick's press until the next press the line keeps its place for them (#228, D-2213), as tall as the step's longest swap (D-2616). ?>
					<?php // A picked deck that takes the shopper's graphic: the way to its upload, under the list (#295, D-2736), on a line of its own, as it is no swap (D-2812). From the cards, a link into the step's artwork state, the editor on the stage (#375, D-3880), which the store follows. From a deck's press until the next press the line keeps its place for it (#228, D-2814). ?>
					<p class="cbuild-card__upload-line" data-wp-bind--hidden="!context.option.hasUpload" data-wp-class--cbuild-card__upload-line--held="context.option.uploadHeld">
						<a class="cbuild-card__upload" rel="nofollow" href="<?php echo esc_url( '#' . \CreativeBranding\SkateboardBuilder\Front\BuilderView\BuilderAnchors::GRAPHIC ); ?>" data-wp-bind--href="context.option.uploadUrl" data-wp-bind--hidden="context.option.hasChoose" data-wp-text="context.option.upload" data-wp-on--click="actions.follow"></a>
						<?php // The artwork state's way back to the cards, in the room the upload link kept from the press (#375, D-3804). ?>
						<a class="cbuild-card__upload cbuild-card__choose" rel="nofollow" hidden data-wp-bind--hidden="!context.option.hasChoose" data-wp-bind--href="context.option.chooseUrl" data-wp-text="context.option.chooseText" data-wp-on--click="actions.follow"></a>
					</p>
					<p class="cbuild-card__swaps" data-wp-bind--hidden="!context.option.hasSwaps" data-wp-class--cbuild-card__swaps--held="context.option.swapsHeld">
						<template data-wp-each--swap="context.option.swaps" data-wp-each-key="context.swap.id">
							<a class="cbuild-swap" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--id="context.swap.id" data-wp-bind--href="context.swap.url" data-wp-text="context.swap.text"></a>
						</template>
					</p>
				</li>
			</template>
		</ul>
		<?php // The count, and Show more, where anything is listed: a step that lists nothing says why itself (#124). ?>
		<p class="cbuild-step__more" data-wp-bind--hidden="!state.view.step.more.count">
			<span class="cbuild-step__count" data-wp-text="state.view.step.more.count"></span>
			<button class="cbuild-step__show" type="submit" data-wp-bind--hidden="!state.view.step.more.shown" data-wp-bind--name="state.view.step.more.name" data-wp-bind--value="state.view.step.more.value" data-wp-text="state.view.step.more.text"></button>
		</p>
		<details class="cbuild-sold-out" data-wp-bind--hidden="!state.view.step.shelf.soldOut.shown">
			<summary class="cbuild-sold-out__summary" data-wp-text="state.view.step.shelf.soldOut.summary"></summary>
			<ul class="cbuild-cards cbuild-cards--sold-out" data-wp-class--cbuild-cards--compact="state.view.step.compact" data-wp-bind--style="state.view.step.room.style">
				<template data-wp-each--option="state.view.step.shelf.soldOut.options" data-wp-each-key="context.option.id">
					<li data-wp-bind--class="context.option.classes">
						<input class="cbuild-card__control" type="radio" data-wp-bind--id="context.option.input" data-wp-bind--name="state.view.step.name" data-wp-bind--value="context.option.value" data-wp-bind--checked="context.option.checked" data-wp-bind--disabled="context.option.disabled" data-wp-bind--aria-label="context.option.choose" data-wp-bind--aria-describedby="context.option.describedby">
						<label class="cbuild-card__body" data-wp-bind--for="context.option.input">
							<?php require __DIR__ . '/card-head.php'; ?>
							<span class="cbuild-card__about" data-wp-bind--id="context.option.about">
								<span class="cbuild-card__price" data-wp-text="context.option.price"></span>
								<span data-wp-bind--class="context.option.stockClass" data-wp-text="context.option.stock"></span>
							</span>
						</label>
						<a class="cbuild-card__page" data-wp-bind--href="context.option.url" data-wp-text="context.option.page"></a>
					</li>
				</template>
			</ul>
		</details>
		<p class="cbuild-step__leave" data-wp-bind--hidden="!state.view.step.leave.shown">
			<input type="radio" value="0" data-wp-bind--id="state.view.step.leave.id" data-wp-bind--name="state.view.step.name" data-wp-bind--checked="state.view.step.leave.checked" data-wp-bind--disabled="!state.view.step.leave.shown">
			<label data-wp-bind--for="state.view.step.leave.id"><span data-wp-text="state.view.step.leave.label"></span> <span class="cbuild-card__delta" data-wp-text="state.view.step.leave.delta"></span></label>
		</p>
		<details class="cbuild-hidden" id="cbuild-hidden" data-wp-bind--hidden="!state.view.step.hidden.shown" data-wp-bind--open="state.view.step.found.why.shown">
			<summary class="cbuild-hidden__summary" data-wp-text="state.view.step.hidden.summary"></summary>
			<ul class="cbuild-hidden__groups">
				<template data-wp-each--group="state.view.step.hidden.groups">
					<li data-wp-text="context.group.text"></li>
				</template>
			</ul>
			<ul class="cbuild-hidden__parts">
				<template data-wp-each--part="state.view.step.hidden.items" data-wp-each-key="context.part.id">
					<li class="cbuild-hidden__part">
						<a class="cbuild-hidden__name" data-wp-bind--href="context.part.url" data-wp-text="context.part.name"></a>
						<ul class="cbuild-hidden__reasons">
							<template data-wp-each--reason="context.part.reasons">
								<li data-wp-text="context.reason.text"></li>
							</template>
						</ul>
					</li>
				</template>
			</ul>
		</details>
	</fieldset>
	<div class="cbuild-step__nav">
		<a class="cbuild-step__back" rel="nofollow" data-wp-on--click="actions.follow" data-wp-bind--hidden="!state.view.step.back.shown" data-wp-bind--href="state.view.step.back.url" data-wp-text="state.view.step.back.text"></a>
		<button class="cbuild-step__next" type="submit" data-wp-bind--name="state.view.step.stepName" data-wp-bind--value="state.view.step.next.value" data-wp-text="state.view.step.next.text"></button>
	</div>
</form>
