<?php
/**
 * The API snapshot holds every job the plugin schedules and every key it writes on an order item.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
use CreativeBranding\SkateboardBuilder\Order\LineKeys;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Privacy\GraphicPrivacyHooks;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\PackFaces;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Health\NameKeyAction;
use CreativeBranding\SkateboardBuilder\Health\NameKeyHealth;
use CreativeBranding\SkateboardBuilder\Health\SpaceHealth;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\TicketPage;
use CreativeBranding\SkateboardBuilder\Service\WheelFaceFindings;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * `composer api:check` sees only what `tools/api-surface.php` reads into the snapshot. A job or a key held on a class
 * of its own, as 1.7.0's are (D-1351), reaches it only when the tool reads that class (the 1.7.0 release audit's
 * SPEC-3 and DOCS-3, D-1705).
 */
#[Group( 'tools' )]
final class ApiSurfaceTest extends TestCase {

	/**
	 * The committed snapshot.
	 *
	 * @return array<string, mixed>
	 */
	private static function snapshot(): array {
		$snapshot = json_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . '/tests/Fixtures/api-surface.json' ), true );
		self::assertIsArray( $snapshot );
		return $snapshot;
	}

	/**
	 * Every `cbuild_` job named by a `JOB` constant in `src/`.
	 *
	 * @return list<string>
	 */
	private static function jobs(): array {
		$jobs     = array();
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( str_ends_with( (string) $file, '.php' ) && preg_match_all( "/const (?:string )?JOB = '(cbuild_[a-z_]+)'/", (string) file_get_contents( (string) $file ), $found ) ) {
				$jobs = array_merge( $jobs, $found[1] );
			}
		}
		return $jobs;
	}

	// DOCS-1 (D-2927): the tool finds each `admin_post_` hook itself, so the next one needs no line of its own.
	public function test_every_admin_post_action_the_plugin_hooks_is_in_the_snapshot(): void {
		$hooked   = 0;
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( dirname( __DIR__, 3 ) . '/src', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			$hooked += (int) preg_match_all( "/add_action\\(\\s*'admin_post_/", (string) file_get_contents( (string) $file ) );
		}
		self::assertSame( 4, $hooked, 'a new admin-post action joins the list above' );
		self::assertCount( $hooked, (array) self::snapshot()['admin_actions'] );
	}

	public function test_every_job_the_plugin_schedules_is_in_the_snapshot(): void {
		$scheduled = self::snapshot()['scheduled_actions'];
		self::assertIsArray( $scheduled );
		self::assertContains( ImportExpiry::JOB, self::jobs() );
		foreach ( self::jobs() as $job ) {
			self::assertContains( $job, $scheduled, $job );
		}
	}

	public function test_the_order_items_lines_for_people_are_in_the_snapshot_apart_from_the_keys_it_hides(): void {
		$snapshot = self::snapshot();
		$shown    = $snapshot['shown_order_item_keys'] ?? null;
		self::assertIsArray( $shown, 'The snapshot has no shown_order_item_keys.' );
		$keys = array_values( ( new ReflectionClass( LineKeys::class ) )->getConstants() );
		self::assertSame( array( LineKeys::ASSEMBLY, LineKeys::TOLD ), $keys );
		foreach ( $keys as $key ) {
			self::assertContains( $key, $shown );
			self::assertNotContains( $key, (array) $snapshot['order_item_keys'] );
		}
	}

	/**
	 * The 1.9.0 release audit's DOCS-1 (D-2316): names HOOKS.md documents as public that the tool read from no source, so
	 * renaming one left `composer api:check` green.
	 *
	 * @return array<string, array{string, list<string>}>
	 */
	public static function held(): array {
		return array(
			'the upload\'s refusals'         => array( 'rest_error_codes', array_column( UploadRefusal::cases(), 'value' ) ),
			'the graphics\' stale nonce'     => array( 'rest_error_codes', array( GraphicAnswers::STALE ) ),
			'the graphics\' privacy tools'   => array( 'privacy_tools', array( GraphicPrivacyHooks::ID ) ),
			'the check\'s wheel faces'       => array( 'check_codes', array( WheelFaceFindings::REFUSED, PackFaces::FALLS_BACK ) ),
			'the builder address\'s words'   => array( 'query_params', array( GraphicView::SAID, OverflowedUpload::SENT ) ),
			// The 1.10.0 audit's DOCS-1 (D-2927): a test named `TEST` alone, the admin-post actions but the ticket's, and
			// the one setting kept on a domain class.
			'Site Health\'s 1.10.0 tests'    => array( 'site_health_tests', array( SpaceHealth::TEST, NameKeyHealth::TEST ) ),
			'the admin-post actions'         => array( 'admin_actions', array( TicketPage::ACTION, GraphicReviewActions::ACTION, GraphicReviewActions::FILE, NameKeyAction::ADOPT ) ),
			'the shop\'s switch defaults'    => array( 'settings_keys', array( ShopSwitches::SETTING ) ),
			// The 1.11.0 audit's ALL-M-1 (D-3351): the graphic's codes HOOKS.md publishes that no group read, and the
			// emails' IDs, which a shop's settings and a plugin's filters name.
			'the editor\'s refusal'          => array( 'rest_error_codes', array( EditorRefused::CODE ) ),
			'the graphic\'s order refusals'  => array( 'graphic_order_refusals', array_column( OrderRefusal::cases(), 'value' ) ),
			'the review\'s refusals'         => array( 'graphic_review_refusals', array_column( ReviewRefusal::cases(), 'value' ) ),
			'the pay-back\'s refusals'       => array( 'graphic_review_refusals', array_column( PayBackRefusal::cases(), 'value' ) ),
			'the graphic\'s emails'          => array( 'emails', array( 'cbuild_graphic_waiting', 'cbuild_graphic_approved', 'cbuild_graphic_refused' ) ),
		);
	}

	/**
	 * @param string       $group The snapshot's group.
	 * @param list<string> $names The names it holds.
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider( 'held' )]
	public function test_each_public_name_of_the_graphics_and_the_wheel_faces_is_in_the_snapshot( string $group, array $names ): void {
		$held = self::snapshot()[ $group ] ?? null;
		self::assertIsArray( $held );
		self::assertNotSame( array(), $names );
		self::assertSame( array(), array_values( array_diff( $names, $held ) ) );
	}
}
