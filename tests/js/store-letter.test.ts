/**
 * The builder's store (D-148), private and locked.
 * The store, to the letter (#176): where the builder or a piece of it is gone.
 */
import { describe, expect, it, vi } from 'vitest';
import { setElement } from './support/interactivity';
import {
	START,
	actions,
	answer,
	defined,
	route,
	settle,
	state,
} from './support/store';
import { browser } from '../../assets/src/builder/forms';
import { reset } from '../../assets/src/builder/reset';

// #176: what the store does where the builder or a piece of it is gone, and the rest of its moves to the letter.
describe( 'the store, to the letter', () => {
	const init = (): void =>
		(
			defined.definition as { callbacks: { init: () => void } }
		 ).callbacks.init();

	/**
	 * A builder's pieces with a link that stays on the step, inside the builder or, with `loose`, in no builder.
	 *
	 * @param more  What else the page has.
	 * @param loose Whether the pieces stand in no builder.
	 */
	function page( more = '', loose = false ): HTMLElement {
		const pieces = `<h2 class="cbuild__heading" tabindex="-1">Step</h2>${ more }<a class="cbuild-plain" href="/?cbuild%5Bstep%5D=deck&w=1">Width</a>`;
		document.body.innerHTML = loose
			? `<div class="cbuild-piece">${ pieces }</div>`
			: `<div class="cbuild">${ pieces }</div>`;
		const div = document.body.firstElementChild as HTMLElement;
		setElement( div );
		init();
		return div;
	}

	/**
	 * Follow a link of the page, and wait for its answer.
	 *
	 * @param link The link.
	 */
	async function follow( link: Element ): Promise< void > {
		setElement( link as HTMLElement );
		actions.follow(
			new MouseEvent( 'click', { cancelable: true, button: 0 } )
		);
		await settle();
	}

	it( 'shuts nothing for Skip where no builder was found, and shows its answer', async () => {
		const div = page(
			'<details class="cbuild-guide__ask" open><summary>Ask</summary></details><a class="cbuild-guide__skip" href="/?cbuild%5Bstep%5D=deck">Skip</a>',
			true
		);
		const assigned = vi.spyOn( browser, 'assign' );
		route.reply = () => answer( { ...START, status: 'Skipped.' } );
		await follow( div.querySelector( '.cbuild-guide__skip' )! );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( assigned ).not.toHaveBeenCalled();
		expect( state.view.status ).toBe( 'Skipped.' );
		expect(
			div.querySelector( '.cbuild-guide__ask' )!.hasAttribute( 'open' )
		).toBe( true );
	} );

	it( 'takes Show builds to the step’s heading where the view has no guide, and focuses nothing once the builder has gone', async () => {
		document.body.innerHTML = `<div class="cbuild">
			<h2 class="cbuild__heading" tabindex="-1">Step</h2>
			<form class="cbuild-guide__form" method="get" action="/"><button type="submit" name="cbuild[_guide]" value="1">Show builds</button></form>
		</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
		init();
		const guide = document.querySelector( 'form' )!;
		const show = guide.querySelector( 'button' )!;
		route.reply = () => answer( { ...START, status: 'Builds.' } );
		setElement( guide );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: show, cancelable: true } )
		);
		await settle();
		vi.advanceTimersToNextFrame();
		expect( document.body.ownerDocument.activeElement ).toBe(
			document.querySelector( '.cbuild__heading' )
		);
		// Focus stays on Show builds (ALL-L5-1).
		show.focus();
		setElement( guide );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: show, cancelable: true } )
		);
		await settle();
		reset();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( show.ownerDocument.activeElement, 'the builder gone' ).toBe(
			show
		);
		// Nor where the heading is gone.
		document.querySelector( '.cbuild__heading' )!.remove();
		setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
		init();
		setElement( guide );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: show, cancelable: true } )
		);
		await settle();
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( show.ownerDocument.activeElement, 'the heading gone' ).toBe(
			show
		);
	} );

	it( 'says the total for a step’s own form that stays on the step, as no guide’s press', async () => {
		document.body.innerHTML = `<div class="cbuild">
			<h2 class="cbuild__heading" tabindex="-1">Step</h2>
			<form class="cbuild-step" method="get" action="/"><button type="submit" name="cbuild[_sort]" value="price">Sort</button></form>
		</div>`;
		setElement( document.querySelector< HTMLElement >( '.cbuild' ) );
		init();
		const sheet = document.querySelector( 'form' )!;
		const sort = sheet.querySelector( 'button' )!;
		sort.focus();
		route.reply = () =>
			answer( { ...START, status: 'Sorted. Total: $85.00.' } );
		setElement( sheet );
		actions.submit(
			new SubmitEvent( 'submit', { submitter: sort, cancelable: true } )
		);
		await settle();
		vi.advanceTimersToNextFrame();
		expect( state.status ).toBe( 'Sorted. Total: $85.00.' );
		expect( sort.ownerDocument.activeElement ).toBe( sort );
	} );

	it( 'focuses nothing after a swap once the builder has gone before the frame, or where nothing it would focus is there', async () => {
		const swaps = `<a id="cbuild-swap-7" class="cbuild-swap" href="/?cbuild%5Bstep%5D=deck&swap=7">Swap</a><a class="cbuild-swapped__undo" href="/?cbuild%5Bstep%5D=deck&_undo=1">Undo swap</a>`;
		for ( const [ which, swapped ] of [
			[ '#cbuild-swap-7', true ],
			[ '.cbuild-swapped__undo', false ],
			[ '#cbuild-swap-7', false ],
		] as const ) {
			const div = page( swaps );
			// Focus stays on the link pressed (ALL-L5-1).
			const link = div.querySelector< HTMLElement >( which )!;
			link.focus();
			route.reply = () =>
				answer( { ...START, swapped: { shown: swapped } } );
			await follow( link );
			reset();
			expect(
				() => vi.advanceTimersToNextFrame(),
				`${ which } ${ swapped }`
			).not.toThrow();
			expect(
				link.ownerDocument.activeElement,
				`${ which } ${ swapped }`
			).toBe( link );
		}
		// A notice the view says but the page lacks, and no heading: focus stays where it was.
		const div = page( swaps );
		div.querySelector( '.cbuild__heading' )!.remove();
		const swap = div.querySelector< HTMLElement >( '#cbuild-swap-7' )!;
		swap.focus();
		route.reply = () => answer( { ...START, swapped: { shown: true } } );
		await follow( swap );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( swap.ownerDocument.activeElement, 'no notice' ).toBe( swap );
		route.reply = () => answer( { ...START, swapped: { shown: false } } );
		await follow( swap );
		expect( () => vi.advanceTimersToNextFrame() ).not.toThrow();
		expect( swap.ownerDocument.activeElement, 'no heading' ).toBe( swap );
	} );

	it( 'shows a view whose deck has no image without fetching one', async () => {
		// Each image the store would fetch is counted (ALL-L5-1).
		let fetchedImages = 0;
		vi.stubGlobal(
			'Image',
			class {
				constructor() {
					fetchedImages++;
				}
				decode(): Promise< void > {
					return Promise.resolve();
				}
			}
		);
		page();
		const deck = ( src: string ) => ( {
			board: { layers: [ { key: 'deck-1', src } ] },
		} );
		state.view = { ...START, picture: deck( '/old.png' ) };
		route.reply = () =>
			answer( { ...START, status: 'Bare.', picture: deck( '' ) } );
		const assigned = vi.spyOn( browser, 'assign' );
		await follow( document.querySelector( '.cbuild-plain' )! );
		expect( fetchedImages ).toBe( 0 );
		expect( assigned ).not.toHaveBeenCalled();
		expect( state.view.status ).toBe( 'Bare.' );
	} );
} );
