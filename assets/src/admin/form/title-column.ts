/**
 * A DataViews table's title column and what a phone's width shows of it, in the one shape the server says them for a
 * screen's table and a list's alike (src/Admin/Form/TitleColumn.php; the cohesion review's C-47, D-1230).
 */
import type { View } from '@wordpress/dataviews';

/** A table's title column, as DataViews' primary column, and the column under it in grey. */
export type Titled = { title: string; description?: string };

/** What a table shows at a phone's width: its title column, the column under it, and the columns beside them. */
export type Narrow = Titled & { columns: string[] };

/**
 * A view's columns with the title column as DataViews' primary column: the title, its description under it where
 * there is one, and the view's other columns less those two (D-1000).
 *
 * @param titled The title column.
 * @param fields The view's columns.
 */
export function titleFields(
	titled: Titled,
	fields: string[]
): Pick< View, 'fields' | 'titleField' | 'descriptionField' > {
	const own = [ titled.title, titled.description ];
	return {
		fields: fields.filter( ( id ) => ! own.includes( id ) ),
		titleField: titled.title,
		...( undefined === titled.description
			? {}
			: { descriptionField: titled.description } ),
	};
}
