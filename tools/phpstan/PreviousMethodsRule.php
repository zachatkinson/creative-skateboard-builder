<?php
/**
 * PHPStan: no method call reaches a method the previous release's class lacks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * D-1352, the instance half of D-1351. A request that began on the previous release holds that release's copy of each
 * class it loaded before the files were replaced, so an object it built is the old class's. This release's code that
 * calls a method on a value typed as one of the previous release's classes or interfaces, where that class lacks the
 * method, stops with "Call to undefined method". `members.json` holds each class the previous release declared, with
 * its methods; the boot-only classes, with their proofs, are in `boot-only.json`, which `PreviousMembersTest` reads too.
 *
 * @implements Rule<Node\Expr>
 */
final class PreviousMethodsRule implements Rule {

	public const RULE = 'A release adds no method that its code calls on an object of a class the previous release shipped; the method goes on a new class, named for its one job (docs/STANDARDS.md, D-1351, D-1352).';

	private const PLUGIN = 'creativebranding\\skateboardbuilder\\';

	/**
	 * Each class the previous release declared, lower case, with its methods, lower case.
	 *
	 * @var array<string, list<string>>
	 */
	private array $previous = array();

	/**
	 * The boot-only classes, lower case.
	 *
	 * @var array<string, true>
	 */
	private array $boot = array();

	/**
	 * The previous release's classes it never loads before the update swaps the files, lower case: a request meets this
	 * release's class of the name, so a method new to it is safe (`never-loaded.json`, held by the measure of
	 * `tools/upgrade/loaded-check.php`).
	 *
	 * @var array<string, true>
	 */
	private array $never = array();

	/**
	 * The calls still to move, as `Class::method`, lower case, until the commits that move them land.
	 *
	 * @var array<string, true>
	 */
	private array $owed = array();

	/**
	 * Reads the lists.
	 *
	 * @param string $members  The path of `members.json`.
	 * @param string $bootOnly    The path of `boot-only.json`.
	 * @param string $neverLoaded The path of `never-loaded.json`; empty for none.
	 * @param string $owed        The path of the calls still to move, a JSON list; empty for none.
	 */
	public function __construct( string $members, string $bootOnly, string $neverLoaded = '', string $owed = '' ) {
		foreach ( '' === $owed ? array() : self::json( $owed ) as $call ) {
			$this->owed[ strtolower( is_string( $call ) ? $call : '' ) ] = true;
		}
		foreach ( self::json( $members ) as $class => $found ) {
			$methods = is_array( $found ) && is_array( $found['methods'] ?? null ) ? $found['methods'] : array();
			$this->previous[ strtolower( (string) $class ) ] = array_values( array_map( static fn( mixed $name ): string => strtolower( is_string( $name ) ? $name : '' ), $methods ) );
		}
		foreach ( array_keys( self::json( $bootOnly ) ) as $class ) {
			$this->boot[ strtolower( (string) $class ) ] = true;
		}
		foreach ( array_keys( '' === $neverLoaded ? array() : self::json( $neverLoaded ) ) as $class ) {
			$this->never[ strtolower( (string) $class ) ] = true;
		}
	}

	/**
	 * The nodes it reads: expressions, of which it takes method calls.
	 */
	public function getNodeType(): string {
		return Node\Expr::class;
	}

	/**
	 * Each method the call reaches on one of the previous release's classes that lacks it.
	 *
	 * @param Node\Expr $node  The expression.
	 * @param Scope     $scope Where it is.
	 * @return list<IdentifierRuleError>
	 */
	public function processNode( Node $node, Scope $scope ): array {
		// PHPStan reads a nullsafe call as a method call too, so it is reported once.
		if ( ! $node instanceof MethodCall || ! $node->name instanceof Identifier ) {
			return array();
		}
		$from = $scope->isInClass() ? strtolower( $scope->getClassReflection()->getName() ) : '';
		if ( isset( $this->boot[ $from ] ) ) {
			return array();
		}
		$method = $node->name->toString();
		$errors = array();
		foreach ( $scope->getType( $node->var )->getObjectClassReflections() as $class ) {
			$name = strtolower( $class->getName() );
			if ( $name === $from || ! isset( $this->previous[ $name ] ) || isset( $this->never[ $name ] ) || isset( $this->owed[ $name . '::' . strtolower( $method ) ] ) || $this->had( $class, $method ) ) {
				continue;
			}
			$errors[] = RuleErrorBuilder::message( sprintf( '%s::%s() is not a method of the previous release\'s %s. %s', $class->getName(), $method, $class->getName(), self::RULE ) )
				->identifier( 'cbuild.previousMethod' )
				->build();
		}
		return $errors;
	}

	/**
	 * Whether the previous release's object of the class takes the method: the class, or one of its ancestors and
	 * interfaces the previous release had, declared it, or the method comes from outside the plugin.
	 *
	 * @param ClassReflection $type   The value's class, as this release declares it.
	 * @param string          $method The method's name.
	 */
	private function had( ClassReflection $type, string $method ): bool {
		if ( $type->hasNativeMethod( $method ) && ! str_starts_with( strtolower( $type->getNativeMethod( $method )->getDeclaringClass()->getName() ), self::PLUGIN ) ) {
			return true;
		}
		$lower = strtolower( $method );
		foreach ( array( $type->getName(), ...$type->getParentClassesNames(), ...array_keys( $type->getInterfaces() ) ) as $ancestor ) {
			if ( in_array( $lower, $this->previous[ strtolower( $ancestor ) ] ?? array(), true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A JSON file's object.
	 *
	 * @param string $path The file.
	 * @return array<array-key, mixed>
	 */
	private static function json( string $path ): array {
		$read = json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- A local file the analysis reads once.
		return is_array( $read ) ? $read : array();
	}
}
