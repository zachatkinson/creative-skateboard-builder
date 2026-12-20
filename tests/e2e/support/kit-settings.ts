/**
 * A kit's settings document (`_cbuild_settings`, D-2882), changed by a browser test in one place: read, changed, and
 * written back through KitDocuments with the kit saved, the kit's other settings kept. The read-modify-write was
 * written nine times across two specs (the 1.11.0 audit's ALL-J2-10, D-3437); the storing of settings has changed
 * before, and now has one home to mend.
 */
import { php, phpValue } from './php';

/**
 * Change a kit's settings by PHP that acts on `$d`, the settings as stored (`$k` is the kit), and write them back.
 *
 * @param kit  The kit's ID, or `every` for each kit on the site, in one run.
 * @param body The PHP that changes `$d`.
 */
export function editKitSettings( kit: number | 'every', body: string ): void {
	php( editKitSettingsCode( kit, body ) );
}

/**
 * The PHP editKitSettings() runs, for a test that runs it in one call with its own (D-3762).
 *
 * @param kit  The kit's ID, or `every` for each kit on the site, in one run.
 * @param body The PHP that changes `$d`.
 */
export function editKitSettingsCode(
	kit: number | 'every',
	body: string
): string {
	const kits =
		'every' === kit
			? "wc_get_products( array( 'type' => 'cbuild_kit', 'limit' => -1, 'status' => 'any' ) )"
			: `array( wc_get_product( ${ kit } ) )`;
	return `foreach ( ${ kits } as $k ) { $d = $k->documents()['_cbuild_settings'] ?? array( 'schema_version' => 1 ); ${ body } \\CreativeBranding\\SkateboardBuilder\\Adapter\\KitDocuments::write( $k, '_cbuild_settings', $d ); $k->save(); }`;
}

/**
 * Set keys of a kit's settings, each as given, or taken out with null, as a kit saved before the key came has it.
 *
 * @param kit    The kit's ID, or `every` for each kit on the site.
 * @param values Each key's value, or null.
 */
export function kitSettings(
	kit: number | 'every',
	values: Record< string, unknown >
): void {
	editKitSettings(
		kit,
		`foreach ( ${ phpValue(
			values
		) } as $key => $value ) { if ( null === $value ) { unset( $d[ $key ] ); } else { $d[ $key ] = $value; } }`
	);
}

/**
 * A kit's settings, as stored.
 *
 * @param kit The kit's ID.
 */
export function readKitSettings( kit: number ): Record< string, unknown > {
	return JSON.parse(
		php(
			`echo wp_json_encode( wc_get_product( ${ kit } )->documents()['_cbuild_settings'] ?? array() );`
		)
	) as Record< string, unknown >;
}

/**
 * Write a kit's settings whole, as a test that put them back as they were.
 *
 * @param kit      The kit's ID.
 * @param document The settings.
 */
export function writeKitSettings(
	kit: number,
	document: Record< string, unknown >
): void {
	editKitSettings( kit, `$d = ${ phpValue( document ) };` );
}
