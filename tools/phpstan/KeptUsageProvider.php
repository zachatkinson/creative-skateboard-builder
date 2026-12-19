<?php
/**
 * ShipMonk's dead-code detector: the members a template, WP-CLI, the docs or the previous release name count as used.
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tools\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\TrinaryLogic;
use ShipMonk\PHPStan\DeadCode\Enum\AccessType;
use ShipMonk\PHPStan\DeadCode\Graph\ClassConstantRef;
use ShipMonk\PHPStan\DeadCode\Graph\ClassConstantUsage;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMemberUsage;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodRef;
use ShipMonk\PHPStan\DeadCode\Graph\ClassMethodUsage;
use ShipMonk\PHPStan\DeadCode\Graph\ClassPropertyRef;
use ShipMonk\PHPStan\DeadCode\Graph\ClassPropertyUsage;
use ShipMonk\PHPStan\DeadCode\Graph\UsageOrigin;
use ShipMonk\PHPStan\DeadCode\Provider\MemberUsageProvider;
use ShipMonk\PHPStan\DeadCode\Provider\VirtualUsageData;

/**
 * D-3743. While a class is analysed, each of its members that `KeptNames` holds counts as used, with the file that
 * names it as the note. Nothing else counts: the detector's `@api` provider is off.
 */
final class KeptUsageProvider implements MemberUsageProvider {

	/**
	 * Constructor.
	 *
	 * @param KeptNames $names The lists.
	 */
	public function __construct( private readonly KeptNames $names ) {}

	/**
	 * @param Node  $node  The node.
	 * @param Scope $scope The scope.
	 * @return list<ClassMemberUsage>
	 */
	public function getUsages( Node $node, Scope $scope ): array {
		if ( ! $node instanceof InClassNode ) {
			return array();
		}
		$class  = $node->getClassReflection();
		$name   = $class->getName();
		$usages = array();
		$kept   = $this->names->methodsOf( $name );
		foreach ( $this->names->anywhere() as $method => $source ) {
			$kept[ $method ] ??= $source;
		}
		foreach ( $kept as $method => $source ) {
			if ( $class->hasNativeMethod( $method ) ) {
				$real     = $class->getNativeMethod( $method )->getName();
				$usages[] = new ClassMethodUsage( $this->origin( $source ), new ClassMethodRef( $name, $real, false ) );
			}
		}
		foreach ( $this->names->constantsOf( $name ) as $constant => $source ) {
			if ( $class->hasConstant( $constant ) ) {
				$usages[] = new ClassConstantUsage( $this->origin( $source ), new ClassConstantRef( $name, $constant, false, TrinaryLogic::createNo() ) );
			}
		}
		$built = $this->names->builtWith( $name );
		if ( $built > 0 && $class->hasConstructor() ) {
			// A property the previous release fills with a constructor argument stays, though nothing here reads it.
			foreach ( array_slice( $class->getConstructor()->getOnlyVariant()->getParameters(), 0, $built ) as $parameter ) {
				if ( $class->hasNativeProperty( $parameter->getName() ) ) {
					$usages[] = new ClassPropertyUsage( $this->origin( 'tests/Fixtures/previous-release/constructions.json' ), new ClassPropertyRef( $name, $parameter->getName(), false ), AccessType::READ );
				}
			}
		}
		return $usages;
	}

	/**
	 * Where a usage comes from.
	 *
	 * @param string $source The file that names the member.
	 */
	private function origin( string $source ): UsageOrigin {
		return UsageOrigin::createVirtual( $this, VirtualUsageData::withNote( 'Named by ' . $source ) );
	}
}
