/**
 * A customer's saved builds, written and cleared for a browser test through the plugin's own SavedBuilds service:
 * one eval each, where builder.spec held seven, two of them alike but for their list of names (the 1.11.0 audit's
 * ALL-J2-10, D-3437).
 */
import { php, phpValue } from './php';

/** A build to save: its name, and each slot's part. */
export interface Saved {
	name: string;
	picks: Record< string, number >;
}

/** The service, as PHP. */
const SERVICE =
	'CreativeBranding\\SkateboardBuilder\\Plugin::container()->get( CreativeBranding\\SkateboardBuilder\\Service\\SavedBuilds::class )';

/**
 * Save builds for a customer, each as the review's Save build does, failing where one isn't saved.
 *
 * @param login  The customer's login.
 * @param kit    The kit's ID.
 * @param builds The builds.
 */
export function saveBuilds(
	login: string,
	kit: number,
	builds: Saved[]
): void {
	php( saveCode( login, kit, builds ) );
}

/**
 * The PHP saveBuilds() runs, for a call that does more (D-3762).
 *
 * @param login  The customer's login.
 * @param kit    The kit's ID.
 * @param builds The builds.
 */
export function saveCode(
	login: string,
	kit: number,
	builds: Saved[]
): string {
	return `$u = get_user_by( 'login', ${ phpValue(
		login
	) } ); $s = ${ SERVICE }; foreach ( ${ phpValue(
		builds
	) } as $b ) { if ( 'saved' !== $s->save( $u->ID, ${ kit }, $b['picks'], true, $b['name'] )['code'] ) { throw new RuntimeException( $b['name'] ); } }`;
}

/**
 * Delete a customer's saved builds of these names, where the customer is there.
 *
 * @param login The customer's login.
 * @param names The builds' names.
 */
export function clearBuilds( login: string, names: string[] ): void {
	php( clearCode( login, names ) );
}

/**
 * The PHP clearBuilds() runs, for a call that does more (D-3762).
 *
 * @param login The customer's login.
 * @param names The builds' names.
 */
export function clearCode( login: string, names: string[] ): string {
	return `$u = get_user_by( 'login', ${ phpValue(
		login
	) } ); if ( $u ) { $s = ${ SERVICE }; foreach ( $s->of( $u->ID ) as $b ) { if ( in_array( $b->name, ${ phpValue(
		names
	) }, true ) ) { $s->delete( $u->ID, $b->uuid ); } } }`;
}
