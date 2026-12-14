/**
 * The admin kit's saved views (D-580): a table's view, kept for each user in core's preferences. Core gives the
 * `core/preferences` store a persistence layer on every admin page (`wp-includes/script-loader.php:381` in WordPress
 * 7.1.5), saved to the user's `{prefix}persisted_preferences` meta, so the plugin stores nothing of its own beyond a
 * scope there, `creative-skateboard-builder/<screen>`, which the uninstaller takes out. The server names it in full
 * (`Table::kept()`, from `Options::PREFERENCES_SCOPE`), so the script keeps no copy of it (the 1.10.0 audit's ALL-I-10).
 *
 * What is kept is what the user chose: the columns, sort, filters and page size. The page they were on and what they
 * searched are left out, so the table opens at its first page and unfiltered by a search.
 *
 * The store is reached by its name through `@wordpress/data`, and src/Admin/Form/Assets.php makes each screen's script
 * depend on `wp-preferences`, so the store is registered first.
 */
import { dispatch, select } from '@wordpress/data';

/** Core's preferences store, by name. */
const STORE = 'core/preferences';

/** What reads and writes the store: `@wordpress/data`, or a stand-in in the tests. */
type Registry = {
	select: ( store: string ) => {
		get: ( scope: string, name: string ) => unknown;
	};
	dispatch: ( store: string ) => {
		set: ( scope: string, name: string, value: unknown ) => void;
	};
};

/**
 * `@wordpress/data` itself, as the registry. It types a store reached by its name as anything, so what it gives is read
 * as it is: the preferences' value as unknown, and their `set` action called only where the store has one.
 */
const data: Registry = {
	select: ( store ) => {
		const selectors = select( store );
		return {
			get: ( scope, name ): unknown => selectors.get( scope, name ),
		};
	},
	dispatch: ( store ) => ( {
		set: ( scope, name, value ) => {
			const actions: object = Object( dispatch( store ) );
			const set: unknown = Reflect.get( actions, 'set' );
			if ( 'function' !== typeof set ) {
				throw new Error( `The store ${ store } keeps no preference.` );
			}
			Reflect.apply( set, actions, [ scope, name, value ] );
		},
	} ),
};

/**
 * A screen's saved view.
 *
 * @param scope    The screen's scope in core's preferences, as the server names it.
 * @param fallback The view it opens with until the user changes it.
 * @param registry What reads and writes core's preferences.
 * @return Its view as kept, and what keeps a new one.
 */
export function savedView< V extends { page?: number; search?: string } >(
	scope: string,
	fallback: V,
	registry: Registry = data
): { load: () => V; save: ( view: V ) => void } {
	return {
		load: () => {
			const kept = registry.select( STORE ).get( scope, 'view' );
			return null !== kept && 'object' === typeof kept
				? { ...fallback, ...( kept as Partial< V > ), page: 1 }
				: fallback;
		},
		save: ( view ) => {
			const { page, search, ...chosen } = view;
			void page;
			void search;
			registry.dispatch( STORE ).set( scope, 'view', chosen );
		},
	};
}
