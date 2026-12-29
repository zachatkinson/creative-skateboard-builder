/**
 * A hand-written `navigator.xr` for the browser tests (D-914): no CI runner has a camera or ARCore, and the WebXR Test
 * API is only in the browsers' own test builds. It is added before the page's scripts run.
 *
 * - **The answer:** `isSessionSupported( 'immersive-ar' )` says yes, no, or rejects as a Permissions Policy would.
 * - **The session:** `requestSession()` grants, refuses, grants without the DOM overlay, or is declined by the shopper,
 *   as Chrome reports it: refused as `NotSupportedError`, with the camera's permission then `denied` (D-1072). It records each call's
 *   mode and features, and whether the call came inside the shopper's activation. A granted session's frames find
 *   the floor at a fixed pose, and it fires `select`, `visibilitychange` and `end` on the test's command.
 * - **The overlay:** a browser shows the overlay's root while the session runs and marks it `:xr-overlay`, which no
 *   page can set. The stub copies the page's own `:xr-overlay` rules onto a mark it sets on the root while the session
 *   runs, and puts the root in the top layer as a popover, as the browser puts it there. Only Chromium keeps those rules, as only Chromium offers an immersive AR session.
 * - **WebGL:** three asks the context to be XR compatible, draws into a `XRWebGLLayer` and makes a `XRWebGLBinding`;
 *   each is stood in for.
 *
 * What it can't hold, a real floor and the size in the room, is the device passes' (D-916).
 */
import type { Page } from '@playwright/test';
import { WAIT_POLLING } from './test';

/** How the stub answers: whether the device says yes, and what a request for a session gets. */
export interface Answers {
	supported: 'yes' | 'no' | 'reject';
	session: 'grant' | 'refuse' | 'no-overlay' | 'deny';
}

/** What the stub records, read through `recorded()`. */
export interface Recorded {
	asked: { mode: string; init: string; active: boolean; root: string }[];
	ended: number;
	cancelled: number;
	frames: number;
}

/**
 * Put the stub on the page before its scripts run.
 *
 * @param page    The page.
 * @param answers How it answers.
 */
export async function immersive(
	page: Page,
	answers: Answers = { supported: 'yes', session: 'grant' }
): Promise< void > {
	await page.addInitScript( ( given: Answers ) => {
		const seen = { asked: [], ended: 0, cancelled: 0, frames: 0 } as {
			asked: Recorded[ 'asked' ];
			ended: number;
			cancelled: number;
			frames: number;
		};
		let running: ( EventTarget & { end: () => Promise< void > } ) | null =
			null;
		const floor = new Float32Array( [
			1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, -1.2, -1.5, 1,
		] );

		class Space {}

		class Session extends EventTarget {
			visibilityState = 'visible';
			domOverlayState: { type: string } | null;
			renderState: Record< string, unknown > = {
				depthNear: 0.1,
				depthFar: 1000,
			};
			inputSources = [];
			enabledFeatures: string[];
			private over = false;
			private shown: HTMLStyleElement | null = null;
			private root: Element | null = null;
			constructor( overlay: Element | null, features: string[] ) {
				super();
				this.domOverlayState = overlay ? { type: 'screen' } : null;
				this.enabledFeatures = features;
				if ( overlay ) {
					// The page's own :xr-overlay rules, on a mark the stub can set, and what the browser's own
					// stylesheet gives an overlay: fixed, over the whole screen.
					const rules = [
						'[data-cbuild-xr-overlay]{position:fixed;inset:0;inline-size:auto;block-size:auto;max-inline-size:none;max-block-size:none;margin:0;border:0;background:transparent;overflow:visible}',
					];
					for ( const sheet of Array.from( document.styleSheets ) ) {
						let list: CSSRuleList;
						try {
							list = sheet.cssRules;
						} catch {
							continue;
						}
						for ( const rule of Array.from( list ) ) {
							if ( rule.cssText.includes( ':xr-overlay' ) ) {
								rules.push(
									rule.cssText.replaceAll(
										':xr-overlay',
										'[data-cbuild-xr-overlay]'
									)
								);
							}
						}
					}
					this.shown = document.createElement( 'style' );
					this.shown.textContent = rules.join( '\n' );
					document.head.append( this.shown );
					this.root = overlay;
					overlay.setAttribute( 'data-cbuild-xr-overlay', '' );
					// The browser puts the overlay in the top layer, over everything on the page; a popover goes there too.
					overlay.setAttribute( 'popover', 'manual' );
					( overlay as HTMLElement ).showPopover();
				}
			}
			updateRenderState( state: Record< string, unknown > ): void {
				Object.assign( this.renderState, state );
			}
			async requestReferenceSpace(): Promise< Space > {
				return new Space();
			}
			async requestHitTestSource(): Promise< { cancel: () => void } > {
				return {
					cancel: () => {
						seen.cancelled++;
					},
				};
			}
			requestAnimationFrame(
				run: ( time: number, frame: unknown ) => void
			): number {
				// Fixed wait: a frame's span for the stub session's frames, as a device's would come.
				return window.setTimeout( () => {
					if ( this.over ) {
						return;
					}
					seen.frames++;
					run( performance.now(), {
						session: this,
						getViewerPose: () => null,
						getPose: () => null,
						getHitTestResults: () =>
							'visible' === this.visibilityState
								? [
										{
											getPose: () => ( {
												transform: { matrix: floor },
											} ),
										},
									]
								: [],
					} );
				}, 16 );
			}
			cancelAnimationFrame( id: number ): void {
				window.clearTimeout( id );
			}
			async end(): Promise< void > {
				if ( this.over ) {
					return;
				}
				this.over = true;
				seen.ended++;
				this.shown?.remove();
				( this.root as HTMLElement | null )?.hidePopover();
				this.root?.removeAttribute( 'popover' );
				this.root?.removeAttribute( 'data-cbuild-xr-overlay' );
				running = null;
				this.dispatchEvent( new Event( 'end' ) );
			}
		}

		Object.defineProperty( navigator, 'xr', {
			configurable: true,
			value: {
				isSessionSupported: ( mode: string ) =>
					'reject' === given.supported
						? Promise.reject(
								new DOMException( 'policy', 'SecurityError' )
							)
						: Promise.resolve(
								'immersive-ar' === mode &&
									'yes' === given.supported
							),
				requestSession: (
					mode: string,
					init: {
						requiredFeatures?: string[];
						optionalFeatures?: string[];
						domOverlay?: { root?: Element };
					}
				) => {
					seen.asked.push( {
						mode,
						init: JSON.stringify( {
							requiredFeatures: init.requiredFeatures,
							optionalFeatures: init.optionalFeatures,
						} ),
						active: navigator.userActivation?.isActive ?? true,
						root: init.domOverlay?.root?.className ?? '',
					} );
					if (
						'refuse' === given.session ||
						'deny' === given.session
					) {
						return Promise.reject(
							new DOMException( 'refused', 'NotSupportedError' )
						);
					}
					const session = new Session(
						'no-overlay' !== given.session
							? ( init.domOverlay?.root ?? null )
							: null,
						init.requiredFeatures ?? []
					);
					running = session;
					return Promise.resolve( session );
				},
			},
		} );

		// The shopper who declined: the camera's permission reads denied, as the browser keeps it after a refusal.
		if ( 'deny' === given.session ) {
			const query = navigator.permissions.query.bind(
				navigator.permissions
			);
			navigator.permissions.query = ( ( asked: PermissionDescriptor ) =>
				'camera' === asked.name
					? Promise.resolve( {
							name: 'camera',
							state: 'denied',
						} )
					: query( asked ) ) as typeof navigator.permissions.query;
		}

		class Layer {
			framebuffer = null;
			framebufferWidth = 300;
			framebufferHeight = 150;
			ignoreDepthValues = false;
			getViewport() {
				return { x: 0, y: 0, width: 300, height: 150 };
			}
		}
		// Chromium has its own XRWebGLBinding, which three makes from the session; it refuses one that is no XRSession.
		class Binding {}
		Object.assign( window, {
			XRWebGLLayer: Layer,
			XRWebGLBinding: Binding,
		} );
		for ( const context of [
			WebGLRenderingContext,
			WebGL2RenderingContext,
		] ) {
			Object.assign( context.prototype, {
				makeXRCompatible: () => Promise.resolve(),
			} );
		}

		Object.assign( window, {
			cbuildXr: {
				seen,
				select: () => running?.dispatchEvent( new Event( 'select' ) ),
				show: ( state: string ) => {
					if ( running ) {
						( running as unknown as Session ).visibilityState =
							state;
						running.dispatchEvent(
							new Event( 'visibilitychange' )
						);
					}
				},
				end: () => running?.end(),
			},
		} );
	}, answers );
}

/**
 * What the stub has recorded.
 *
 * @param page The page.
 */
export const recorded = ( page: Page ): Promise< Recorded > =>
	page.evaluate(
		() =>
			( window as Window & { cbuildXr?: { seen: Recorded } } ).cbuildXr!
				.seen
	);

/**
 * Tell the stub's session something, as the system would: a tap on the floor, a change of visibility, or its end.
 *
 * @param page  The page.
 * @param what  What happens.
 * @param state The visibility, for `show`.
 */
export const session = (
	page: Page,
	what: 'select' | 'show' | 'end',
	state = 'visible'
): Promise< void > =>
	page.evaluate(
		( [ said, as ] ) => {
			const xr = (
				window as Window & {
					cbuildXr?: Record< string, ( state?: string ) => void >;
				}
			 ).cbuildXr!;
			xr[ said ]!( as );
		},
		[ what, state ] as const
	);

/**
 * Note, before the page's scripts run, each time the page asks an anchor whether it supports AR Quick Look: the
 * builder asks it once the device's WebXR answer is in and was not yes (ar-offered.ts), with the stub or without it.
 * A test of a device that says no waits on it, not on a span of time (the 1.11.0 release audit's T-4, D-3590).
 *
 * @param page The page.
 */
export async function askedAboutAr( page: Page ): Promise< void > {
	await page.addInitScript( () => {
		const supports = DOMTokenList.prototype.supports;
		const seen = window as Window & { cbuildArAnswered?: number };
		seen.cbuildArAnswered = 0;
		DOMTokenList.prototype.supports = function ( token: string ) {
			if ( 'ar' === token ) {
				seen.cbuildArAnswered = ( seen.cbuildArAnswered ?? 0 ) + 1;
			}
			return supports.call( this, token );
		};
	} );
}

/**
 * Waits until the builder has read the device's answers on AR, both WebXR's and Quick Look's (`askedAboutAr()`), and
 * what it does with a no has run, however long the 3D view's loading takes: two workers on a runner took it past an
 * expect's 5 s (D-3788), as `madeModels()` waits on a make (D-2612, D-3002). An answer never read still fails, at
 * the test's own limit.
 *
 * @param page The page.
 */
export async function arAnswered( page: Page ): Promise< void > {
	await page.waitForFunction(
		() =>
			( ( window as Window & { cbuildArAnswered?: number } )
				.cbuildArAnswered ?? 0 ) > 0,
		undefined,
		{ polling: WAIT_POLLING }
	);
}
