/**
 * The box the kit draws in, in front of what the server printed (the 1.6.0 review's C-99: written once, here). The
 * box goes before the server's markup, which is hidden while the kit stands in for it and shown again once the kit
 * gives the page back. A form's, a table's and Spec tables' list each stand in this way.
 */

/** The box, and what gives the page back as it was. */
export type StoodIn = { app: HTMLElement; giveBack: () => void };

/**
 * Puts a box before the server's markup, and hides the server's.
 *
 * @param mount     The mount, which holds the server's markup.
 * @param server    The server's markup.
 * @param className The box's classes.
 */
export function standIn(
	mount: HTMLElement,
	server: HTMLElement,
	className: string
): StoodIn {
	const app = mount.ownerDocument.createElement( 'div' );
	app.className = className;
	mount.insertBefore( app, server );
	server.hidden = true;
	return {
		app,
		giveBack: () => {
			app.remove();
			server.hidden = false;
		},
	};
}
