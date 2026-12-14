import { cli, wp } from './cli';

/**
 * Empties the hour's upload counts, and the minute's with them, and deletes the graphics no order holds, on the browser
 * site, before a spec that uploads.
 *
 * Every browser test asks from one address, and the shop takes 30 graphics an hour from one (`graphic_hourly`, D-2220).
 * One project's run of the editor's specs uploads some 12, so a lane that runs several projects on one site, as
 * /verify runs Chromium's desktop and phone, met the cap in the third and its uploads were refused for the suite's pace,
 * not their own (the 1.9.0 audit, D-2260). The cap stays as it is; the counts are cleared, as `CacheTally` keeps them:
 * one transient per bucket. The browser site has no object cache, so there are no others to clear.
 *
 * Each upload also leaves a shopper's graphic, which a long-lived lane site keeps for days: lane 1 had 264, past the
 * 200 no order holds that the site takes (`graphic_site_count`), and refused every upload as full. The limit stays as
 * it is; the leftovers are deleted with their posts, whose deletion takes their files (`GraphicHooks`, D-2272).
 */
export function uploadsCleared(): void {
	wp(
		`eval 'for ( $i = 0; $i < CreativeBranding\\SkateboardBuilder\\Adapter\\CacheTally::BUCKETS; $i++ ) { delete_transient( CreativeBranding\\SkateboardBuilder\\Support\\Options::TRANSIENT_PREFIX . "rate_" . $i ); }'`
	);
	graphicsRemoved();
}

/**
 * Deletes the shoppers' graphics no order holds, with their posts, whose deletion takes their files: after each test
 * of a spec that uploads (ALL-M-6, UX-9, D-3005). The editor's Remove button did it before, pressed only where it was
 * seen and never waited for, and by a French name the plugin does not say, so a test that ended on another page, or in
 * French, left its graphic on the site.
 */
export function graphicsRemoved(): void {
	cli(
		`sh -c 'ids="$(wp post list --post_type=cbuild_graphic --post_status=private --post_parent=0 --format=ids)"; [ -z "$ids" ] || wp post delete --force $ids > /dev/null'`
	);
}
