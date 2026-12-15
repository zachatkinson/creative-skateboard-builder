<?php
/**
 * PHPStan: the domain throws its own exceptions alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\Throw_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * D-1557, gate 12's rule read through PHP's names. Every refusal in the domain is an exception of its own with a reason
 * code, so the edge never matches a message (docs/AUDIT.md: Resilience; D-062). Gate 12 of `tools/gates.sh` matches
 * `new …Exception(` in the text, which an alias (`use InvalidArgumentException as Bad;`) passes; this rule reads the
 * type of what is thrown, so any class outside the domain's namespace is refused however it is written.
 *
 * @implements Rule<Throw_>
 */
final class DomainThrowsRule implements Rule {

	public const string RULE = 'The domain throws only its own exceptions, each with a reason code (docs/AUDIT.md: Resilience, D-062, D-1557).';

	private const string DOMAIN = 'creativebranding\\skateboardbuilder\\domain\\';

	/**
	 * The nodes it reads: throws.
	 */
	public function getNodeType(): string {
		return Throw_::class;
	}

	/**
	 * Each class thrown that is not the domain's.
	 *
	 * @param Throw_ $node  The throw.
	 * @param Scope  $scope Where it is.
	 * @return list<IdentifierRuleError>
	 */
	public function processNode( Node $node, Scope $scope ): array {
		$errors = array();
		foreach ( $scope->getType( $node->expr )->getObjectClassNames() as $class ) {
			if ( str_starts_with( strtolower( $class ), self::DOMAIN ) ) {
				continue;
			}
			$errors[] = RuleErrorBuilder::message( sprintf( '%s is thrown in the domain. %s', $class, self::RULE ) )
				->identifier( 'cbuild.domainThrow' )
				->build();
		}
		return $errors;
	}
}
