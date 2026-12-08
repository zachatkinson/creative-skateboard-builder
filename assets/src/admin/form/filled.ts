/**
 * The server's words with their marks filled, as PHP's sprintf() reads them: `%s` takes the words in turn, `%1$s`
 * the first wherever it stands, and a count's `%d` or `%2$d` the same, given as words (COH-C-7, D-2359). Every caller
 * that fills the server's words fills them here. Each is put in as it is. A string given to replace() reads `$&`, `$'` and `$$` in
 * the words as marks of its own, so a part named "$& Co" was read as "%s Co"; and a second replace() filled a mark
 * the first had put in (the 1.6.0 audit's S6-7). A mark with no words for it is left as it is.
 *
 * @param sentence The server's words.
 * @param words    What goes in, in order.
 */
export function filled( sentence: string, ...words: string[] ): string {
	let next = 0;
	return sentence.replace(
		/%(?:([1-9])\$)?[sd]/g,
		( mark: string, at: string | undefined ) =>
			words[ undefined === at ? next++ : Number( at ) - 1 ] ?? mark
	);
}
