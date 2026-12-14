<?php
/**
 * PHPStan: the domain calls PHP's own functions and its own, nothing of WordPress's or WooCommerce's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * D-1556. `src/Domain` has no WordPress in it (CLAUDE.md: Layout). Gate 6 of `tools/gates.sh` reads the text, so a
 * name it does not list, or one written another way, passes it; this rule reads each call as PHP resolves it, through
 * the namespace, a leading backslash or a `use function` line, and refuses any function that is not PHP's own or the
 * domain's. The WordPress and WooCommerce stubs are what tell PHPStan those functions exist; here they say whose they are.
 *
 * @implements Rule<FuncCall>
 */
final class DomainFunctionsRule implements Rule {

	public const string RULE = 'The domain calls PHP\'s own functions and its own, never WordPress\'s or WooCommerce\'s: an adapter behind a port does that (CLAUDE.md: Layout, D-1556).';

	private const string DOMAIN = 'creativebranding\\skateboardbuilder\\domain\\';

	/**
	 * Takes PHPStan's reflection.
	 *
	 * @param ReflectionProvider $reflection What PHPStan knows of each function.
	 */
	public function __construct( private ReflectionProvider $reflection ) {}

	/**
	 * The nodes it reads: function calls.
	 */
	public function getNodeType(): string {
		return FuncCall::class;
	}

	/**
	 * The function the call reaches, when it is neither PHP's nor the domain's.
	 *
	 * @param FuncCall $node  The call.
	 * @param Scope    $scope Where it is.
	 * @return list<IdentifierRuleError>
	 */
	public function processNode( Node $node, Scope $scope ): array {
		// A call through a variable or a closure names no function here; PHPStan's own rules check its type.
		if ( ! $node->name instanceof Name || ! $this->reflection->hasFunction( $node->name, $scope ) ) {
			return array();
		}
		$function = $this->reflection->getFunction( $node->name, $scope );
		if ( $function->isBuiltin() || str_starts_with( strtolower( $function->getName() ), self::DOMAIN ) ) {
			return array();
		}
		return array(
			RuleErrorBuilder::message( sprintf( '%s() is not PHP\'s or the domain\'s. %s', $function->getName(), self::RULE ) )
				->identifier( 'cbuild.domainFunction' )
				->build(),
		);
	}
}
