<?php
/**
 * The plugin's Site Health results, as the Overview lists them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Service\Health;
use WP_Site_Health;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4074): the plugin's direct tests, those Site Health's page runs as it loads, read from WordPress's own
 * list (`WP_Site_Health::get_tests()`, wp-admin/includes/class-wp-site-health.php:2850, its filter at :3045 in
 * WordPress 7.2) and run as that page runs them. The tests Site Health asks for over REST, the Catalogue check's and the
 * pictures', are not run as the Overview loads; its tiles and Site Health's own page give them. A test that answers
 * with no status or label is left out.
 *
 * @since 1.14.0
 */
final class HealthRows {

	/**
	 * The statuses in the order they are listed, the ones that need the shop first.
	 */
	private const array ORDER = array( Health::CRITICAL, Health::RECOMMENDED, Health::GOOD );

	/**
	 * The results: each test's status, `critical`, `recommended` or `good`, its words for it, and its label.
	 *
	 * @since 1.14.0
	 *
	 * @return list<array{status: string, said: string, label: string}>
	 */
	public static function of(): array {
		if ( ! class_exists( WP_Site_Health::class ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
		}
		$rows = array();
		foreach ( self::direct() as $run ) {
			$result = $run();
			$status = is_array( $result ) ? ( $result['status'] ?? null ) : null;
			$label  = is_array( $result ) ? ( $result['label'] ?? null ) : null;
			if ( in_array( $status, self::ORDER, true ) && is_string( $label ) && '' !== $label ) {
				$rows[] = array(
					'status' => $status,
					'said'   => self::said( $status ),
					'label'  => wp_strip_all_tags( $label ),
				);
			}
		}
		usort( $rows, static fn( array $a, array $b ): int => array_search( $a['status'], self::ORDER, true ) <=> array_search( $b['status'], self::ORDER, true ) );
		return $rows;
	}

	/**
	 * The plugin's tests that run as Site Health's page loads: each one's callable, where the tests over REST carry
	 * their route's address, a string.
	 *
	 * @return list<callable>
	 */
	private static function direct(): array {
		$found = array();
		foreach ( WP_Site_Health::get_tests() as $kind ) {
			foreach ( is_array( $kind ) ? $kind : array() as $id => $test ) {
				$run = is_string( $id ) && str_starts_with( $id, 'cbuild_' ) && is_array( $test ) ? ( $test['test'] ?? null ) : null;
				if ( is_callable( $run ) && ! is_string( $run ) ) {
					$found[] = $run;
				}
			}
		}
		return $found;
	}

	/**
	 * A status in words.
	 *
	 * @param string $status The status.
	 */
	private static function said( string $status ): string {
		return match ( $status ) {
			Health::CRITICAL    => _x( 'Critical', 'a Site Health result', 'creative-skateboard-builder' ),
			Health::RECOMMENDED => _x( 'Should be improved', 'a Site Health result', 'creative-skateboard-builder' ),
			default       => _x( 'Good', 'a Site Health result', 'creative-skateboard-builder' ),
		};
	}
}
