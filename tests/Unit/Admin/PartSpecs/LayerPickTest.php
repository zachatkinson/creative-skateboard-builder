<?php
/**
 * What the Layer image field asks to be done.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\LayerPick;
use CreativeBranding\SkateboardBuilder\Domain\Picture\LayerError;
use CreativeBranding\SkateboardBuilder\Service\LayerCheck;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): clear, keep, put, or say why not, from the field's text, the part's image now and the check.
 */
#[CoversClass( LayerPick::class )]
final class LayerPickTest extends TestCase {

	/**
	 * A check never asked.
	 *
	 * @return list<array{code: string, text: string}>
	 */
	private static function unasked( int $id ): array {
		self::fail( 'checked image ' . $id );
	}

	public function test_an_empty_field_clears_the_image_unchecked(): void {
		self::assertSame(
			array(
				'write'   => '',
				'refused' => array(),
			),
			LayerPick::of( '', 12, self::unasked( ... ) )
		);
	}

	public function test_the_image_the_part_has_is_no_change_and_not_checked_again(): void {
		self::assertSame(
			array(
				'write'   => null,
				'refused' => array(),
			),
			LayerPick::of( '12', 12, self::unasked( ... ) )
		);
	}

	public function test_an_image_that_passes_is_put_by_its_id(): void {
		$asked = array();
		$pick  = LayerPick::of(
			'13',
			12,
			static function ( int $id ) use ( &$asked ): array {
				$asked[] = $id;
				return array();
			}
		);
		self::assertSame(
			array(
				'write'   => '13',
				'refused' => array(),
			),
			$pick
		);
		self::assertSame( array( 13 ), $asked );
	}

	public function test_text_that_is_no_id_is_refused_unchecked_whatever_the_part_has(): void {
		$said = 'Layer image was not saved: "deck.png" is not the ID of an image in the Media Library. Use the ID or the file name of an image there.';
		self::assertSame(
			array(
				'write'   => null,
				'refused' => array( $said ),
			),
			LayerPick::of( 'deck.png', 0, self::unasked( ... ) )
		);
		self::assertSame( array( 'Layer image was not saved: "0" is not the ID of an image in the Media Library. Use the ID or the file name of an image there.' ), LayerPick::of( '0', 0, self::unasked( ... ) )['refused'] );
	}

	public function test_each_problem_is_said_and_nothing_is_put(): void {
		$pick = LayerPick::of(
			'13',
			0,
			static fn( int $id ): array => array(
				array(
					'code' => LayerError::Opaque->value,
					'text' => '',
				),
				array(
					'code' => LayerCheck::NOT_IMAGE,
					'text' => 'what the check read',
				),
				array(
					'code' => 'unknown',
					'text' => 'x',
				),
			)
		);
		self::assertNull( $pick['write'] );
		self::assertSame(
			array(
				'Layer image was not saved: its corners are not transparent. Export the cut-out with a transparent background.',
				'Layer image was not saved: "13" is not the ID of an image in the Media Library. Use the ID or the file name of an image there.',
				'Layer image was not saved. Choose the image again.',
			),
			$pick['refused']
		);
	}
}
