<?php
/**
 * Options.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Cart\CartLineExtension;
use CreativeBranding\SkateboardBuilder\Support\GraphicNoteClass;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Tests\Support\HooksRow;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The lists uninstall, deactivation and the API snapshot read: every name the plugin stores under, each prefixed.
 */
final class OptionsTest extends TestCase {

	public function test_every_option_is_listed_once_with_the_prefix(): void {
		$names = Options::names();
		self::assertSame( array( 'cbuild_db_version', 'cbuild_migrations', 'cbuild_migration_lock', 'cbuild_settings', 'cbuild_reindex_state', 'cbuild_reindex_owed', 'cbuild_import_state', 'cbuild_import_rows', 'cbuild_endpoints', 'cbuild_check_run', 'cbuild_check_fresh', 'cbuild_picture_failed', 'cbuild_picture_bytes', 'cbuild_my_builds_endpoint', 'cbuild_graphic_name_key', 'cbuild_setup_hidden' ), $names );
		self::assertSame( $names, array_unique( $names ) );
		foreach ( $names as $name ) {
			self::assertStringStartsWith( 'cbuild_', $name );
		}
	}

	public function test_the_site_transients_carry_the_transient_prefix(): void {
		self::assertSame( array( 'cbuild_update_manifest' ), Options::siteTransients() );
		foreach ( Options::siteTransients() as $transient ) {
			self::assertStringStartsWith( Options::TRANSIENT_PREFIX, $transient );
		}
	}

	public function test_the_jobs_are_the_ones_deactivation_cancels(): void {
		self::assertSame( array( 'cbuild_migrate', 'cbuild_index_part', 'cbuild_reindex', 'cbuild_import', 'cbuild_compose_picture', 'cbuild_prune_pictures', 'cbuild_make_print_file', 'cbuild_requeue_print_files' ), Options::jobs() );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Service\GraphicApproval::PRINT_JOB, \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::JOB, 'the job the approval queues is the one deactivation cancels' );
		self::assertSame( 'cbuild_migrate', Options::JOB_MIGRATE );
	}

	public function test_the_meta_and_settings_keys_are_the_ones_uninstall_and_the_snapshot_read(): void {
		self::assertSame( array( '_cbuild_specs', '_cbuild_spec_table', '_cbuild_layer', '_cbuild_not_offered', '_cbuild_rank', '_cbuild_rows', '_cbuild_seed', '_cbuild_pack', '_cbuild_graphic', '_cbuild_takes_graphic', '_cbuild_slots', '_cbuild_rules', '_cbuild_presets', '_cbuild_assembly', '_cbuild_picture', '_cbuild_layout', '_cbuild_settings' ), Options::metaKeys() );
		self::assertSame( array( '_cbuild_slots', '_cbuild_rules', '_cbuild_presets', '_cbuild_assembly', '_cbuild_picture', '_cbuild_layout', '_cbuild_settings' ), Options::kitDocuments() );
		self::assertSame( array( 'cbuild_kit' ), Options::productTypes() );
		self::assertSame( array( 'cbuild', 'cbuild_children', 'cbuild_parent', 'cbuild_slot', 'cbuild_graphic', 'cbuild_for' ), Options::cartKeys() );
		self::assertSame( array( 'role', 'build', 'parent', 'slot', 'name', 'removed' ), CartLineExtension::fields() );
		self::assertSame( array( '_cbuild_id', '_cbuild_role', '_cbuild_parent', '_cbuild_children', '_cbuild_slot', '_cbuild_snapshot', '_cbuild_graphic_line', '_cbuild_graphic_review', '_cbuild_graphic_print', '_cbuild_graphic_lead_days', '_cbuild_graphic_paid_back', '_cbuild_line_for' ), Options::orderItemKeys(), 'from 1.14.0 the answer an order placed on 1.13.0 holds is hidden (#420)' );
		self::assertLessThanOrEqual( 32, strlen( Options::PRODUCT_TYPE_KIT ), 'a term\'s slug, well inside its 200 characters' );
		self::assertSame( array( 'cbuild_spec_table', 'cbuild_graphic' ), Options::postTypes() );
		self::assertStringStartsWith( 'cbuild_', \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::POST_TYPE );
		self::assertSame( array_keys( \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings::RANGES ), \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::SETTINGS, 'the settings keys the domain reads' );
		self::assertSame( \CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings::keys(), \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::PRINTING, 'and the printing\'s' );
		self::assertLessThanOrEqual( 20, strlen( \CreativeBranding\SkateboardBuilder\Support\GraphicKeys::POST_TYPE ), 'a post type\'s name, at most 20 characters' );
		self::assertStringStartsWith( 'cbuild_', Options::POST_TYPE_SPEC_TABLE );
		self::assertLessThanOrEqual( 20, strlen( Options::POST_TYPE_SPEC_TABLE ), 'a post type\'s name is at most 20 characters' );
		self::assertSame( array( 'attribute_mapping', 'source_order', 'build_discount', 'fixed_coupons', 'rate_limit', 'trusted_proxy_header', 'kit_defaults', 'recommended_order', 'graphic_megabytes', 'graphic_megapixels', 'graphic_count', 'graphic_hourly', 'graphic_site_count', 'graphic_unordered_days', 'graphic_ordered_days', 'graphic_space_margin', 'graphic_print_dpi', 'graphic_least_dpi', 'graphic_lead_days', 'graphic_white', 'graphic_print_type', 'graphic_print_bleed', 'graphic_refusals' ), Options::settingsKeys() );
		foreach ( Options::metaKeys() as $key ) {
			self::assertStringStartsWith( '_cbuild_', $key, 'hidden from the custom fields box, and the plugin\'s own' );
		}
	}

	/**
	 * The 1.14.0 audit's SRV-84 (D-4159): the kit's documents are listed once, by their names; their keys follow.
	 */
	public function test_each_kit_document_key_is_named_once_beside_its_declaration(): void {
		$code = SourceCode::code( 'src/Support/Options.php' );
		foreach ( array( 'SLOTS', 'RULES', 'PRESETS', 'ASSEMBLY', 'PICTURE', 'LAYOUT', 'SETTINGS' ) as $name ) {
			self::assertSame( 1, substr_count( $code, 'self::META_KIT_' . $name ), 'META_KIT_' . $name );
		}
		self::assertSame( array_values( Options::kitDocumentNames() ), Options::kitDocuments() );
	}

	public function test_the_group_and_the_log_source_are_the_slug(): void {
		self::assertSame( 'creative-skateboard-builder', Options::QUEUE_GROUP );
		self::assertSame( 'creative-skateboard-builder', Options::LOG_SOURCE );
		self::assertSame( 'cbuild', Options::CACHE_GROUP );
	}

	// Spec review of milestone 7, should-fix: classes HOOKS.md promises a theme were not in the API's snapshot, so
	// `composer api:check` would not notice one renamed. Every class in a table of HOOKS.md's is in the list the
	// snapshot is made from; api:check holds the other way.
	public function test_every_class_hooks_md_lists_in_a_table_is_in_the_api_surface(): void {
		$hooks = (string) file_get_contents( dirname( __DIR__, 3 ) . '/docs/HOOKS.md' );
		// The tables headed Class alone: the admin screens' handles and Offer's id are named the same way, and are no
		// classes (M15's audit added their tables).
		preg_match_all( '/^\| Class \|.*\n\|[- |]+\|\n((?:\|.*\n)+)/m', $hooks, $tables );
		preg_match_all( '/^\| `(cbuild-[a-z0-9_-]+)` \| \d+\.\d+\.\d+ \|/m', implode( '', $tables[1] ), $rows );
		self::assertNotSame( array(), $rows[1] );
		self::assertContains( 'cbuild-board__layer', $rows[1], 'the classes are read from their tables' );
		self::assertSame( array(), array_values( array_diff( $rows[1], ThemeClasses::all() ) ) );
		self::assertContains( 'cbuild-board__layer', ThemeClasses::all(), 'the board\'s layers, which cbuild_part_classes reaches' );
		self::assertContains( 'cbuild-cart-picture', ThemeClasses::all() );
	}

	// Cowork's 1.5.0 review, F6 (#205): HOOKS.md said to set `--cbuild-maple` on `.cbuild-builder`, a class no element
	// has. Every class a selector in HOOKS.md or SETTINGS.md names is one the plugin prints: in a template's or the
	// code's `class="…"`, as an Interactivity class directive, in a template's class variable, or in the API's list.
	public function test_every_class_a_selector_in_the_docs_names_is_one_the_plugin_prints(): void {
		$root    = dirname( __DIR__, 3 );
		$printed = array_fill_keys( ThemeClasses::all(), true );
		foreach ( array( 'templates', 'src' ) as $folder ) {
			// Code alone, read by SourceCode: a class a comment names is not printed (the 1.11.0 release audit's ALL-K5-3).
			foreach ( SourceCode::files( $folder ) as $file ) {
				$code = SourceCode::code( $file );
				preg_match_all( '/class="([^"]*)"|data-wp-class--([a-z0-9_-]+)|\$[a-z_]*class[a-z_]*\s*=\s*\'([^\']*)\'/', $code, $found );
				foreach ( array_merge( $found[1], $found[2], $found[3] ) as $value ) {
					foreach ( preg_split( '/\s+/', $value ) ?: array() as $class ) {
						$printed[ $class ] = true;
					}
				}
			}
		}
		self::assertArrayHasKey( 'cbuild', $printed, 'the builder\'s root, from its template\'s class variable' );
		$named = array();
		foreach ( array( 'HOOKS.md', 'SETTINGS.md' ) as $doc ) {
			preg_match_all( '/`(\.[^`\n]*)`/', (string) file_get_contents( $root . '/docs/' . $doc ), $selectors );
			foreach ( $selectors[1] as $selector ) {
				preg_match_all( '/\.(cbuild[a-z0-9_-]*)/', $selector, $classes );
				foreach ( $classes[1] as $class ) {
					$named[ $class ] = $doc;
				}
			}
		}
		self::assertArrayHasKey( 'cbuild__stage', $named, 'the selectors are read from the docs' );
		self::assertSame( array(), array_diff_key( $named, $printed ), 'a class the docs name that no element has' );
	}

	// The 1.6.0 audit's S6-19: the test above seeds what is printed with ThemeClasses' own list, so a class the list
	// promises a theme and nothing prints passed. Each is found here where the plugin prints it, without the list: as
	// a word in templates/, src/ or assets/src/ (a class attribute, an Interactivity class directive, the store's
	// script), or as its constant, `ThemeClasses::NAME`, anywhere but in ThemeClasses itself.
	public function test_every_class_promised_a_theme_is_printed_somewhere_but_its_own_list(): void {
		$found = '';
		foreach ( array( 'templates', 'src', 'assets/src' ) as $folder ) {
			// Read by SourceCode, a PHP file's comments left out (the 1.11.0 release audit's ALL-K5-3).
			foreach ( SourceCode::files( $folder, array( 'php', 'ts' ) ) as $path ) {
				// The lists themselves left out: ThemeClasses' and, from 1.11.0, the deck note's class of its own (D-3257).
				if ( str_ends_with( $path, '/Support/ThemeClasses.php' ) || str_ends_with( $path, '/Support/GraphicNoteClass.php' ) ) {
					continue;
				}
				$found .= SourceCode::code( $path ) . "\n";
			}
		}
		$printed = array();
		foreach ( array( ThemeClasses::class, GraphicNoteClass::class ) as $list ) {
			$short = substr( $list, (int) strrpos( $list, '\\' ) + 1 );
			foreach ( ( new \ReflectionClass( $list ) )->getReflectionConstants() as $constant ) {
				$class = $constant->getValue();
				if ( ! is_string( $class ) ) {
					continue;
				}
				// A word of its own, or an Interactivity class directive's name (`data-wp-class--cbuild-cards--compact`).
				$literal = 1 === preg_match( '/(?:(?<![a-z0-9_-])|(?<=data-wp-class--))' . preg_quote( $class, '/' ) . '(?![a-z0-9_-])/', $found );
				if ( $literal || str_contains( $found, $short . '::' . $constant->getName() ) ) {
					$printed[] = $class;
				}
			}
		}
		self::assertContains( 'cbuild-graphic-note', $printed, 'the deck note\'s class, printed through its constant (#352, D-3257)' );
		self::assertContains( 'cbuild-quantity', $printed, 'a class printed only through its constant is found' );
		self::assertSame( array(), array_values( array_diff( ThemeClasses::all(), $printed ) ), 'a class promised a theme that nothing prints' );
	}

	// The milestone 16 review, S6 and A8: AR's classes were printed with no HOOKS.md row, so nothing said which a theme
	// may style. Every `cbuild-3d__` class a template prints is either a row of HOOKS.md's, kept by the API's snapshot,
	// or named here as the builder's own, with its reason; and nothing is named here that no template prints (D-1070).
	public function test_every_3d_class_a_template_prints_has_a_hooks_md_row_or_is_named_the_builders_own(): void {
		$root = dirname( __DIR__, 3 );
		// The builder's own: each may change in any release.
		$own     = array(
			'cbuild-3d__open--waiting', // View in 3D while its script loads.
			'cbuild-3d__note', // The 3D view's sizes line, its words the server's.
			'cbuild-3d__keys', // The keys' line and its two wordings, chosen by the pointer (D-589).
			'cbuild-3d__keys-fine',
			'cbuild-3d__keys-touch',
			'cbuild-3d__moves', // The keys' moves as buttons (D-589).
			'cbuild-3d__back', // Back to your artwork, while the shopper previews their graphic (#376, D-3825).
			'cbuild-3d__ar--ready', // The store's mark that the button shows.
			'cbuild-3d__ar-says', // The note's wordings, and which is unsaid.
			'cbuild-3d__ar-unsaid',
			'cbuild-3d__ar-camera', // The camera's wording and a Mac's, chosen by the pointer (D-1074).
			'cbuild-3d__ar-model',
			'cbuild-3d__ar-anchor', // Quick Look's hidden anchor (D-902).
			'cbuild-3d__ar-denied', // The note's line for a declined camera (D-1072).
			'cbuild-3d__ar-busy', // The words a press while the board is made says, never shown (D-2011).
			'cbuild-3d__ar-tip', // The overlay's pieces: a theme styles the overlay.
			'cbuild-3d__ar-live',
			'cbuild-3d__ar-controls',
			'cbuild-3d__qr-heading', // The QR dialog's pieces: a theme styles the dialog.
			'cbuild-3d__qr-code',
			'cbuild-3d__qr-share',
			'cbuild-3d__qr-link',
			'cbuild-3d__qr-said',
			'cbuild-3d__qr-styles', // The template holding the dialog's stylesheet link, which the 3D view's chunk copies (D-3979).
		);
		$printed = array();
		foreach ( glob( $root . '/templates/builder/*.php' ) ?: array() as $file ) {
			preg_match_all( '/class="([^"]*)"|data-wp-class--([a-z0-9_-]+)/', (string) file_get_contents( $file ), $found );
			foreach ( array_merge( $found[1], $found[2] ) as $value ) {
				foreach ( preg_split( '/\s+/', $value ) ?: array() as $class ) {
					if ( str_starts_with( $class, 'cbuild-3d__' ) ) {
						$printed[ $class ] = true;
					}
				}
			}
		}
		self::assertArrayHasKey( 'cbuild-3d__canvas', $printed, 'the classes are read from the templates' );
		preg_match_all( '/^\| `(cbuild-3d__[a-z0-9_-]+)` \| \d+\.\d+\.\d+ \|/m', (string) file_get_contents( $root . '/docs/HOOKS.md' ), $rows );
		self::assertSame( array(), array_values( array_diff( array_keys( $printed ), $rows[1], $own ) ), 'a class a template prints with no HOOKS.md row' );
		self::assertSame( array(), array_values( array_diff( $own, array_keys( $printed ) ) ), 'a class named the builder\'s own that no template prints' );
		self::assertSame( array(), array_values( array_intersect( $own, $rows[1] ) ), 'a class both public and the builder\'s own' );
		foreach ( array( 'cbuild-3d__ar', 'cbuild-3d__ar-button', 'cbuild-3d__ar-note', 'cbuild-3d__ar-failed', 'cbuild-3d__ar-overlay', 'cbuild-3d__qr' ) as $class ) {
			self::assertContains( $class, ThemeClasses::all(), 'See it at real size\'s classes are in the API\'s snapshot' );
		}
	}

	// The milestone 16 review, S15: `view.three.veiled` was in the schema and the state route, and missing from
	// HOOKS.md's `view.three` row, whose keys are public (D-487). Every key the schema gives `view.three` is named there.
	public function test_every_key_of_view_three_in_the_schema_is_named_in_hooks_md(): void {
		$root   = dirname( __DIR__, 3 );
		$schema = json_decode( (string) file_get_contents( $root . '/schema/state.json' ), true );
		self::assertIsArray( $schema );
		$keys = array();
		$find = static function ( array $node ) use ( &$find, &$keys ): void {
			foreach ( $node as $name => $child ) {
				if ( 'three' === $name && is_array( $child ) && isset( $child['properties']['ar'] ) && is_array( $child['properties'] ) ) {
					$keys = array_keys( $child['properties'] );
				} elseif ( is_array( $child ) ) {
					$find( $child );
				}
			}
		};
		$find( $schema );
		self::assertContains( 'shown', $keys, 'the keys are read from the schema' );
		$row = array( HooksRow::of( (string) file_get_contents( $root . '/docs/HOOKS.md' ), '| `view.three` |' ) );
		self::assertNotSame( array( '' ), $row );
		$missing = array();
		foreach ( $keys as $key ) {
			if ( ! str_contains( $row[0], '`' . $key . '`' ) ) {
				$missing[] = $key;
			}
		}
		self::assertSame( array(), $missing, 'a key of view.three that HOOKS.md does not name' );
	}
}
