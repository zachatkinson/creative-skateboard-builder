<?php
/**
 * The log's source is named in the sentences by its constant.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-410: Site Health's and the privacy answers' sentences that send the shop to the logs pass
 * `Options::LOG_SOURCE` as a placeholder, so a translation never spells it. The French words are fr-ca's browser runs'.
 */
final class LogSourceWordsTest extends TestCase {

	public function test_no_sentence_spells_the_logs_source(): void {
		self::assertSame( array(), SourceCode::holding( 'under creative-skateboard-builder' ) );
	}
}
