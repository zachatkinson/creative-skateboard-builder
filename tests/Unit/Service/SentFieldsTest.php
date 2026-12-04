<?php
/**
 * A form's fields as the browser sent them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SentFields;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-34 (D-1238): the Build tab's documents and the plugin's settings read what was sent through
 * one reader.
 */
#[CoversClass( SentFields::class )]
final class SentFieldsTest extends TestCase {

	public function test_a_field_is_trimmed_text_or_empty(): void {
		$sent = array(
			'name'  => '  Street ',
			'count' => 3,
		);
		self::assertSame( 'Street', SentFields::text( $sent, 'name' ) );
		self::assertSame( '', SentFields::text( $sent, 'count' ), 'not text' );
		self::assertSame( '', SentFields::text( $sent, 'gone' ), 'not sent' );
		self::assertSame( array(), SentFields::map( 'a line' ), 'a line that is not a list of fields' );
		self::assertSame( $sent, SentFields::map( $sent ) );
	}
}
