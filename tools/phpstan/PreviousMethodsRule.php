<?php
/**
 * PHPStan: no method call reaches a method the previous release's class lacks.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodCallableNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\UnionType;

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

	public const string RULE = 'A release adds no method that its code calls on an object of a class the previous release shipped; the method goes on a new class, named for its one job (docs/STANDARDS.md, D-1351, D-1352).';

	private const string PLUGIN = 'creativebranding\\skateboardbuilder\\';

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
	 * Reads the lists.
	 *
	 * @param string $members  The path of `members.json`.
	 * @param string $bootOnly    The path of `boot-only.json`.
	 * @param string $neverLoaded The path of `never-loaded.json`; empty for none.
	 */
	public function __construct( string $members, string $bootOnly, string $neverLoaded = '' ) {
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
	 * Each method the expression reaches on one of the previous release's classes that lacks it: a call, a first-class
	 * callable (`$x->m( ... )`) or a callback array (`array( $x, 'm' )`), which runs later as a call on the same object
	 * (D-1560).
	 *
	 * @param Node\Expr $node  The expression.
	 * @param Scope     $scope Where it is.
	 * @return list<IdentifierRuleError>
	 */
	public function processNode( Node $node, Scope $scope ): array {
		$from = $scope->isInClass() ? strtolower( $scope->getClassReflection()->getName() ) : '';
		if ( isset( $this->boot[ $from ] ) ) {
			return array();
		}
		// PHPStan reads a nullsafe call as a method call too, so it is reported once.
		$call = $node instanceof MethodCallableNode ? $node->getOriginalNode() : $node;
		if ( $call instanceof MethodCall && $call->name instanceof Identifier ) {
			return $this->reached( $scope->getType( $call->var ), $call->name->toString(), $from );
		}
		if ( ! $node instanceof Array_ || 2 !== count( $node->items ) ) {
			return array();
		}
		$errors = array();
		foreach ( $scope->getType( $node )->getConstantArrays() as $callback ) {
			foreach ( $callback->findTypeAndMethodNames() as $named ) {
				if ( ! $named->isUnknown() ) {
					$errors = array_merge( $errors, $this->reached( $named->getType(), $named->getMethod(), $from ) );
				}
			}
		}
		return $errors;
	}

	/**
	 * Each of the previous release's classes a value may be that lacks the method.
	 *
	 * @param Type   $type   The value's type.
	 * @param string $method The method's name.
	 * @param string $from   The class the code is in, lower case, or ''.
	 * @return list<IdentifierRuleError>
	 */
	private function reached( Type $type, string $method, string $from ): array {
		$errors = array();
		foreach ( $type instanceof UnionType ? $type->getTypes() : array( $type ) as $one ) {
			$errors = array_merge( $errors, $this->lacking( $one->getObjectClassReflections(), $method, $from ) );
		}
		return $errors;
	}

	/**
	 * Each of the previous release's classes that one value is of and that lacks the method; none where the value is
	 * known to be of a class that has it and that the previous release's object can't lack it on. A value narrowed
	 * with `instanceof` to an interface new in this release is of every class listed at once, and an object the
	 * previous release built is none of an interface it did not have, so the call never reaches it (the cohesion
	 * review's P-17, D-3026).
	 *
	 * @param list<ClassReflection> $classes The classes the value is of, all at once.
	 * @param string                $method  The method's name.
	 * @param string                $from    The class the code is in, lower case, or ''.
	 * @return list<IdentifierRuleError>
	 */
	private function lacking( array $classes, string $method, string $from ): array {
		foreach ( $classes as $class ) {
			if ( $class->hasNativeMethod( $method ) && ( ! isset( $this->previous[ strtolower( $class->getName() ) ] ) || $this->had( $class, $method ) ) ) {
				return array();
			}
		}
		$errors = array();
		foreach ( $classes as $class ) {
			$name = strtolower( $class->getName() );
			if ( $name === $from || ! isset( $this->previous[ $name ] ) || isset( $this->never[ $name ] ) || $this->had( $class, $method ) ) {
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
	 * A JSON file's object. A file missing, unreadable or not a JSON object stops the analysis: an empty map passed
	 * every call (the 1.9.0 audit's ALL-H2-9, D-2430).
	 *
	 * @param string $path The file.
	 * @return array<array-key, mixed>
	 *
	 * @throws \RuntimeException When the file cannot be read as a JSON object.
	 */
	private static function json( string $path ): array {
		$text = is_readable( $path ) ? file_get_contents( $path ) : false; // phpcs:ignore WordPressVIPMinimum.Performance.FetchingRemoteData.FileGetContentsUnknown -- A local file the analysis reads once.
		$read = false === $text ? null : json_decode( $text, true );
		if ( ! is_array( $read ) ) {
			throw new \RuntimeException( sprintf( 'PreviousMethodsRule cannot read %s as a JSON object: rebuild it with php tools/upgrade/calls.php (D-1450), or restore it.', $path ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A message for the analysis's console.
		}
		return $read;
	}
}
