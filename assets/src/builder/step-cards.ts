/**
 * The step's cards in a view, typed as the state route's contract describes them (schema/state.json; JS-3, D-2350).
 */
import type { StepCard } from '../types/state';
import type { Shown } from './shape';

/**
 * The step's cards in a view: none where it lists none, and nothing in the list that is no card (C-25), which only an
 * answer the route's contract refuses would hold.
 *
 * @param view The view.
 */
export function cards( view: Pick< Shown, 'step' > ): StepCard[] {
	const options: unknown = view.step.options;
	return Array.isArray( options )
		? options.filter(
				( option ): option is StepCard => option instanceof Object
			)
		: [];
}
