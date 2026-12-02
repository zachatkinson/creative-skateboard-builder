/**
 * Sends the builder's forms as the browser would without JavaScript, the button pressed among their fields.
 */
/**
 * Whether the browser is sending a form the store let go: its submit handlers then leave the event alone.
 */
export let leaving = false;

/**
 * What the builder does without JavaScript's help, named so that a test can see it done.
 */
export const browser = {
	assign: ( url: string ): void => window.location.assign( url ),
	reload: window.location.reload.bind( window.location ),
	/**
	 * Send a form as the browser would without JavaScript, the button pressed among its fields: the browser's own
	 * submit, which the store's handlers stand aside for, so no field is made to carry the button (no markup is
	 * built in the script).
	 *
	 * @param form      The form.
	 * @param submitter The button pressed, if any: sent only where it is the form's own.
	 */
	submit: ( form: HTMLFormElement, submitter?: HTMLElement | null ): void => {
		const own =
			( submitter instanceof HTMLButtonElement ||
				submitter instanceof HTMLInputElement ) &&
			submitter.form === form
				? submitter
				: undefined;
		leaving = true;
		try {
			form.requestSubmit( own );
		} finally {
			leaving = false;
		}
	},
};

/**
 * A form's fields as text, the button pressed among them.
 *
 * @param form      The form.
 * @param submitter The button pressed, if any.
 */
export function fields(
	form: HTMLFormElement,
	submitter?: HTMLElement | null
): Array< [ string, string ] > {
	return [ ...new FormData( form, submitter ?? null ) ].filter(
		( field ): field is [ string, string ] => typeof field[ 1 ] === 'string'
	);
}

/**
 * Send a form as the browser would without JavaScript, the button pressed among its fields.
 *
 * @param form      The form.
 * @param submitter The button pressed, if any.
 */
export function send(
	form: HTMLFormElement,
	submitter?: HTMLElement | null
): void {
	browser.submit( form, submitter ?? null );
}
