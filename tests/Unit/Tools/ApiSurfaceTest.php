<?php
/**
 * The API snapshot holds every job the plugin schedules and every key it writes on an order item.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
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
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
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
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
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
	 * Every job the plugin schedules: the lists deactivation cancels (`Options::jobs()`, `Upkeep::jobs()`), and any
	 * `cbuild_` job a `JOB` constant names, read by `SourceCode` (the 1.11.0 release audit's ALL-K5-3, ALL-K5-14).
	 *
	 * @return list<string>
	 */
	private static function jobs(): array {
		$jobs = array_merge( Options::jobs(), Upkeep::jobs() );
		foreach ( SourceCode::files() as $file ) {
			if ( preg_match_all( "/const (?:string )?\\w*JOB\\w* = '(cbuild_[a-z_]+)'/", SourceCode::code( $file ), $found ) ) {
				$jobs = array_merge( $jobs, $found[1] );
			}
		}
		$jobs = array_values( array_unique( $jobs ) );
		sort( $jobs );
		return $jobs;
	}

	/**
	 * Each `admin_post_` action the plugin hooks, by name: the constant after `'admin_post_' .`, of a class the file
	 * imports or of its own namespace.
	 *
	 * @return list<string>
	 */
	private static function adminActions(): array {
		$actions = array();
		foreach ( SourceCode::files() as $file ) {
			$code = SourceCode::code( $file );
			preg_match_all( "/add_action\\(\\s*'admin_post_'\\s*\\.\\s*(\\w+)::(\\w+)/", $code, $found, PREG_SET_ORDER );
			foreach ( $found as $hook ) {
				// Imported, or of the file's own namespace.
				$class = 1 === preg_match( '/^use ([\\w\\\\]+\\\\' . $hook[1] . ');$/m', $code, $used ) ? $used[1] : ( 1 === preg_match( '/^namespace ([\\w\\\\]+);$/m', $code, $space ) ? $space[1] . '\\' . $hook[1] : $hook[1] );
				$actions[] = (string) constant( $class . '::' . $hook[2] );
			}
		}
		sort( $actions );
		return $actions;
	}

	// DOCS-1 (D-2927): the tool finds each `admin_post_` hook itself, so the next one needs no line of its own. Held by
	// name, so a renamed action fails (ALL-K5-14).
	public function test_every_admin_post_action_the_plugin_hooks_is_in_the_snapshot(): void {
		$hooked = self::adminActions();
		self::assertCount( 4, $hooked, 'the four actions read' );
		$held = (array) self::snapshot()['admin_actions'];
		sort( $held );
		self::assertSame( $hooked, $held );
	}

	public function test_every_job_the_plugin_schedules_is_in_the_snapshot(): void {
		$scheduled = self::snapshot()['scheduled_actions'];
		self::assertIsArray( $scheduled );
		self::assertContains( ImportExpiry::JOB, self::jobs() );
		sort( $scheduled );
		self::assertSame( self::jobs(), $scheduled );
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
	public function test_each_public_name_read_from_a_class_of_its_own_is_in_the_snapshot( string $group, array $names ): void {
		$held = self::snapshot()[ $group ] ?? null;
		self::assertIsArray( $held );
		self::assertNotSame( array(), $names );
		self::assertSame( array(), array_values( array_diff( $names, $held ) ) );
	}
}
