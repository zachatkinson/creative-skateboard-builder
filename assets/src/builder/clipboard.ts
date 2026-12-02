/**
 * Copies a link to the clipboard, or, where the browser refuses, selects it in its field for the shopper to copy.
 */
import { root } from './root';

/**
 * Copy a link, for the review's Copy link and the QR dialog's (the milestone 16 review, A2): where the browser refuses,
 * as one may without a secure page or the shopper's leave, the link is selected in its field for the shopper to copy.
 *
 * @param link  The link.
 * @param field The selector of the field that shows it.
 * @return Whether it was copied.
 */
export async function copied(
	link: string,
	field: string
): Promise< boolean > {
	try {
		await window.navigator.clipboard.writeText( link );
		return true;
	} catch {
		const shown = root?.querySelector< HTMLInputElement >( field );
		shown?.focus();
		shown?.select();
		return false;
	}
}
