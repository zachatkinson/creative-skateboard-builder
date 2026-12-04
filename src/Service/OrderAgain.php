<?php
/**
 * Order again's builds, put back whole or not at all.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What WooCommerce's Order again does to a build's lines, once it has put back what it would (D-137, D-1222): each
 * part's line is matched to its kit's line by the past build both came from, the builds that are not whole are taken
 * out, and the shopper is told of each once. The hooks read the cart's lines into what is asked here and write back
 * what is answered; this holds the rule (the 1.7.0 release audit's COH-4).
 *
 * @since 1.7.0
 */
final class OrderAgain {

	/**
	 * The past builds refused while WooCommerce filled the cart, each told already, by themselves.
	 *
	 * @var array<string, string>
	 */
	private array $refused = array();

	/**
	 * A past build was refused, and the shopper told so.
	 *
	 * @since 1.7.0
	 *
	 * @param string $build The order's identifier of the build.
	 */
	public function refuse( string $build ): void {
		$this->refused[ $build ] = $build;
	}

	/**
	 * The lines put back, judged: which are taken out, which kits' lines the shopper is told of by name, whether a
	 * build without one is told of, and each kept line's ties.
	 *
	 * @since 1.7.0
	 *
	 * @param array<string, array{again: string, build: Build|null, slot: string}> $put By cart key: the past build each
	 *                                                                                    line came from, a kit's line's
	 *                                                                                    build, and a part's slot.
	 * @return array{dropped: list<string>, named: list<string>, unnamed: bool, parents: array<string, string>, children: array<string, list<string>>}
	 *         `named` holds the cart keys of the kits' lines taken out; `unnamed` says a build of no kit line was;
	 *         `parents` ties each part's line kept to its kit's, and `children` each kit's line kept to its parts'.
	 */
	public function whole( array $put ): array {
		$kits = array();
		foreach ( $put as $key => $line ) {
			if ( null !== $line['build'] ) {
				$kits[ $line['again'] ] = $key;
			}
		}
		$lines = array();
		foreach ( $put as $key => $line ) {
			$lines[ $key ] = array(
				'build'  => $line['build'],
				'parent' => null === $line['build'] ? ( $kits[ $line['again'] ] ?? '' ) : '',
				'slot'   => $line['slot'],
			);
		}
		$whole   = BuildAgain::whole( $lines );
		$named   = array();
		$unnamed = false;
		foreach ( $whole['dropped'] as $key ) {
			if ( null !== $lines[ $key ]['build'] ) {
				$named[] = $key;
			} elseif ( '' === $lines[ $key ]['parent'] && ! isset( $this->refused[ $put[ $key ]['again'] ] ) ) {
				$unnamed = true;
			}
			unset( $lines[ $key ] );
		}
		$parents = array();
		foreach ( $lines as $key => $line ) {
			if ( null === $line['build'] ) {
				$parents[ $key ] = $line['parent'];
			}
		}
		return array(
			'dropped'  => $whole['dropped'],
			'named'    => $named,
			'unnamed'  => $unnamed,
			'parents'  => $parents,
			'children' => $whole['children'],
		);
	}
}
