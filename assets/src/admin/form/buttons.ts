/**
 * The row of buttons a modal of the kit ends with: one that leaves it as it was, then one that answers it (M17's
 * cohesion review, C-101: written once, here, for a list's row, the rows picked, Add chart and a chart's Delete).
 */
import { Button } from '@wordpress/components';
import { createElement } from '@wordpress/element';

/** The button that leaves the modal. */
export type Leave = {
	words: string;
	/** What a press does: none where the modal's host gave nothing to close it with. */
	onClick: ( () => void ) | undefined;
	/**
	 * Whether a press keeps focus where it is. A press keeps focus in a field, so a field emptied is not checked as it
	 * loses it: the check's message would push the button down from under the pointer, and the press would miss it
	 * (Firefox on a phone, WordPress 7.0).
	 */
	holdsFocus?: boolean;
};

/** The button that answers the modal: what a press does, or, with nothing, it sends the modal's own form. */
export type Answer = {
	words: string;
	onClick?: () => void;
	destructive?: boolean;
};

/**
 * The modal's buttons: the one that leaves it, then the one that answers it.
 *
 * @param leave  The button that leaves it.
 * @param answer The button that answers it.
 */
export function buttons( leave: Leave, answer: Answer ) {
	return createElement(
		'div',
		{ className: 'cbuild-form__list-buttons' },
		createElement(
			Button,
			{
				variant: 'tertiary',
				onClick: leave.onClick,
				...( true === leave.holdsFocus
					? {
							onMouseDown: ( event: MouseEvent ) =>
								event.preventDefault(),
						}
					: {} ),
			},
			leave.words
		),
		createElement(
			Button,
			{
				variant: 'primary',
				...( undefined === answer.onClick
					? { type: 'submit' }
					: { onClick: answer.onClick } ),
				...( true === answer.destructive
					? { isDestructive: true }
					: {} ),
			},
			answer.words
		)
	);
}
