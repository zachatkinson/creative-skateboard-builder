<?php
/**
 * Milestone 14, the 3D view (#139, D-495, D-497): the view's `three` says whether the kit offers it, and its template
 * renders only then, with every word the server's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ViewControls;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\PluginFrench;
use WC_Product_Simple;

/**
 * The 3D view's switch, its view and its template.
 */
final class ThreeViewTest extends IntegrationTestCase {

	/**
	 * The kit's slots, the deck's from a category of its own.
	 *
	 * @var array<string, mixed>
	 */
	private array $slots = array();

	/**
	 * The deck's ID.
	 */
	private int $deck = 0;

	public function set_up(): void {
		parent::set_up();
		$category    = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
		$this->slots = KitDocuments::slots();
		foreach ( $this->slots['slots'] as $at => $slot ) {
			if ( 'deck' === $slot['key'] ) {
				$this->slots['slots'][ $at ]['sources'] = array( 'categories' => array( $category ) );
			}
		}
		$deck = new WC_Product_Simple();
		$deck->set_name( 'deck 8.25' );
		$deck->set_status( 'publish' );
		$deck->set_regular_price( '65' );
		$deck->update_meta_data(
			Options::META_SPECS,
			array(
				'deck_width'   => '8.2500',
				'deck_length'  => '32.0000',
				'hole_pattern' => 'new_school',
			)
		);
		$deck->save();
		wp_set_object_terms( $deck->get_id(), array( $category ), 'product_cat' );
		$this->service( SpecIndexer::class )->index( $deck->get_id() );
		$this->deck = $deck->get_id();
	}

	public function tear_down(): void {
		remove_all_filters( 'cbuild_part_classes' );
		parent::tear_down();
	}

	/**
	 * The view of a kit with these settings.
	 *
	 * @param array<string, mixed>|null $settings The settings document's keys past its version, or null for none saved.
	 * @param array<string, string>     $sent     The build's link.
	 * @return array<string, mixed>
	 */
	private function view( ?array $settings, array $sent = array() ): array {
		$documents = array( Options::META_KIT_SLOTS => $this->slots );
		if ( null !== $settings ) {
			$documents[ Options::META_KIT_SETTINGS ] = array( 'schema_version' => 1 ) + $settings;
		}
		$kit   = KitFactory::kit( 'Kit', $documents )->get_id();
		$shown = $this->service( Builder::class )->show( $kit, BuildLink::read( $sent ), 'https://example.org/build/' );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * The template's output for a view.
	 *
	 * @param array<string, mixed> $view The view.
	 */
	private static function rendered( array $view ): string {
		$shown = array( 'view' => $view );
		ob_start();
		require CBUILD_PATH . 'templates/builder/three-open.php';
		require CBUILD_PATH . 'templates/builder/three.php';
		return (string) ob_get_clean();
	}

	public function test_the_view_is_offered_only_where_the_kit_turns_it_on(): void {
		foreach ( array(
			'no settings saved'     => array( null, false, false ),
			'saved without the key' => array( array(), false, false ),
			'off'                   => array( array( 'view_3d' => false ), false, false ),
			'on'                    => array( array( 'view_3d' => true ), true, true ),
			'on, tricks off'        => array(
				array(
					'view_3d' => true,
					'tricks'  => false,
				),
				true,
				false,
			),
		) as $case => [ $settings, $shown, $tricks ] ) {
			$three = $this->view( $settings )['three'];
			self::assertSame( $shown, $three['shown'], $case );
			self::assertSame( $tricks, $three['tricks'], $case );
			self::assertSame( 'cbuild-3d__canvas', $three['canvas'], $case );
		}
	}

	// The options audit's T2 (D-660): the place the view opens on, named as its buttons name it. The build's, `reset`,
	// for a kit saved before 1.5.0 and for a place this release does not know, so the store is sent only a known one.
	public function test_the_view_opens_on_the_place_the_kit_names_and_on_the_build_for_any_other(): void {
		foreach ( array(
			'no settings saved'        => array( null, 'reset' ),
			'saved before 1.5.0'       => array( array( 'view_3d' => true ), 'reset' ),
			'the build'                => array( array( 'view_3d_opens' => 'build' ), 'reset' ),
			'the graphic'              => array( array( 'view_3d_opens' => 'graphic' ), 'graphic' ),
			'the top'                  => array( array( 'view_3d_opens' => 'top' ), 'top' ),
			'a place not known'        => array( array( 'view_3d_opens' => 'side' ), 'reset' ),
			'the buttons\' own name'   => array( array( 'view_3d_opens' => 'reset' ), 'reset' ),
			'markup'                   => array( array( 'view_3d_opens' => '<b>top</b>' ), 'reset' ),
		) as $case => [ $settings, $opens ] ) {
			self::assertSame( $opens, $this->view( null === $settings ? null : array( 'view_3d' => true ) + $settings )['three']['opens'], $case );
		}
	}

	public function test_the_canvas_takes_the_classes_a_plugin_gives_the_deck(): void {
		$deck = $this->deck;
		add_filter(
			'cbuild_part_classes',
			static fn( array $classes, int $part, string $slot ): array => $deck === $part && 'deck' === $slot ? array_merge( $classes, array( 'mature' ) ) : $classes,
			10,
			3
		);
		self::assertSame( 'cbuild-3d__canvas mature', $this->view( array( 'view_3d' => true ), array( 'deck' => (string) $deck ) )['three']['canvas'] );
	}

	public function test_the_template_renders_the_view_only_where_it_is_offered(): void {
		self::assertSame( '', self::rendered( $this->view( array() ) ) );
		$html = self::rendered( $this->view( array( 'view_3d' => true ) ) );
		self::assertStringContainsString( '>View in 3D</button>', $html );
		self::assertStringContainsString( 'class="cbuild-3d__canvas" tabindex="0" role="img"', $html );
		self::assertStringContainsString( 'aria-describedby="cbuild-3d-keys cbuild-3d-scale"', $html );
		self::assertStringContainsString( 'Sizes true to scale, shapes simplified.', $html );
		foreach ( array( 'reset', 'top', 'under', 'graphic' ) as $place ) {
			self::assertStringContainsString( 'value="' . $place . '"', $html );
		}
		self::assertStringContainsString( 'The 3D view can&#039;t be shown here, so the board is drawn flat.', $html );
	}

	// See it at real size (1.6.0, D-909, D-910): view.three.ar is the kit's switch with its 3D view, on for a kit saved
	// by 1.5.0 with each board view that offers 3D, off where the kit turns it off, and never with the 2D picture.
	public function test_view_three_ar_is_the_kits_switch_with_its_3d_view(): void {
		foreach ( array(
			'1.5.0, the 3D view'    => array( array( 'view_3d' => true, 'board_view' => '3d' ), true ),
			'1.5.0, both'           => array( array( 'view_3d' => true, 'board_view' => 'both' ), true ),
			'1.5.0, the 2D picture' => array( array( 'view_3d' => false, 'board_view' => '2d' ), false ),
			'3D, turned off'        => array( array( 'view_3d' => true, 'board_view' => '3d', 'ar' => false ), false ),
			'2D, turned on'         => array( array( 'view_3d' => false, 'board_view' => '2d', 'ar' => true ), false ),
		) as $case => [ $settings, $ar ] ) {
			self::assertSame( $ar, $this->view( $settings, array( 'deck' => (string) $this->deck ) )['three']['ar'], $case );
		}
	}

	// F3 (#213, D-1851): with Link to this build off, the code holds the builder page with no build, so the note, the
	// dialog, the field and the code's name say the phone opens the builder, never "this build" or "this board".
	public function test_the_qr_dialog_says_the_phone_opens_the_builder_where_the_kit_offers_no_build_link(): void {
		$settings = array( 'view_3d' => true, 'board_view' => '3d' );
		$sent     = array( 'deck' => (string) $this->deck );
		$shared   = self::rendered( $this->view( $settings, $sent ) );
		foreach ( array( 'Shows a code to open this build on your phone.', 'Scan with your phone to see this board at real size.', '>Link to this build</label>', 'alt="A QR code for this build&#039;s link"' ) as $said ) {
			self::assertStringContainsString( $said, $shared, 'with the link: ' . $said );
		}
		$alone = self::rendered( $this->view( $settings + array( 'build_link' => false ), $sent ) );
		foreach ( array( 'Shows a code to open the builder on your phone.', 'Scan with your phone to open the builder there, then build your board to see it at real size.', '>Link to the builder</label>', 'alt="A QR code for the builder&#039;s link"' ) as $said ) {
			self::assertStringContainsString( $said, $alone, 'without the link: ' . $said );
		}
		self::assertDoesNotMatchRegularExpression( '~this build|this board~', $alone, 'nothing promises the build' );
	}

	// F3 in the plugin's French (M18.md:134, D-2010): the same words in both switch states, each translated, so neither
	// promises "ce montage" where the code holds the builder alone.
	public function test_the_qr_dialog_says_the_same_in_french_in_both_switch_states(): void {
		$settings = array( 'view_3d' => true, 'board_view' => '3d' );
		$sent     = array( 'deck' => (string) $this->deck );
		[ $shared, $alone ] = PluginFrench::during(
			fn(): array => array( self::rendered( $this->view( $settings, $sent ) ), self::rendered( $this->view( $settings + array( 'build_link' => false ), $sent ) ) )
		);
		foreach ( array( 'Affiche un code pour ouvrir ce montage sur votre téléphone.', 'Balayez le code avec votre téléphone pour voir cette planche en vraie grandeur.', '>Lien vers ce montage</label>', 'alt="Un code QR pour le lien de ce montage"' ) as $said ) {
			self::assertStringContainsString( $said, $shared, 'with the link: ' . $said );
		}
		foreach ( array( 'Affiche un code pour ouvrir le configurateur sur votre téléphone.', 'Balayez le code avec votre téléphone pour y ouvrir le configurateur, puis montez votre planche pour la voir en vraie grandeur.', '>Lien vers le configurateur</label>', 'alt="Un code QR pour le lien du configurateur"' ) as $said ) {
			self::assertStringContainsString( $said, $alone, 'without the link: ' . $said );
		}
		self::assertDoesNotMatchRegularExpression( '~ce montage|cette planche|this build|this board~', $alone, 'nothing promises the build, in either language' );
	}

	// F5 (#215, D-1855): on a phone See it at real size sat after the view's three rows of buttons, below the fold. It
	// comes just under the canvas, before the note and the rows.
	public function test_see_it_at_real_size_comes_just_under_the_canvas_before_the_rows(): void {
		$html = self::rendered( $this->view( array( 'view_3d' => true, 'board_view' => '3d' ), array( 'deck' => (string) $this->deck ) ) );
		$at   = static fn( string $needle ): int => (int) strpos( $html, $needle );
		self::assertGreaterThan( 0, $at( 'cbuild-3d__ar-button' ) );
		self::assertGreaterThan( $at( 'class="cbuild-3d__canvas"' ), $at( 'cbuild-3d__ar-button' ) );
		foreach ( array( 'id="cbuild-3d-scale"', 'id="cbuild-3d-keys"', 'class="cbuild-3d__places"', 'class="cbuild-3d__tricks"', 'class="cbuild-3d__moves"' ) as $after ) {
			self::assertLessThan( $at( $after ), $at( 'cbuild-3d__ar-button' ), $after );
		}
	}

	// F6 (#216): an address reads left to right, so the QR dialog's link field shows its start in a right-to-left page.
	public function test_the_qr_dialogs_link_reads_left_to_right_in_any_language(): void {
		$html = self::rendered( $this->view( array( 'view_3d' => true, 'board_view' => '3d' ), array( 'deck' => (string) $this->deck ) ) );
		self::assertMatchesRegularExpression( '~<input class="cbuild-3d__qr-link" id="cbuild-3d-qr-link" type="url" dir="ltr" readonly~', $html );
	}

	// F2-4 (D-3979): the dialog's rules are out of the builder's blocking stylesheet; their own stylesheet's link, with
	// the plugin's version, waits inert in a template, which the 3D view's chunk puts in the page once a desktop is
	// offered the dialog.
	public function test_the_qr_dialog_holds_its_own_stylesheets_link_and_the_builders_styles_hold_none_of_it(): void {
		$html = self::rendered( $this->view( array( 'view_3d' => true, 'board_view' => '3d' ), array( 'deck' => (string) $this->deck ) ) );
		self::assertStringContainsString( '<template class="cbuild-3d__qr-styles"><link rel="stylesheet" href="' . esc_url( CBUILD_URL . 'build/builder/qr-dialog.css?ver=' . CBUILD_VERSION ) . '" data-cbuild-qr></template>', $html );
		self::assertSame( 1, substr_count( $html, 'qr-dialog.css' ), 'the one link, inert in its template' );
		$built = CBUILD_PATH . 'build/builder/';
		if ( is_readable( $built . 'style-index.css' ) ) {
			self::assertStringNotContainsString( '.cbuild-3d__qr)', (string) file_get_contents( $built . 'style-index.css' ) );
			self::assertStringContainsString( ':where(.cbuild-3d__qr)', (string) file_get_contents( $built . 'qr-dialog.css' ) );
		}
	}

	// PERF-2 (D-2038): Lighthouse counts an anchor with no address as one a search engine cannot follow, unless it has an
	// ID or a role. Quick Look's anchor has none until its model is made, so it carries an ID: a role could change how
	// Safari finds `rel="ar"` with an image as its first child, and a page holds one builder (D-144).
	public function test_the_quick_look_anchor_has_an_id_and_keeps_rel_ar_with_its_image_first(): void {
		$html = self::rendered( $this->view( array( 'view_3d' => true, 'board_view' => '3d' ), array( 'deck' => (string) $this->deck ) ) );
		self::assertMatchesRegularExpression( '~<a class="cbuild-3d__ar-anchor" id="cbuild-3d-ar-anchor" rel="ar" hidden><img alt="" width="1" height="1" src="data:image/gif;base64,[^"]+"></a>~', $html );
		self::assertSame( 1, substr_count( $html, 'id="cbuild-3d-ar-anchor"' ), 'one anchor, one ID' );
	}

	// Board view (1.5.0, #156, D-690): each view in the server's view and its templates. The 3D view is offered for the
	// 3D view and both; only the 3D view opens first, with no View in 3D, its stage laid out from the first paint and
	// gone only where the view has fallen back, and its picture marked so the stylesheet lays it out for the view.
	public function test_each_board_view_is_drawn_by_the_server_as_it_opens(): void {
		foreach ( array(
			'the 2D picture'           => array( array( 'board_view' => '2d' ), false, false ),
			'1.4.0, the 3D view off'   => array( array( 'view_3d' => false ), false, false ),
			'1.4.0, the 3D view on'    => array( array( 'view_3d' => true ), true, false ),
			'both'                     => array( array( 'view_3d' => true, 'board_view' => 'both' ), true, false ),
			'the 3D view'              => array( array( 'view_3d' => true, 'board_view' => '3d' ), true, true ),
			'the 3D view, rolled back' => array( array( 'view_3d' => false, 'board_view' => '3d' ), false, false ),
		) as $case => [ $settings, $shown, $first ] ) {
			$view = $this->view( $settings, array( 'deck' => (string) $this->deck ) );
			self::assertSame( array( $shown, $first, $shown, $shown ), array( $view['three']['shown'], $view['three']['first'], $view['three']['tricks'], $view['three']['ar'] ), $case );
			self::assertSame( $shown, isset( $view['scene'] ), $case . ': the scene' );
			$html = self::rendered( $view );
			self::assertSame( $shown && ! $first, str_contains( $html, '>View in 3D</button>' ), $case . ': View in 3D' );
			self::assertSame( $shown, str_contains( $html, 'class="cbuild-3d__canvas"' ), $case . ': the canvas' );
			if ( $shown ) {
				self::assertStringContainsString( $first ? '<div class="cbuild-3d__stage" data-wp-bind--hidden="state.three.failed">' : '<div class="cbuild-3d__stage" data-wp-bind--hidden="!state.three.open">', $html, $case );
			}
			$picture = self::pictured( $view );
			self::assertSame( $first, str_contains( $picture, '<figure class="cbuild-picture cbuild-picture--first" id="cbuild-picture"' ), $case . ': the picture marked' );
			self::assertSame( $first, str_contains( $picture, 'data-wp-class--cbuild-picture--flat="state.three.failed"' ), $case . ': flat where it falls back' );
			self::assertStringContainsString( 'class="cbuild-board"', $picture, $case . ': the 2D picture drawn by the server' );
		}
	}

	/**
	 * The picture's template's output for a view.
	 *
	 * @param array<string, mixed> $view The view.
	 */
	private static function pictured( array $view ): string {
		$shown = array( 'view' => $view );
		ob_start();
		require CBUILD_PATH . 'templates/builder/picture.php';
		return (string) ob_get_clean();
	}

	public function test_the_template_renders_the_trick_buttons_only_with_the_kits_trick_buttons_on(): void {
		$html = self::rendered( $this->view( array( 'view_3d' => true ) ) );
		self::assertStringContainsString( 'class="cbuild-3d__tricks" role="group" aria-label="Tricks"', $html );
		$names = array(
			'ollie'        => 'Ollie',
			'kickflip'     => 'Kickflip',
			'heelflip'     => 'Heelflip',
			'pop-shove-it' => 'Pop shove-it',
			'360-flip'     => '360 flip',
		);
		foreach ( $names as $value => $name ) {
			self::assertMatchesRegularExpression( '~<button class="cbuild-button" type="button" value="' . $value . '" data-wp-bind--aria-disabled="state\.three\.playing" data-wp-on--click="actions\.trick">' . preg_quote( $name, '~' ) . '</button>~', $html );
		}
		// In the server's order, the order the view's tricks are in.
		self::assertSame( 5, preg_match_all( '~value="(' . implode( '|', array_keys( $names ) ) . ')"~', $html, $found ) );
		self::assertSame( array_keys( $names ), $found[1] );
		$off = self::rendered(
			$this->view(
				array(
					'view_3d' => true,
					'tricks'  => false,
				)
			)
		);
		self::assertStringContainsString( '>View in 3D</button>', $off );
		self::assertStringNotContainsString( 'cbuild-3d__tricks', $off );
		self::assertStringNotContainsString( 'actions.trick', $off );
	}

	/**
	 * The hint's wordings, the keys' and a phone's, by whether the view zooms and pans (L1-7, D-1859).
	 */
	private const array HINTS = array(
		'zoom pan' => array(
			'Drag or use the arrow keys to turn the board, + and − to zoom, and hold Shift while you do either to move it.',
			'Swipe sideways to turn the board, pinch to zoom, and drag with two fingers to move it.',
		),
		'zoom'     => array(
			'Drag or use the arrow keys to turn the board, and + and − to zoom.',
			'Swipe sideways to turn the board, and pinch to zoom.',
		),
		'pan'      => array(
			'Drag or use the arrow keys to turn the board, and hold Shift while you do either to move it.',
			'Swipe sideways to turn the board, and drag with two fingers to move it.',
		),
		''         => array(
			'Drag or use the arrow keys to turn the board.',
			'Swipe sideways to turn the board.',
		),
	);

	/**
	 * What the rendered view offers: each group's button values, the moves' group's name and the hint's two wordings.
	 *
	 * @param string $html The template's output.
	 * @return array{places: list<string>, tricks: list<string>, moves: list<string>, named: string, hint: list<string>}
	 */
	private static function offered( string $html ): array {
		$values = static function ( string $group ) use ( $html ): array {
			if ( 1 !== preg_match( '~<div class="cbuild-3d__' . $group . '"[^>]*>(.*?)</div>~s', $html, $found ) ) {
				return array();
			}
			preg_match_all( '~<button [^>]*value="([^"]+)"~', $found[1], $buttons );
			return $buttons[1];
		};
		self::assertSame( 1, preg_match( '~<div class="cbuild-3d__moves" role="group" aria-label="([^"]+)">~', $html, $named ) );
		self::assertSame( 1, preg_match( '~<p class="cbuild-3d__keys" id="cbuild-3d-keys"><span class="cbuild-3d__keys-fine">([^<]+)</span><span class="cbuild-3d__keys-touch">([^<]+)</span></p>~', $html, $hint ) );
		return array(
			'places' => $values( 'places' ),
			'tricks' => $values( 'tricks' ),
			'moves'  => $values( 'moves' ),
			'named'  => $named[1],
			'hint'   => array( $hint[1], $hint[2] ),
		);
	}

	/**
	 * L1-7 (D-1951, D-1859): each of the 3D view's controls a kit turns off is left out of the markup, one at a time,
	 * and the hint names only the moves left on. Turning and Reset view are always there.
	 */
	public function test_each_control_the_kit_turns_off_is_left_out_and_the_hint_names_only_those_left_on(): void {
		$tricks = array( 'ollie', 'kickflip', 'heelflip', 'pop-shove-it', '360-flip' );
		$views  = array( 'top', 'under', 'side', 'graphic' );
		$all    = array(
			'places' => array_merge( array( 'reset' ), $views ),
			'tricks' => $tricks,
			'moves'  => array( 'left', 'right', 'in', 'out', 'pan-left', 'pan-right', 'pan-up', 'pan-down' ),
			'named'  => 'Turn, zoom and move',
			'hint'   => self::HINTS['zoom pan'],
		);
		$cases  = array( 'every control on' => array( array(), $all ) );
		foreach ( ViewControls::TRICKS as $value => $key ) {
			$cases[ $key . ' off' ] = array( array( $key => false ), array_replace( $all, array( 'tricks' => array_values( array_diff( $tricks, array( $value ) ) ) ) ) );
		}
		foreach ( ViewControls::VIEWS as $value => $key ) {
			$cases[ $key . ' off' ] = array( array( $key => false ), array_replace( $all, array( 'places' => array_values( array_diff( $all['places'], array( $value ) ) ) ) ) );
		}
		$cases['view_zoom off'] = array(
			array( ViewControls::ZOOM => false ),
			array_replace(
				$all,
				array(
					'moves' => array( 'left', 'right', 'pan-left', 'pan-right', 'pan-up', 'pan-down' ),
					'named' => 'Turn and move',
					'hint'  => self::HINTS['pan'],
				)
			),
		);
		$cases['view_pan off']  = array(
			array( ViewControls::PAN => false ),
			array_replace(
				$all,
				array(
					'moves' => array( 'left', 'right', 'in', 'out' ),
					'named' => 'Turn and zoom',
					'hint'  => self::HINTS['zoom'],
				)
			),
		);
		$cases['both off']      = array(
			array(
				ViewControls::ZOOM => false,
				ViewControls::PAN  => false,
			),
			array_replace(
				$all,
				array(
					'moves' => array( 'left', 'right' ),
					'named' => 'Turn the board',
					'hint'  => self::HINTS[''],
				)
			),
		);
		foreach ( $cases as $case => [ $off, $expected ] ) {
			$html = self::rendered( $this->view( array( 'view_3d' => true ) + $off ) );
			self::assertSame( $expected, self::offered( $html ), $case );
			// Turning and Reset view are no switches.
			self::assertStringContainsString( '>Reset view</button>', $html, $case );
			self::assertStringContainsString( '>Turn left</button>', $html, $case );
			self::assertStringContainsString( '>Turn right</button>', $html, $case );
		}
		// The auditor's should-fix (D-2011): pan, on by default, has a button for each way, so it needs no drag and no
		// keyboard (WCAG 2.2's 2.5.7, AUDIT 5); each through the turns' and zooms' own action.
		$html = self::rendered( $this->view( array( 'view_3d' => true ) ) );
		foreach ( array( 'pan-left' => 'Move left', 'pan-right' => 'Move right', 'pan-up' => 'Move up', 'pan-down' => 'Move down' ) as $value => $name ) {
			self::assertStringContainsString( '<button class="cbuild-button" type="button" value="' . $value . '" data-wp-on--click="actions.nudge">' . $name . '</button>', $html, $name );
		}
		self::assertStringNotContainsString( 'Move left', self::rendered( $this->view( array( 'view_3d' => true, ViewControls::PAN => false ) ) ), 'none where the kit turns pan off' );
	}

	/**
	 * COH-D-1 (the 1.9.0 release audit; D-2351): the template draws the view and trick buttons the view gives, in its
	 * order and with its words, so a control `ViewControls` gains is drawn with no list of the template's own to drop it.
	 */
	public function test_the_template_draws_the_view_and_trick_buttons_the_view_gives_with_their_words(): void {
		$view                       = $this->view( array( 'view_3d' => true ) );
		$view['three']['buttons'] = array(
			'views'  => array(
				array(
					'value' => 'side',
					'text'  => 'Side on',
				),
			),
			'tricks' => array(
				array(
					'value' => 'nollie',
					'text'  => 'Nollie',
				),
			),
		);
		$html    = self::rendered( $view );
		$offered = self::offered( $html );
		self::assertSame( array( 'reset', 'side' ), $offered['places'] );
		self::assertSame( array( 'nollie' ), $offered['tricks'] );
		self::assertStringContainsString( 'value="side" data-wp-on--click="actions.look">Side on</button>', $html );
		self::assertStringContainsString( 'value="nollie" data-wp-bind--aria-disabled="state.three.playing" data-wp-on--click="actions.trick">Nollie</button>', $html );
	}

	/**
	 * The auditor's M14 review, F13: the note said "Sizes true to scale" where a usual value stood in for a size. The
	 * server picks the words by whether anything was assumed, and the store's path for them reads the same in PHP as
	 * in the browser (D-484).
	 */
	public function test_the_note_says_usual_sizes_stood_in_where_any_was_assumed(): void {
		$true    = 'Sizes true to scale, shapes simplified.';
		$usual   = 'Sizes to scale, with usual sizes where a part lists none. Shapes simplified.';
		$view    = $this->view( array( 'view_3d' => true ), array( 'deck' => (string) $this->deck ) );
		$assumed = $view['scene']['assumed'] ?? array();
		self::assertIsArray( $assumed );
		self::assertNotSame( array(), $assumed, 'The deck has no wheelbase, so its usual one stands in.' );
		$exact                     = $view;
		$exact['scene']['assumed'] = array();
		foreach ( array(
			'assumed' => array( $view, $usual, $true ),
			'exact'   => array( $exact, $true, $usual ),
		) as $case => [ $shown_view, $said, $unsaid ] ) {
			$html = self::rendered( $shown_view );
			self::assertMatchesRegularExpression( '~<span data-wp-bind--hidden="!?state\.view\.scene\.assumed\.0">' . preg_quote( $said, '~' ) . '</span>~', $html, $case );
			self::assertMatchesRegularExpression( '~<span hidden data-wp-bind--hidden="!?state\.view\.scene\.assumed\.0">' . preg_quote( $unsaid, '~' ) . '</span>~', $html, $case );
			// The directives, as WordPress processes them on the page, keep the server's choice.
			// A store of its own a case: WordPress merges each state given into the one before.
			wp_interactivity_state( 'cbuild-note-' . $case, array( 'view' => $shown_view ) );
			$processed = wp_interactivity_process_directives( '<div data-wp-interactive="cbuild-note-' . $case . '">' . $html . '</div>' );
			self::assertMatchesRegularExpression( '~<span\s+data-wp-bind--hidden="[^"]*">' . preg_quote( $said, '~' ) . '</span>~', $processed, $case );
			self::assertMatchesRegularExpression( '~<span hidden[^>]*>' . preg_quote( $unsaid, '~' ) . '</span>~', $processed, $case );
		}
	}
}
