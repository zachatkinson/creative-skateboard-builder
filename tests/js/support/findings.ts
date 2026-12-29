/**
 * The check's findings, as the admin table tests draw them: its rows and its columns (ALL-L-1).
 */
import type {
	Record_,
	TableDescription,
} from '../../../assets/src/admin/form/table';

/** Three findings: two that keep a part out, one kept out on purpose. */
export const FINDINGS: Record_[] = [
	{ id: '1', part: 'Katie (DK-1)', link: '/a', kind: 'out', says: 'A' },
	{ id: '2', part: 'Indy (TR-2)', link: '/b', kind: 'kept', says: 'B' },
	{ id: '3', part: 'Spitfire', link: '', kind: 'out', says: 'C' },
];

/** The findings table's id, label and columns. */
export const FINDINGS_TABLE = {
	id: 'cbuild-findings',
	label: 'What the check found',
	columns: [
		{ id: 'part', label: 'Part', search: true, link: 'link' },
		{
			id: 'kind',
			label: 'Kind',
			search: false,
			elements: [
				{ value: 'out', label: 'Keeps a part out' },
				{ value: 'kept', label: 'Kept out on purpose' },
			],
		},
		{ id: 'says', label: 'What to fix', search: false },
	],
} satisfies Pick< TableDescription, 'id' | 'label' | 'columns' >;

/** The findings table's picked rows' action: Offer in the builder again, on the parts kept out (TJS-30). */
export const FINDINGS_PICKED = {
	name: 'cbuild_parts[]',
	submit: 'cbuild-offer',
	column: 'kind',
	values: [ 'kept' ],
	words: {
		label: 'Offer in the builder again',
		lead: 'The parts picked go back into the builder.',
		count: 'Parts picked: %s',
		confirm: 'Offer them again',
		cancel: 'Cancel',
	},
};
