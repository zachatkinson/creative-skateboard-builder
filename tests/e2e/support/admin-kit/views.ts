import { wp } from '../cli';

/**
 * Forgets the view of a screen's table that the admin kit keeps for the administrator in core's preferences (D-630),
 * so the table opens as the server asks, whatever an earlier test left. Call it before the page that draws the table
 * is opened: WordPress preloads the administrator's preferences into the page from their user meta
 * (wp-includes/script-loader.php, `{prefix}persisted_preferences`), so the view is taken out of that meta by WP-CLI.
 * It was set to nothing in the open page's store, which waited out core's write back, debounced 2.5 s (D-1026).
 *
 * @param screen The screen's scope, as `Table::kept()` names it.
 */
export function forgetView( screen: string ): void {
	wp(
		`eval '$key = $GLOBALS["wpdb"]->get_blog_prefix() . "persisted_preferences"; $kept = get_user_meta( 1, $key, true ); $scope = "creative-skateboard-builder/${ screen }"; if ( is_array( $kept ) && isset( $kept[ $scope ]["view"] ) ) { unset( $kept[ $scope ]["view"] ); update_user_meta( 1, $key, $kept ); }'`
	);
}
