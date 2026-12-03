import { describe, expect, it, vi } from 'vitest';
import { buttons } from '../../assets/src/admin/form/buttons';

type Element = {
	type: unknown;
	props: Record< string, unknown >;
	children: unknown[];
};

/**
 * The row's two buttons.
 *
 * @param row The row.
 */
function both( row: unknown ): [ Element, Element ] {
	const { children } = row as Element;
	return children as [ Element, Element ];
}

// M17's cohesion review, C-101: a modal's Cancel and answer, written once for the kit's four modals.
describe( "a modal's buttons", () => {
	it( 'are the list buttons row: the button that leaves, then the one that answers', () => {
		const leave = vi.fn();
		const answer = vi.fn();
		const row = buttons(
			{ words: 'Keep it', onClick: leave },
			{ words: 'Delete', onClick: answer }
		) as unknown as Element;
		expect( row.type ).toBe( 'div' );
		expect( row.props ).toEqual( {
			className: 'cbuild-form__list-buttons',
		} );
		const [ cancel, confirm ] = both( row );
		expect( cancel.type ).toBe( 'Button' );
		expect( cancel.props ).toEqual( {
			variant: 'tertiary',
			onClick: leave,
		} );
		expect( cancel.children ).toEqual( [ 'Keep it' ] );
		expect( confirm.type ).toBe( 'Button' );
		expect( confirm.props ).toEqual( {
			variant: 'primary',
			onClick: answer,
		} );
		expect( confirm.children ).toEqual( [ 'Delete' ] );
	} );

	it( "sends the modal's form where the answer does nothing of its own, and says a destructive one", () => {
		const [ , submits ] = both(
			buttons(
				{ words: 'Cancel', onClick: undefined },
				{ words: 'Done' }
			)
		);
		expect( submits.props ).toEqual( {
			variant: 'primary',
			type: 'submit',
		} );
		const [ , destroys ] = both(
			buttons(
				{ words: 'Cancel', onClick: undefined },
				{ words: 'Delete', onClick: () => {}, destructive: true }
			)
		);
		expect( destroys.props.isDestructive ).toBe( true );
		expect( destroys.props.type ).toBeUndefined();
	} );

	it( 'keeps focus where it is on a press of the leaving button, only where asked', () => {
		const [ holds ] = both(
			buttons(
				{ words: 'Cancel', onClick: () => {}, holdsFocus: true },
				{ words: 'Add chart' }
			)
		);
		const press = new MouseEvent( 'mousedown', { cancelable: true } );
		( holds.props.onMouseDown as ( event: MouseEvent ) => void )( press );
		expect( press.defaultPrevented ).toBe( true );
		const [ lets ] = both(
			buttons(
				{ words: 'Cancel', onClick: () => {}, holdsFocus: false },
				{ words: 'Add chart' }
			)
		);
		expect( lets.props ).not.toHaveProperty( 'onMouseDown' );
	} );
} );
