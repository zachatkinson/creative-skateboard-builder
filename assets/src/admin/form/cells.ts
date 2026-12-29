/**
 * Draws what a kit table's column shows in a heading or a cell: its words, with a link wherever they hold an address.
 */
import { createElement, Fragment } from '@wordpress/element';
import { addresses } from './addresses';
import { shownAs, type Record_, type TableColumn } from './table';

/**
 * What draws a column's value: a link where the row holds an address for it, its words otherwise.
 *
 * @param column The column.
 */
export function linkOf( column: TableColumn ) {
	const link = column.link;
	if ( undefined === link ) {
		return undefined;
	}
	return function Linked( { item }: { item: Record_ } ) {
		const words = shownAs( column, item[ column.id ] ?? '' );
		const href = item[ link ] ?? '';
		return '' === href ? words : createElement( 'a', { href }, words );
	};
}

/**
 * A column's heading, short, as core's are, so none wraps: the short words shown, such as "Parts" for "Parts using it"
 * or "Wheel (mm)" for "Largest wheel without risers (mm)" (D-1000), then the column's full name for a screen reader.
 * DataViews draws a heading as a menu button named by what it holds, so its name starts with the words shown, as
 * WCAG 2.5.3 asks: the full name used to stand in their place (the 1.14.0 rotation read's ROT-A-601). Where the two
 * are the same, the words alone.
 *
 * @param short The words shown.
 * @param full  The column's full name.
 */
export function headed( short: string, full: string ) {
	if ( short === full ) {
		return short;
	}
	return createElement(
		Fragment,
		null,
		createElement( 'span', { title: full }, short ),
		createElement(
			'span',
			{ className: 'screen-reader-text' },
			` ${ full }`
		)
	);
}

/**
 * A column's words with each web address in them a link named by its site, its whole address its title (D-1000).
 *
 * @param text The words.
 */
export function linksOf( text: string ) {
	// One box for the words and links together: DataViews' cell is a flex box, which lays each piece out as a column.
	return createElement(
		'span',
		null,
		...addresses( text ).map( ( piece ) =>
			'href' in piece
				? createElement(
						'a',
						{ href: piece.href, title: piece.href },
						piece.site
					)
				: piece.words
		)
	);
}
