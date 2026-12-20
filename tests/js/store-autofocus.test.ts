/**
 * The builder's store (D-148), private and locked.
 * What the server marked autofocus has focus once the builder is hydrated (#370, D-3786): a browser skips an autofocus
 * it meets while the builder is unseen, its markup not yet whole.
 */
import { describe, expect, it } from 'vitest';
import { setElement } from './support/interactivity';
import { defined, form, wrapped } from './support/store';

type Callbacks = { callbacks: { init: () => void; ready: () => void } };

describe( 'the autofocus a browser skipped', () => {
	function builder(): {
		heading: HTMLElement;
		next: HTMLButtonElement;
		ready: () => void;
	} {
		const { next } = form();
		const root = wrapped();
		const heading = document.createElement( 'h3' );
		heading.tabIndex = -1;
		heading.setAttribute( 'autofocus', '' );
		root.prepend( heading );
		const bar = document.createElement( 'div' );
		root.append( bar );
		const ready = () => {
			setElement( root );
			( defined.definition as Callbacks ).callbacks.init();
			setElement( bar );
			( defined.definition as Callbacks ).callbacks.ready();
		};
		return { heading, next, ready };
	}

	it( 'is given once the builder is hydrated, where nothing has focus', () => {
		const { heading, ready } = builder();
		( heading.ownerDocument.activeElement as HTMLElement | null )?.blur();
		ready();
		expect( heading.ownerDocument.activeElement ).toBe( heading );
	} );

	it( 'takes nothing from a control the shopper is on', () => {
		const { next, ready } = builder();
		next.focus();
		ready();
		expect( next.ownerDocument.activeElement ).toBe( next );
	} );
} );
