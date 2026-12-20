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
 * The text with every element of a name taken out, its start tag to its end tag, whatever their case, again until
 * none is left, so what a removal joins (`<scr` and `ipt>`) is taken out too. A loop over the text rather than a
 * pattern (CodeQL's js/incomplete-multi-character-sanitization): a test reads the shop's own page with it.
 *
 * @param html The page, or a part of it.
 * @param name The element's name, such as `script`.
 */
export function without( html: string, name: string ): string {
	for ( let text = html; ; ) {
		const next = once( text, name );
		if ( next === text ) {
			return text;
		}
		text = next;
	}
}

/**
 * The text with each element of a name taken out once, its start tag to its end tag or to the text's end.
 *
 * @param html The text.
 * @param name The element's name.
 */
function once( html: string, name: string ): string {
	const lower = html.toLowerCase();
	const close = `</${ name }>`;
	let kept = '';
	let at = 0;
	for ( let open = opening( lower, name, at ); open >= 0; ) {
		kept += html.slice( at, open );
		const end = lower.indexOf( close, open );
		at = end < 0 ? html.length : end + close.length;
		open = opening( lower, name, at );
	}
	return kept + html.slice( at );
}

/**
 * The words of markup, every tag left out: each run of text between one tag's end and the next tag's start.
 *
 * @param html A part of a page.
 */
export function words( html: string ): string {
	let kept = '';
	let at = 0;
	for ( let open = html.indexOf( '<' ); open >= 0; ) {
		kept += html.slice( at, open );
		const end = html.indexOf( '>', open );
		at = end < 0 ? html.length : end + 1;
		open = html.indexOf( '<', at );
	}
	return kept + html.slice( at );
}

/**
 * Where the next start tag of a name begins, at or after a place: `<name` followed by a space, `/` or `>`, so that
 * `<scripts>` is not `<script>`.
 *
 * @param lower The text, in lower case.
 * @param name  The element's name, in lower case.
 * @param from  The place to look from.
 * @return The tag's place, or -1 where there is none.
 */
function opening( lower: string, name: string, from: number ): number {
	for (
		let open = lower.indexOf( `<${ name }`, from );
		open >= 0;
		open = lower.indexOf( `<${ name }`, open + 1 )
	) {
		if ( /[\s/>]/.test( lower.charAt( open + name.length + 1 ) ) ) {
			return open;
		}
	}
	return -1;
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
		const text = decoded( words( html.slice( link.end, close ) ) ).trim();
		const post = /[?&]post=(\d+)&action=edit/.exec(
			link.attributes.href ?? ''
		);
		if ( name === text && post ) {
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
