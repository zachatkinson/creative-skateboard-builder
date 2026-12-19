/**
 * A page the shop drew, read as text: a test that only needs an ID or a form's fields from a page asks for it with
 * the page's cookies and reads it here, rather than drawing it in the browser (D-3765). The shop's pages are
 * WordPress's own markup, attributes in double quotes, which is all this reads.
 */

/** A tag as written: its name, its attributes, and where it stands in the page. */
export interface Tag {
	name: string;
	attributes: Record< string, string >;
	at: number;
	end: number;
}

/**
 * Text with the entities WordPress writes in attributes and link text read back: `&#038;` and `&amp;` among them.
 *
 * @param text The text as written.
 */
export function decoded( text: string ): string {
	return text
		.replace( /&#0*(\d+);/g, ( _, code: string ) =>
			String.fromCodePoint( Number( code ) )
		)
		.replace( /&#x([0-9a-f]+);/gi, ( _, code: string ) =>
			String.fromCodePoint( parseInt( code, 16 ) )
		)
		.replace( /&quot;/g, '"' )
		.replace( /&lt;/g, '<' )
		.replace( /&gt;/g, '>' )
		.replace( /&amp;/g, '&' );
}

/**
 * Each tag of a name in the text, in the page's order.
 *
 * @param html The page, or a part of it.
 * @param name The tag's name, such as `a` or `input`.
 */
export function tags( html: string, name: string ): Tag[] {
	const found: Tag[] = [];
	for ( const tag of html.matchAll(
		new RegExp( `<${ name }\\b([^>]*)>`, 'gi' )
	) ) {
		const attributes: Record< string, string > = {};
		for ( const [ , key, quoted, bare ] of ( tag[ 1 ] ?? '' ).matchAll(
			/([^\s=/]+)(?:="([^"]*)"|=(\S+))?/g
		) ) {
			attributes[ key!.toLowerCase() ] = decoded( quoted ?? bare ?? '' );
		}
		found.push( {
			name,
			attributes,
			at: tag.index,
			end: tag.index + tag[ 0 ].length,
		} );
	}
	return found;
}

/**
 * The ID in a list's link to a product's editor, by the link's words: the products list's row title.
 *
 * @param html The products list.
 * @param name The product's name, as its row's link says it.
 * @return The ID, or 0 where no link says it.
 */
export function editedId( html: string, name: string ): number {
	for ( const link of tags( html, 'a' ) ) {
		const close = html.indexOf( '</a>', link.end );
		const words = decoded(
			html.slice( link.end, close ).replace( /<[^>]*>/g, '' )
		).trim();
		const post = /[?&]post=(\d+)&action=edit/.exec(
			link.attributes.href ?? ''
		);
		if ( name === words && post ) {
			return Number( post[ 1 ] );
		}
	}
	return 0;
}

/**
 * A form's fields as the browser would send them with nothing changed: each named input but a file's, a box or a
 * button only where it is ticked, none that is disabled. Its address too, read against the page's.
 *
 * @param html    The page.
 * @param page    The page's address.
 * @param classed A class the form has.
 * @return The form's address and fields, or null where no form has the class.
 */
export function formOf(
	html: string,
	page: string,
	classed: string
): { action: string; fields: Record< string, string > } | null {
	const form = tags( html, 'form' ).find( ( tag ) =>
		( tag.attributes.class ?? '' ).split( /\s+/ ).includes( classed )
	);
	if ( undefined === form ) {
		return null;
	}
	const inside = html.slice( form.end, html.indexOf( '</form>', form.end ) );
	const fields: Record< string, string > = {};
	for ( const { attributes } of tags( inside, 'input' ) ) {
		const type = attributes.type ?? 'text';
		const ticked =
			! [ 'checkbox', 'radio' ].includes( type ) ||
			undefined !== attributes.checked;
		if (
			undefined !== attributes.name &&
			undefined === attributes.disabled &&
			'file' !== type &&
			ticked
		) {
			fields[ attributes.name ] = attributes.value ?? 'on';
		}
	}
	return {
		action: new URL( form.attributes.action || page, page ).toString(),
		fields,
	};
}
