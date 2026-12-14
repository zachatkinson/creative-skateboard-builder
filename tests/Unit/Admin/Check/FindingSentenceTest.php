<?php
/**
 * The Catalogue check's findings as sentences.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Check;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingSentence;
use CreativeBranding\SkateboardBuilder\Admin\IdList;
use CreativeBranding\SkateboardBuilder\Domain\Fit\Problem;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin: each finding of the Catalogue check says what is wrong and then what fixes it (the 1.6.0 audit's
 * S11-9, D-1191). A code with no sentence is shown as it is, so nothing is ever blank.
 */
final class FindingSentenceTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_decimal'] );
	}

	/**
	 * A finding of the Catalogue check, and its sentence.
	 *
	 * @return array<string, array{0: CheckFinding, 1: string}>
	 */
	public static function findings(): array {
		$finding = static fn( string $code, string $slot = '', string $spec = '', array $values = array() ): CheckFinding => new CheckFinding( $code, 12, 3, $slot, $spec, $values );
		$face    = static fn( string $why ): CheckFinding => new CheckFinding( 'wheel_face_refused', 12, 3, 'wheels', values: array( 'why' => $why ) );
		return array(
			'two sources disagree'                   => array(
				$finding(
					'sources_disagree',
					'',
					'deck_width',
					array(
						'kept_from'  => 'table',
						'kept'       => '8.25',
						'other_from' => 'attribute',
						'other'      => '8.5',
					)
				),
				'Deck width: two sources disagree. The maker\'s chart says 8.25 in, which is used. A mapped attribute says 8.5 in. Correct the one that is wrong, or clear it.',
			),
			'they disagree, the sources not said'    => array(
				$finding( 'sources_disagree', '', 'deck_width', array( 'kept' => '8.25' ) ),
				'Deck width: two sources disagree. Correct the one that is wrong, or clear it.',
			),
			'they disagree over a spec not known'    => array(
				$finding(
					'sources_disagree',
					'',
					'concave',
					array(
						'kept_from'  => 'field',
						'kept'       => 'deep',
						'other_from' => 'nowhere',
						'other'      => 'mellow',
					)
				),
				'concave: two sources disagree. The part\'s own field says deep, which is used. The part\'s own field says mellow. Correct the one that is wrong, or clear it.',
			),
			'a variation that takes any value'       => array(
				$finding( 'variation_takes_any', '', '', array( 'attributes' => "Size\nColour" ) ),
				'Size and Colour are set to Any on its product\'s Variations tab, and the cart needs a value of its own, so no kit offers it. Choose its values there to offer it.',
			),
			'one attribute that takes any value'     => array(
				$finding( 'variation_takes_any', '', '', array( 'attributes' => 'Size' ) ),
				'Size is set to Any on its product\'s Variations tab, and the cart needs a value of its own, so no kit offers it. Choose its value there to offer it.',
			),
			'a chart that is gone'                   => array(
				$finding( 'value_unread', '', '', array( 'reason' => 'table_missing' ) ),
				'It names a maker\'s chart that is no longer there. Choose another on its Part specs.',
			),
			'a size its chart does not have'         => array(
				$finding(
					'value_unread',
					'',
					'',
					array(
						'reason' => 'size_missing',
						'text'   => '149',
					)
				),
				'It names the size "149", which its maker\'s chart does not have. Choose another size on its Part specs, or add this one to the chart under Spec tables.',
			),
			'a size missing, the size not said'      => array(
				$finding( 'value_unread', '', '', array( 'reason' => 'size_missing' ) ),
				'It names a size its maker\'s chart does not have. Choose another size on its Part specs, or add the size to the chart under Spec tables.',
			),
			'a value that cannot be read'            => array(
				$finding(
					'value_unread',
					'',
					'wheel_diameter',
					array(
						'reason' => 'measure_malformed',
						'from'   => 'attribute',
						'text'   => 'big',
					)
				),
				'Wheel diameter: A mapped attribute holds "big", which cannot be read as a value. Correct it there.',
			),
			'unread, with nothing said'              => array(
				$finding( 'value_unread', '', 'wheel_diameter' ),
				'Wheel diameter: The part\'s own field holds a value that cannot be read. Correct it there.',
			),
			'the reindex failed'                     => array(
				$finding( 'reindex_failed' ),
				'Reading every part again stopped after five failures. Start it again with "Read every part again" on this page; WooCommerce > Status > Logs has the reason.',
			),
			'the import failed'                      => array(
				$finding( 'import_failed' ),
				'The last specs import stopped before its end. Import the file again; WooCommerce > Status > Logs has the reason.',
			),
			'one job failed'                         => array(
				$finding( 'jobs_failed', '', '', array( 'count' => '1' ) ),
				'1 background job of the builder has failed. Find the reason in WooCommerce > Status > Logs, then use "Read every part again" on this page.',
			),
			'many jobs failed'                       => array(
				$finding( 'jobs_failed', '', '', array( 'count' => '1200' ) ),
				'1,200 background jobs of the builder have failed. Find the reason in WooCommerce > Status > Logs, then use "Read every part again" on this page.',
			),
			'jobs failed, the number not said'       => array(
				$finding( 'jobs_failed' ),
				'Background jobs of the builder have failed. Find the reason in WooCommerce > Status > Logs, then use "Read every part again" on this page.',
			),
			'a slot with no parts'                   => array( $finding( 'slot_empty', 'trucks' ), 'The slot "trucks" has no parts. Give it a category with parts in it, on the kit\'s Build tab under Slots.' ),
			'a kit that does not read'               => array( new CheckFinding( 'kit_unread', kit: 9 ), 'The builder cannot read this kit\'s settings, so no shopper can open it. Open its Build tab, put right what it names, and save.' ),
			'a slot with nothing in stock'           => array( $finding( 'slot_out_of_stock', 'wheels' ), 'The slot "wheels" has nothing in stock. Restock one of its parts, or give the slot more on the kit\'s Build tab under Slots.' ),
			'a spec missing'                         => array(
				$finding( 'spec_missing', 'trucks', 'axle_width' ),
				'Axle width is missing, so the part is not offered in the slot "trucks". Fill it in on its Part specs.',
			),
			'a spec assumed'                         => array(
				$finding( 'spec_assumed', 'decks', 'hole_pattern' ),
				'Deck hole pattern is not filled in, so the builder assumes the usual one. Fill it in on its Part specs where the usual one is wrong.',
			),
			'a size the 3D view assumed'             => array(
				$finding( 'spec_assumed', 'deck', 'nose_length', array( 'note' => 'scene_assumed' ) ),
				'Nose length is not filled in, so the 3D view draws the usual one. The part is still offered. Fill it in on its Part specs to draw it as it is.',
			),
			'a part\'s sizes the 3D view assumed, in one row' => array(
				$finding(
					'spec_assumed',
					'deck',
					'nose_length',
					array(
						'note'  => 'scene_assumed',
						'specs' => ',nose_length,,tail_length,a_new_size',
					)
				),
				'Nose length, Tail length and a_new_size are not filled in, so the 3D view draws the usual ones. The part is still offered. Fill them in on its Part specs to draw it as it is.',
			),
			'one size the 3D view assumed, in one row' => array(
				$finding(
					'spec_assumed',
					'deck',
					'nose_length',
					array(
						'note'  => 'scene_assumed',
						'specs' => 'tail_length',
					)
				),
				'Nose length is not filled in, so the 3D view draws the usual one. The part is still offered. Fill it in on its Part specs to draw it as it is.',
			),
			'a preset names a part not in the slot'  => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'part_not_in_slot',
					)
				),
				'The preset "Street" names it for the slot "decks", and it is not one of that slot\'s parts now. Choose another on the kit\'s Build tab under Presets.',
			),
			'a preset names a part that is sold out' => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'part_sold_out',
					)
				),
				'The preset "Street" names it for the slot "decks", and it is sold out. Restock it, or choose another on the kit\'s Build tab under Presets.',
			),
			'a preset whose parts no longer fit'     => array(
				$finding(
					'preset_broken',
					'decks',
					'',
					array(
						'preset'  => 'Street',
						'problem' => 'fit',
					)
				),
				'The preset "Street" names it for the slot "decks", and it no longer fits the preset\'s other parts. Choose parts that fit on the kit\'s Build tab under Presets.',
			),
			// The 1.11.0 release audit's ALL-K2-8: a preset with no name has each problem's own sentence, unnamed.
			'an unnamed preset names a part not in the slot' => array(
				$finding( 'preset_broken', 'decks', '', array( 'problem' => 'part_not_in_slot' ) ),
				'A preset names it for the slot "decks", and it is not one of that slot\'s parts now. Choose another on the kit\'s Build tab under Presets.',
			),
			'an unnamed preset names a part sold out' => array(
				$finding( 'preset_broken', 'decks', '', array( 'problem' => 'part_sold_out' ) ),
				'A preset names it for the slot "decks", and it is sold out. Restock it, or choose another on the kit\'s Build tab under Presets.',
			),
			'a preset, with nothing said'            => array(
				$finding( 'preset_broken', 'decks' ),
				'A preset names it for the slot "decks", and it no longer fits the preset\'s other parts. Choose parts that fit on the kit\'s Build tab under Presets.',
			),
			'a part the shop keeps out'              => array(
				new CheckFinding( 'part_not_offered', 10, values: array( 'from' => 'part' ) ),
				'Not offered in the builder is ticked on its Part specs, so no kit offers it. Untick it there to offer it.',
			),
			'a variation its product keeps out'      => array(
				new CheckFinding( 'part_not_offered', 11, values: array( 'from' => 'product' ) ),
				'Not offered in the builder is ticked on its product\'s Part specs, so no kit offers it or the product\'s other variations. Untick it there to offer them.',
			),
			'a part with no layer image'             => array(
				$finding( CatalogueCheck::LAYER_MISSING, 'decks' ),
				'It has no layer image, so the picture shows its labelled photo in the slot "decks". Add one on its Part specs, under Picture.',
			),
			'variations that share a photo'          => array(
				new CheckFinding( CatalogueCheck::LOOK_SHARED, 11, 7, 'decks', values: array( 'parts' => '11,12' ) ),
				'Its variations ' . IdList::of( '11,12' ) . ' share a photo, so the builder shows them as one card in the slot "decks" and asks for the rest after the pick. To show each as a card of its own, give each its own photo.',
			),
			'a pack with plain faces'                => array(
				$finding( 'pack_faces_fall_back' ),
				// #261 (D-2174): the product photo the 3D view splits is named too, and that it needs Mixed pack ticked.
				'The 3D view finds no face for each wheel in the wheels it lists, its gallery or its own photo, so it draws the pack\'s wheels with plain faces. List published wheels with face-on photos on its Part specs. Or tick Mixed pack, then add four photos to its gallery, one of each wheel, or give it a product photo of all four, face-on, in a square or a row.',
			),
			// #266 (D-2197): why the 3D view reads no face from a wheel's photo, and what photo it reads one from.
			'a wheel photo not square'               => array( $face( 'not_square' ), 'Its photo is not square, so the 3D view draws the wheel with a plain face. Give it a square photo of the wheel, face-on, on white or a clear background.' ),
			'a wheel photo on a ground'              => array( $face( 'no_plain_background' ), 'Its photo\'s corners are not white or clear, so the 3D view draws the wheel with a plain face. Give it a photo of the wheel on white or a clear background.' ),
			'a wheel photo with no wheel found'      => array( $face( 'too_small' ), 'The 3D view finds no wheel filling half of its photo, so it draws the wheel with a plain face. Crop the photo close round the wheel. For a white wheel, use a photo on a clear background.' ),
			'a wheel photo at an angle'              => array( $face( 'not_face_on' ), 'The wheel in its photo is seen at an angle, so the 3D view draws it with a plain face. Give it a photo taken straight at the wheel\'s face.' ),
			'a wheel photo off centre'               => array( $face( 'not_centred' ), 'The wheel is off centre in its photo, so the 3D view draws it with a plain face. Crop the photo with the wheel in its middle.' ),
			'a wheel photo of a set'                 => array( $face( 'not_one_wheel' ), 'Its photo shows more than one wheel, or something that is not round, so the 3D view draws the wheel with a plain face. Give it a photo of one wheel, face-on.' ),
			'a wheel photo whose file is not read'   => array( $face( 'missing' ), 'The 3D view could not read its photo\'s file, so it draws the wheel with a plain face. Upload the photo again, no larger than 4,096 by 4,096 pixels.' ),
			'a wheel photo, with no reason'          => array( new CheckFinding( 'wheel_face_refused', 10, 7, 'wheels' ), 'The 3D view could not read its photo\'s file, so it draws the wheel with a plain face. Upload the photo again, no larger than 4,096 by 4,096 pixels.' ),
			'a code with no sentence'                => array( $finding( 'something_new', 'decks', 'deck_width' ), 'something_new' ),
		);
	}

	#[DataProvider( 'findings' )]
	public function test_each_finding_of_the_check_has_its_sentence( CheckFinding $finding, string $sentence ): void {
		self::assertSame( $sentence, FindingSentence::of( $finding ) );
	}

	public function test_a_findings_values_are_written_as_the_shops_locale_writes_numbers(): void {
		$GLOBALS['cbuild_test_decimal'] = ',';
		self::assertSame(
			'Deck width: two sources disagree. The maker\'s chart says 8,25 in, which is used. The part\'s own field says 8,5 in. Correct the one that is wrong, or clear it.',
			FindingSentence::of(
				new CheckFinding(
					'sources_disagree',
					12,
					0,
					'',
					'deck_width',
					array(
						'kept_from'  => 'table',
						'kept'       => '8.25',
						'other_from' => 'field',
						'other'      => '8.5',
					)
				)
			)
		);
	}

	/**
	 * The 1.11.0 release audit's ALL-A-3 (D-3311): the fit engine's problem codes have one home, `Problem`. The Catalogue
	 * check's preset sentences and links key by its cases' values, so a renamed value fails here, not as the wrong
	 * sentence and link on the page.
	 */
	public function test_no_admin_file_writes_a_fit_problems_code_of_its_own(): void {
		$copies = array();
		$root   = __DIR__ . '/../../../../src/Admin';
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$source = (string) file_get_contents( (string) $file );
			foreach ( Problem::cases() as $problem ) {
				if ( str_contains( $source, "'" . $problem->value . "'" ) ) {
					$copies[] = substr( (string) $file, strlen( $root ) + 1 ) . ': ' . $problem->value;
				}
			}
		}
		self::assertSame( array(), $copies, 'read it as Problem::' . 'Case->value' );
	}

	public function test_a_preset_sold_out_or_out_of_its_slot_is_said_by_its_problem(): void {
		foreach ( array( Problem::PartNotInSlot->value => 'is not one of that slot\'s parts now', Problem::PartSoldOut->value => 'it is sold out' ) as $problem => $words ) {
			self::assertStringContainsString( $words, FindingSentence::of( new CheckFinding( CatalogueCheck::PRESET, 12, 3, 'deck', '', array( 'problem' => $problem, 'preset' => 'Street' ) ) ) );
		}
	}
}
