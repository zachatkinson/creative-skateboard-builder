import type { Locator } from '@playwright/test';

/**
 * Each control under `root` drawn smaller than a phone's 44 CSS pixel target, as its class (or tag) and its size: the
 * builder's controls and the graphic editor's alike (Spec, configurator: "Targets: 44 px on a phone").
 *
 * @param root     What holds the controls.
 * @param controls The controls, as a selector.
 */
export function smallTargets(
	root: Locator,
	controls: string
): Promise< string[] > {
	return root.evaluate( ( holder, selector ) => {
		const found: string[] = [];
		for ( const node of holder.querySelectorAll< HTMLElement >(
			selector
		) ) {
			const box = node.getBoundingClientRect();
			if ( box.width > 0 && ( box.width < 44 || box.height < 44 ) ) {
				found.push(
					`${ node.className || node.tagName } ${ Math.round( box.width ) }x${ Math.round( box.height ) }`
				);
			}
		}
		return found;
	}, controls );
}
