<?php
/**
 * The builder's start: the ready builds' tiles and the answers of help me choose.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\GuidedStart;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuilderTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;

/**
 * Spec, Presets and Help me choose: the tiles a blank build starts with, the ready builds left out or kept, and the
 * builds the start's answers bring (from BuilderTest, split by job, D-3466).
 */
final class BuilderStartTest extends BuilderTestCase {

	// Spec, Presets: "Up to six tiles at the start ... Each shows its picture, its total and a line on who it's for".
	// Spec, Search: presets are buttons in GET forms. #104 (R1) replaces "A preset holding a sold-out part says so on
	// its tile": Park, whose wheels are sold out, is left out, and the Catalogue check tells the owner.
	public function test_a_blank_build_starts_with_a_tile_for_each_preset_that_starts_its_build_at_the_review(): void {
		$this->presets();
		$presets = $this->show( new BuildLink() )['view']['presets'];
		self::assertTrue( $presets['shown'] );
		self::assertSame( 'Start from a ready build', $presets['heading'] );
		self::assertCount( 1, $presets['tiles'], 'Street alone: Park holds a sold-out part' );

		$street = $presets['tiles'][0];
		self::assertSame( 'Street', $street['name'] );
		self::assertSame( 'For ledges and stairs.', $street['description'] );
		self::assertTrue( $street['hasDescription'] );
		self::assertSame( $this->show( new BuildLink( self::STREET ) )['answer']['total']['total']['text'], $street['total'] );
		self::assertSame( array(), $street['notes'] );
		self::assertSame(
			self::fields(
				array(
					'deck'     => '101',
					'trucks'   => '139',
					'wheels'   => '301',
					'bearings' => '501',
					'hardware' => '601',
					'grip'     => '701',
					'step'     => 'review',
					'preset'   => '0',
				)
			),
			$street['fields'],
			'IDs, the review and which preset, as the build link writes them'
		);
		self::assertSame( 'Start from Street', $street['button'], 'each button has a name of its own (P11)' );
		self::assertTrue( $street['hasImage'] );
		self::assertSame( 'https://shop.test/101-large.jpg', $street['src'], 'its deck\'s photo whole, not the square thumbnail (D-461)' );
		self::assertTrue( $street['hasTotal'] );

		self::assertFalse( $this->show( new BuildLink( array( SlotKey::DECK => 101 ) ) )['view']['presets']['shown'], 'a build begun has no tiles' );
		self::assertTrue( $this->show( new BuildLink( array(), null, SlotKey::DECK, null, null, '', '8.5in' ) )['view']['presets']['shown'], 'the first step, a width pressed' );
		self::assertTrue( $this->show( new BuildLink( array(), null, BuildLink::REVIEW ) )['view']['presets']['shown'], 'a review asked for with nothing picked stops at the start' );
		self::assertFalse( $this->show( new BuildLink( array(), null, null, null, 0 ) )['view']['presets']['shown'], 'a build that began as a preset' );
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		self::assertSame(
			array(
				'shown'   => false,
				'heading' => 'Start from a ready build',
				'tiles'   => array(),
			),
			$this->show( new BuildLink() )['view']['presets'],
			'a kit with no presets has none'
		);
	}

	/**
	 * #104 (R1): a ready build with a part that's gone, sold out or no longer fits is left out for shoppers, on the
	 * page and in the state answer. Before, its tile named the part (Cowork's review, minor 16), and on the demo both
	 * tiles named test trucks "no longer offered here". The tiles that are left keep their place among the kit's in
	 * `cbuild[preset]`.
	 */
	public function test_a_ready_build_with_a_part_gone_or_sold_out_is_left_out_and_the_rest_keep_their_place(): void {
		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array_values( array_filter( $parts[ SlotKey::TRUCKS ], static fn( Part $part ): bool => 139 !== $part->id ) );
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'  => 'Street',
						'picks' => self::STREET,
					),
				)
			),
			$parts
		);
		$shown = $this->show( new BuildLink() );
		self::assertSame( array( 'Street' ), array_column( $shown['answer']['presets'], 'name' ), 'a part gone: still listed, at its place (the auditor\'s 1.1.0 should-fix 2)' );
		self::assertSame( array( false ), array_column( $shown['answer']['presets'], 'shown' ) );
		self::assertFalse( $shown['view']['presets']['shown'] );
		self::assertSame( array(), $shown['view']['presets']['tiles'] );

		// Park's wheels are sold out, Street is whole: Street's tile, second among the kit's, says so.
		$parts                    = Shop::parts();
		$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'  => 'Park',
						'picks' => self::PARK,
					),
					array(
						'name'  => 'Street',
						'picks' => self::STREET,
					),
				)
			),
			$parts
		);
		$shown = $this->show( new BuildLink() );
		self::assertSame( array( 'Park', 'Street' ), array_column( $shown['answer']['presets'], 'name' ), 'a part sold out: every ready build listed' );
		self::assertSame( array( 0, 1 ), array_column( $shown['answer']['presets'], 'at' ) );
		self::assertSame( array( false, true ), array_column( $shown['answer']['presets'], 'shown' ), 'Park is not shown' );
		self::assertSame( array( 'Start from Street' ), array_column( $shown['view']['presets']['tiles'], 'button' ) );
		self::assertContains( array( 'name' => 'cbuild[preset]', 'value' => '1' ), $shown['view']['presets']['tiles'][0]['fields'], 'its place among the kit\'s' );
		self::assertFalse( $shown['answer']['presets'][0]['ready'] );
		self::assertTrue( $shown['answer']['presets'][1]['ready'] );
	}

	// #104 (R1): Show ready builds, off, hides the section on the page and in the state answer, and keeps the ready
	// builds as they are: a link to one still opens it.
	public function test_show_ready_builds_off_hides_the_section_and_keeps_the_ready_builds(): void {
		$presets = array(
			'schema_version' => 1,
			'presets'        => array(
				array(
					'name'  => 'Street',
					'picks' => self::STREET,
				),
			),
		);
		$kit     = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), $presets, KitDocuments::assembly(), null, array( 'schema_version' => 1, 'show_presets' => false ) );
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		$shown = $this->show( new BuildLink() );
		self::assertSame( array( false ), array_column( $shown['answer']['presets'], 'shown' ), 'listed, and not shown' );
		self::assertTrue( $shown['answer']['presets'][0]['ready'] );
		self::assertFalse( $shown['view']['presets']['shown'] );
		self::assertCount( 1, $shown['state']->kit->presets, 'kept as it is' );

		$opened = $this->show( new BuildLink( self::STREET, null, BuildLink::REVIEW, null, 0 ) )['view'];
		self::assertTrue( $opened['isReview'] );
		self::assertSame( array(), $opened['errors']['items'] );

		// A kit saved before 1.1.0 has no such key, and shows its ready builds.
		$kit = Kit::fromDocuments( KitDocuments::slots(), KitDocuments::rules(), $presets, KitDocuments::assembly(), null, array( 'schema_version' => 1, 'stage_side' => 'right' ) );
		$this->kits->add( self::KIT, $kit, Shop::parts() );
		self::assertSame( array( 'Start from Street' ), array_column( $this->show( new BuildLink() )['view']['presets']['tiles'], 'button' ) );
	}

	/**
	 * #85 (Cowork's 1.0.0 F6): Start from Street, whose trucks the kit no longer offers, opened the trucks step on
	 * "Trucks: nothing is chosen yet. Choose a part." and "Trucks: the part chosen is not one this kit offers here. Choose another part.": two lines for one
	 * slot. It says it once, in the tile's own words.
	 */
	public function test_a_ready_build_with_a_part_no_longer_offered_opens_on_one_line_for_its_slot_in_the_tiles_words(): void {
		$parts                    = Shop::parts();
		$parts[ SlotKey::TRUCKS ] = array_values( array_filter( $parts[ SlotKey::TRUCKS ], static fn( Part $part ): bool => 139 !== $part->id ) );
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'  => 'Street',
						'picks' => self::STREET,
					),
				)
			),
			$parts
		);
		$sent = array_map( 'strval', self::STREET ) + array(
			'preset' => '0',
			'step'   => 'review',
		);
		$view = $this->show( BuildLink::read( $sent ) )['view'];
		self::assertSame( SlotKey::TRUCKS, $view['step']['slot'], 'the step the build lacks' );
		self::assertSame( array( 'Trucks: Part 139 is no longer offered here. Choose another part.' ), array_column( $view['errors']['items'], 'text' ) );

		// A link's ID no preset holds is named by nothing, as before.
		$sent[ SlotKey::TRUCKS ] = '987654';
		self::assertSame(
			array( 'Trucks: the part chosen is not one this kit offers here. Choose another part.' ),
			array_column( $this->show( BuildLink::read( $sent ) )['view']['errors']['items'], 'text' )
		);
	}

	/**
	 * The builder with the guided start (#134).
	 */
	private function guided(): Builder {
		return $this->builder()->withGuide( new GuidedStart( new InMemoryPartCards(), new FakeMoney(), new ShopFit() ) );
	}

	/**
	 * A link with the guided start's answers, sent or not.
	 *
	 * @param array<string, string> $answers The answers.
	 * @param array<string, string> $more    The rest of the query.
	 */
	private static function answered( array $answers, array $more = array() ): BuildLink {
		return BuildLink::read( $more + array( '_guide' => $answers ) );
	}

	// #134: the answers sent at the start bring the builds they recommend, each a tile; answers not yet sent keep the
	// questions, checked as given, with no builds. A builder an earlier release's container made asks and shows none.
	public function test_answers_sent_at_the_start_bring_the_builds_they_recommend(): void {
		$sent = $this->guided()->show( self::KIT, self::answered( array( 'style' => 'street', 'asked' => '1' ) ), self::BASE )['view']['guide'] ?? array();
		self::assertTrue( $sent['shown'] );
		self::assertTrue( $sent['asked'] );
		self::assertNotSame( array(), $sent['tiles'] );
		self::assertContains( array( 'text' => "Wheels of 50\u{00A0}mm to 54\u{00A0}mm suit street skating." ), $sent['reasons'] );

		$unsent = $this->guided()->show( self::KIT, self::answered( array( 'style' => 'street' ) ), self::BASE )['view']['guide'] ?? array();
		self::assertTrue( $unsent['shown'] );
		self::assertFalse( $unsent['asked'] );
		self::assertSame( array(), $unsent['tiles'] );
		self::assertSame( array( 'street' ), array_column( array_filter( $unsent['style']['choices'], static fn( array $choice ): bool => $choice['checked'] ), 'value' ), 'the answer stays in the start\'s address' );

		$earlier = $this->builder()->show( self::KIT, self::answered( array( 'style' => 'street', 'asked' => '1' ) ), self::BASE )['view']['guide'] ?? array();
		self::assertFalse( $earlier['asked'] );
		self::assertSame( array(), $earlier['tiles'] );
	}

	// #134: the answers stay in the address of the start they were given at, and in no other; a kit with Help me choose
	// off draws no builds though the answers were sent.
	public function test_the_answers_stay_at_the_start_and_a_kit_with_help_me_choose_off_draws_no_builds(): void {
		$begun = $this->guided()->show( self::KIT, self::answered( array( 'style' => 'street', 'asked' => '1' ), array( 'deck' => '101', 'step' => 'trucks' ) ), self::BASE )['view'] ?? array();
		self::assertStringNotContainsString( '_guide', urldecode( $begun['url'] ) );
		self::assertFalse( $begun['guide']['shown'] );
		self::assertFalse( $begun['guide']['asked'], 'no builds for a build begun' );
		self::assertSame( array( true, false, false, false, false ), array_column( $begun['guide']['style']['choices'], 'checked' ) );

		$GLOBALS['cbuild_test_filters']['cbuild_help_me_choose'] = static fn(): bool => false;
		$off = $this->guided()->show( self::KIT, self::answered( array( 'style' => 'street', 'asked' => '1' ) ), self::BASE )['view']['guide'] ?? array();
		self::assertSame( array( false, false, false, array() ), array( $off['offered'], $off['shown'], $off['asked'], $off['tiles'] ) );
	}
}
