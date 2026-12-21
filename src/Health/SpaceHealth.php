<?php
/**
 * Site Health's test of the disk's free space for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceMargin;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceState;
use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Words\SpaceActionWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A direct test through `site_status_tests` (`wp-admin/includes/class-wp-site-health.php:3045`): good from twice the
 * shop's margin, recommended under it, critical once the largest file the shop takes would leave less than the
 * margin, which is when graphics are refused (D-2928). Where the host gives no
 * free space to read, it says no check is made, recommended, as core's own "Could not determine available disk space
 * for updates." (`:1871`) (D-2493, D-2549). `SiteHealth` hooks it, and the container builds it only when one of
 * the hooks runs, so no request builds it at boot.
 *
 * @since 1.10.0
 */
final class SpaceHealth {

	/**
	 * The test's identifier.
	 *
	 * @since 1.10.0
	 */
	public const string TEST = 'cbuild_graphic_space';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): DiskSpace    $space The disk's free space, built when the test runs.
	 * @param Closure(): GraphicTerms $terms The shop's margin, built when the test runs.
	 */
	public function __construct( private Closure $space, private Closure $terms ) {}

	/**
	 * Add the free space to the plugin's section of the Info tab, where the section is there: as WordPress writes a size,
	 * with the bytes for support.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $info The sections.
	 * @return mixed
	 */
	public function info( mixed $info ): mixed {
		$section = is_array( $info ) ? ( $info[ SiteHealth::SECTION ] ?? null ) : null;
		if ( ! is_array( $info ) || ! is_array( $section ) || ! is_array( $section['fields'] ?? null ) ) {
			return $info;
		}
		$free                           = ( $this->space )()->free();
		$section['fields']['freeSpace'] = array(
			'label' => __( 'Free space for graphics', 'creative-skateboard-builder' ),
			'value' => null === $free ? __( 'Could not be read', 'creative-skateboard-builder' ) : (string) size_format( $free ),
			'debug' => $free ?? 'unknown',
		);
		$info[ SiteHealth::SECTION ]    = $section;
		return $info;
	}

	/**
	 * Add the test.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $tests Site Health's tests.
	 * @return mixed
	 */
	public function tests( mixed $tests ): mixed {
		return DirectTests::add( $tests, self::TEST, __( 'Free space for shoppers\' graphics', 'creative-skateboard-builder' ), array( $this, 'space' ) );
	}

	/**
	 * The test.
	 *
	 * @since 1.10.0
	 *
	 * @return array{label: string, status: string, badge: array{label: string, color: string}, description: string, actions: string, test: string}
	 */
	public function space(): array {
		$free   = ( $this->space )()->free();
		$margin = SpaceMargin::of( ( $this->terms )()->settings() );
		// Against the most a shopper's file may take, as the upload asks (D-2928).
		$state = $margin->state( $free, ( $this->terms )()->limits()->bytes );
		return HealthResult::of(
			self::TEST,
			match ( $state ) {
				SpaceState::Good     => Health::GOOD,
				SpaceState::Critical => Health::CRITICAL,
				default              => Health::RECOMMENDED,
			},
			SpaceWords::heading( $state ),
			SpaceWords::says( $state, null === $free ? '' : (string) size_format( $free ), (string) size_format( $margin->margin ) ),
			SpaceState::Low === $state || SpaceState::Critical === $state ? esc_html( SpaceActionWords::action() ) : ''
		);
	}
}
