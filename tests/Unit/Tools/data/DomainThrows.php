<?php
/**
 * What DomainThrowsRuleTest analyses: a domain class's throws.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Probe;

use CreativeBranding\SkateboardBuilder\Domain\Spec\InvalidSpec;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;
use InvalidArgumentException as Bad;

/**
 * Throws the domain's own exception, and PHP's under an alias, as gate 12 once let by.
 */
final class DomainThrows {

	/**
	 * The domain's own, then PHP's through an alias.
	 *
	 * @param bool $own Which.
	 */
	public function refuses( bool $own ): never {
		if ( $own ) {
			throw InvalidSpec::because( SpecError::WrongKind, 'width' );
		}
		throw new Bad( 'x' );
	}
}
