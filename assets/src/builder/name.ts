/**
 * The builder's store's namespace, which its templates bind to and its page's config is keyed by, and that config.
 */
import { getConfig } from '@wordpress/interactivity';
import type { Config } from './shape';

export const NAME = 'creative-skateboard-builder';

/**
 * The page's config, as the server wrote it for the builder: the navigator's, the add's and the editor's (F3-10,
 * FRT-809).
 */
export function pageConfig(): Partial< Config > {
	return getConfig( NAME ) as Partial< Config >;
}
