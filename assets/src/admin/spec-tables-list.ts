/**
 * The list of makers' charts on the admin kit (D-641; docs/research/admin-ux-2026.md, "6. The spec tables"): a
 * DataViews table of Maker, Sizes, Parts using it and Read on, drawn before the server's own table, which is hidden
 * and stays the page with no script. Each row's menu holds Edit, which opens the chart, and Delete, which asks once,
 * saying how many parts take figures from the chart, and then sends the server's own delete form with its nonce. With
 * no charts, the table says what a chart is for and offers Add a chart, which moves to the maker's name.
 *
 * Every word comes from the page: the server describes the list beside its table (src/Admin/SpecTablesScreen.php).
 */
import { Button } from '@wordpress/components';
import { DataViews, type View } from '@wordpress/dataviews';
import { createElement, createRoot, useState } from '@wordpress/element';
import { described } from './form/describe';
import { reach } from './form/reach';
import { keptView, shownView, useNarrow } from './form/phone-view';
import { keepMenusNamed } from './form/row-names';
import { headed } from './form/cells';

/** A chart, as the server describes it. */
export type Chart = {
	id: number;
	name: string;
	sizes: number;
	parts: number;
	read_on: string;
	url: string;
	delete: string;
	question: string;
	lose: string;
};

/**
 * What a phone's width shows: the maker, with how many sizes and parts beside it; the chart's own page has its date
 * (the M15 walkthrough's #3, D-792).
 */
const PHONE = { title: 'maker', columns: [ 'sizes', 'parts' ] };

/** The list, as the server describes it. */
export type Charts = {
	charts: Chart[];
	words: {
		maker: string;
		sizes: string;
		parts: string;
		/** From D-1000: Parts using it's heading, short. */
		partsShort: string;
		readOn: string;
		edit: string;
		/** From D-801: the words that name each row's menu, with `%s` for the chart's maker. */
		actions: string;
		delete: string;
		gone: string;
		confirm: string;
		keep: string;
		empty: string;
		add: string;
	};
};

/**
 * The list's description, from the JSON the server printed beside its table.
 *
 * @param  list The list: `.cbuild-charts`.
 * @throws {Error} A description that can't be read: the server's table is left as it is.
 */
export function chartsOf( list: HTMLElement ): Charts {
	return described< Charts >(
		list,
		'.cbuild-charts__description',
		'The list of charts'
	);
}

/**
 * Sends the server's own form that deletes a chart, for one chart: the same post, nonce and check as with no script.
 *
 * @param form   The server's delete form.
 * @param chart  The chart.
 * @param submit What sends the form: the browser's own, or a stand-in in the tests.
 */
export function remove(
	form: HTMLFormElement,
	chart: Chart,
	submit: ( form: HTMLFormElement ) => void = ( one ) => one.submit()
): void {
	const table = form.querySelector< HTMLInputElement >(
		'input[name="cbuild_table"]'
	);
	if ( null === table ) {
		return;
	}
	table.value = String( chart.id );
	submit( form );
}

/**
 * Moves to the maker's name in the form that adds a chart: the header's Add chart, which opens it in a modal, where
 * the script stands in front of the form (D-1021); DataForm's control where only the kit is mounted, the server's own
 * where it is not.
 *
 * @param page The page.
 */
export async function toName( page: Document = document ): Promise< void > {
	const modal = page.querySelector< HTMLElement >(
		'.cbuild-header__add button'
	);
	if ( null !== modal ) {
		modal.click();
		return;
	}
	const server = page.getElementById( 'cbuild-name' );
	if ( null === server ) {
		return;
	}
	const found = await reach( server );
	if ( null === found ) {
		( server as HTMLElement ).focus();
		return;
	}
	// reach() focuses without scrolling: the name is brought into view, as Part specs does (S9-13).
	found.scrollIntoView( { block: 'center' } );
}

/** The list's words. */
type Words = Charts[ 'words' ];

/**
 * The list's columns: the maker, how many sizes, how many parts use it, and when it was read. None sorts, hides or
 * filters, since a list of charts is short.
 *
 * @param words The list's words.
 */
function chartFields( words: Words ) {
	return [
		{
			id: 'maker',
			label: words.maker,
			type: 'text' as const,
			getValue: ( { item }: { item: Chart } ) => item.name,
		},
		{ id: 'sizes', label: words.sizes, type: 'integer' as const },
		{
			id: 'parts',
			label: words.parts,
			header: headed( words.partsShort, words.parts ),
			type: 'integer' as const,
		},
		{ id: 'read_on', label: words.readOn, type: 'date' as const },
	].map( ( field ) => ( {
		...field,
		enableSorting: false,
		enableHiding: false,
		filterBy: false as const,
	} ) );
}

/**
 * Delete's modal: what the chart's parts lose, that it can't be undone, with Keep and the confirming button.
 *
 * @param words The list's words.
 * @param form  The server's form that deletes a chart.
 */
function deleting( words: Words, form: HTMLFormElement ) {
	return ( {
		items: [ chart ],
		closeModal,
	}: {
		items: Chart[];
		closeModal?: () => void;
	} ) =>
		createElement(
			'div',
			{ className: 'cbuild-charts__ask' },
			createElement( 'p', null, chart?.lose ),
			createElement( 'p', null, words.gone ),
			createElement(
				'div',
				{ className: 'cbuild-form__list-buttons' },
				createElement(
					Button,
					{ variant: 'tertiary', onClick: () => closeModal?.() },
					words.keep
				),
				createElement(
					Button,
					{
						variant: 'primary',
						isDestructive: true,
						onClick: () => {
							if ( undefined !== chart ) {
								remove( form, chart );
							}
						},
					},
					words.confirm
				)
			)
		);
}

/**
 * Each row's actions: Edit, which opens the chart, and Delete, which asks first.
 *
 * @param words The list's words.
 * @param form  The server's form that deletes a chart.
 */
function chartActions( words: Words, form: HTMLFormElement ) {
	return [
		{
			id: 'edit',
			label: words.edit,
			callback: ( [ chart ]: Chart[] ) => {
				if ( undefined !== chart ) {
					window.location.assign( chart.url );
				}
			},
		},
		{
			id: 'delete',
			label: words.delete,
			modalHeader: ( [ chart ]: Chart[] ) => chart?.question ?? '',
			RenderModal: deleting( words, form ),
		},
	];
}

/**
 * What the table shows with no charts: the words, and a button to name the first.
 *
 * @param words The list's words.
 */
function none( words: Words ) {
	return createElement(
		'div',
		{ className: 'cbuild-charts__empty' },
		createElement( 'p', null, words.empty ),
		createElement(
			Button,
			{ variant: 'secondary', onClick: () => void toName() },
			words.add
		)
	);
}

/**
 * The list's table, as DataViews draws it.
 *
 * @param charts The charts.
 * @param words  The list's words.
 * @param form   The server's form that deletes a chart.
 */
function lister( charts: Chart[], words: Words, form: HTMLFormElement ) {
	const fields = chartFields( words );
	const actions = chartActions( words, form );
	return function List() {
		// The maker is the title at every width, as core's tables have one: bold, opening its chart (D-1000).
		const [ view, setView ] = useState< View >( {
			type: 'table',
			fields: fields
				.map( ( field ) => field.id )
				.filter( ( id ) => 'maker' !== id ),
			titleField: 'maker',
			page: 1,
			perPage: Math.max( 1, charts.length ),
			layout: {},
		} );
		const narrow = useNarrow();
		return createElement(
			DataViews< Chart >,
			{
				view: shownView( PHONE, view, narrow ),
				onChangeView: ( next: View ) =>
					setView( keptView( PHONE, view, next, narrow ) ),
				fields: fields as never,
				data: charts,
				getItemId: ( chart: Chart ) => String( chart.id ),
				actions: actions as never,
				search: false,
				paginationInfo: { totalItems: charts.length, totalPages: 1 },
				defaultLayouts: { table: {} },
				isItemClickable: () => true,
				renderItemLink: ( {
					item,
					...props
				}: { item: Chart } & Record< string, unknown > ) =>
					createElement( 'a', { ...props, href: item.url } ),
				empty: none( words ),
			},
			createElement( DataViews.Layout )
		);
	};
}

/**
 * Draws the list's table before the server's, and hides the server's.
 *
 * @param list The list: `.cbuild-charts`.
 * @return What gives the page back as it was.
 */
export function mountCharts( list: HTMLElement ): () => void {
	const { charts, words } = chartsOf( list );
	const server = list.querySelector< HTMLElement >(
		':scope > .cbuild-charts__server'
	);
	const form = list.querySelector< HTMLFormElement >(
		':scope > .cbuild-charts__delete'
	);
	if ( null === server || null === form ) {
		throw new Error(
			'The list of charts has no table or form of its own.'
		);
	}
	const app = list.ownerDocument.createElement( 'div' );
	app.className = 'cbuild-charts__app cbuild-views';
	list.insertBefore( app, server );
	server.hidden = true;
	// Each row's menu named by its chart, "Actions for Independent" (D-801).
	const unname = keepMenusNamed( app, words.actions );
	const root = createRoot( app );
	root.render( createElement( lister( charts, words, form ) ) );
	return () => {
		unname();
		root.unmount();
		app.remove();
		server.hidden = false;
	};
}

/**
 * Draws each list of charts on the page.
 *
 * @param within Where to look.
 * @return What gives each back.
 */
export function mountChartLists(
	within: ParentNode = document
): Array< () => void > {
	return Array.from(
		within.querySelectorAll< HTMLElement >( '.cbuild-charts' )
	).map( ( list ) => mountCharts( list ) );
}
