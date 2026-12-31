/**
 * The editor's upload and Remove graphic (spec: The editor (A2)): an upload is sent and placed with Fit to deck, said
 * while it is on its way past a moment; Remove graphic takes the graphic off the deck (COH-T-5, D-3104).
 */
import { nav } from '../nav';
import { pageConfig } from '../name';
import { EDITOR } from '../root';
import type { State } from '../shape';
import { asked, ours, refusal, sent, type Graphic } from './client';
import { editing, placed, superseded, taken, taking } from './moves';
import { again } from './shown';
import { hush, say } from './said';
import { sayAgain } from '../say-again';

/** How long an upload is on its way before the editor says so: a quick one says nothing (D-2254). */
export const BUSY = 300;

/**
 * Whether Remove graphic asked for the view since the last upload: an upload made before that view comes in drops it,
 * and asks again where it places nothing (CI's #376 run).
 */
let viewAsked = false;

/**
 * How many choices the shopper has made, an upload or Remove graphic: the answer of one made before the last of them
 * is the earlier choice's, and the later one wins (#402, D-4079).
 */
let chosen = 0;

/**
 * Whether Remove graphic was answered while an upload chosen after it was on its way: the view it would have asked
 * for is asked once the upload places nothing, so the picture drops the graphic taken off (#402).
 */
let owed = false;

/**
 * Upload the graphic the form holds, or one dropped or pasted (#390, D-3826), and place it with Fit to deck.
 *
 * @param state The store's state.
 * @param form  The upload's form.
 * @param given A file dropped or pasted, else the form's own.
 */
export async function upload(
	state: State,
	form: HTMLFormElement,
	given?: File
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	const file =
		given ??
		form.querySelector< HTMLInputElement >( 'input[type=file]' )
			?.files?.[ 0 ];
	if ( undefined === file ) {
		form.reportValidity();
		return;
	}
	// One file at a time: a second chosen while one is on its way is refused in words, not dropped (D-2254; #350,
	// D-3271), and a file over the shop's limit before it is sent, in the server's words (#354, D-3272). The server
	// checks the size again.
	if ( state.graphicSending || file.size > graphic.most ) {
		sayAgain(
			graphic,
			'said',
			state.graphicSending ? graphic.busy : graphic.over
		);
		clear( form );
		return;
	}
	// The view Remove asked for, should it come in while this upload is on its way, would put back an editor with no
	// graphic: the new one's token would be set on the view it replaced, and its placement sent for none. It is dropped,
	// and asked again where the upload places nothing.
	const dropping = viewAsked;
	viewAsked = false;
	if ( dropping ) {
		nav( state ).drop();
	}
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	const mine = ++chosen;
	superseded();
	const kept = await sending(
		state,
		graphic,
		file,
		form,
		() => mine === chosen
	);
	// Placed, the editor and the picture hold the server's answer, and a move made since is not undone; not placed, the
	// view Remove asked for is asked again, so the picture drops the graphic taken off. A Remove graphic chosen since
	// asks for its own.
	const stale = dropping || owed;
	owed = false;
	if ( stale && mine === chosen && ! kept ) {
		again( state );
	}
}

/**
 * Send a file the editor takes, saying it is on its way past a moment, and place it with Fit to deck.
 *
 * @param state   The store's state.
 * @param graphic The editor's view.
 * @param file    The file.
 * @param form    The upload's form.
 * @param latest  Whether the upload is still the shopper's last choice.
 * @return Whether the graphic was placed.
 */
async function sending(
	state: State,
	graphic: Graphic,
	file: File,
	form: HTMLFormElement,
	latest: () => boolean
): Promise< boolean > {
	// Its name and thumbnail at once, in place of the last one's (#390, D-3826).
	shown( graphic, file );
	const body = new FormData();
	body.append( 'graphic', file );
	// The kit the shopper is building: the server takes an upload only for a kit whose switch is on (D-2220).
	body.append( 'kit', String( graphic.kit ) );
	graphic.said = '';
	state.graphicSending = true;
	// Past a moment, the editor says the image is on its way, shown and said politely (D-2254), through say() as all
	// it says politely, so no two writers race in the region (F2-17).
	const busy = setTimeout( () => {
		graphic.sending = graphic.uploading;
		say( state, graphic.uploading );
	}, BUSY );
	// Stryker disable next-line BooleanLiteral: equivalent, as it is read only once `uploaded()` has answered.
	let fitted = false;
	try {
		fitted = await uploaded( state, graphic, body, form, latest );
	} finally {
		clearTimeout( busy );
		hush( graphic.uploading );
		graphic.sending = '';
		state.graphicSending = false;
		// Its own words go once the answer comes, so the next upload is said again (#302); words said since are left.
		if ( graphic.uploading === state.graphicSaid ) {
			state.graphicSaid = '';
		}
	}
	return fitted;
}

/**
 * Send an upload, and place it with Fit to deck once the server keeps it; or say why not.
 *
 * @param state   The store's state.
 * @param graphic The editor's view.
 * @param body    The upload.
 * @param form    The upload's form, emptied once the graphic is placed.
 * @param latest  Whether the upload is still the shopper's last choice.
 * @return Whether the graphic was placed.
 */
async function uploaded(
	state: State,
	graphic: Graphic,
	body: FormData,
	form: HTMLFormElement,
	latest: () => boolean
): Promise< boolean > {
	let said = 0;
	const answer = await sent(
		graphic,
		graphic.routes.upload,
		body,
		( share ) => {
			graphic.progress = Math.round( share * 100 );
			// Each quarter sent is said politely, once the upload is said to be on its way: a quick one says nothing.
			const quarter = Math.floor( share * 4 );
			if ( graphic.sending && quarter > said ) {
				said = quarter;
				say(
					state,
					graphic.percent.replace( '%s', percent( quarter ) )
				);
			}
		}
	);
	const read = ( await answer?.json().catch( () => null ) ) as {
		token?: unknown;
	} | null;
	if ( ! answer?.ok || 'string' !== typeof read?.token ) {
		// The plugin's own words, or the view's where no answer could be read: the network failed, or the host or
		// WordPress refused the file before the plugin saw it (D-2222, D-4078).
		// Words alone: a message of another type is no refusal the editor can say (D-2644). A quarter still waiting to be
		// said politely is not said after the alert (F2-17).
		hush();
		sayAgain( graphic, 'said', ours( read, graphic.failed ) );
		clear( form );
		return false;
	}
	form.reset();
	// Remove graphic pressed since is the shopper's later choice: the upload is not placed (#402, D-4079).
	if ( ! latest() ) {
		shown( graphic, null );
		// Stryker disable next-line BooleanLiteral: equivalent, as an upload no longer the last choice asks for no view.
		return false;
	}
	return fitting( state, graphic, form, read.token );
}

/**
 * Place an upload the server kept with Fit to deck, and show what it changed.
 *
 * @param state   The store's state.
 * @param graphic The editor's view the upload was sent from.
 * @param form    The upload's form.
 * @param token   The upload's token.
 * @return Whether the graphic was placed.
 */
async function fitting(
	state: State,
	graphic: Graphic,
	form: HTMLFormElement,
	token: string
): Promise< boolean > {
	// The token goes to the editor the page shows now, which a view shown meanwhile may have replaced: a placement is
	// never sent for an editor with none (#402).
	( editing( state ) ?? graphic ).art.token = token;
	const alone = state.view.alone?.on;
	if ( alone ) {
		toPanel();
	}
	// Framed from nothing of the last image's: no `at` (#423, D-4229).
	const fitted = await placed( state, { frame: 'fit', at: undefined } );
	shown( graphic, null );
	// In a complete's flow the view is asked again, as deck-alone mode's is after any placement (#374): the bar's
	// arrival counts the graphic's days, and the status no longer asks for an upload, as the server draws them (#405).
	// A move made meanwhile is drawn and sent as ever; its answer goes to the editor the view brings.
	if ( fitted && ! alone ) {
		again( state );
	}
	if ( ! alone && editing( state )?.art.shown ) {
		inView( form );
	}
	return fitted;
}

/**
 * Once the store has drawn the placed graphic, the deck being edited brought into view: where the press left the page,
 * the deck the markup puts first was above the screen or under its foot (the M23 walkthrough, W3, D-4041). By the
 * page's scroll padding, which holds the bar. In deck-alone mode focus goes to the panel instead (#374).
 *
 * @param form The upload's form, in the editor's region.
 */
function inView( form: HTMLFormElement ): void {
	requestAnimationFrame( () =>
		form
			.closest( EDITOR )
			?.querySelector( '.cbuild-graphic__deck' )
			?.scrollIntoView( { block: 'nearest' } )
	);
}

/**
 * In deck-alone mode, focus to the choice's heading once the view asked after the upload shows it (#374, D-3813).
 */
function toPanel(): void {
	const panel = document.querySelector< HTMLElement >( '.cbuild-alone' );
	if ( ! panel ) {
		return;
	}
	const seen = new MutationObserver( () => {
		if ( ! panel.hidden ) {
			seen.disconnect();
			toHeading( panel );
		}
	} );
	seen.observe( panel, { attributes: true, attributeFilter: [ 'hidden' ] } );
	// An upload whose view never shows it leaves no watch behind.
	setTimeout( () => seen.disconnect(), 10000 );
}

/**
 * Focus to the panel's heading, brought to the middle of the screen with the choice under it first: a browser that
 * scrolls a focused element only as little as it must (WebKit) left it at the foot of the panel that scrolls on its
 * own, its ring cut by the bar on a desktop (WCAG 2.4.11; D-4056). The builder's own focus keeps it clear of the bar
 * and the stage where the middle is still under either, on a short screen (clearance.ts).
 *
 * @param panel The choice's panel, shown.
 */
function toHeading( panel: HTMLElement ): void {
	const heading = panel.querySelector< HTMLElement >( 'h3' );
	heading?.scrollIntoView( { block: 'center' } );
	heading?.focus( { preventScroll: true } );
}

/**
 * The file being sent, its name and thumbnail, or none; the last one's thumbnail let go (#390, D-3826).
 *
 * @param graphic The editor's view.
 * @param file    The file, or null.
 */
function shown( graphic: Graphic, file: File | null ): void {
	// An empty address lets nothing go.
	URL.revokeObjectURL( graphic.thumb );
	graphic.chosen = file?.name ?? '';
	graphic.thumb = file ? URL.createObjectURL( file ) : '';
	graphic.progress = 0;
}

/**
 * Once the store has drawn a refusal above the form, the form's control in focus brought clear of what sticks over the
 * page, by its scroll padding: the refusal pushed the Upload button under a phone's bar (WCAG 2.4.11; ALL-G-3, D-2428).
 *
 * @param form The upload's form.
 */
function clear( form: HTMLFormElement ): void {
	requestAnimationFrame( () => {
		const focused = form.ownerDocument.activeElement;
		if ( focused instanceof HTMLElement && form.contains( focused ) ) {
			focused.scrollIntoView( { block: 'nearest' } );
		}
	} );
}

/**
 * Take the graphic off the deck. The server deletes the upload where no saved build, line of the cart or order holds it
 * (#300, D-2737). The Remove graphic button goes with the editor, so focus moves to the file field, and what happened is
 * said once (D-2226).
 *
 * @param state The store's state.
 * @param field The upload's file field, where focus goes.
 */
export async function remove(
	state: State,
	field: HTMLElement | null = null
): Promise< void > {
	const graphic = editing( state );
	if ( null === graphic ) {
		return;
	}
	// Stryker disable next-line UpdateOperator: equivalent, as only a change in the count is read.
	const mine = ++chosen;
	let answer: Response | null;
	try {
		await taking();
		answer = await asked(
			graphic,
			graphic.routes.remove,
			'DELETE',
			JSON.stringify( { kit: graphic.kit } ),
			{ 'Content-Type': 'application/json' }
		);
	} finally {
		taken();
	}
	// An upload chosen since is the shopper's later choice, and holds the editor (#402, D-4079).
	if ( mine !== chosen ) {
		owed ||= Boolean( answer?.ok );
		return;
	}
	if ( ! answer?.ok ) {
		// Refused or lost, the graphic stays, and the editor says why (D-2253).
		sayAgain( graphic, 'said', await refusal( graphic, answer ) );
		return;
	}
	graphic.said = '';
	graphic.art.shown = false;
	again( state );
	viewAsked = true;
	field?.focus();
	say( state, graphic.removed );
}

/**
 * The quarters sent as a percentage in the shop's language, such as "50 %" in French: the builder's locale, as WordPress
 * names it, in the form `Intl` reads.
 *
 * @param quarters How many quarters have gone, 0 to 4.
 */
function percent( quarters: number ): string {
	return new Intl.NumberFormat( tagged(), { style: 'percent' } ).format(
		quarters / 4
	);
}

/**
 * The builder's locale as a tag `Intl` reads, or none for the browser's own. WordPress joins every subtag with an
 * underscore, as de_DE_formal; a variant `Intl` can't read, as pt_PT_ao90's four letters, leaves the language and its
 * region (F2-1).
 */
function tagged(): string | undefined {
	// Stryker disable next-line StringLiteral: with no locale, '' and the mutant's sentence, neither of them a tag, both fail `Intl.getCanonicalLocales()` at both tries, so the browser's own locale is used either way.
	const locale = pageConfig().locale ?? '';
	const tag = locale.replaceAll( '_', '-' );
	for ( const tried of [ tag, tag.split( '-' ).slice( 0, 2 ).join( '-' ) ] ) {
		try {
			return Intl.getCanonicalLocales( tried )[ 0 ];
		} catch {
			// The next, shorter tag.
		}
	}
	return undefined;
}
