import { DataForm, DataViews } from '@wordpress/dataviews';
import { afterEach, beforeEach, vi } from 'vitest';
import {
	type Data,
	type KitWords,
	type ListDescription,
	type Row,
} from '../../../assets/src/admin/form/describe';
import { listEdit } from '../../../assets/src/admin/form/list';
import { mount, type Element } from './editor';

export const words: KitWords = {
	actions: 'Actions for %s',
	edit: 'Edit',
	remove: 'Remove',
	moveUp: 'Move up',
	moveDown: 'Move down',
	moveUpNamed: 'Move up %s',
	moveDownNamed: 'Move down %s',
	moves: 'Actions',
	removed: 'Row removed.',
	undo: 'Undo',
	cancel: 'Cancel',
	done: 'Done',
};

export const rule: ListDescription = {
	id: 'rules',
	name: 'cbuild[rules]',
	label: 'Rules',
	type: 'rows',
	value: '',
	columns: [
		{
			id: 'name',
			name: 'name',
			label: 'Name',
			type: 'text',
			value: '',
			rules: { required: true },
		},
		{
			id: 'on',
			name: 'on',
			label: 'On',
			type: 'boolean',
			value: '',
		},
	],
	rows: [],
	max: 3,
	ordered: true,
	words: {
		add: 'Add a rule',
		edit: 'Edit the rule',
		empty: 'No rules yet.',
		full: 'Three rules at most.',
	},
};

export type EditProps = {
	data: Data;
	onChange: ( edits: Partial< Data > ) => void;
	validity?: { custom?: { message?: string } };
};

export type Action = {
	id: string;
	label: string | ( ( items: Row[] ) => string );
	isEligible?: ( item: Row ) => boolean;
	callback: ( items: Row[] ) => void;
	isPrimary?: boolean;
	icon?: { props: { 'data-icon'?: string } };
};

/**
 * Every element in a tree, depth first.
 *
 * @param node A node of the tree.
 */
function* walk( node: unknown ): Generator< Element > {
	if ( null === node || 'object' !== typeof node ) {
		return;
	}
	if ( Array.isArray( node ) ) {
		for ( const one of node ) {
			yield* walk( one );
		}
		return;
	}
	const element = node as Element;
	yield element;
	for ( const child of element.children ) {
		yield* walk( child );
	}
}

/**
 * The control, run as DataForm runs it, with each change it sends kept and fed back as DataForm would.
 *
 * @param list The list.
 * @param rows The rows it starts with.
 * @param more More of what DataForm gives it.
 */
export function control(
	list: ListDescription,
	rows: Row[],
	more: Partial< EditProps > = {}
) {
	const sent: Row[][] = [];
	const props: EditProps = {
		data: { [ list.id ]: rows },
		onChange: ( edits ) => {
			const next = edits[ list.id ] as Row[];
			sent.push( next );
			props.data = { ...props.data, [ list.id ]: next };
		},
		...more,
	};
	const Control = listEdit( list, words ) as unknown as (
		props: EditProps
	) => Element;
	const run = mount( Control, props );
	let tree = run.render();
	const all = () => Array.from( walk( tree ) );
	const one = ( pick: ( element: Element ) => boolean ) => all().find( pick );
	const views = () =>
		one( ( element ) => element.type === DataViews )!.props as {
			view: { fields: string[]; perPage: number; page: number };
			onChangeView: ( view: unknown ) => void;
			fields: Array< Record< string, unknown > >;
			data: Row[];
			getItemId: ( item: Row ) => string;
			actions: Action[];
			search: boolean;
			paginationInfo: { totalItems: number; totalPages: number };
			defaultLayouts: unknown;
			empty: Element;
		};
	const items = () => views().data;
	// A fixed set's arrows on the row at a place, as its column draws them (list-moves.ts, #400).
	const arrowsOf = ( at: number ) => {
		const column = views().fields.find(
			( field ) => '#moves' === field.id
		) as { render: ( props: { item: Row } ) => Element };
		return column.render( { item: items()[ at ]! } ).children as Element[];
	};
	const action = ( id: string ) =>
		views().actions.find( ( each ) => each.id === id );
	const button = ( label: string ) =>
		one(
			( element ) =>
				element.type === 'Button' && element.children[ 0 ] === label
		);
	const modal = () => one( ( element ) => element.type === 'Modal' );
	const form = () =>
		one( ( element ) => element.type === DataForm )?.props as
			| {
					data: Row;
					fields: unknown;
					form: unknown;
					validity: unknown;
					onChange: ( edits: Partial< Row > ) => void;
			  }
			| undefined;
	const clash = () =>
		one(
			( element ) => element.props.className === 'cbuild-form__list-clash'
		);
	const submit = () => {
		const event = { preventDefault: vi.fn() };
		(
			one( ( element ) => element.type === 'form' )!.props.onSubmit as (
				event: unknown
			) => void
		 )( event );
		return event;
	};
	return {
		sent,
		get tree() {
			return tree;
		},
		render: () => {
			tree = run.render();
			return tree;
		},
		feed: ( next: Row[] ) => {
			props.data = { ...props.data, [ list.id ]: next };
			tree = run.render();
		},
		all,
		one,
		views,
		items,
		action,
		button,
		modal,
		form,
		clash,
		submit,
		arrowsOf,
		press: ( id: string, at: number ) => {
			const arrow = arrowsOf( at ).find(
				( drawn ) =>
					drawn.props.className ===
					`cbuild-form__move cbuild-form__${ id }`
			)!;
			( arrow.props.onClick as () => void )();
			tree = run.render();
		},
		act: ( id: string, at: number ) => {
			action( id )!.callback( [ items()[ at ]! ] );
			tree = run.render();
		},
		click: ( label: string ) => {
			( button( label )!.props.onClick as () => void )();
			tree = run.render();
		},
		edit: ( edits: Partial< Row > ) => {
			form()!.onChange( edits );
			tree = run.render();
		},
		done: () => {
			const event = submit();
			tree = run.render();
			return event;
		},
	};
}

export let frames: FrameRequestCallback[];

/** Runs the frames asked for, and any they ask for. */
export function frame(): void {
	frames.splice( 0 ).forEach( ( callback ) => callback( 0 ) );
}

export const two: Row[] = [
	{ name: 'First', on: true },
	{ name: 'Second', on: false },
];

export function stubFrames(): void {
	beforeEach( () => {
		frames = [];
		vi.stubGlobal(
			'requestAnimationFrame',
			( callback: FrameRequestCallback ) => frames.push( callback )
		);
	} );

	afterEach( () => {
		vi.unstubAllGlobals();
	} );
}
