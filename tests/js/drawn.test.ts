/**
 * Whether the page holds what a view shows: the server leaves out the guided start and the ready builds past the
 * start, marking each place (D-4002), and a view that shows either there needs the page loaded.
 */
import { afterEach, describe, expect, it } from 'vitest';
import { drawn } from '../../assets/src/builder/drawn';
import { rooted } from '../../assets/src/builder/root';
import type { Shown } from '../../assets/src/builder/shape';

function view( guide: boolean, presets: boolean ): Shown {
	return { guide: { shown: guide }, presets: { shown: presets } } as Shown;
}

function page( ...left: string[] ): void {
	const builder = document.createElement( 'div' );
	builder.innerHTML = left
		.map(
			( piece ) => `<template data-cbuild-left="${ piece }"></template>`
		)
		.join( '' );
	document.body.replaceChildren( builder );
	rooted( builder );
}

describe( 'drawn', () => {
	afterEach( () => {
		rooted( null );
		document.body.replaceChildren();
	} );

	it( 'holds every view where the page left nothing out', () => {
		page();
		expect( drawn( view( true, true ) ) ).toBe( true );
	} );

	it( 'holds a view that shows a piece left out only where it does not show it', () => {
		page( 'guide' );
		expect(
			drawn( view( true, false ) ),
			'the guided start left out'
		).toBe( false );
		expect( drawn( view( false, true ) ) ).toBe( true );
		page( 'presets' );
		expect(
			drawn( view( false, true ) ),
			'the ready builds left out'
		).toBe( false );
		expect( drawn( view( true, false ) ) ).toBe( true );
		page( 'guide', 'presets' );
		expect( drawn( view( false, false ) ) ).toBe( true );
	} );

	it( 'holds a view that has neither piece', () => {
		page( 'guide', 'presets' );
		expect( drawn( {} as Shown ) ).toBe( true );
	} );

	it( 'reads the builder, not the rest of the page', () => {
		page();
		const outside = document.createElement( 'template' );
		outside.dataset.cbuildLeft = 'guide';
		document.body.append( outside );
		expect( drawn( view( true, true ) ) ).toBe( true );
	} );

	it( 'holds every view before the builder is found', () => {
		rooted( null );
		const outside = document.createElement( 'template' );
		outside.dataset.cbuildLeft = 'guide';
		document.body.append( outside );
		expect( drawn( view( true, true ) ) ).toBe( true );
	} );
} );
