/**
 * A property a test gives the page, its window, a prototype or the navigator, put back as it was once the test has
 * finished, passed or not (ALL-L5-6, D-3453): its own descriptor where it had one, and none where it had none.
 */
import { onTestFinished } from 'vitest';

/**
 * Put a property back after the test that calls this, or the test whose beforeEach does.
 *
 * @param target What holds the property.
 * @param key    The property's name.
 */
export function putBack( target: object, key: PropertyKey ): void {
	const had = Object.getOwnPropertyDescriptor( target, key );
	onTestFinished( () => {
		if ( had ) {
			Object.defineProperty( target, key, had );
		} else {
			Reflect.deleteProperty( target, key );
		}
	} );
}
