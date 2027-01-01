<?php
/**
 * PHPStan: an `@api` tag stands only where a list names the member.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * D-3743. ShipMonk's `@api` provider counts every tagged member used, so a tag no one checks hides dead code. That
 * provider is off; a member keeps its tag only when `KeptNames` holds it: a template, the docs, the API snapshot,
 * WP-CLI's command list or the previous release's reaches name it. A tagged class or property is held when its class
 * is named at all.
 *
 * @implements Rule<InClassNode>
 */
final class KeptApiRule implements Rule {

	/**
	 * Constructor.
	 *
	 * @param KeptNames $names The lists.
	 */
	public function __construct( private readonly KeptNames $names ) {}

	/**
	 * The node it reads.
	 */
	public function getNodeType(): string {
		return InClassNode::class;
	}

	/**
	 * @param Node  $node  The class.
	 * @param Scope $scope The scope.
	 * @return list<IdentifierRuleError>
	 */
	public function processNode( Node $node, Scope $scope ): array {
		if ( ! $node instanceof InClassNode ) {
			return array();
		}
		$class    = $node->getClassReflection();
		$name     = $class->getName();
		$methods  = $this->names->methodsOf( $name );
		$any      = $this->names->anywhere();
		$errors   = array();
		$tagged   = static fn( ?string $doc ): bool => null !== $doc && str_contains( $doc, '@api' );
		$unnamed  = static fn( string $what, int $line ): IdentifierRuleError => RuleErrorBuilder::message( $what . ' says @api, and no template, docs/HOOKS.md, the API snapshot, the previous release (tests/Fixtures/previous-release) or the seams list (tools/test-seams-allowed.txt, D-4282) names it: remove the tag, and the member if nothing calls it (D-3743).' )->identifier( 'cbuild.apiUnnamed' )->line( $line )->build();
		$declared = $class->getNativeReflection()->getName() === $name;
		if ( $declared && $tagged( self::doc( $class->getNativeReflection() ) ) && ! $this->names->names( $name ) ) {
			$errors[] = $unnamed( 'Class ' . $name, (int) $class->getNativeReflection()->getStartLine() );
		}
		foreach ( $class->getNativeReflection()->getMethods() as $method ) {
			if ( $method->getDeclaringClass()->getName() !== $name || ! $tagged( self::doc( $method ) ) ) {
				continue;
			}
			$key = strtolower( $method->getName() );
			if ( ! isset( $methods[ $key ] ) && ! isset( $any[ $key ] ) ) {
				$errors[] = $unnamed( $name . '::' . $method->getName() . '()', (int) $method->getStartLine() );
			}
		}
		foreach ( $class->getNativeReflection()->getReflectionConstants() as $constant ) {
			if ( $constant->getDeclaringClass()->getName() === $name && $tagged( self::doc( $constant ) ) && ! isset( $this->names->constantsOf( $name )[ $constant->getName() ] ) ) {
				$errors[] = $unnamed( $name . '::' . $constant->getName(), (int) $class->getNativeReflection()->getStartLine() );
			}
		}
		foreach ( $class->getNativeReflection()->getProperties() as $property ) {
			if ( $property->getDeclaringClass()->getName() === $name && $tagged( self::doc( $property ) ) && ! $this->names->names( $name ) ) {
				$errors[] = $unnamed( $name . '::$' . $property->getName(), (int) $class->getNativeReflection()->getStartLine() );
			}
		}
		return $errors;
	}

	/**
	 * A member's or a class's docblock, or null.
	 *
	 * @param \ReflectionClass<object>|\ReflectionMethod|\ReflectionClassConstant|\ReflectionProperty $of The reflection.
	 */
	private static function doc( \Reflector $of ): ?string {
		$doc = $of->getDocComment();
		return false === $doc ? null : $doc;
	}
}
