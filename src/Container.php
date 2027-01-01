<?php
/**
 * Service container.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder;

use Closure;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use ReflectionClass;
use ReflectionNamedType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds each of the plugin's services once and hands it out. Hand-written, no magic: constructor arguments are
 * resolved by class name, scalars take their default, ports are bound to their adapters, and the few services that
 * need more than that are built by their layer's factories. What it builds from is in `src/Wiring/`, one list a
 * concern, read once a request (S2-2, D-1113).
 */
final class Container {

	/**
	 * Built instances by class name.
	 *
	 * @var array<string, object>
	 */
	private array $instances = array();

	/**
	 * The Hookable classes this container builds, in registration order, each with its scopes.
	 *
	 * @var array<class-string<Hookable>, list<Scope>>
	 */
	private array $hookableClasses;

	/**
	 * The Hookable classes already handed out, each under its own name.
	 *
	 * @var array<class-string<Hookable>, class-string<Hookable>>
	 */
	private array $handedOut = array();

	/**
	 * The lists, read at the first build, each once a request: in 1.6.0 each build made every list's closures again.
	 * All are read at once, so a request that is updating the plugin builds from the lists of the release it began with.
	 *
	 * @var array{bindings: array<class-string, class-string>, factories: array<class-string, callable(Container): object>, additions: array<class-string, callable(object, Container): object>}|null
	 */
	private ?array $lists = null;

	/**
	 * Constructor.
	 *
	 * @since 0.1.0
	 *
	 * @param array<class-string<Hookable>, list<Scope>>|null $hookableClasses The Hookable classes and their scopes, for tests; the plugin's own when null.
	 */
	public function __construct( ?array $hookableClasses = null ) {
		$this->hookableClasses = $hookableClasses ?? self::hookableClasses();
	}

	/**
	 * Port to adapter. `tools/upgrade/graph.php` asks a previous release's container for each key, by this name.
	 *
	 * @return array<class-string, class-string>
	 */
	private static function bindings(): array {
		return Wiring\Bindings::of();
	}

	/**
	 * Services built by hand: each layer's factories, one class a layer. `tools/upgrade/graph.php` asks a previous
	 * release's container for each key, by this name.
	 *
	 * @return array<class-string, callable(Container): object>
	 */
	private static function factories(): array {
		return array_merge( Wiring\InstallWiring::of(), Wiring\AdminWiring::of(), Wiring\RouteWiring::of(), Wiring\HooksWiring::of(), Wiring\CartWiring::of(), Wiring\OrderWiring::of(), Wiring\FrontWiring::of(), Wiring\ServiceWiring::of() );
	}

	/**
	 * Hookable classes in registration order, each with its scopes. `tools/upgrade/graph.php` asks a previous release's
	 * container for each key, by this name.
	 *
	 * @return array<class-string<Hookable>, list<Scope>>
	 */
	private static function hookableClasses(): array {
		return Wiring\Hookables::of();
	}

	/**
	 * Get (building on first use) a service.
	 *
	 * @since 0.1.0
	 *
	 * @template T of object
	 * @param class-string<T> $id Service class or interface.
	 * @return T
	 */
	public function get( string $id ) {
		/** @var T $instance */
		$instance = $this->resolve( $id );
		return $instance;
	}

	/**
	 * A service built when it is first asked for, for a constructor that takes it as a closure.
	 *
	 * @since 1.7.0
	 *
	 * @template T of object
	 * @param class-string<T> $id Service class or interface.
	 * @return Closure(): T
	 */
	public function lazy( string $id ): Closure {
		return fn(): object => $this->get( $id );
	}

	/**
	 * Get (building on first use) a service, untyped.
	 *
	 * @since 0.1.0
	 *
	 * @param string $id Service class or interface.
	 */
	public function resolve( string $id ): object {
		if ( ! isset( $this->instances[ $id ] ) ) {
			$this->instances[ $id ] = $this->build( $id );
		}
		return $this->instances[ $id ];
	}

	/**
	 * Replace a service, for tests. Not part of the public API: another plugin changes behaviour through the hooks in
	 * docs/HOOKS.md.
	 *
	 * @since 0.1.0
	 * @api The tests' seam (`tools/test-seams-allowed.txt`, D-4282): the integration suite replaces services through it;
	 *      nothing of the plugin calls it, nor 1.15.0's code, whose `set()` calls are on the shopper's session (D-4281).
	 *
	 * @param string $id       Service class or interface.
	 * @param object $instance Replacement.
	 */
	public function set( string $id, object $instance ): void {
		$this->instances[ $id ] = $instance;
	}

	/**
	 * Whether a service has been built or set.
	 *
	 * @since 0.1.0
	 * @api The tests' seam (`tools/test-seams-allowed.txt`, D-4282): `ContainerTest` reads through it that a service is
	 *      built only when asked; nothing of the plugin calls it, nor 1.15.0's code, whose `has()` calls are on a
	 *      document's fields (D-4281).
	 *
	 * @param string $id Service class or interface.
	 */
	public function has( string $id ): bool {
		return isset( $this->instances[ $id ] );
	}

	/**
	 * The classes that attach hooks in any of the scopes given, built and ready, in registration order. Each is handed
	 * out once, so a Hookable with two scopes is not registered twice when a request turns out to be in both. One
	 * with no scope the request is in is never built.
	 *
	 * @since 0.3.0
	 *
	 * @param Scope ...$scopes The scopes the request is in.
	 * @return list<Hookable>
	 */
	public function hookablesFor( Scope ...$scopes ): array {
		$out = array();
		foreach ( $this->hookableClasses as $id => $fires ) {
			if ( isset( $this->handedOut[ $id ] ) || array() === array_intersect( array_column( $fires, 'name' ), array_column( $scopes, 'name' ) ) ) {
				continue;
			}
			$this->handedOut[ $id ] = $id;
			$out[]                  = $this->get( $id );
		}
		return $out;
	}

	/**
	 * Build one service with its constructor dependencies resolved from this container, then given what later
	 * releases add to it (D-208).
	 *
	 * @param string $id Service class or interface.
	 * @throws PluginException When the class or a constructor argument can't be resolved.
	 */
	private function build( string $id ): object {
		$this->lists ??= array(
			'bindings'  => self::bindings(),
			'factories' => self::factories(),
			'additions' => Wiring\Additions::of(),
		);
		$factory       = $this->lists['factories'][ $id ] ?? null;
		$service       = null === $factory ? $this->construct( $this->lists['bindings'][ $id ] ?? $id ) : $factory( $this );
		// A factory that answers with a service already built, one object under two ports, hands it on as it is: it
		// was given its additions when it was built, and a second round would make a copy (D-1823).
		if ( null !== $factory && in_array( $service, $this->instances, true ) ) {
			return $service;
		}
		$add = $this->lists['additions'][ $service::class ] ?? null;
		return null === $add ? $service : $add( $service, $this );
	}

	/**
	 * A class built by its constructor, each argument typed with a class resolved from this container.
	 *
	 * @param string $named The class, or an interface with no binding.
	 * @throws PluginException When it cannot be built.
	 */
	private function construct( string $named ): object {
		if ( ! class_exists( $named ) && ! interface_exists( $named ) ) {
			throw new PluginException( esc_html( sprintf( 'Unknown service %s.', $named ) ) );
		}
		$reflection = new ReflectionClass( $named );
		if ( ! $reflection->isInstantiable() ) {
			throw new PluginException( esc_html( sprintf( 'Service %s is not instantiable and has no binding.', $named ) ) );
		}
		$constructor = $reflection->getConstructor();
		if ( null === $constructor ) {
			return new $named();
		}
		$args = array();
		foreach ( $constructor->getParameters() as $parameter ) {
			$type = $parameter->getType();
			if ( $type instanceof ReflectionNamedType && ! $type->isBuiltin() ) {
				/** @var class-string $dependency */
				$dependency = $type->getName();
				$args[]     = $this->resolve( $dependency );
				continue;
			}
			if ( $parameter->isDefaultValueAvailable() ) {
				$args[] = $parameter->getDefaultValue();
				continue;
			}
			throw new PluginException( esc_html( sprintf( 'Cannot resolve parameter $%s of %s.', $parameter->getName(), $named ) ) );
		}
		return $reflection->newInstanceArgs( $args );
	}
}
