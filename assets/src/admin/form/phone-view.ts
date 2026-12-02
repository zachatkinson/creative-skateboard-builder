/**
 * Fits a table's view to a phone's width, keeping the wider view's columns for the wider screen (the M15
 * walkthrough's #3, D-792).
 */
import type { View } from '@wordpress/dataviews';
import { useEffect, useState } from '@wordpress/element';
import type { Narrow } from './table';

/** The width at and under which WordPress lays its admin out for a phone, as its own stylesheets take it. */
export const NARROW = '(max-width: 782px)';

/**
 * Whether the screen is a phone's width now.
 *
 * @param view The window.
 */
export function isNarrow( view: Window = window ): boolean {
	return view.matchMedia?.( NARROW ).matches ?? false;
}

/**
 * The view a table shows: the one kept, or, at a phone's width where the table says what a phone shows, that view
 * with the phone's columns: its title column, with its description under it, and the columns beside them, so none is
 * cut or needs a sideways scroll (the M15 walkthrough's #3, D-792).
 *
 * @param phone  What the table shows at a phone's width, where it says.
 * @param view   The view kept.
 * @param narrow Whether the screen is a phone's width.
 */
export function shownView(
	phone: Narrow | undefined,
	view: View,
	narrow: boolean
): View {
	if ( ! narrow || undefined === phone ) {
		return view;
	}
	return {
		...view,
		fields: phone.columns,
		titleField: phone.title,
		...( undefined === phone.description
			? {}
			: { descriptionField: phone.description } ),
	};
}

/**
 * The view to keep after a change made at a phone's width: the change, with the columns of the view kept before it,
 * so a phone's columns are never kept for a wider screen (D-792).
 *
 * @param phone  What the table shows at a phone's width, where it says.
 * @param kept   The view kept before the change.
 * @param next   The view the change gives.
 * @param narrow Whether the screen is a phone's width.
 */
export function keptView(
	phone: Narrow | undefined,
	kept: View,
	next: View,
	narrow: boolean
): View {
	if ( ! narrow || undefined === phone ) {
		return next;
	}
	const back: View = { ...next };
	delete back.fields;
	if ( undefined !== kept.fields ) {
		back.fields = kept.fields;
	}
	delete back.titleField;
	delete back.descriptionField;
	return {
		...back,
		...( undefined === kept.titleField
			? {}
			: { titleField: kept.titleField } ),
		...( undefined === kept.descriptionField
			? {}
			: { descriptionField: kept.descriptionField } ),
	};
}

/**
 * Whether the screen is a phone's width, kept as it changes, as a phone turns or a window is resized (D-792).
 */
export function useNarrow(): boolean {
	const [ narrow, setNarrow ] = useState< boolean >( () => isNarrow() );
	// Stryker disable ArrayDeclaration: a list that never changes, of whatever it holds, runs the effect once, as an empty one does.
	useEffect( () => {
		const query = window.matchMedia?.( NARROW );
		if ( undefined === query ) {
			return undefined;
		}
		const change = () => setNarrow( query.matches );
		query.addEventListener( 'change', change );
		return () => query.removeEventListener( 'change', change );
	}, [] );
	// Stryker restore ArrayDeclaration
	return narrow;
}
