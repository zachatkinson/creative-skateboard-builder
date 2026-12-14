/**
 * The admin kit's mount (docs/ADMIN-KIT.md). It finds a form the server described (src/Admin/Form/Mount.php), draws
 * DataForm in a box of its own before the server's controls and hides them, and writes each edit back into them, so
 * the form posts what it always did (M15's principle 1). A refused field keeps the server's message until it is
 * edited (principle 3).
 *
 * The drawing itself is given (`Draw`): draw.ts draws the real DataForm, and the tests a stand-in, so what the mount
 * decides is tested without React.
 */
import type { Field, Form, FormValidity } from '@wordpress/dataviews';
import {
	dataOf,
	fieldsOf,
	formOf,
	validityOf,
	isList,
	type Data,
	type Description,
	type ListDescription,
	type ListEdit,
	type Row,
	type Value,
} from './describe';
import { drawnEdit } from './drawn';
import { describe } from './printed';
import { standIn } from './stand-in';
import { post, release } from './list-post';
import { takeOver, write } from './inputs';
import { guard } from './leaving';
import { grouped } from './radios';
import { followed, offerAll } from './offered';
import { summarise } from './summary';
import { keepMenusNamed } from './row-names';

/** What DataForm is drawn with. */
export type Drawn = {
	data: Data;
	fields: Field< Data >[];
	form: Form;
	validity: FormValidity;
	onChange: ( edits: Partial< Data > ) => void;
};

/** A drawing: drawn again with new props, or taken away. */
export type Drawing = {
	update: ( props: Drawn ) => void;
	unmount: () => void;
};

/** What draws DataForm into a box. */
export type Draw = ( where: HTMLElement, props: Drawn ) => Drawing;

/**
 * A form's lists, by ID.
 *
 * @param description The form's description.
 */
function listsOf( description: Description ): Map< string, ListDescription > {
	return new Map(
		description.fields
			.filter( isList )
			.map( ( list ): [ string, ListDescription ] => [ list.id, list ] )
	);
}

/**
 * The server's controls inside a mount, which the kit writes to.
 *
 * @param  kit         The mount.
 * @param  description The form's description.
 * @throws {Error} A mount with no server controls.
 */
function serverOf( kit: HTMLElement, description: Description ): HTMLElement {
	const server = kit.querySelector< HTMLElement >(
		':scope > .cbuild-form__server'
	);
	if ( null === server ) {
		throw new Error(
			`The form ${ description.id } has no server controls to write to.`
		);
	}
	return server;
}

/**
 * What writes DataForm's edits into the server's controls: a list's rows posted, any other field's value written. It
 * gives back the edits as the kit's data takes them, and keeps the IDs edited, whose server messages are then gone.
 *
 * @param server      The server's controls.
 * @param description The form's description.
 * @param lists       The form's lists, by ID.
 * @param edited      The IDs edited so far, added to.
 */
function writer(
	server: HTMLElement,
	description: Description,
	lists: ReadonlyMap< string, ListDescription >,
	edited: Set< string >
): ( edits: Partial< Data > ) => Partial< Data > {
	const names = new Map(
		description.fields.map( ( field ) => [ field.id, field.name ] )
	);
	return ( edits ) => {
		const taken: Partial< Data > = { ...edits };
		for ( const [ id, given ] of Object.entries( edits ) ) {
			const name = names.get( id );
			if ( undefined === name ) {
				continue;
			}
			// DataForm's number control gives undefined for a field emptied (validated-number.mjs:53).
			const value = given ?? '';
			taken[ id ] = value;
			const list = lists.get( id );
			if ( undefined !== list ) {
				post( server, list, value as Row[] );
			} else {
				write( server, name, value as Value );
			}
			edited.add( id );
		}
		return taken;
	};
}

/**
 * Names what DataViews and WordPress leave unnamed in the drawing, and links the summary to its fields: each list
 * row's menu by its row, "Actions for 8" (D-801), and WordPress 7.0's radio groups as 7.1's are (D-870).
 *
 * @param kit         The mount.
 * @param app         The drawing's box.
 * @param description The form's description.
 * @return What takes the names away.
 */
function named(
	kit: HTMLElement,
	app: HTMLElement,
	description: Description
): () => void {
	const unname =
		undefined === description.kit
			? () => {}
			: keepMenusNamed( app, description.kit.actions );
	const ungroup = grouped( app );
	const unsummarise = summarise(
		kit,
		app,
		new Map(
			description.fields.map( ( field ) => [ field.id, field.label ] )
		)
	);
	return () => {
		unname();
		ungroup();
		unsummarise();
	};
}

/**
 * Takes the page's form over while the kit is mounted (inputs.ts), and warns before a changed page is left, unless the
 * form says it need not (leaving.ts).
 *
 * @param kit         The mount.
 * @param description The form's description.
 * @param changed     Whether the kit has changed anything.
 * @return What gives the form back.
 */
function held(
	kit: HTMLElement,
	description: Description,
	changed: () => boolean
): () => void {
	const host = kit.closest( 'form' );
	const giveBack = host ? takeOver( host ) : () => {};
	const unguard =
		false === description.leave ? () => {} : guard( host, changed );
	return () => {
		giveBack();
		unguard();
	};
}

/**
 * Readies the server's controls for the kit's writes: each list's rows posted as the kit holds them, and each select
 * whose choices follow the form given every choice it may be written with (#260, D-2173).
 *
 * @param server      The server's controls.
 * @param description The form's description.
 * @param lists       The form's lists, by ID.
 * @param data        The kit's data.
 */
function prepare(
	server: HTMLElement,
	description: Description,
	lists: ReadonlyMap< string, ListDescription >,
	data: Data
): void {
	for ( const list of lists.values() ) {
		post( server, list, data[ list.id ] as Row[], false );
	}
	offerAll( server, description );
}

/**
 * The kit's data after an edit, written into the server's controls: a field left on a choice no longer offered then
 * moves to the first one offered, written too (#260, D-2173).
 *
 * @param data        The kit's data before.
 * @param edits       DataForm's edits.
 * @param take        What writes edits into the server's controls.
 * @param description The form's description.
 */
function afterEdit(
	data: Data,
	edits: Partial< Data >,
	take: ( edits: Partial< Data > ) => Partial< Data >,
	description: Description
): Data {
	const next = { ...data, ...take( edits ) } as Data;
	return { ...next, ...take( followed( description, next ) ) } as Data;
}

/**
 * The stand-in shown over the server's form, which it hides, and what gives the page back: each list released, the
 * server's form shown and the warning before leaving taken off.
 *
 * @param kit    The mount.
 * @param server The server's form.
 * @param lists  The form's lists.
 * @param unhold What takes off the warning before leaving.
 */
function standInHeld(
	kit: HTMLElement,
	server: HTMLElement,
	lists: ReturnType< typeof listsOf >,
	unhold: () => void
): { app: HTMLElement; back: () => void } {
	const { app, giveBack } = standIn(
		kit,
		server,
		'cbuild-form__app cbuild-views'
	);
	return {
		app,
		back: () => {
			for ( const list of lists.values() ) {
				release( server, list );
			}
			giveBack();
			unhold();
		},
	};
}

/**
 * What a run gives, or, where it throws, the page given back before the throw goes on (ALL-H-7, D-3345).
 *
 * @param back What gives the page back.
 * @param run  The run.
 */
function orBack< T >( back: () => void, run: () => T ): T {
	try {
		return run();
	} catch ( error ) {
		back();
		throw error;
	}
}

/**
 * Mounts DataForm over a described form.
 *
 * @param kit      The mount: `.cbuild-form`.
 * @param draw     What draws DataForm.
 * @param listEdit What draws a list, where the form has one (list.ts).
 * @return What gives the page back as it was.
 */
export function mount(
	kit: HTMLElement,
	draw: Draw,
	listEdit?: ListEdit
): () => void {
	const description = describe( kit );
	const server = serverOf( kit, description );
	// A change inside a part the server drew is a change too, though the kit's data holds nothing of it (D-609).
	let touched = false;
	const fields = fieldsOf(
		description,
		listEdit,
		drawnEdit( server, () => {
			touched = true;
		} )
	);
	const lists = listsOf( description );
	const form = formOf( description );
	let data = dataOf( description );
	const loaded = JSON.stringify( data );
	const edited = new Set< string >();
	const take = writer( server, description, lists, edited );

	const { app, back } = standInHeld(
		kit,
		server,
		lists,
		held(
			kit,
			description,
			() => touched || JSON.stringify( data ) !== loaded
		)
	);

	const props = (): Drawn => ( {
		data,
		fields,
		form,
		validity: validityOf( description, edited ),
		onChange: ( edits ) => {
			data = afterEdit( data, edits, take, description );
			shown.drawing.update( props() );
		},
	} );
	// The server's form given back, which works alone (principle 1), before why is reported: the stand-in had hidden
	// it, and a throw here left the form hidden and undrawn (ALL-H-7, D-3345).
	const shown = orBack( back, () => {
		prepare( server, description, lists, data );
		return {
			drawing: draw( app, props() ),
			unname: named( kit, app, description ),
		};
	} );

	return () => {
		shown.unname();
		shown.drawing.unmount();
		back();
	};
}
