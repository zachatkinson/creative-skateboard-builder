<?php
/**
 * The 3D view's scene in the state route's answer.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PackMeta;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;

/**
 * Spec, The 3D view (#139): the scene is null before a deck and carried only where the kit's 3D view is on, held to
 * its limits, with the trucks' colour and words and each pack wheel's photo only while the kit takes it.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteSceneTest extends StateRouteCase {

	// F47 (#186, Cowork's review of 1.4.0; D-586): where the kit's 3D view is on and no deck with a width is picked, the
	// scene is null, as HOOKS.md and the schema say, not left out; where the view is off it is still left out.
	public function test_the_scene_is_null_before_a_deck_where_the_kits_3d_view_is_on(): void {
		$view = function ( array $settings ): array {
			$whole     = $this->whole( null, null, $settings );
			$this->kit = $whole['kit'];
			$picks     = $whole['picks'];
			unset( $picks['deck'] );
			return $this->answer( array( 'cbuild' => array( 'step' => 'deck' ) + array_map( 'strval', $picks ) ) )['view'];
		};
		$on = $view( array( 'schema_version' => 1, 'view_3d' => true ) );
		self::assertArrayHasKey( 'scene', $on, 'sent where the 3D view is on' );
		self::assertNull( $on['scene'], 'null before a deck' );
		self::assertArrayNotHasKey( 'scene', $view( array( 'schema_version' => 1, 'view_3d' => false ) ), 'left out where it is off' );
	}

	// #139, D-470: the view carries the 3D view's scene only where the kit's 3D view is on, measured by the domain from
	// a deck whose specs no deck has, and held to the schema's limits; a plugin's answer that is no scene is passed over.
	public function test_the_view_carries_the_scene_only_where_the_kits_3d_view_is_on_and_a_hostile_deck_is_held_to_its_limits(): void {
		$scene = function ( ?array $settings, ?int $deck = null ): array {
			$whole     = $this->whole( null, null, $settings );
			$this->kit = $whole['kit'];
			$picks     = array( 'step' => 'review' ) + array_map( 'strval', ( null === $deck ? array() : array( 'deck' => $deck ) ) + $whole['picks'] );
			return $this->answer( array( 'cbuild' => $picks ) )['view'];
		};
		foreach ( array(
			'a kit saved before 1.4.0' => null,
			'1.3.0\'s settings'        => array( 'schema_version' => 1, 'ratings' => true ),
			'the 3D view said off'     => array( 'schema_version' => 1, 'view_3d' => false ),
		) as $case => $settings ) {
			self::assertArrayNotHasKey( 'scene', $scene( $settings ), $case );
		}

		$hostile = $this->part(
			'Deck with specs no deck has',
			'60',
			array(
				'deck_width'    => '8.0000',
				'deck_length'   => '20.0000',
				'wheelbase'     => '14.0000',
				'nose_length'   => '40.0000',
				'concave_depth' => '9.0000',
				'kick_angle'    => '900',
			),
			$this->categories['deck']
		);
		$on   = array( 'schema_version' => 1, 'view_3d' => true );
		$deck = $scene( $on, $hostile )['scene']['deck'];
		$span = $deck['holes']['points'][0][0] - $deck['holes']['points'][7][0];
		self::assertSame( array( $hostile, 508000 ), array( $deck['part'], $deck['length'] ) );
		self::assertSame( $deck['length'], $deck['nose'] + $deck['tail'] + $span, 'no nose or tail past what the length leaves' );
		self::assertSame( array( 0, 450 ), array( $deck['tail'], $deck['kick'] ), 'the nose takes what is left; the kick held at 45°' );
		self::assertSame( intdiv( $deck['width'], 4 ), $deck['concave'], 'the concave held at a quarter of the width' );

		$view = $scene( $on );
		self::assertSame( $this->parts['deck 8.0'], $view['scene']['deck']['part'] );
		self::assertSame( -( 11000 + $view['scene']['trucks']['height'] ), $view['scene']['wheels']['places'][0][2], 'no risers: the axle under the deck' );
		self::assertSame( $view['scene']['wheels']['places'][0][2], $view['scene']['trucks']['centres'][0][2], 'the trucks\' axle is the wheels\' (F9)' );
		self::assertContains( 'nose_length', $view['scene']['assumed'] );
		add_filter( 'cbuild_scene', static fn(): string => 'no scene' );
		$kept = $scene( $on )['scene'];
		self::assertSame( array( $view['scene']['deck'], $view['scene']['trucks'] ), array( $kept['deck'], $kept['trucks'] ), 'the domain\'s kept' );
	}

	// D-2011 (m18-notes, 3D realism 2): the trucks' bushings in the colour their `bushing_colour` spec names, read
	// whatever its case, the schema's `trucks.bushings`; none where the trucks name none, so the view keeps its own.
	public function test_the_scenes_bushings_are_the_colour_the_trucks_spec_names(): void {
		$on        = array( 'schema_version' => 1, 'view_3d' => true );
		$whole     = $this->whole( null, null, $on );
		$this->kit = $whole['kit'];
		$review    = array( 'cbuild' => array( 'step' => 'review' ) + array_map( 'strval', $whole['picks'] ) );
		self::assertSame( array( 'color' => null ), $this->answer( $review )['view']['scene']['trucks']['bushings'], 'none named' );

		$trucks = wc_get_product( $whole['picks']['trucks'] );
		$trucks->update_meta_data( Options::META_SPECS, array( 'bushing_colour' => 'Blue' ) + (array) $trucks->get_meta( Options::META_SPECS, true ) );
		$trucks->save();
		self::assertSame( array( 'color' => '#2f6cc8' ), $this->answer( $review )['view']['scene']['trucks']['bushings'], 'blue urethane' );
	}

	/**
	 * The M18 spec review's minor (D-2011): the plan asked that the 3D description name the truck's parts. It names the
	 * build's parts by their products, deliberately: the canvas is labelled with the flat board's own sentence, the same
	 * with the 3D view on or off, and the truck's baseplate, kingpin, bushings, washers and nuts are every truck's, drawn
	 * from its sizes, so naming them would say nothing the shopper chose. The bushings' colour changes the picture alone.
	 */
	public function test_the_3d_description_names_the_trucks_product_not_its_pieces_and_is_the_flat_boards(): void {
		$whole     = $this->whole( null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		$this->kit = $whole['kit'];
		$review    = array( 'cbuild' => array( 'step' => 'review' ) + array_map( 'strval', $whole['picks'] ) );
		$said      = $this->answer( $review )['view'];
		self::assertIsArray( $said['scene'], 'a 3D scene to describe' );
		$sentence = (string) $said['picture']['description'];
		$trucks   = wc_get_product( $whole['picks']['trucks'] );
		self::assertStringContainsString( 'Trucks: ' . $trucks->get_name(), $sentence, 'the trucks, by their product' );
		foreach ( array( 'baseplate', 'kingpin', 'bushing', 'hanger', 'washer', 'pivot' ) as $piece ) {
			self::assertStringNotContainsStringIgnoringCase( $piece, $sentence, $piece );
		}

		$trucks->update_meta_data( Options::META_SPECS, array( 'bushing_colour' => 'red' ) + (array) $trucks->get_meta( Options::META_SPECS, true ) );
		$trucks->save();
		self::assertSame( $sentence, $this->answer( $review )['view']['picture']['description'], 'the bushings\' colour, the picture\'s alone' );

		self::assertStringStartsWith( 'The build so far: Deck: ', $sentence, 'the flat board\'s own sentence' );
	}

	// The M18 spec review (D-2010): a pack's listed wheels are checked as published wheel parts when the 3D view reads
	// them, as when the pack was saved (M18.md:91). One drafted since gives no face, so its photo never reaches the
	// answer: the list is passed over whole, as D-1954 passes over a source that gives some faces and not all.
	public function test_a_packs_wheel_drafted_since_the_pack_was_saved_keeps_its_photo_out_of_the_answer(): void {
		$whole     = $this->whole( null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		$this->kit = $whole['kit'];
		$listed    = array();
		foreach ( array( 'Red', 'Blue', 'Green', 'Gold' ) as $name ) {
			$wheel   = $this->wheels( $name . ' single', '3' );
			$product = wc_get_product( $wheel );
			$product->set_image_id( LayerFiles::wheel() );
			$product->save();
			$listed[] = $wheel;
		}
		$pack = wc_get_product( $whole['picks']['wheels'] );
		PackMeta::put( $pack, $listed, false );
		$pack->save();
		$review = array( 'cbuild' => array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' ) );
		$photo  = (string) wp_get_attachment_image_url( (int) get_post_thumbnail_id( $listed[3] ), 'medium_large' );
		self::assertContains( $photo, array_column( $this->answer( $review )['view']['scene']['wheels']['faces'], 'url' ), 'published: its face is drawn' );

		$drafted = wc_get_product( $listed[3] );
		$drafted->set_status( 'draft' );
		$drafted->save();
		$answer = $this->answer( $review );
		self::assertSame( array(), $answer['view']['scene']['wheels']['faces'], 'one wheel drafted: no faces from the list' );
		self::assertStringNotContainsString( $photo, (string) wp_json_encode( $answer, JSON_UNESCAPED_SLASHES ), 'the drafted wheel\'s photo is nowhere in the answer' );
	}

	// D-2010 left the read check at "published product"; D-2077 (Zach, 6 December) has it ask the kit too, at one more
	// query cold: a listed wheel the kit's wheels slot no longer takes gives no face, as save and import refuse it.
	public function test_a_packs_wheel_the_kits_wheels_slot_no_longer_takes_keeps_its_photo_out_of_the_answer(): void {
		$whole     = $this->whole( null, null, array( 'schema_version' => 1, 'view_3d' => true ) );
		$this->kit = $whole['kit'];
		$listed    = array();
		foreach ( array( 'Red', 'Blue', 'Green', 'Gold' ) as $name ) {
			$wheel   = $this->wheels( $name . ' single', '3' );
			$product = wc_get_product( $wheel );
			$product->set_image_id( LayerFiles::wheel() );
			$product->save();
			$listed[] = $wheel;
		}
		$pack = wc_get_product( $whole['picks']['wheels'] );
		PackMeta::put( $pack, $listed, false );
		$pack->save();
		$review = array( 'cbuild' => array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' ) );
		$photo  = (string) wp_get_attachment_image_url( (int) get_post_thumbnail_id( $listed[3] ), 'medium_large' );
		self::assertContains( $photo, array_column( $this->answer( $review )['view']['scene']['wheels']['faces'], 'url' ), 'a wheel part of the kit: its face is drawn' );

		// Moved to the deck's category: still published, no longer a wheel part of this kit.
		wp_set_object_terms( $listed[3], array( $this->categories['deck'] ), 'product_cat' );
		$this->service( SpecIndexer::class )->index( $listed[3] );
		clean_post_cache( $listed[3] );
		$answer = $this->answer( $review );
		self::assertSame( array(), $answer['view']['scene']['wheels']['faces'], 'one wheel the kit no longer takes: no faces from the list' );
		self::assertStringNotContainsString( $photo, (string) wp_json_encode( $answer, JSON_UNESCAPED_SLASHES ), 'its photo is nowhere in the answer' );
	}
}
