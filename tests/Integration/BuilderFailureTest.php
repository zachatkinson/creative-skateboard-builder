<?php
/**
 * A builder that fails to render: one sentence for the shopper, a line in the log.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use RuntimeException;

/**
 * Spec, Resilience: a render that fails says one sentence, closes its buffer and is logged with the kit, worked out
 * once a request, its class and code logged and never its message, and read by a shop manager escaped.
 */
final class BuilderFailureTest extends IntegrationTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\RendersTheBuilder;

	/**
	 * A build with a deck picked: its place in the picture asks `cbuild_part_classes`, which these tests break. With
	 * nothing picked no place asks it, since the bar has no photo (D-1141).
	 */
	private function deck(): BuildLink {
		return new BuildLink( array( 'deck' => $this->parts['deck 8.0'] ) );
	}

	// The 1.8.0 release audit's PERF-5: what the builder shows is worked out once a request, but a failure was not kept,
	// so the page's title, its share card and the render each worked the builder out again, to fail again.
	public function test_a_failure_is_worked_out_once_a_request_for_the_title_the_card_and_the_render(): void {
		$asked = 0;
		add_filter(
			'cbuild_part_classes',
			static function () use ( &$asked ): array {
				++$asked;
				throw new RuntimeException( 'A plugin broke.' );
			}
		);
		$page = $this->page( new FakeLogger() );
		$base = (string) get_permalink( $this->kit );
		self::assertNull( $page->title( $this->kit, $this->deck(), $base ) );
		self::assertNull( $page->card( $this->kit, $this->deck(), $base, $this->service( ShareCard::class ) ) );
		self::assertSame( '<p class="cbuild-failed">This builder isn&#039;t available right now.</p>', $page->render( $this->kit, $this->deck(), $base ) );
		self::assertSame( 1, $asked, 'the builder worked out once, its failure kept' );
	}

	public function test_a_render_that_fails_says_the_builder_is_not_available_closes_its_buffer_and_is_logged_with_the_kit(): void {
		add_filter(
			'cbuild_part_classes',
			static function (): array {
				throw new RuntimeException( 'A plugin broke.' );
			}
		);
		$logger = new FakeLogger();
		$level  = ob_get_level();
		$html   = $this->page( $logger )->render( $this->kit, $this->deck(), get_permalink( $this->kit ) );

		self::assertSame( '<p class="cbuild-failed">This builder isn&#039;t available right now.</p>', $html, 'Spec, Resilience: the shopper reads one sentence, and no reason.' );
		self::assertSame( $level, ob_get_level() );
		self::assertSame(
			array(
				array(
					'level'   => Logger::ERROR,
					'message' => 'The builder could not be shown.',
					'context' => array(
						'kit'   => $this->kit,
						'class' => RuntimeException::class,
						'code'  => 0,
					),
				),
			),
			$logger->lines,
			'The kit and the failure\'s class and code, and nothing of the request or the message (SEC-4).'
		);
		$this->page( $logger )->render( $this->kit, $this->deck(), get_permalink( $this->kit ) );
		self::assertCount( 1, $logger->lines, 'A broken builder on a busy page is logged once an hour, not on every view.' );
		self::assertSame( array( 'render_' . $this->kit => true ), $logger->keys );
	}

	// The 1.8.0 release audit's SEC-4: a shopper's request logged the failure's message, which may quote what a plugin
	// put in it, an address among it (D-1111, docs/PRIVACY.md). The log takes the class and the code; the message is the
	// shop manager's notice alone. As MigrationTest's case of a message that quotes an address.
	public function test_a_failure_whose_message_quotes_an_address_logs_its_class_and_code_and_not_the_message(): void {
		add_filter(
			'cbuild_part_classes',
			static function (): array {
				throw new RuntimeException( 'no row for shopper+1@example.com from 203.0.113.7', 28 );
			}
		);
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries = array();
		$html    = $this->page( $this->service( Logger::class ) )->render( $this->kit, $this->deck(), get_permalink( $this->kit ) );
		$entries = array_values( array_filter( \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries, static fn( array $entry ): bool => 'The builder could not be shown.' === $entry['message'] ) );

		self::assertCount( 1, $entries, 'the failure is logged' );
		self::assertSame( array( RuntimeException::class, 28 ), array( $entries[0]['context']['class'] ?? null, $entries[0]['context']['code'] ?? null ) );
		self::assertStringNotContainsString( 'example.com', (string) wp_json_encode( $entries[0] ), 'the message stays out of the log' );
		self::assertStringNotContainsString( 'example.com', $html, 'and off a shopper\'s page' );
	}

	public function test_a_shop_manager_reads_why_a_render_failed_escaped(): void {
		add_filter(
			'cbuild_part_classes',
			static function (): array {
				throw new RuntimeException( 'A plugin broke <b>here</b>.' );
			}
		);
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$html = $this->page( new FakeLogger() )->render( $this->kit, $this->deck(), get_permalink( $this->kit ) );

		self::assertSame(
			'<p class="cbuild-failed">This builder isn&#039;t available right now.</p>'
			. '<p class="cbuild-failed__why">Shown to shop managers only: A plugin broke &lt;b&gt;here&lt;/b&gt;.</p>',
			$html
		);
	}

	public function test_a_render_that_fails_where_the_builder_holds_the_h1_keeps_it(): void {
		add_filter(
			'cbuild_part_classes',
			static function (): array {
				throw new RuntimeException( 'A plugin broke.' );
			}
		);
		self::assertSame(
			'<h1 class="cbuild__title">Complete</h1><p class="cbuild-failed">This builder isn&#039;t available right now.</p>',
			$this->page( new FakeLogger() )->render( $this->kit, $this->deck(), get_permalink( $this->kit ), true, true ),
			'The theme\'s title was taken out for the builder\'s (S12-1).'
		);
	}

	// S12-1: a published kit whose settings do not read (a rollback, a hand edit) passes the visitor's guard, and its
	// page has already lost the theme's title and form to the builder (PageHooks::kitLayout()).
	public function test_a_published_kit_whose_settings_do_not_read_says_the_builder_is_not_available_under_its_h1(): void {
		update_post_meta( $this->kit, Options::META_KIT_SLOTS, array( 'slots' => 'refused' ) );

		self::assertSame(
			'<h1 class="cbuild__title">Complete</h1><p class="cbuild-failed">This builder isn&#039;t available right now.</p>',
			$this->page( new FakeLogger() )->render( $this->kit, new BuildLink(), get_permalink( $this->kit ), true, true ),
			'Spec, Resilience: the sentence, under the one h1 the page has.'
		);
		self::assertSame(
			'<p class="cbuild-failed">This builder isn&#039;t available right now.</p>',
			$this->page( new FakeLogger() )->render( $this->kit, new BuildLink(), get_permalink( $this->kit ) ),
			'A builder in the theme\'s summary leaves the h1 to the theme.'
		);

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		self::assertSame(
			'<p class="cbuild-failed">This builder isn&#039;t available right now.</p>'
			. '<p class="cbuild-failed__why">Shown to shop managers only: The builder cannot read this kit&#039;s settings, so no shopper can open it. Open its Build tab, put right what it names, and save.</p>',
			$this->page( new FakeLogger() )->render( $this->kit, new BuildLink(), get_permalink( $this->kit ) )
		);
	}
}
