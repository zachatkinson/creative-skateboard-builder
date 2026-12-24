<?php
/**
 * The rules the Build tab sets.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rules the tab sets: the domain's fit rules in their order, where `Rules` and `Refusals` wrote r1 to r6 by hand
 * (the 1.14.0 audit's ADM-204, D-4149). A class of its own, since a class the previous release shipped takes no new
 * static method (D-1351).
 *
 * @since 1.14.0
 */
final class RuleKeys {

	/**
	 * Each rule's key.
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array_map( static fn( RuleId $rule ): string => $rule->value, RuleId::fit() );
	}
}
