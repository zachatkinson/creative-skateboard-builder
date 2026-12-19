/**
 * The builder's layout specs' shared helpers: the steps they open at each width, and a measure of what scrolls sideways.
 */
import { Page } from './test';
import { id, linkTo } from './builder';

// Three of the builder's pages: the deck step, the deck step at a width, and the wheels step with a deck and trucks.
export const threeSteps = () => [
	linkTo( { step: 'deck' } ),
	linkTo( { step: 'deck', _width: '8in' } ),
	linkTo( {
		deck: id( 'builder-test-deck-8-0' ),
		trucks: id( 'builder-test-trucks-139' ),
		step: 'wheels',
	} ),
];

/**
 * Whether anything in the builder is wider than the builder, or than the page.
 *
 * @param page The page.
 */
export const overflows = ( page: Page ) =>
	page.locator( '.cbuild' ).evaluate( ( root ) => {
		const wide: string[] = [];
		const edge = root.getBoundingClientRect().right + 1;
		// Inside a box that hides its overflow within the edge, nothing shows past it. Firefox gives the text of
		// a visually hidden caption its full width, though the caption clips it to a pixel.
		const clipped = ( node: Element ): boolean => {
			for (
				let up = node.parentElement;
				up && up !== root;
				up = up.parentElement
			) {
				if (
					'visible' !== getComputedStyle( up ).overflowX &&
					up.getBoundingClientRect().right <= edge
				) {
					return true;
				}
			}
			return false;
		};
		for ( const node of root.querySelectorAll< HTMLElement >( '*' ) ) {
			const box = node.getBoundingClientRect();
			if ( box.width > 0 && box.right > edge && ! clipped( node ) ) {
				wide.push( node.className || node.tagName );
			}
		}
		if ( root.scrollWidth > root.clientWidth + 1 ) {
			wide.push( 'the builder scrolls sideways' );
		}
		return wide;
	} );
