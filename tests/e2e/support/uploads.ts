import { wp } from './cli';

/**
 * Empties the hour's upload counts, and the minute's with them, on the browser site, before a spec that uploads.
 *
 * Every browser test asks from one address, and the shop takes 30 graphics an hour from one (`graphic_hourly`, D-2220).
 * One project's run of the editor's specs uploads some 12, so a lane that runs several projects on one site, as
 * /verify runs Chromium's desktop and phone, met the cap in the third and its uploads were refused for the suite's pace,
 * not their own (the 1.9.0 audit, D-2260). The cap stays as it is; the counts are cleared, as `CacheTally` keeps them:
 * one transient per bucket. The browser site has no object cache, so there are no others to clear.
 */
export function uploadsCleared(): void {
	wp(
		`eval 'for ( $i = 0; $i < CreativeBranding\\SkateboardBuilder\\Adapter\\CacheTally::BUCKETS; $i++ ) { delete_transient( CreativeBranding\\SkateboardBuilder\\Support\\Options::TRANSIENT_PREFIX . "rate_" . $i ); }'`
	);
}
