/**
 * The kit's hold on the server's form while it is mounted, which `inputs.ts` held beside its writes (the 1.14.0
 * audit's ADM-611).
 */

/** Each form taken over: how many kits hold it, and whether its checks were off before the first. */
const held = new WeakMap< HTMLFormElement, { kits: number; was: boolean } >();

/**
 * Takes the form over while the kit is mounted: the browser's own checks are turned off, so a hint never blocks a save
 * the server would take, and a field in a closed card can't stop the form with no word said. The server decides
 * (docs/research/admin-handbooks-2026.md). Several kits may share one form, as the product page's variations do: the
 * checks come back as they were once the last gives it back.
 *
 * @param form The server's form.
 * @return What gives the form back, once.
 */
export function takeOver( form: HTMLFormElement ): () => void {
	const hold = held.get( form ) ?? { kits: 0, was: form.noValidate };
	hold.kits++;
	held.set( form, hold );
	form.noValidate = true;
	let given = false;
	return () => {
		if ( given ) {
			return;
		}
		given = true;
		hold.kits--;
		if ( 0 === hold.kits ) {
			form.noValidate = hold.was;
			held.delete( form );
		}
	};
}
