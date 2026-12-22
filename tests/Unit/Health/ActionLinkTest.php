<?php
/**
 * ActionLink.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Health\ActionLink;
use PHPUnit\Framework\TestCase;

/**
 * W6-13 of the 1.13.0 whole read (D-3920): a Site Health result's links are one shape, the address and the words
 * escaped.
 */
final class ActionLinkTest extends TestCase {

	public function test_a_link_escapes_its_address_and_its_words(): void {
		self::assertSame( '<a href="https://example.com/wp-admin/?a=1&#038;b=2">Logs &amp; jobs</a>', ActionLink::to( 'https://example.com/wp-admin/?a=1&b=2', 'Logs & jobs' ) );
	}
}
