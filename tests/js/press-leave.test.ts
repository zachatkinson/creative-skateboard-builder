/**
 * What No risers' press shows before its answer (#228, D-2617): the slot's photo off the stage, closed over at once, and
 * where leaving the slot moves the builder on, the "Showing" line gone and Next saying the next step's Next; a limit
 * puts each back.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { close, photoBoxes } from '../../assets/src/builder/boxes';
import { leave } from '../../assets/src/builder/press-leave';
import { forgetUndo, undoPress } from '../../assets/src/builder/press-undo';
import { rooted } from '../../assets/src/builder/root';
import type { Shown } from '../../assets/src/builder/shape';

vi.mock( '../../assets/src/builder/boxes', async ( actual ) => {
	const boxes =
		await actual< typeof import( '../../assets/src/builder/boxes' ) >();
	return { close: vi.fn(), photoBoxes: vi.fn( boxes.photoBoxes ) };
} );

interface Made {
	step: {
		slot: string;
		leave?: { onward: boolean };
		more?: { count: string };
	};
	picture?: { items: { key: string }[] };
	bar?: {
		next: {
			text: string;
			value: string;
			ahead: { text: string; value: string };
		};
	};
}

/**
 * The risers step, with risers on the stage.
 *
 * @param onward Whether leaving them moves the builder on.
 */
const risers = ( onward: boolean ): Made => ( {
	step: {
		slot: 'risers',
		leave: { onward },
		more: { count: 'Showing 2 of 2' },
	},
	picture: {
		items: [ { key: 'wheels' }, { key: 'risers' }, { key: 'hardware' } ],
	},
	bar: {
		next: {
			text: 'Next: Bearings',
			value: 'bearings',
			ahead: { text: 'Next: Hardware', value: 'hardware' },
		},
	},
} );

const shown = ( made: Made ): Shown => made as unknown as Shown;

beforeEach( () => {
	vi.useFakeTimers();
	vi.mocked( close ).mockClear();
	vi.mocked( photoBoxes ).mockClear();
} );

afterEach( () => {
	forgetUndo();
	rooted( null );
	document.body.innerHTML = '';
	vi.useRealTimers();
} );

describe( 'No risers’ press', () => {
	it( 'takes the risers off the stage, and where it moves on, the count and Next’s words, until a limit puts them back', () => {
		const made = risers( true );
		const was = structuredClone( made );
		leave( shown( made ) );
		expect( made.picture?.items ).toEqual( [
			{ key: 'wheels' },
			{ key: 'hardware' },
		] );
		expect( made.step.more?.count ).toBe( '' );
		expect( made.bar?.next.text ).toBe( 'Next: Hardware' );
		expect( made.bar?.next.value ).toBe( 'hardware' );
		undoPress();
		expect( made ).toEqual( was );
	} );

	it( 'keeps the count and Next’s words where the step stays', () => {
		const made = risers( false );
		leave( shown( made ) );
		expect( made.picture?.items ).toEqual( [
			{ key: 'wheels' },
			{ key: 'hardware' },
		] );
		expect( made.step.more?.count ).toBe( 'Showing 2 of 2' );
		expect( made.bar?.next.text ).toBe( 'Next: Bearings' );
		expect( made.bar?.next.value ).toBe( 'bearings' );
		undoPress();
		expect( made.picture?.items ).toHaveLength( 3 );
	} );

	it( 'closes the stage’s photos over the risers in the next frame, from where they were', () => {
		document.body.innerHTML =
			'<div class="cbuild"><figure class="cbuild-picture"><ul><li class="cbuild-picture__item"></li><li class="cbuild-picture__item"></li></ul></figure></div>';
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		leave( shown( risers( false ) ) );
		expect( photoBoxes ).toHaveBeenCalledTimes( 1 );
		expect( close ).not.toHaveBeenCalled();
		vi.runAllTimers();
		expect( close ).toHaveBeenCalledTimes( 1 );
		expect( [
			...vi.mocked( close ).mock.calls[ 0 ]![ 0 ].keys(),
		] ).toEqual( [
			...document.querySelectorAll( '.cbuild-picture__item' ),
		] );
	} );

	it( 'measures nothing and closes nothing outside a builder', () => {
		leave( shown( risers( false ) ) );
		vi.runAllTimers();
		expect( photoBoxes ).toHaveReturnedWith( undefined );
		expect( close ).not.toHaveBeenCalled();
	} );

	it( 'changes nothing, and holds nothing to undo, where the stage has no risers and the step stays', () => {
		const made = risers( false );
		made.picture = { items: [ { key: 'wheels' } ] };
		const items = made.picture.items;
		const was = structuredClone( made );
		leave( shown( made ) );
		expect( made ).toEqual( was );
		expect( made.picture.items, 'the same photos' ).toBe( items );
		// A limit then puts back nothing of this press's.
		made.step.more!.count = 'changed';
		made.picture.items = [];
		undoPress();
		expect( made.step.more?.count ).toBe( 'changed' );
		expect( made.picture.items ).toEqual( [] );
	} );

	it( 'gives a stage with no photos an empty list back at a limit', () => {
		const made = risers( true );
		made.picture = {} as { items: { key: string }[] };
		leave( shown( made ) );
		undoPress();
		expect( made.picture ).toEqual( { items: [] } );
		expect( made.step.more?.count ).toBe( 'Showing 2 of 2' );
	} );

	it( 'moves on and leaves the stage as it is where it has no risers', () => {
		document.body.innerHTML =
			'<div class="cbuild"><figure class="cbuild-picture"><ul><li class="cbuild-picture__item"></li></ul></figure></div>';
		rooted( document.querySelector< HTMLElement >( '.cbuild' ) );
		const made = risers( true );
		made.picture = { items: [ { key: 'wheels' } ] };
		const items = made.picture.items;
		leave( shown( made ) );
		expect( made.step.more?.count ).toBe( '' );
		expect( made.picture.items, 'the same photos' ).toBe( items );
		vi.runAllTimers();
		expect( photoBoxes ).not.toHaveBeenCalled();
		expect( close ).not.toHaveBeenCalled();
	} );

	it( 'moves on without a stage, a count or a next step’s Next', () => {
		const made: Made = {
			step: { slot: 'risers', leave: { onward: true } },
			bar: {
				next: {
					text: 'Next: Review',
					value: 'review',
					ahead: { text: '', value: '' },
				},
			},
		};
		leave( shown( made ) );
		expect( made ).toEqual( {
			step: { slot: 'risers', leave: { onward: true } },
			bar: {
				next: {
					text: 'Next: Review',
					value: 'review',
					ahead: { text: '', value: '' },
				},
			},
		} );
		const counted: Made = {
			step: {
				slot: 'risers',
				leave: { onward: true },
				more: { count: 'Showing 2 of 2' },
			},
		};
		leave( shown( counted ) );
		expect( counted.step.more?.count ).toBe( '' );
		undoPress();
		expect( counted.step.more?.count ).toBe( 'Showing 2 of 2' );
	} );
} );
