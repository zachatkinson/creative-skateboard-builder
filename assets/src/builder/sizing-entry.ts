/**
 * The sizing chart's own entry in the page's history (#425, D-4230): "I don't know" makes one, at the step's address
 * with the chart open, so Back from it closes the chart and Forward or a reload opens it again; an answer at the
 * address already shown, a size asked inside the chart, makes none; and the chart closed goes Back from its own entry,
 * so one Back after it leaves the step, as after any other view.
 */
import { state } from './store-state';

/**
 * What the chart's own entry holds, made here: a chart drawn open at the page's own address has none, and its close
 * makes an entry of the step with it closed. Reloaded on it, the page goes Back from it all the same, to the step
 * with the chart closed, which the browser then loads.
 */
const CHART = 'cbuildChart';

/**
 * What the page's first entry held as the store began: WordPress's Interactivity API marks it with its session, and,
 * from WordPress 7.2, reloads the page at a Back or Forward to an entry with a state of another (or none of its own,
 * `wp-includes/js/dist/script-modules/interactivity/index.js`). The chart's entry carries it too.
 */
const held: object = { ...history.state };

/**
 * Whether the entry shown is the chart's own, made here.
 */
export function onChart(): boolean {
	return true === history.state?.[ CHART ];
}

/**
 * Whether the view says the chart is open: the width asked, and the guide open.
 */
export function shown(): boolean {
	const width = state.view.step.shelf?.width;
	return true === width?.asking && true === width.guide.open;
}

/**
 * An address with its escapes read, to compare: one with a lone % that escapes nothing, which decodeURI throws on
 * (`?utm=50%off`), as written (the 1.15.0 audit's A-1).
 *
 * @param url The address.
 */
function plain( url: string ): string {
	try {
		return decodeURI( url );
	} catch {
		return url;
	}
}

/**
 * Give the view shown its entry: its own address, or the chart's, the step's with it open, while the chart is open. A
 * new one where the move makes one and the address is not the one shown, or the one shown, kept as it is, otherwise.
 *
 * @param url  The view's address.
 * @param push Whether the move makes an entry.
 */
export function enter( url: string, push: boolean ): void {
	const open = shown();
	// Each address is the server's, whole; one the shopper loaded may write a bracket of a field's name escaped, which
	// is the same address.
	// Stryker disable next-line OptionalChaining: equivalent, as an open chart is the shelf's width's.
	const at = ( open && state.view.step.shelf?.width?.guide.ask.url ) || url;
	if ( push && plain( at ) !== plain( location.href ) ) {
		history.pushState( open ? { ...held, [ CHART ]: true } : null, '', at );
	} else {
		history.replaceState( history.state, '', at );
	}
}
