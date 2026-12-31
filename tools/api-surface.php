<?php
/**
 * The public API, read from the code (docs/AUDIT.md: Contracts). `--write` rewrites tests/Fixtures/api-surface.json;
 * `--check` fails when the code's API differs from the snapshot, when an item is missing from docs/HOOKS.md, or when
 * the changelog's entry for the version HOOKS.md dates it to does not name it. A change to the API is therefore four
 * edits in one commit: the code, the snapshot, HOOKS.md and CHANGELOG.md (CLAUDE.md).
 *
 * What it reads, and from where, each group by its key in the snapshot (a check below holds the list to the groups):
 *   `filters`, `actions`  apply_filters()/do_action() of a cbuild_* hook, anywhere the plugin ships;
 *   `listened_actions`    add_action() of a cbuild_* hook named in the call itself: one another plugin does, and the
 *                         plugin acts on. Its own jobs' hooks are named by Support\Options and listed with them;
 *   `constants`           CBUILD_* constants: those a site may define (checked with defined()) and those the plugin
 *                         defines for others to read;
 *   `options`, `site_transients`, `scheduled_actions` (with the upkeep's jobs), `queue_group`, `log_source`,
 *   `meta_keys`, `post_types`, `product_types`, `cart_item_keys`, `order_item_keys`, `settings_keys` (with the shop's
 *   switches' key, Domain\Kit\ShopSwitches::SETTING)
 *                         Support\Options;
 *   `upkeep_group`        the upkeep's group, Port\Upkeep's GROUP;
 *   `shown_order_item_keys` Order\LineKeys' constants: the kit's two lines the order screen shows; from 1.13.0 with
 *                         Support\BoardForKeys' ORDER, who the board is for (D-3891);
 *   `cart_item_fields`    Cart\CartLineExtension::fields();
 *   `tables`              Support\Tables;
 *   `rest_routes`         register_rest_route( 'cbuild/v1' or RestNamespace::NAME, ... );
 *   `rest_route_args`     each route's arguments, and a digest of their schemas without the descriptions;
 *   `rest_error_codes`    the codes src/Rest and src/Abilities answer with, the upload's refusals
 *                         (Domain\Graphic\UploadRefusal), Rest\GraphicAnswers' STALE, Domain\Graphic\EditorRefused's
 *                         CODE and Front\GraphicForm's LIMITED;
 *   `graphic_order_refusals` Domain\Graphic\OrderRefusal's cases: why the cart refuses a deck's graphic;
 *   `graphic_review_refusals` Domain\Graphic\ReviewRefusal's and PayBackRefusal's cases: why staff's review or Mark
 *                         as paid back was refused;
 *   `emails`              each email's ID under src/Order/Email, as its constructor gives it to WooCommerce, a literal
 *                         or a constant of Service\GraphicEmailIds (SRV-12);
 *   `abilities`           wp_register_ability();
 *   `ability_schemas`     each ability's input and output schema, by a digest as the document schemas are;
 *   `cli_commands`, `cli_synopses`
 *                         WP_CLI::add_command(), and each command's arguments and flags, from the OPTIONS of its
 *                         doc comment, which is what WP-CLI itself reads them from;
 *   `csv_columns`         Service\SpecSheet::columns(): the export's headings, which the import matches;
 *   `site_health_tests`   each TEST constant of src/Health;
 *   `blocks`, `block_attributes`
 *                         block.json under assets/src;
 *   `link_params`         the build link's parameters, as Front\BuildLink writes them;
 *   `query_params`, `account_endpoints`, `admin_actions`, `list_columns`, `privacy_tools`
 *                         the names a shop, a theme or another plugin may hold on to: an address's parameter, an
 *                         account endpoint, an admin-post or bulk action, a list column and the privacy tools' IDs;
 *   `admin_scripts`, `admin_styles`
 *                         the admin screens' script and style handles, from src/Admin;
 *   `admin_fields`        the Catalogue check's button, action, parts' field and nonce action;
 *   `css_classes`         Support\ThemeClasses::all(): the classes a theme may style;
 *   `dom_events`          'cbuild:*' strings under assets/src;
 *   `css_properties`      each `--cbuild-*` the builder's stylesheets define, which a theme sets to restyle it;
 *   `schemas`, `schema_digests`
 *                         schema/*.json, each by its path, and each one's content by a digest of its decoded JSON, so
 *                         a schema cannot change shape without the snapshot changing with it;
 *   `spec_keys`, `spec_kinds`
 *                         Domain\Spec\SpecKey's cases, with each one's kind and unit;
 *   `index_sources`       Domain\Spec\Origin's cases, as the index's `source` column held them;
 *   `message_codes`, `severities`, `sources`
 *                         Domain\Rule\MessageCode's cases, with the severities and sources a finding carries;
 *   `build_problems`      Domain\Fit\Problem's cases: why the validator refuses a build;
 *   `rule_ids`, `message_values`
 *                         Domain\Rule\RuleId's cases, with the names of the values each message code carries;
 *   `refusal_codes`       the cases of the domain's five error enums: why a document, a spec, a measure, a part or a
 *                         sum was refused;
 *   `cart_refusals`       Service\CartRefusal's cases: why a build is not added to the cart;
 *   `check_codes`         the Catalogue check's finding codes and notes, from its service, PackFaces and *Findings;
 *   `import_codes`        the spec import's codes: why a file is not read and why a row is not written.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- A build script, run outside WordPress.

$cbuild_root = dirname( __DIR__ );
$cbuild_mode = $argv[1] ?? '--check';
if ( ! in_array( $cbuild_mode, array( '--check', '--write' ), true ) ) {
	fwrite( STDERR, "Usage: php tools/api-surface.php --check|--write\n" );
	exit( 1 );
}

/**
 * Every PHP file the plugin ships.
 *
 * @param string $root The repository.
 * @return string[]
 */
function cbuild_api_php_files( string $root ): array {
	$files = array( $root . '/creative-skateboard-builder.php', $root . '/uninstall.php' );
	if ( is_dir( $root . '/src' ) ) {
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/src', FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( str_ends_with( (string) $file, '.php' ) ) {
				$files[] = (string) $file;
			}
		}
	}
	return array_values( array_filter( $files, 'is_file' ) );
}

/**
 * Every file under a directory with a suffix.
 *
 * @param string $dir    Directory.
 * @param string $suffix File suffix.
 * @return string[]
 */
function cbuild_api_files( string $dir, string $suffix ): array {
	if ( ! is_dir( $dir ) ) {
		return array();
	}
	$out      = array();
	$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $iterator as $file ) {
		if ( str_ends_with( (string) $file, $suffix ) ) {
			$out[] = (string) $file;
		}
	}
	// The disk's order is not the same on every file system (APFS and ext4 differ), and the snapshot is compared in order.
	sort( $out, SORT_STRING );
	return $out;
}

/**
 * The changelog's entries by version ('Unreleased' included), each with its text.
 *
 * @param string $changelog CHANGELOG.md.
 * @return array<string, string>
 */
function cbuild_api_changelog_entries( string $changelog ): array {
	$entries = array();
	$parts   = preg_split( '/^## \\[([^\\]]+)\\].*$/m', $changelog, -1, PREG_SPLIT_DELIM_CAPTURE );
	for ( $i = 1; $i + 1 < count( $parts ?: array() ); $i += 2 ) {
		$entries[ $parts[ $i ] ] = $parts[ $i + 1 ];
	}
	return $entries;
}

/**
 * The version docs/HOOKS.md gives an item: the first on a line that names it, or, where a heading names it, the first
 * before the next heading.
 *
 * @param string $hooks docs/HOOKS.md.
 * @param string $item  The item.
 */
function cbuild_api_since( string $hooks, string $item ): ?string {
	$lines   = explode( "\n", $hooks );
	$version = '/\\b(\\d+\\.\\d+\\.\\d+)\\b/';
	foreach ( $lines as $at => $line ) {
		if ( ! str_contains( $line, '`' . $item . '`' ) ) {
			continue;
		}
		if ( 1 === preg_match( $version, $line, $found ) ) {
			return $found[1];
		}
		if ( ! str_starts_with( $line, '#' ) ) {
			continue;
		}
		$count = count( $lines );
		for ( $next = $at + 1; $next < $count && ! str_starts_with( $lines[ $next ], '#' ); $next++ ) {
			if ( 1 === preg_match( $version, $lines[ $next ], $found ) ) {
				return $found[1];
			}
		}
	}
	return null;
}

/**
 * Every match of a pattern's first group across files, sorted and unique.
 *
 * @param string[] $files   Files.
 * @param string   $pattern Pattern with one group.
 * @return string[]
 */
function cbuild_api_matches( array $files, string $pattern ): array {
	$out = array();
	foreach ( $files as $file ) {
		$code = (string) file_get_contents( $file );
		if ( preg_match_all( $pattern, $code, $m ) ) {
			$out = array_merge( $out, $m[1] );
		}
	}
	$out = array_values( array_unique( $out ) );
	sort( $out );
	return $out;
}

/**
 * The emails' IDs these files give WooCommerce: each `parent::__construct()`'s first argument, a literal or a
 * constant of `Service\GraphicEmailIds`, read from that class (the 1.13.0 release audit's SRV-12).
 *
 * @param list<string> $files The emails' files.
 * @param string       $ids   GraphicEmailIds' file.
 * @return list<string>
 */
function cbuild_api_emails( array $files, string $ids ): array {
	$constants = array();
	if ( is_file( $ids ) && preg_match_all( "/const string ([A-Z_]+) = '(cbuild_[a-z0-9_]+)'/", (string) file_get_contents( $ids ), $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $each ) {
			$constants[ $each[1] ] = $each[2];
		}
	}
	$out = array();
	foreach ( $files as $file ) {
		if ( preg_match_all( "/parent::__construct\\(\\s*(?:'(cbuild_[a-z0-9_]+)'|GraphicEmailIds::([A-Z_]+))/", (string) file_get_contents( $file ), $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $each ) {
				$out[] = '' !== $each[1] ? $each[1] : ( $constants[ $each[2] ?? '' ] ?? '' );
			}
		}
	}
	$out = array_values( array_unique( array_filter( $out, static fn( string $id ): bool => '' !== $id ) ) );
	sort( $out );
	return $out;
}

/**
 * The abilities registered in these files: each name given to wp_register_ability() as a literal, or as the class's
 * own `self::NAME`, read from the constant in the same file (D-1445).
 *
 * @param string[] $files PHP files.
 * @return string[]
 */
function cbuild_api_abilities( array $files ): array {
	$out = array();
	foreach ( $files as $file ) {
		$code = (string) file_get_contents( $file );
		if ( preg_match_all( "/wp_register_ability\\(\\s*'([^']+)'/", $code, $m ) ) {
			$out = array_merge( $out, $m[1] );
		}
		if ( 1 === preg_match( '/wp_register_ability\\(\\s*self::NAME\\b/', $code ) && 1 === preg_match( "/const (?:string )?NAME\\s*=\\s*'([^']+)';/", $code, $name ) ) {
			$out[] = $name[1];
		}
	}
	return cbuild_api_sorted( $out );
}

/**
 * A list sorted and unique, as cbuild_api_matches() gives each.
 *
 * @param string[] $items Items.
 * @return string[]
 */
function cbuild_api_sorted( array $items ): array {
	$items = array_values( array_unique( $items ) );
	sort( $items );
	return $items;
}

/**
 * A class's constants and list methods, without WordPress: the file is required with ABSPATH defined.
 *
 * @param string $root  The repository.
 * @param string $class Class name.
 * @return ReflectionClass<object>|null
 */
function cbuild_api_class( string $root, string $class ): ?ReflectionClass {
	$file = $root . '/src/' . str_replace( array( 'CreativeBranding\\SkateboardBuilder\\', '\\' ), array( '', '/' ), $class ) . '.php';
	if ( ! is_file( $file ) ) {
		return null;
	}
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', $root . '/' );
	}
	require_once $file;
	return class_exists( $class ) ? new ReflectionClass( $class ) : null;
}

/**
 * A backed enum's values, or an empty list.
 *
 * @param string $root  The repository.
 * @param string $class The enum's name.
 * @return string[]
 */
function cbuild_api_cases( string $root, string $class ): array {
	$enum = cbuild_api_class( $root, $class );
	if ( null === $enum || ! $enum->isEnum() ) {
		return array();
	}
	return cbuild_api_sorted( array_map( static fn( UnitEnum $c ): string => $c instanceof BackedEnum ? (string) $c->value : $c->name, $class::cases() ) );
}

/**
 * A static list method's answer, or an empty list.
 *
 * @param ReflectionClass<object>|null $class  Class.
 * @param string                       $method Method.
 * @return string[]
 */
function cbuild_api_list( ?ReflectionClass $class, string $method ): array {
	if ( null === $class || ! $class->hasMethod( $method ) ) {
		return array();
	}
	$out = $class->getMethod( $method )->invoke( null );
	$out = array_values( array_map( 'strval', is_array( $out ) ? $out : array() ) );
	sort( $out );
	return $out;
}

/**
 * A class constant's string value, or ''.
 *
 * @param ReflectionClass<object>|null $class Class.
 * @param string                       $name  Constant.
 */
function cbuild_api_const( ?ReflectionClass $class, string $name ): string {
	if ( null === $class || ! $class->hasConstant( $name ) ) {
		return '';
	}
	$value = $class->getConstant( $name );
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * A class's string constant, read from its source: for a class that cannot be loaded on its own here.
 *
 * @param string $file The class's file.
 * @param string $name The constant.
 * @return list<string> The value, or nothing where there is none.
 */
function cbuild_api_source_const( string $file, string $name ): array {
	$source = is_readable( $file ) ? (string) file_get_contents( $file ) : '';
	return 1 === preg_match( '/const string ' . preg_quote( $name, '/' ) . " = '([^']+)';/", $source, $found ) ? array( $found[1] ) : array();
}

/**
 * Every admin-post action hooked in these files: the name after `admin_post_`, a literal, or a class's constant read
 * from the file that declares the class (the 1.10.0 audit's DOCS-1, D-2927).
 *
 * @param string[] $files PHP files.
 * @return string[]
 */
function cbuild_api_admin_actions( array $files ): array {
	$actions = array();
	foreach ( $files as $file ) {
		if ( ! preg_match_all( "/add_action\\(\\s*'admin_post_(?:(cbuild_[a-z0-9_]+)'|'\\s*\\.\\s*([A-Za-z]+)::([A-Z_]+))/", (string) file_get_contents( $file ), $hooks, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $hooks as $hook ) {
			if ( '' !== $hook[1] ) {
				$actions[] = $hook[1];
				continue;
			}
			foreach ( $files as $declares ) {
				if ( basename( $declares ) === $hook[2] . '.php' ) {
					$actions = array_merge( $actions, cbuild_api_source_const( $declares, $hook[3] ) );
				}
			}
		}
	}
	return cbuild_api_sorted( $actions );
}

$cbuild_php = cbuild_api_php_files( $cbuild_root );
// Options::names() lists an option this release added, whose name is on StoredNames (D-1351): loaded first, as no
// autoloader runs here.
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\StoredNames' );
// Options::metaKeys() lists the mixed pack's key, which is on PackMeta from 1.8.0 (D-1901).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\PackMeta' );
// Options::postTypes() and ::metaKeys() list the shoppers' graphics' post type and meta, on GraphicKeys from 1.9.0.
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\GraphicKeys' );
// Options::cartKeys() and ::orderItemKeys() list a deck's graphic's keys, on GraphicLineKeys from 1.10.0 (D-2205).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\GraphicLineKeys' );
// ::orderItemKeys() lists the deck's line's days and its paid-back mark, on DeckLineKeys from 1.11.0 (D-3250).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\DeckLineKeys' );
// ::cartKeys() lists who the board is for, on BoardForKeys from 1.13.0, whose ORDER is a line the order screen shows (D-3891).
$cbuild_board_for = cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\BoardForKeys' );
// ThemeClasses::all() lists the deck's note's class, on GraphicNoteClass from 1.11.0 (D-3257).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\GraphicNoteClass' );
// Options::names() lists My builds' address, on MyBuildsAddress from 1.9.0 (#208, D-2192).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\MyBuildsAddress' );
// Options::names() lists the key graphics' stored names are made with, on GraphicNameKey from 1.10.0 (D-2700).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\GraphicNameKey' );
// Options::names() lists the Overview's hidden setup list, on SetupKeys from 1.14.0 (#391, D-4072).
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\SetupKeys' );
$cbuild_options = cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\Options' );
// The upkeep jobs' group and names (D-1773): the ports it names are loaded first, as there is no autoloader here.
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Port\\ImportExpiry' );
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Port\\PartsUpkeep' );
cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Port\\GraphicJobs' );
$cbuild_upkeep = cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Port\\Upkeep' );
// The classes a theme may style live in their own class from 1.6.0 (D-1094).
$cbuild_theme  = cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\ThemeClasses' );
$cbuild_tables = cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Support\\Tables' );
$cbuild_assets = array_merge( cbuild_api_files( $cbuild_root . '/assets/src', '.ts' ), cbuild_api_files( $cbuild_root . '/assets/src', '.js' ) );
$cbuild_blocks = array();
// Each block's attributes as its block.json gives them, by the block's name: a post saved with one keeps its
// attributes, so a rename or a new type is a change to the public API (audit 17, milestone 6).
$cbuild_block_attributes = array();
foreach ( cbuild_api_files( $cbuild_root . '/assets/src', 'block.json' ) as $cbuild_block_file ) {
	$cbuild_block = json_decode( (string) file_get_contents( $cbuild_block_file ), true );
	if ( is_array( $cbuild_block ) && isset( $cbuild_block['name'] ) && is_string( $cbuild_block['name'] ) ) {
		$cbuild_blocks[]                                  = $cbuild_block['name'];
		$cbuild_block_attributes[ $cbuild_block['name'] ] = is_array( $cbuild_block['attributes'] ?? null ) ? $cbuild_block['attributes'] : array();
	}
}
sort( $cbuild_blocks );
ksort( $cbuild_block_attributes );

$cbuild_tables_list = array_map( static fn( string $t ): string => cbuild_api_const( $cbuild_tables, 'PREFIX' ) . $t, cbuild_api_list( $cbuild_tables, 'all' ) );
sort( $cbuild_tables_list );

// The Catalogue check's screen and the pieces its form's fields are named in (D-1184).
$cbuild_check = array_merge( array( $cbuild_root . '/src/Admin/CheckScreen.php' ), cbuild_api_files( $cbuild_root . '/src/Admin/Check', '.php' ) );

$cbuild_surface = array(
	'filters'                 => cbuild_api_matches( $cbuild_php, "/apply_filters(?:_deprecated|_ref_array)?\\(\\s*'(cbuild_[a-z0-9_]+)'/" ),
	'actions'                 => cbuild_api_matches( $cbuild_php, "/do_action(?:_deprecated|_ref_array)?\\(\\s*'(cbuild_[a-z0-9_]+)'/" ),
	'listened_actions'        => cbuild_api_matches( $cbuild_php, "/add_action\\(\\s*'(cbuild_[a-z0-9_]+)'/" ),
	'constants'               => cbuild_api_matches( $cbuild_php, "/defined?\\(\\s*'(CBUILD_[A-Z0-9_]+)'/" ),
	'options'                 => cbuild_api_list( $cbuild_options, 'names' ),
	'site_transients'         => cbuild_api_list( $cbuild_options, 'siteTransients' ),
	'tables'                  => $cbuild_tables_list,
	// From 1.7.0 the upkeep jobs, filed in a group of their own, are listed beside the rest (D-1773).
	'scheduled_actions'       => cbuild_api_sorted( array_merge( cbuild_api_list( $cbuild_options, 'jobs' ), cbuild_api_list( $cbuild_upkeep, 'jobs' ) ) ),
	'upkeep_group'            => cbuild_api_const( $cbuild_upkeep, 'GROUP' ),
	'queue_group'             => cbuild_api_const( $cbuild_options, 'QUEUE_GROUP' ),
	'log_source'              => cbuild_api_const( $cbuild_options, 'LOG_SOURCE' ),
	'meta_keys'               => cbuild_api_list( $cbuild_options, 'metaKeys' ),
	'post_types'              => cbuild_api_list( $cbuild_options, 'postTypes' ),
	'product_types'           => cbuild_api_list( $cbuild_options, 'productTypes' ),
	'cart_item_keys'          => cbuild_api_list( $cbuild_options, 'cartKeys' ),
	'order_item_keys'         => cbuild_api_list( $cbuild_options, 'orderItemKeys' ),
	// The kit's item's two lines for people, from 1.7.0: the order screen shows them, so they are not among the keys it
	// hides above (S10-5, D-1177, D-1705).
	'shown_order_item_keys'   => cbuild_api_sorted( array_merge( array_values( array_map( 'strval', cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Order\\LineKeys' )?->getConstants() ?? array() ) ), null === $cbuild_board_for ? array() : array( (string) $cbuild_board_for->getConstant( 'ORDER' ) ) ) ),
	'cart_item_fields'        => cbuild_api_list( cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Cart\\CartLineExtension' ), 'fields' ),
	// With the shop's switch defaults, the one key kept on a domain class, which Options cannot name (D-2927).
	'settings_keys'           => cbuild_api_sorted( array_merge( cbuild_api_list( $cbuild_options, 'settingsKeys' ), cbuild_api_source_const( $cbuild_root . '/src/Domain/Kit/ShopSwitches.php', 'SETTING' ) ) ),
	'rest_routes'             => array_map( static fn( string $r ): string => 'cbuild/v1/' . ltrim( $r, '/' ), cbuild_api_matches( $cbuild_php, "/register_rest_route\\(\\s*(?:self::NAMESPACE|RestNamespace::NAME|'cbuild\\/v1')\\s*,\\s*'([^']+)'/" ) ),
	// From 1.9.0 also the upload's refusals, an enum of the domain's, and the graphics' stale nonce, a constant the
	// answers are made from (the 1.9.0 release audit's DOCS-1, D-2316).
	'rest_error_codes'        => cbuild_api_sorted(
		array_merge(
			cbuild_api_matches( array_merge( cbuild_api_files( $cbuild_root . '/src/Rest', '.php' ), cbuild_api_files( $cbuild_root . '/src/Abilities', '.php' ) ), "/(?:new WP_Error\\(\\s*|'code'\\s*=>\\s*|LimitAnswer::refusal\\(\\s*|self::refusal\\(\\s*)'(cbuild_[a-z0-9_]+)'/" ),
			cbuild_api_cases( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\UploadRefusal' ),
			// From 1.15.0 the refusals a route writes as `Service\CartRefusal`'s cases, which hold the codes the cart
			// answers with too (the 1.15.0 audit's P-5, D-4259).
			array_map(
				static fn( string $found ): string => (string) constant( ( cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Service\\CartRefusal' ) ?? throw new RuntimeException( 'No Service\\CartRefusal.' ) )->getName() . '::' . $found )->value,
				cbuild_api_matches( array_merge( cbuild_api_files( $cbuild_root . '/src/Rest', '.php' ), cbuild_api_files( $cbuild_root . '/src/Abilities', '.php' ) ), '/new WP_Error\\(\\s*CartRefusal::([A-Za-z]+)->value/' )
			),
			cbuild_api_source_const( $cbuild_root . '/src/Rest/GraphicAnswers.php', 'STALE' ),
			// From 1.14.0 the rate limit's code, which LimitAnswer reads from the upload form's constant (ADM-405).
			cbuild_api_source_const( $cbuild_root . '/src/Front/GraphicForm.php', 'LIMITED' ),
			// From 1.11.0 also the editor's refusal where the host has no image editor, a constant of the domain's (ALL-M-1).
			cbuild_api_source_const( $cbuild_root . '/src/Domain/Graphic/EditorRefused.php', 'CODE' ),
			// From 1.14.0 the unexpected failure's code, which the routes and the graphic form read from one constant (FRT-103).
			cbuild_api_source_const( $cbuild_root . '/src/Rest/UnavailableCode.php', 'CODE' )
		)
	),
	// The 1.11.0 audit's ALL-M-1 (D-3351): the graphic's codes HOOKS.md publishes that no group read. Why the Store API
	// refuses a deck's graphic at the cart; why staff's review or Mark as paid back was refused, sent back as
	// `cbuild_graphic_said`; and the emails' IDs, which WooCommerce's settings and a plugin's filters name.
	'graphic_order_refusals'  => cbuild_api_cases( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\OrderRefusal' ),
	'graphic_review_refusals' => cbuild_api_sorted(
		array_merge(
			cbuild_api_cases( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\ReviewRefusal' ),
			cbuild_api_cases( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\PayBackRefusal' )
		)
	),
	'emails'                  => cbuild_api_emails( cbuild_api_files( $cbuild_root . '/src/Order/Email', '.php' ), $cbuild_root . '/src/Service/GraphicEmailIds.php' ),
	'abilities'               => cbuild_api_abilities( $cbuild_php ),
	'cli_commands'            => cbuild_api_matches( $cbuild_php, "/WP_CLI::add_command\\(\\s*'([^']+)'/" ),
	'blocks'                  => $cbuild_blocks,
	'block_attributes'        => $cbuild_block_attributes,
	// The build link's parameters a shared link may carry, as BuildLink writes them; a slot's own key is the kit's.
	// The builder's own keys start with an underscore and may change in any release.
	'link_params'             => array_map( static fn( string $key ): string => 'cbuild[' . $key . ']', cbuild_api_matches( array( $cbuild_root . '/src/Front/BuildLink.php' ), "/\\\$query\\['([a-z][a-z0-9_]*)'\\]\\s*=/" ) ),
	// Names a shop, a theme or another plugin may hold on to: an address's parameter, an account endpoint, an
	// admin-post action and a bulk action, a list column, and the privacy tools' ID (audit of milestone 8).
	// From 1.9.0 the builder's address also carries what the graphic's plain form said, and that an upload was sent
	// past the host's limit (D-2316).
	'query_params'            => array_merge(
		cbuild_api_source_const( $cbuild_root . '/src/Front/MyBuildsView.php', 'PARAM' ),
		cbuild_api_source_const( $cbuild_root . '/src/Front/CompareView.php', 'PARAM' ),
		cbuild_api_source_const( $cbuild_root . '/src/Front/BuilderView/GraphicView.php', 'SAID' ),
		cbuild_api_source_const( $cbuild_root . '/src/Front/OverflowedUpload.php', 'SENT' ),
		// From 1.14.0 the Orders list's graphics to approve and the Products list's decks that take a graphic, which
		// the Overview links to (#391, D-4070).
		cbuild_api_source_const( $cbuild_root . '/src/Support/ToApproveKeys.php', 'PARAM' ),
		cbuild_api_source_const( $cbuild_root . '/src/Admin/Overview/Links.php', 'DECKS' )
	),
	'account_endpoints'       => cbuild_api_source_const( $cbuild_root . '/src/Front/SavedBuildHooks.php', 'ENDPOINT' ),
	'admin_actions'           => cbuild_api_admin_actions( $cbuild_php ),
	'list_columns'            => cbuild_api_source_const( $cbuild_root . '/src/Order/OrdersList.php', 'COLUMN' ),
	'privacy_tools'           => array_merge( cbuild_api_source_const( $cbuild_root . '/src/Privacy/PrivacyHooks.php', 'ID' ), cbuild_api_source_const( $cbuild_root . '/src/Privacy/GraphicPrivacyHooks.php', 'ID' ), cbuild_api_source_const( $cbuild_root . '/src/Privacy/BoardForExporter.php', 'ID' ) ),
	// The admin screens' script and style handles, which another plugin may load after or take off a screen (M15's
	// plan, "The public API it adds"): each screen's script on the admin kit is `cbuild-admin-<screen>`.
	'admin_scripts'           => cbuild_api_sorted(
		array_merge(
			cbuild_api_matches( cbuild_api_files( $cbuild_root . '/src/Admin', '.php' ), "/const (?:string\\s+)?SCRIPT\\s*=\\s*'(cbuild-[a-z0-9-]+)'/" ),
			array_map( static fn( string $screen ): string => 'cbuild-admin-' . $screen, cbuild_api_matches( cbuild_api_files( $cbuild_root . '/src/Admin', '.php' ), "/Assets::enqueue\\(\\s*'([a-z0-9-]+)'/" ) )
		)
	),
	'admin_styles'            => cbuild_api_matches( cbuild_api_files( $cbuild_root . '/src/Admin', '.php' ), "/const (?:string\\s+)?STYLE\\s*=\\s*'(cbuild-[a-z0-9-]+)'/" ),
	// The Catalogue check's "Offer in the builder again" (D-633): its button's id, the action it posts, the parts' field
	// and the form's nonce action. The form's other actions, Run the check and Read every part again, are its own.
	// From 1.9.0 the action is read by `PostedAction::of()` under `cbuild_action` and compared as `$action` (D-2346).
	'admin_fields'            => cbuild_api_sorted(
		array_merge(
			cbuild_api_matches( $cbuild_check, "/const (?:string\\s+)?(?:OFFER|NONCE)\\s*=\\s*'([^']+)'/" ),
			array_map( static fn( string $action ): string => implode( ',', cbuild_api_matches( array( $cbuild_root . '/src/Admin/PostedAction.php' ), "/isset\\( \\\$_POST\\['([a-z_]+)'\\] \\)/" ) ) . '=' . $action, cbuild_api_matches( $cbuild_check, "/'(offer)' === \\\$action\\b/" ) ),
			cbuild_api_matches( $cbuild_check, "/'(cbuild_parts\\[\\])'/" )
		)
	),
	'css_classes'             => cbuild_api_list( $cbuild_theme, 'all' ),
	'dom_events'              => cbuild_api_matches( $cbuild_assets, "/'(cbuild:[a-z0-9-]+)'/" ),
	// Defined in the stylesheets, read there with var(), or set by the script: a theme may set any of them. The sheets
	// printed inline that the builder's stylesheet takes in are its too: from 1.11.0 the layer's place is read there
	// alone (ALL-H-1, D-3340).
	'css_properties'          => cbuild_api_matches(
		array_merge(
			cbuild_api_files( $cbuild_root . '/assets/src', '.scss' ),
			array_map( static fn( string $sheet ): string => $cbuild_root . '/assets/src/inline/' . $sheet . '.css', cbuild_api_matches( cbuild_api_files( $cbuild_root . '/assets/src/builder', '.scss' ), '/@use "\.\.\/\.\.\/inline\/([a-z-]+)"/' ) ),
			$cbuild_assets
		),
		'/(?:^\s*|var\(|Property\(\s*\')(--cbuild-[a-z0-9-]+)/m'
	),
);

// The kit's document schemas. The digest is of the decoded document with its keys sorted, so re-indenting a file
// changes nothing and changing a bound, a pattern or a property does.
$cbuild_sort    = static function ( array &$node ) use ( &$cbuild_sort ): void {
	if ( ! array_is_list( $node ) ) {
		ksort( $node );
	}
	foreach ( $node as &$cbuild_child ) {
		if ( is_array( $cbuild_child ) ) {
			$cbuild_sort( $cbuild_child );
		}
	}
};
$cbuild_schemas = array();
$cbuild_digests = array();
foreach ( glob( $cbuild_root . '/schema/*.json' ) ?: array() as $cbuild_schema_file ) {
	$cbuild_schema = json_decode( (string) file_get_contents( $cbuild_schema_file ), true );
	if ( ! is_array( $cbuild_schema ) ) {
		fwrite( STDERR, 'schema/' . basename( $cbuild_schema_file ) . " is not a JSON object.\n" );
		exit( 1 );
	}
	$cbuild_sort( $cbuild_schema );
	$cbuild_name                    = 'schema/' . basename( $cbuild_schema_file );
	$cbuild_schemas[]               = $cbuild_name;
	$cbuild_digests[ $cbuild_name ] = hash( 'sha256', json_encode( $cbuild_schema, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) );
}
// Site Health's test ids, which a site's monitoring keys on.
$cbuild_surface['site_health_tests'] = cbuild_api_matches( (array) glob( $cbuild_root . '/src/Health/*.php' ), "/const (?:string )?TEST(?:_[A-Z_]+)?\\s*=\\s*'([^']+)'/" ); // Every Site Health test's ID, the graphics' memory note's too (D-2238), and one named TEST alone (D-2927).

// Each command's arguments and flags, as its OPTIONS section gives them: `Class::method` to the synopsis.
$cbuild_synopses = array();
foreach ( cbuild_api_files( $cbuild_root . '/src/Cli', '.php' ) as $cbuild_cli_file ) {
	preg_match_all( '#/\\*\\*(?:(?!\\*/).)*?\\#\\# OPTIONS((?:(?!\\*/).)*?)\\*/\\s*public function (\\w+)#s', (string) file_get_contents( $cbuild_cli_file ), $cbuild_docs, PREG_SET_ORDER );
	foreach ( $cbuild_docs as $cbuild_doc ) {
		$cbuild_options_text = (string) preg_replace( '/^\\s*\\*\\s\\#\\#.*\\z/ms', '', $cbuild_doc[1] );
		preg_match_all( '/^\\s*\\*\\s(\\[?(?:<|--[a-z])\\S+)\\s*$/m', $cbuild_options_text, $cbuild_flags );
		$cbuild_synopses[ basename( $cbuild_cli_file, '.php' ) . '::' . $cbuild_doc[2] ] = implode( ' ', $cbuild_flags[1] );
	}
}
ksort( $cbuild_synopses );
$cbuild_surface['cli_synopses'] = $cbuild_synopses;

// The CSV's columns and the abilities' output schemas. Both classes need only the translation functions to answer.
$cbuild_columns   = array();
$cbuild_abilities = array();
if ( is_file( $cbuild_root . '/src/Service/SpecSheet.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	require_once $cbuild_root . '/tests/Support/wp-shims.php';
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', $cbuild_root . '/' );
	}
	$cbuild_columns = ( 'CreativeBranding\\SkateboardBuilder\\Service\\SpecSheet' )::columns();
	foreach ( cbuild_api_files( $cbuild_root . '/src/Abilities', '.php' ) as $cbuild_ability_file ) {
		$cbuild_ability_class = 'CreativeBranding\\SkateboardBuilder\\Abilities\\' . basename( $cbuild_ability_file, '.php' );
		$cbuild_ability_names = cbuild_api_abilities( array( $cbuild_ability_file ) );
		if ( array() === $cbuild_ability_names || ! method_exists( $cbuild_ability_class, 'outputSchema' ) ) {
			continue;
		}
		// What an ability takes is held with what it gives: renaming an input breaks a caller as surely.
		$cbuild_ability_schema = array(
			'input'  => method_exists( $cbuild_ability_class, 'inputSchema' ) ? $cbuild_ability_class::inputSchema() : null,
			'output' => $cbuild_ability_class::outputSchema(),
		);
		$cbuild_sort( $cbuild_ability_schema );
		$cbuild_abilities[ $cbuild_ability_names[0] ] = hash( 'sha256', json_encode( $cbuild_ability_schema, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) );
	}
}
// Each route's arguments: their names, and a digest of their schemas with the descriptions left out, so a reworded
// description changes nothing and a renamed argument, a new bound or a pattern does.
$cbuild_route_args = array();
foreach ( cbuild_api_files( $cbuild_root . '/src/Rest', '.php' ) as $cbuild_route_file ) {
	$cbuild_route_class = 'CreativeBranding\\SkateboardBuilder\\Rest\\' . basename( $cbuild_route_file, '.php' );
	$cbuild_route_paths = cbuild_api_matches( array( $cbuild_route_file ), "/register_rest_route\\(\\s*(?:self::NAMESPACE|RestNamespace::NAME|'cbuild\\/v1')\\s*,\\s*'([^']+)'/" );
	if ( array() === $cbuild_route_paths || ! is_file( $cbuild_root . '/vendor/autoload.php' ) || ! method_exists( $cbuild_route_class, 'arguments' ) ) {
		continue;
	}
	$cbuild_route_schema = array_map(
		static function ( array $argument ): array {
			unset( $argument['description'] );
			return $argument;
		},
		$cbuild_route_class::arguments()
	);
	$cbuild_sort( $cbuild_route_schema );
	$cbuild_route_args[ 'cbuild/v1/' . ltrim( $cbuild_route_paths[0], '/' ) ] = implode( ' ', array_keys( $cbuild_route_schema ) ) . ' ' . hash( 'sha256', json_encode( $cbuild_route_schema, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) );
}
$cbuild_surface['rest_route_args'] = $cbuild_route_args;

$cbuild_surface['csv_columns']     = $cbuild_columns;
$cbuild_surface['ability_schemas'] = $cbuild_abilities;

$cbuild_surface['schemas']        = $cbuild_schemas;
$cbuild_surface['schema_digests'] = $cbuild_digests;

// The spec keys, from the domain's enum. The domain loads without WordPress, through Composer's loader.
$cbuild_spec_keys = array();
$cbuild_spec_enum = 'CreativeBranding\\SkateboardBuilder\\Domain\\Spec\\SpecKey';
if ( is_file( $cbuild_root . '/src/Domain/Spec/SpecKey.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	foreach ( $cbuild_spec_enum::cases() as $cbuild_spec_key ) {
		$cbuild_spec_unit                            = $cbuild_spec_key->unit();
		$cbuild_spec_keys[ $cbuild_spec_key->value ] = $cbuild_spec_key->kind()->value . ( null === $cbuild_spec_unit ? '' : ' ' . $cbuild_spec_unit->value );
	}
}
// From 1.8.0, `bushing_colour`, a choice on a class of its own, since 1.7.0 loads SpecKey before an update (D-2011).
$cbuild_bushing_enum = 'CreativeBranding\\SkateboardBuilder\\Domain\\Spec\\BushingColour';
if ( is_file( $cbuild_root . '/src/Domain/Spec/BushingColour.php' ) ) {
	$cbuild_spec_keys[ $cbuild_bushing_enum::KEY ] = 'choice';
}
$cbuild_surface['spec_keys']  = array_keys( $cbuild_spec_keys );
$cbuild_surface['spec_kinds'] = $cbuild_spec_keys;

// The sources a spec's value comes from, as the index's `source` column holds them.
$cbuild_index_sources = array();
$cbuild_origin_enum   = 'CreativeBranding\\SkateboardBuilder\\Domain\\Spec\\Origin';
if ( is_file( $cbuild_root . '/src/Domain/Spec/Origin.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	$cbuild_index_sources = array_column( $cbuild_origin_enum::cases(), 'value' );
}
$cbuild_surface['index_sources'] = $cbuild_index_sources;

// The message codes a finding carries, with its severities and sources.
$cbuild_rule_values = array(
	'message_codes' => array(),
	'severities'    => array(),
	'sources'       => array(),
);
if ( is_file( $cbuild_root . '/src/Domain/Rule/MessageCode.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	foreach ( array( 'message_codes' => 'MessageCode', 'severities' => 'Severity', 'sources' => 'Source' ) as $cbuild_group => $cbuild_enum ) { // phpcs:ignore WordPress.Arrays.ArrayDeclarationSpacing.AssociativeArrayFound
		$cbuild_enum = 'CreativeBranding\\SkateboardBuilder\\Domain\\Rule\\' . $cbuild_enum;
		foreach ( $cbuild_enum::cases() as $cbuild_case ) {
			$cbuild_rule_values[ $cbuild_group ][] = $cbuild_case->value;
		}
	}
}
$cbuild_surface += $cbuild_rule_values;

// Why the validator refuses a build.
$cbuild_problems = array();
if ( is_file( $cbuild_root . '/src/Domain/Fit/Problem.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	$cbuild_problem_enum = 'CreativeBranding\\SkateboardBuilder\\Domain\\Fit\\Problem';
	foreach ( $cbuild_problem_enum::cases() as $cbuild_case ) {
		$cbuild_problems[] = $cbuild_case->value;
	}
}
$cbuild_surface['build_problems'] = $cbuild_problems;

// The rules' ids, the names of the values each message code carries, and the codes the domain refuses bad input with.
// The edge keys its notices and its translations on all three.
$cbuild_rule_ids      = array();
$cbuild_value_names   = array();
$cbuild_refusal_codes = array();
if ( is_file( $cbuild_root . '/src/Domain/Rule/RuleId.php' ) ) {
	require_once $cbuild_root . '/vendor/autoload.php';
	$cbuild_domain = 'CreativeBranding\\SkateboardBuilder\\Domain\\';
	foreach ( ( $cbuild_domain . 'Rule\\RuleId' )::cases() as $cbuild_case ) {
		$cbuild_rule_ids[] = $cbuild_case->value;
	}
	foreach ( ( $cbuild_domain . 'Rule\\MessageCode' )::cases() as $cbuild_case ) {
		$cbuild_value_names[ $cbuild_case->value ] = implode( ' ', $cbuild_case->values() );
	}
	foreach ( array( 'Kit\\DocumentError', 'Spec\\SpecError', 'Measure\\MeasureError', 'Kit\\PartError', 'Kit\\MoneyError' ) as $cbuild_enum ) {
		foreach ( ( $cbuild_domain . $cbuild_enum )::cases() as $cbuild_case ) {
			$cbuild_refusal_codes[] = $cbuild_case->value;
		}
	}
}
$cbuild_surface['rule_ids']       = $cbuild_rule_ids;
$cbuild_surface['message_values'] = $cbuild_value_names;
$cbuild_surface['refusal_codes']  = $cbuild_refusal_codes;

// Why the cart refuses a build: the codes the Store API answers with.
$cbuild_cart_refusals = array();
if ( null !== cbuild_api_class( $cbuild_root, 'CreativeBranding\\SkateboardBuilder\\Service\\CartRefusal' ) ) {
	$cbuild_cart_refusals = array_column( CreativeBranding\SkateboardBuilder\Service\CartRefusal::cases(), 'value' );
	sort( $cbuild_cart_refusals );
}
$cbuild_surface['cart_refusals'] = $cbuild_cart_refusals;

// The Catalogue check's finding codes, and its notes, which HOOKS.md lists as public (the 1.6.0 audit's S13-6): each a
// public string constant of the check's, read from its source, since the service cannot be built here.
// From 1.9.0 also the codes the check's helpers give it, `PackFaces`' and each `*Findings` class's (D-2316).
$cbuild_check_codes = array();
$cbuild_check_files = array_merge( array( $cbuild_root . '/src/Service/CatalogueCheck.php', $cbuild_root . '/src/Service/PackFaces.php' ), (array) glob( $cbuild_root . '/src/Service/*Findings.php' ) );
foreach ( $cbuild_check_files as $cbuild_check_file ) {
	if ( is_file( (string) $cbuild_check_file ) && preg_match_all( "/^\\tpublic const (?:string )?[A-Z_]+\\s*=\\s*'([a-z_]+)';/m", (string) file_get_contents( (string) $cbuild_check_file ), $cbuild_found ) > 0 ) {
		$cbuild_check_codes = array_merge( $cbuild_check_codes, $cbuild_found[1] );
	}
}
$cbuild_surface['check_codes'] = cbuild_api_sorted( $cbuild_check_codes );
// The spec import's codes, which HOOKS.md lists as public: why a file is not read and why a row is not written, each a
// string constant of the import's, the upload's, the writer's, the stored specs' or the pack's, read from its source
// (the 1.9.0 audit's ALL-A2-5, D-2441). The import's job and the writer's key for a table's problem are names, not codes.
// From 1.10.0 also a pack on a size's row and a layer image's, the check's constants and the domain's enum, which the
// list had left out (the 1.10.0 audit's ALL-S-2, D-2887).
$cbuild_import_codes = array();
$cbuild_import_files = array( 'Port/UploadRefused', 'Service/SpecImport', 'Service/SpecWriter', 'Domain/Spec/StoredSpecs', 'Service/PackWheels', 'Service/PackOnSize', 'Service/LayerCheck', 'Domain/Picture/LayerError' );
foreach ( $cbuild_import_files as $cbuild_import_file ) {
	$cbuild_import_path   = $cbuild_root . '/src/' . $cbuild_import_file . '.php';
	$cbuild_import_source = is_readable( $cbuild_import_path ) ? (string) file_get_contents( $cbuild_import_path ) : '';
	if ( preg_match_all( "/^\\tpublic const (?:string )?([A-Z_]+)\\s*=\\s*'([a-z_0-9]+)';/m", $cbuild_import_source, $cbuild_found, PREG_SET_ORDER ) > 0 ) {
		foreach ( $cbuild_found as $cbuild_const ) {
			if ( ! in_array( $cbuild_const[1], array( 'JOB', 'TABLE' ), true ) ) {
				$cbuild_import_codes[] = $cbuild_const[2];
			}
		}
	}
	// An enum's cases, as the layer image's errors are written.
	if ( preg_match_all( "/^\\tcase [A-Za-z]+\\s*=\\s*'([a-z_0-9]+)';/m", $cbuild_import_source, $cbuild_found ) > 0 ) {
		$cbuild_import_codes = array_merge( $cbuild_import_codes, $cbuild_found[1] );
	}
}
$cbuild_surface['import_codes'] = cbuild_api_sorted( array_values( array_unique( $cbuild_import_codes ) ) );
// When a group joined the snapshot, where its items shipped before it: the changelog is checked from then on.
$cbuild_joined = array(
	'check_codes'             => '1.7.0',
	'import_codes'            => '1.9.0',
	'graphic_order_refusals'  => '1.11.0',
	'graphic_review_refusals' => '1.11.0',
	'emails'                  => '1.11.0',
);
// An item that shipped before the snapshot read it: its released entry is left as it was (D-2316).
$cbuild_joined_items = array(
	'pack_faces_fall_back'     => '1.9.0',
	'pack_on_size'             => '1.10.0',
	'cbuild_graphic_no_editor' => '1.11.0',
);

// Groups that describe another group's items, or whose values are too plain a word to look for in the docs, and are
// held by the snapshot alone.
$cbuild_details = array( 'block_attributes', 'schema_digests', 'spec_kinds', 'severities', 'sources', 'message_values', 'cli_synopses', 'csv_columns', 'ability_schemas', 'rest_route_args', 'cart_item_fields' );

$cbuild_json     = json_encode( $cbuild_surface, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR ) . "\n";
$cbuild_snapshot = $cbuild_root . '/tests/Fixtures/api-surface.json';

if ( '--write' === $cbuild_mode ) {
	if ( ! is_dir( dirname( $cbuild_snapshot ) ) ) {
		mkdir( dirname( $cbuild_snapshot ), 0775, true );
	}
	file_put_contents( $cbuild_snapshot, $cbuild_json );
	echo "Snapshot written to tests/Fixtures/api-surface.json. Update docs/HOOKS.md and CHANGELOG.md in the same commit.\n";
	exit( 0 );
}

$cbuild_status = 0;
$cbuild_stored = is_readable( $cbuild_snapshot ) ? (string) file_get_contents( $cbuild_snapshot ) : '';
if ( $cbuild_stored !== $cbuild_json ) {
	fwrite( STDERR, "The public API differs from tests/Fixtures/api-surface.json. If the change is meant, run composer api:snapshot and update docs/HOOKS.md and CHANGELOG.md in the same commit.\n" );
	$cbuild_old = json_decode( $cbuild_stored, true );
	$cbuild_old = is_array( $cbuild_old ) ? $cbuild_old : array();
	foreach ( $cbuild_surface as $cbuild_key => $cbuild_items ) {
		$cbuild_was = $cbuild_old[ $cbuild_key ] ?? ( is_array( $cbuild_items ) ? array() : '' );
		if ( $cbuild_was !== $cbuild_items ) {
			fwrite( STDERR, "  {$cbuild_key}: " . json_encode( $cbuild_was, JSON_UNESCAPED_SLASHES ) . ' -> ' . json_encode( $cbuild_items, JSON_UNESCAPED_SLASHES ) . "\n" );
		}
	}
	$cbuild_status = 1;
}

// This file's header names each group it reads, by its key in the snapshot (the 1.11.0 audit's G-4, D-3604): 1.11.0
// added `rest_error_codes`' sources, `graphic_review_refusals` and `emails`, and the header's list said nothing of them.
preg_match( '/What it reads, and from where(.*?)\n \*\n \* @package/s', (string) file_get_contents( __FILE__ ), $cbuild_header );
foreach ( array_keys( $cbuild_surface ) as $cbuild_key ) {
	if ( ! str_contains( $cbuild_header[1] ?? '', '`' . $cbuild_key . '`' ) ) {
		fwrite( STDERR, "tools/api-surface.php's header does not name the group `{$cbuild_key}` it reads; write where it is read from.\n" );
		$cbuild_status = 1;
	}
}

$cbuild_hooks = is_readable( $cbuild_root . '/docs/HOOKS.md' ) ? (string) file_get_contents( $cbuild_root . '/docs/HOOKS.md' ) : '';
foreach ( $cbuild_surface as $cbuild_key => $cbuild_items ) {
	if ( in_array( $cbuild_key, $cbuild_details, true ) ) {
		continue;
	}
	foreach ( is_array( $cbuild_items ) ? $cbuild_items : array( $cbuild_items ) as $cbuild_item ) {
		if ( '' !== $cbuild_item && ! str_contains( $cbuild_hooks, '`' . $cbuild_item . '`' ) ) {
			fwrite( STDERR, "docs/HOOKS.md does not list {$cbuild_key} `{$cbuild_item}`.\n" );
			$cbuild_status = 1;
		}
	}
}

// The third edit: the changelog's entry for the version an item arrived in names it (issue #5). The version is the one
// docs/HOOKS.md gives beside the item; an entry not yet released is read from [Unreleased] and changelog.d/.
$cbuild_changelog = is_readable( $cbuild_root . '/CHANGELOG.md' ) ? (string) file_get_contents( $cbuild_root . '/CHANGELOG.md' ) : '';
$cbuild_entries   = cbuild_api_changelog_entries( $cbuild_changelog );
// A lane's entry waits in changelog.d/ until the release puts it in CHANGELOG.md (D-464): it counts as [Unreleased].
require_once __DIR__ . '/changelog.php';
$cbuild_entries['Unreleased'] = ( $cbuild_entries['Unreleased'] ?? '' ) . "\n" . cbuild_changelog_fragments_text( $cbuild_root );
// The fourth: the plugin is at the version its newest item is dated to, and readme.txt has that version's entry for
// shop owners, which the release's manifest is made from (D-053). Without this a milestone's merge could be tagged
// while the header still gave the last version, and the release would fail, or ship under the old number (D-062).
$cbuild_main_file      = is_readable( $cbuild_root . '/creative-skateboard-builder.php' ) ? (string) file_get_contents( $cbuild_root . '/creative-skateboard-builder.php' ) : '';
$cbuild_plugin_version = 1 === preg_match( '/^ \* Version:\s+(\d+\.\d+\.\d+)\s*$/m', $cbuild_main_file, $cbuild_found ) ? $cbuild_found[1] : '0.0.0';
$cbuild_readme         = is_readable( $cbuild_root . '/readme.txt' ) ? (string) file_get_contents( $cbuild_root . '/readme.txt' ) : '';
$cbuild_ahead          = array();
if ( 1 !== preg_match( '/^= ' . preg_quote( $cbuild_plugin_version, '/' ) . ' =$/m', $cbuild_readme ) ) {
	fwrite( STDERR, "readme.txt has no changelog entry for {$cbuild_plugin_version}, the plugin header's version.\n" );
	$cbuild_status = 1;
}
foreach ( $cbuild_surface as $cbuild_key => $cbuild_items ) {
	if ( in_array( $cbuild_key, $cbuild_details, true ) ) {
		continue;
	}
	foreach ( is_array( $cbuild_items ) ? $cbuild_items : array( $cbuild_items ) as $cbuild_item ) {
		if ( '' === $cbuild_item || ! str_contains( $cbuild_hooks, '`' . $cbuild_item . '`' ) ) {
			continue;
		}
		$cbuild_since = cbuild_api_since( $cbuild_hooks, $cbuild_item );
		if ( null === $cbuild_since ) {
			fwrite( STDERR, "docs/HOOKS.md gives no version for {$cbuild_key} `{$cbuild_item}`: its row or its Since line needs one.\n" );
			$cbuild_status = 1;
			continue;
		}
		if ( version_compare( $cbuild_since, $cbuild_plugin_version, '>' ) ) {
			$cbuild_ahead[ $cbuild_since ] = ( $cbuild_ahead[ $cbuild_since ] ?? 0 ) + 1;
		}
		// A group that joined the snapshot after its items shipped: their released entries are left as they were.
		if ( version_compare( $cbuild_since, $cbuild_joined[ $cbuild_key ] ?? '0.0.0', '<' ) || version_compare( $cbuild_since, $cbuild_joined_items[ $cbuild_item ] ?? '0.0.0', '<' ) ) {
			continue;
		}
		$cbuild_where = isset( $cbuild_entries[ $cbuild_since ] ) ? $cbuild_since : 'Unreleased';
		if ( ! str_contains( $cbuild_entries[ $cbuild_where ] ?? '', '`' . $cbuild_item . '`' ) ) {
			fwrite( STDERR, "CHANGELOG.md's [{$cbuild_where}] entry does not name {$cbuild_key} `{$cbuild_item}`, which docs/HOOKS.md dates to {$cbuild_since}.\n" );
			$cbuild_status = 1;
		}
	}
}

foreach ( $cbuild_ahead as $cbuild_since => $cbuild_count ) {
	fwrite( STDERR, "docs/HOOKS.md dates {$cbuild_count} item(s) to {$cbuild_since}, and the plugin header says {$cbuild_plugin_version}: the version moves with the first item.\n" );
	$cbuild_status = 1;
}

// The fifth: from 1.0 nothing public goes without a deprecation first (docs/AUDIT.md; the 1.6.0 audit's S13-4). Each
// item of the last release's snapshot, read from its tag (CBUILD_API_BASE names a file in its place), is still in the
// code's, or a `_deprecated` call in the plugin names it, or tools/api-removed.txt lists it with its decision; a new
// major may drop it. Without a tag to read (a shallow clone), the check says so and passes.
$cbuild_base = getenv( 'CBUILD_API_BASE' );
if ( is_string( $cbuild_base ) && '' !== $cbuild_base ) {
	$cbuild_base_json = is_readable( $cbuild_base ) ? (string) file_get_contents( $cbuild_base ) : '';
	$cbuild_base_tag  = 'v' . $cbuild_plugin_version;
} else {
	$cbuild_base_tag  = trim( (string) shell_exec( 'git -C ' . escapeshellarg( $cbuild_root ) . ' describe --tags --abbrev=0 --match "v[0-9]*" 2>/dev/null' ) );
	$cbuild_base_json = '' === $cbuild_base_tag ? '' : (string) shell_exec( 'git -C ' . escapeshellarg( $cbuild_root ) . ' show ' . escapeshellarg( $cbuild_base_tag . ':tests/Fixtures/api-surface.json' ) . ' 2>/dev/null' );
}
$cbuild_released = json_decode( $cbuild_base_json, true );
if ( ! is_array( $cbuild_released ) ) {
	echo "API removals: no release's snapshot to compare with (no tag in this clone), so none are checked.\n";
} elseif ( (int) $cbuild_plugin_version > (int) ltrim( $cbuild_base_tag, 'v' ) ) {
	echo "API removals: {$cbuild_plugin_version} is a new major, so items {$cbuild_base_tag} had may go.\n";
} else {
	$cbuild_names       = static function ( mixed $items ): array {
		if ( ! is_array( $items ) ) {
			return '' === (string) $items ? array() : array( (string) $items );
		}
		return array_map( 'strval', array_is_list( $items ) ? $items : array_keys( $items ) );
	};
	$cbuild_plugin_code = '';
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cbuild_root . '/src', FilesystemIterator::SKIP_DOTS ) ) as $cbuild_file ) {
		$cbuild_plugin_code .= str_ends_with( (string) $cbuild_file, '.php' ) ? (string) file_get_contents( (string) $cbuild_file ) : '';
	}
	$cbuild_removed_file = $cbuild_root . '/tools/api-removed.txt';
	$cbuild_removed      = is_readable( $cbuild_removed_file ) ? (string) file_get_contents( $cbuild_removed_file ) : '';
	foreach ( $cbuild_released as $cbuild_key => $cbuild_items ) {
		$cbuild_now = $cbuild_names( $cbuild_surface[ $cbuild_key ] ?? array() );
		foreach ( array_diff( $cbuild_names( $cbuild_items ), $cbuild_now ) as $cbuild_item ) {
			$cbuild_deprecated = 1 === preg_match( '/_deprecated\w*\(\s*[\'"]' . preg_quote( $cbuild_item, '/' ) . '[\'"]/', $cbuild_plugin_code );
			$cbuild_listed     = 1 === preg_match( '/^' . preg_quote( $cbuild_key . ' ' . $cbuild_item, '/' ) . ' D-\d+ /m', $cbuild_removed );
			if ( ! $cbuild_deprecated && ! $cbuild_listed ) {
				fwrite( STDERR, "{$cbuild_base_tag} had {$cbuild_key} `{$cbuild_item}`, and the code no longer has it: deprecate it first (_deprecated_hook() and the like), or list it in tools/api-removed.txt with the decision that removes it.\n" );
				$cbuild_status = 1;
			}
		}
	}
}

if ( 0 === $cbuild_status ) {
	$cbuild_count = 0;
	foreach ( $cbuild_surface as $cbuild_key => $cbuild_items ) {
		if ( in_array( $cbuild_key, $cbuild_details, true ) ) {
			continue;
		}
		$cbuild_count += is_array( $cbuild_items ) ? count( $cbuild_items ) : ( '' === $cbuild_items ? 0 : 1 );
	}
	echo "API surface: {$cbuild_count} items match the snapshot, docs/HOOKS.md and CHANGELOG.md.\n";
}
exit( $cbuild_status );
