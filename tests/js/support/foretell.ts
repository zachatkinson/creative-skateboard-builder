/**
 * The builder the foretelling tests press (F20, D-355, D-356): the step's form with a width and a deck, and the
 * bar's Next, the store started on it.
 */
import { setElement } from './interactivity';
import { defined } from './store';

const init = (): void =>
	(
		defined.definition as { callbacks: { init: () => void } }
	 ).callbacks.init();

/**
 * A builder with the step's form and the bar's Next, started, the form the element its directives run on.
 */
export function builder(): {
	root: HTMLElement;
	sheet: HTMLFormElement;
	radio: HTMLInputElement;
	width: HTMLButtonElement;
	next: HTMLButtonElement;
} {
	document.body.innerHTML = `
		<div class="cbuild">
			<form class="cbuild-step" id="cbuild-step-form" method="get" action="/">
				<input type="hidden" name="page_id" value="25">
				<button type="submit" class="cbuild-width__option" name="cbuild[_width]" value="8.5in">8.5″</button>
				<input type="radio" name="cbuild[deck]" value="12">
			</form>
			<div class="cbuild-bar">
				<button type="submit" class="cbuild-bar__next" form="cbuild-step-form" name="cbuild[step]" value="trucks">Next: Trucks</button>
			</div>
		</div>`;
	const root = document.querySelector< HTMLElement >( '.cbuild' )!;
	setElement( root );
	init();
	const sheet = root.querySelector( 'form' )!;
	setElement( sheet );
	return {
		root,
		sheet,
		radio: root.querySelector( 'input[type=radio]' )!,
		width: root.querySelector( '.cbuild-width__option' )!,
		next: root.querySelector( '.cbuild-bar__next' )!,
	};
}
