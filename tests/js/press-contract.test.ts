/**
 * S5-2 (the 1.6.0 audit; D-356): what the store makes at a press is what the server's answer shows. Each fixture in
 * `tests/Fixtures/presses/` holds a press, the view it is pressed on and the server's answer to it, written by
 * `tests/Unit/Front/PressContractTest.php`; the press is made here on the view, and what it made is held to the answer.
 */
import { readdirSync, readFileSync } from 'node:fs';
import { join } from 'node:path';
import { afterEach, describe, expect, it } from 'vitest';
import { LEFT, chosen, foretell } from '../../assets/src/builder/pick-mark';
import { folding } from '../../assets/src/builder/press-fold';
import { leave } from '../../assets/src/builder/press-leave';
import { onward } from '../../assets/src/builder/press-onward';
import { forgetUndo } from '../../assets/src/builder/press-undo';
import type { Shown } from '../../assets/src/builder/shape';

/** A press: a part's radio picked, a width pressed, or Next to a step. */
interface Press {
	pick?: string;
	width?: string;
	next?: string;
}

/** A fixture: the press, the view it is made on, and the server's answer to it. */
interface Fixture {
	press: Press;
	view: Shown;
	answer: Shown;
}

/** Where the fixtures are. */
const FOLDER = join( __dirname, '../Fixtures/presses' );

/**
 * A fixture by its file's name.
 *
 * @param file The file.
 */
function read( file: string ): Fixture {
	return JSON.parse(
		readFileSync( join( FOLDER, file ), 'utf8' )
	) as Fixture;
}

/**
 * A button as a press sends it.
 *
 * @param name  Its name.
 * @param value Its value.
 */
function button( name: string, value: string ): HTMLButtonElement {
	const pressed = document.createElement( 'button' );
	pressed.name = name;
	pressed.value = value;
	return pressed;
}

/** The view as the fixtures' JSON gives it, read by path. */
type Loose = Record< string, any >;

/**
 * What a pick makes at its press: the ready builds, the bar's estimate line and Next, the deck step's lead, and each
 * card's pick, price line and recommendation, and No risers'.
 *
 * @param view The view.
 */
function picked( view: Shown ) {
	const known = view as Loose;
	return {
		presets: known.presets?.shown,
		started: known.bar?.started,
		ready: known.bar?.next?.ready,
		lead: known.step.hasLead,
		cards: ( known.step.options as Loose[] ).map( ( card ) => ( {
			value: card.value,
			checked: card.checked,
			hasDelta: card.hasDelta,
			recommended: card.recommended,
			sizes: ( card.sizeGroup?.inputs ?? [] ).map(
				( input: Loose ) => input.checked
			),
		} ) ),
		leave: known.step.leave?.checked,
	};
}

/**
 * What a width's press makes: the question folded to the width pressed, and the step's lead, the guided start and a
 * smart swap's notice gone.
 *
 * @param view The view.
 */
function widthed( view: Shown ) {
	const known = view as Loose;
	const width = known.step.shelf.width;
	return {
		asking: width.asking,
		chosen: width.chosen,
		pressed: ( width.options as Loose[] ).map(
			( option ) => option.pressed
		),
		lead: known.step.hasLead,
		guide: known.guide?.shown,
		swapped: known.swapped?.shown,
	};
}

/**
 * What Next's press makes: the width line gone, the bar's Back as the next step's, and Next's words as the next step's
 * Next's (#228, D-2615).
 *
 * @param view The view.
 */
function onwards( view: Shown ) {
	const known = view as Loose;
	return {
		width: known.step.shelf?.width?.shown,
		next: known.bar?.next?.text,
		back: {
			shown: known.bar?.back?.shown,
			url: known.bar?.back?.url,
			label: known.bar?.back?.label,
		},
	};
}

/**
 * What No risers' press makes where it moves the builder on: the risers off the stage, and Next's words as the next
 * step's Next's (#228, D-2617). The cards are the next step's, which only the answer brings.
 *
 * @param view The view.
 */
function left( view: Shown ) {
	const known = view as Loose;
	return {
		next: known.bar?.next?.text,
		pictured: ( ( known.picture?.items ?? [] ) as Loose[] ).map(
			( item ) => item.key
		),
	};
}

/**
 * Make a fixture's press on its view, as the store makes it, and say what to compare.
 *
 * @param fixture The fixture.
 */
function press( fixture: Fixture ): ( view: Shown ) => unknown {
	const { press: made, view } = fixture;
	if ( undefined !== made.pick ) {
		chosen( view, made.pick );
		foretell( view, made.pick );
		if ( '0' !== made.pick ) {
			return picked;
		}
		leave( view );
		return ( view as Loose ).step.leave?.onward ? left : picked;
	}
	if ( undefined !== made.width ) {
		const name = ( view as Loose ).step.shelf.width.name;
		folding( view, button( name, made.width ) )?.();
		return widthed;
	}
	const step = ( view as Loose ).step;
	onward( view, button( step.stepName, made.next ?? '' ) )?.();
	return onwards;
}

afterEach( () => {
	forgetUndo();
} );

describe( 'a press', () => {
	const files = readdirSync( FOLDER ).filter( ( file ) =>
		file.endsWith( '.json' )
	);

	it( 'has its fixtures', () => {
		expect( files ).toEqual( [
			'a-deck.json',
			'a-truck.json',
			'a-width.json',
			'next-from-the-deck.json',
			'no-risers.json',
		] );
	} );

	it.each( files )(
		'makes on the view what the server answers: %s',
		( file ) => {
			const fixture = read( file );
			const before = structuredClone( fixture.view );
			const made = press( fixture );
			// The press changes something, so a fixture whose view already says the answer proves nothing.
			expect( made( fixture.view ) ).not.toEqual( made( before ) );
			expect( made( fixture.view ) ).toEqual( made( fixture.answer ) );
		}
	);
} );

it( "leaves a slot empty by the value the step's No risers radio sends, and the server's no-risers press (FRT-601)", () => {
	const step = readFileSync(
		join( __dirname, '../../templates/builder/step.php' ),
		'utf8'
	);
	const radio =
		/<input type="radio" value="([^"]*)" data-wp-bind--id="state\.view\.step\.leave\.id"/.exec(
			step
		);
	expect( radio?.[ 1 ] ).toBe( LEFT );
	expect( read( 'no-risers.json' ).press.pick ).toBe( LEFT );
} );
