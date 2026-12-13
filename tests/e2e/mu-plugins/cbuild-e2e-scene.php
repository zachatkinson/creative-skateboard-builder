<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e scene
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: with the cookie cbuild_e2e_scene, a builder view with no scene gets the scene contract's fixture (tests/js/support/scene.json, the one file the unit tests read too, ALL-M-4), with the deck's graphic, a printed grip from the layer images and black-shielded bearings, so the 3D view's browser tests draw the same board on every run. The cookie's value `pinned` answers `cbuild_scene` with the fixture, for the visual tests. The value `faces` is `pinned` with the wheels' faces from a photo (fixtures/layers/wheel-face.jpg, M15), and `cdn` is `pinned` with the deck's graphic on another host: the address in the cookie cbuild_e2e_cdn, or https://cdn.cbuild.test, which the browser test answers (F54). The cookie's value `wheels` gives the fixture other wheels, 4 mm larger, for the test that a part's change swaps that part alone. Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

if ( isset( $_COOKIE['cbuild_e2e_scene'] ) ) {
	$cbuild_e2e_scene = static function (): array {
		$scene = json_decode( (string) file_get_contents( WP_CONTENT_DIR . '/plugins/creative-skateboard-builder/tests/js/support/scene.json' ), true );
		// The deck's graphic and the grip's sheet from the layer images beside it, on the shop's own origin.
		$layers                           = content_url( 'plugins/creative-skateboard-builder/tests/e2e/fixtures/layers/' );
		$scene['deck']['texture']['bottom'] = $layers . 'deck-8.0-31.5.png';
		$scene['grip']                      = array(
			'part'    => 9001,
			'texture' => $layers . 'grip-sheet-printed.png',
		);
		// Black-shielded bearings in the wheels' seats, so the visual tests' pictures hold the shields (D-2136).
		$scene['bearings'] = array(
			'part'   => 9002,
			'color'  => '#1d1e22',
			'finish' => 'black',
		);
		if ( 'faces' === $_COOKIE['cbuild_e2e_scene'] ) {
			// M15: the wheels' faces from a photo of one wheel, face-on on white, its box as WheelFace reads it.
			$scene['wheels']['face']  = array(
				'url'  => $layers . 'wheel-face.jpg',
				'x'    => 573,
				'y'    => 573,
				'size' => 8854,
			);
			$scene['wheels']['color'] = '#d62834';
		}
		if ( 'cdn' === $_COOKIE['cbuild_e2e_scene'] ) {
			// F54: the deck's graphic on another host, as an image CDN puts the uploads: the address the browser test
			// names in the cookie cbuild_e2e_cdn, or a host its route answers.
			$cbuild_e2e_cdn                     = isset( $_COOKIE['cbuild_e2e_cdn'] ) ? esc_url_raw( wp_unslash( $_COOKIE['cbuild_e2e_cdn'] ) ) : '';
			$scene['deck']['texture']['bottom'] = '' !== $cbuild_e2e_cdn ? $cbuild_e2e_cdn : 'https://cdn.cbuild.test/layers/deck-8.0-31.5.png';
		}
		if ( 'wheels' === $_COOKIE['cbuild_e2e_scene'] ) {
			$scene['wheels']['part']     += 1;
			$scene['wheels']['diameter'] += 4000;
		}
		return $scene;
	};
	if ( in_array( $_COOKIE['cbuild_e2e_scene'], array( 'pinned', 'faces', 'cdn' ), true ) ) {
		// The visual tests' board: the fixture in place of the server's scene, answered as a plugin would answer
		// cbuild_scene, so their pictures stay the same whatever the kit's parts measure.
		add_filter( 'cbuild_scene', $cbuild_e2e_scene, 99 );
	}
	add_filter(
		'rest_post_dispatch',
		static function ( $response ) use ( $cbuild_e2e_scene ) {
			$data = $response instanceof WP_REST_Response ? $response->get_data() : null;
			if ( is_array( $data ) && isset( $data['view'] ) && is_array( $data['view'] ) && ! isset( $data['view']['scene'] ) ) {
				$data['view']['scene'] = $cbuild_e2e_scene();
				$response->set_data( $data );
			}
			return $response;
		}
	);
	add_action(
		'template_redirect',
		static function () use ( $cbuild_e2e_scene ) {
			wp_interactivity_state( 'creative-skateboard-builder', array( 'view' => array( 'scene' => $cbuild_e2e_scene() ) ) );
		}
	);
}
