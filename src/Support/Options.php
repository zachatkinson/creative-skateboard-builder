<?php
/**
 * The names of everything the plugin stores outside its tables.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option, job, meta, transient, cache-group and queue-group names in one place, so the uninstaller, the API
 * snapshot (tools/api-surface.php) and the tests read the same list the code writes to.
 */
final class Options {

	/**
	 * The installed schema version, autoloaded: the migration runner compares it on every request.
	 */
	public const DB_VERSION = 'cbuild_db_version';

	/**
	 * Each migration's state and cursor (Install\Migrations\MigrationState), so an interrupted one resumes.
	 */
	public const MIGRATIONS = 'cbuild_migrations';

	/**
	 * The migration runner's lock: a timestamp from the Clock, taken in one statement (D-021).
	 */
	public const MIGRATION_LOCK = 'cbuild_migration_lock';

	/**
	 * The Action Scheduler action that continues a migration run (D-022).
	 */
	public const JOB_MIGRATE = 'cbuild_migrate';

	/**
	 * Action Scheduler group for every job.
	 */
	public const QUEUE_GROUP = 'creative-skateboard-builder';

	/**
	 * The source every log line carries (wc_get_logger()).
	 */
	public const LOG_SOURCE = 'creative-skateboard-builder';

	/**
	 * Object-cache group for the plugin's caches.
	 */
	public const CACHE_GROUP = 'cbuild';

	/**
	 * The REST API's namespace: the state route's, and every address of it the plugin writes (S3-22). Site Health and
	 * the builder's page move to it at X-1.
	 *
	 * @since 1.7.0
	 */
	public const string REST_NAMESPACE = 'cbuild/v1';

	/**
	 * The plugin's scope in core's preferences (`@wordpress/preferences`), which core keeps in each user's
	 * `{prefix}persisted_preferences` meta: the admin's saved table views, under `<scope>/<screen>` (D-580).
	 *
	 * @since 1.5.0
	 */
	public const PREFERENCES_SCOPE = 'creative-skateboard-builder';

	/**
	 * Prefix of every transient the plugin sets.
	 */
	public const TRANSIENT_PREFIX = 'cbuild_';

	/**
	 * Site transient: the cached release manifest, for the network (Updates\HttpManifestSource).
	 */
	public const UPDATE_MANIFEST = 'cbuild_update_manifest';

	/**
	 * The transient set when a layer image's rendition is not made, kept 30 days, for Site Health to say the logs have
	 * the reason (D-214). Uninstall's sweep of the transient prefix takes it.
	 *
	 * @since 0.8.0
	 */
	public const RENDITIONS_FAILED = 'cbuild_renditions_failed';

	/**
	 * The account endpoints the rewrite rules were last made with, so they are made again once when the plugin's
	 * change (D-217). Removed on uninstall.
	 *
	 * @since 0.8.0
	 */
	public const ENDPOINTS = 'cbuild_endpoints';

	/**
	 * The shop's settings, one option (docs/SETTINGS.md).
	 *
	 * @since 0.3.0
	 */
	public const SETTINGS = 'cbuild_settings';

	/**
	 * The user option, on each site, that holds when the customer's saved builds were last erased, in UTC seconds, so
	 * Undo can refuse a build deleted before (S9-1, D-1105). Forgotten once no copy kept for Undo can predate it.
	 *
	 * @since 1.7.0
	 */
	public const ERASED = 'cbuild_erased';

	/**
	 * Settings keys: which attribute feeds which spec, and which source wins where two disagree (D-026).
	 *
	 * @since 0.3.0
	 */
	public const SETTING_ATTRIBUTE_MAPPING = 'attribute_mapping';
	public const SETTING_SOURCE_ORDER      = 'source_order';
	public const SETTING_BUILD_DISCOUNT    = 'build_discount';
	public const SETTING_FIXED_COUPONS     = 'fixed_coupons';
	public const SETTING_RATE_LIMIT        = 'rate_limit';
	public const SETTING_PROXY_HEADER      = 'trusted_proxy_header';
	public const SETTING_KIT_DEFAULTS      = 'kit_defaults';
	public const SETTING_RECOMMENDED_ORDER = 'recommended_order';

	/**
	 * The keys a cart line carries (spec: Data model, Cart items): a kit's line holds the build and its parts'
	 * cart keys, and a part's line its kit's cart key and the slot it fills.
	 */
	public const CART_BUILD    = 'cbuild';
	public const CART_CHILDREN = 'cbuild_children';
	public const CART_PARENT   = 'cbuild_parent';
	public const CART_SLOT     = 'cbuild_slot';

	/**
	 * Order item meta (spec: Data model, Order items). Hidden from customers by their underscore, and kept with the
	 * shop's order records for good: a key is never renamed.
	 */
	public const ORDER_BUILD    = '_cbuild_id';
	public const ORDER_ROLE     = '_cbuild_role';
	public const ORDER_PARENT   = '_cbuild_parent';
	public const ORDER_CHILDREN = '_cbuild_children';
	public const ORDER_SLOT     = '_cbuild_slot';
	public const ORDER_SNAPSHOT = '_cbuild_snapshot';

	/**
	 * The kit's item's two lines for people, from 1.7.0 under keys that are codes and worded as they are shown: whether
	 * the build is assembled (`yes` or `no`), and the build as placed. The order screen lists them, so they are not
	 * among `orderItemKeys()`, which it hides; 1.6.0 and before wrote them under the words "Assembly" and "Build" in the
	 * shop's language (S10-5, D-1177).
	 */
	public const ORDER_ASSEMBLY = '_cbuild_line_assembly';
	public const ORDER_TOLD     = '_cbuild_line_build';

	/**
	 * What `_cbuild_role` holds: the kit's item, or a part's.
	 */
	public const ROLE_KIT  = 'kit';
	public const ROLE_PART = 'part';

	/**
	 * Product meta: a part's own specs, a value per spec key.
	 *
	 * @since 0.3.0
	 */
	public const META_SPECS = '_cbuild_specs';

	/**
	 * Product meta: the spec table and the size a part names, as `table` (the table's ID) and `size`.
	 *
	 * @since 0.3.0
	 */
	public const META_SPEC_TABLE = '_cbuild_spec_table';

	/**
	 * Product meta: a part's layer image for the picture, an attachment's ID (spec: Data model; D-190).
	 *
	 * @since 0.7.0
	 */
	public const META_LAYER = '_cbuild_layer';

	/**
	 * The meta whose save may move a part's specs or its picture, which the index follows (D-127; in the container
	 * before 1.7.0, S2-17).
	 *
	 * @since 1.7.0
	 */
	public const SOURCE_META = array( self::META_SPECS, self::META_SPEC_TABLE, self::META_LAYER );

	/**
	 * Product meta: "Not offered in the builder", ticked on a part's Part specs (#116, D-351). `yes` when ticked; a
	 * part with none is offered.
	 *
	 * @since 1.2.0
	 */
	public const META_NOT_OFFERED = '_cbuild_not_offered';

	/**
	 * Product meta: the shop's rank for a part in its slot, a whole number, higher being better, from its Part specs
	 * (#135, D-395). A part with none is unranked.
	 *
	 * @since 1.3.0
	 */
	public const META_RANK = '_cbuild_rank';

	/**
	 * The kit's product type.
	 *
	 * @since 0.4.0
	 */
	public const PRODUCT_TYPE_KIT = 'cbuild_kit';

	/**
	 * The Builder block's name, which a page's content holds as `<!-- wp:creative-skateboard-builder/builder`.
	 *
	 * @since 1.2.0
	 */
	public const BLOCK = 'creative-skateboard-builder/builder';

	/**
	 * A kit's meta: its four documents, each as JSON text (docs/HOOKS.md, Document schemas).
	 *
	 * @since 0.4.0
	 */
	public const META_KIT_SLOTS    = '_cbuild_slots';
	public const META_KIT_RULES    = '_cbuild_rules';
	public const META_KIT_PRESETS  = '_cbuild_presets';
	public const META_KIT_ASSEMBLY = '_cbuild_assembly';

	/**
	 * A kit's meta: its picture settings, as JSON text (schema/kit-picture.json). A kit may have none.
	 *
	 * @since 0.7.0
	 */
	public const META_KIT_PICTURE = '_cbuild_picture';

	/**
	 * A kit's meta: its layout settings, as JSON text (schema/kit-layout.json). A kit may have none (D-255).
	 *
	 * @since 1.0.0
	 */
	public const META_KIT_LAYOUT = '_cbuild_layout';

	/**
	 * A kit's meta: its settings from 1.2.0 on, as JSON text (schema/kit-settings.json). A kit may have none. A new
	 * kit setting goes here, never as a new key in an older document, so a rollback still reads the kit (D-354).
	 *
	 * @since 1.2.0
	 */
	public const META_KIT_SETTINGS = '_cbuild_settings';

	/**
	 * The spec tables' post type.
	 *
	 * @since 0.3.0
	 */
	public const POST_TYPE_SPEC_TABLE = 'cbuild_spec_table';

	/**
	 * A spec table's meta: its rows, and the seed it was made from.
	 *
	 * @since 0.3.0
	 */
	public const META_TABLE_ROWS = '_cbuild_rows';
	public const META_TABLE_SEED = '_cbuild_seed';

	/**
	 * The jobs that keep the specs index: one part, and everything, 100 parts at a time (spec: Options and jobs).
	 *
	 * @since 0.3.0
	 */
	public const JOB_INDEX_PART = 'cbuild_index_part';
	public const JOB_REINDEX    = 'cbuild_reindex';

	/**
	 * Where the reindex has got to, so one stopped halfway resumes.
	 *
	 * @since 0.3.0
	 */
	public const REINDEX = 'cbuild_reindex_state';

	/**
	 * Set while a reindex is owed: the plugin was activated on a site with no queue to put it in. Autoloaded, and
	 * removed when the reindex is asked for.
	 *
	 * @since 0.3.0
	 */
	public const REINDEX_OWED = 'cbuild_reindex_owed';

	/**
	 * The job that writes a confirmed specs import, 100 rows at a time.
	 *
	 * @since 0.3.0
	 */
	public const JOB_IMPORT = 'cbuild_import';

	/**
	 * The job that draws one build's composed pictures (spec: Options and jobs).
	 *
	 * @since 0.7.0
	 */
	public const JOB_COMPOSE_PICTURE = 'cbuild_compose_picture';

	/**
	 * The daily job that deletes composed pictures unused for 30 days and keeps their folder under its cap.
	 *
	 * @since 0.7.0
	 */
	public const JOB_PRUNE_PICTURES = 'cbuild_prune_pictures';

	/**
	 * The plugin's folder in the uploads folder: the layers' renditions and the composed pictures. Uninstall removes it.
	 *
	 * @since 0.7.0
	 */
	public const UPLOADS_FOLDER = 'creative-skateboard-builder';

	/**
	 * The specs import in hand: where it is, its place and its counts, and what it did after. Not autoloaded.
	 *
	 * @since 0.3.0
	 */
	public const IMPORT = 'cbuild_import_state';

	/**
	 * The rows of the specs import in hand, written once when the file is read and removed when the import ends.
	 * Not autoloaded.
	 *
	 * @since 0.3.0
	 */
	public const IMPORT_ROWS = 'cbuild_import_rows';

	/**
	 * The Catalogue check's last run: when it ran and its findings, kept until the next run (D-790). Not autoloaded.
	 *
	 * @since 1.5.0
	 */
	public const CHECK_RUN = 'cbuild_check_run';

	/**
	 * `1` while nothing in the catalogue changed since the Catalogue check's last run, `0` after (D-790). Autoloaded.
	 *
	 * @since 1.5.0
	 */
	public const CHECK_FRESH = 'cbuild_check_fresh';

	/**
	 * Why the last composed picture could not be drawn, one of PictureFiles' reasons, until one is drawn (S12-2,
	 * D-1108). Not autoloaded; it names no shopper.
	 *
	 * @since 1.7.0
	 */
	public const PICTURE_FAILED = 'cbuild_picture_failed';

	/**
	 * Every fixed-name option, per site.
	 *
	 * @since 0.1.0
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array( self::DB_VERSION, self::MIGRATIONS, self::MIGRATION_LOCK, self::SETTINGS, self::REINDEX, self::REINDEX_OWED, self::IMPORT, self::IMPORT_ROWS, self::ENDPOINTS, self::CHECK_RUN, self::CHECK_FRESH, self::PICTURE_FAILED );
	}

	/**
	 * Every fixed-name site transient, for the network.
	 *
	 * @since 0.1.0
	 *
	 * @return string[]
	 */
	public static function siteTransients(): array {
		return array( self::UPDATE_MANIFEST );
	}

	/**
	 * Every Action Scheduler action the plugin schedules.
	 *
	 * @since 0.1.0
	 *
	 * @return string[]
	 */
	public static function jobs(): array {
		return array( self::JOB_MIGRATE, self::JOB_INDEX_PART, self::JOB_REINDEX, self::JOB_IMPORT, self::JOB_COMPOSE_PICTURE, self::JOB_PRUNE_PICTURES );
	}

	/**
	 * Every product meta key.
	 *
	 * @since 0.1.0
	 *
	 * @return string[]
	 */
	public static function metaKeys(): array {
		return array( self::META_SPECS, self::META_SPEC_TABLE, self::META_LAYER, self::META_NOT_OFFERED, self::META_RANK, self::META_TABLE_ROWS, self::META_TABLE_SEED, ...self::kitDocuments() );
	}

	/**
	 * The meta keys of a kit's documents: the four, the picture's from 0.7.0, the layout's from 1.0.0 and the settings'
	 * from 1.2.0.
	 *
	 * @since 0.4.0
	 *
	 * @return list<string>
	 */
	public static function kitDocuments(): array {
		return array( self::META_KIT_SLOTS, self::META_KIT_RULES, self::META_KIT_PRESETS, self::META_KIT_ASSEMBLY, self::META_KIT_PICTURE, self::META_KIT_LAYOUT, self::META_KIT_SETTINGS );
	}

	/**
	 * A kit's documents' meta keys, by the name the kit's services and schemas know each by.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, string>
	 */
	public static function kitDocumentNames(): array {
		return array(
			'slots'    => self::META_KIT_SLOTS,
			'rules'    => self::META_KIT_RULES,
			'presets'  => self::META_KIT_PRESETS,
			'assembly' => self::META_KIT_ASSEMBLY,
			'picture'  => self::META_KIT_PICTURE,
			'layout'   => self::META_KIT_LAYOUT,
			'settings' => self::META_KIT_SETTINGS,
		);
	}

	/**
	 * Every class docs/HOOKS.md promises a theme, in the cart and in the builder.
	 *
	 * @since 0.6.0
	 *
	 * @return list<string>
	 */
	public static function cssClasses(): array {
		return ThemeClasses::all();
	}

	/**
	 * Every key the plugin puts on a cart line.
	 *
	 * @since 0.5.0
	 * @api tools/api-surface.php:272 calls it by name for the API snapshot.
	 *
	 * @return list<string>
	 */
	public static function cartKeys(): array {
		return array( self::CART_BUILD, self::CART_CHILDREN, self::CART_PARENT, self::CART_SLOT );
	}

	/**
	 * Every field the Store API gives of a cart item under the plugin's namespace in `extensions`.
	 *
	 * @since 0.5.0
	 * @api tools/api-surface.php:274 calls it by name for the API snapshot.
	 *
	 * @return list<string>
	 */
	public static function cartItemFields(): array {
		return array( 'role', 'build', 'parent', 'slot', 'name', 'removed' );
	}

	/**
	 * Every key the plugin puts on an order item.
	 *
	 * @since 0.5.0
	 *
	 * @return list<string>
	 */
	public static function orderItemKeys(): array {
		return array( self::ORDER_BUILD, self::ORDER_ROLE, self::ORDER_PARENT, self::ORDER_CHILDREN, self::ORDER_SLOT, self::ORDER_SNAPSHOT );
	}

	/**
	 * Every product type the plugin adds.
	 *
	 * @since 0.4.0
	 *
	 * @return list<string>
	 */
	public static function productTypes(): array {
		return array( self::PRODUCT_TYPE_KIT );
	}

	/**
	 * Every post type the plugin registers. Uninstall deletes their posts.
	 *
	 * @since 0.3.0
	 *
	 * @return list<string>
	 */
	public static function postTypes(): array {
		return array( self::POST_TYPE_SPEC_TABLE );
	}

	/**
	 * Every settings key (docs/SETTINGS.md).
	 *
	 * @since 0.1.0
	 * @api tools/api-surface.php:275 calls it by name for the API snapshot.
	 *
	 * @return string[]
	 */
	public static function settingsKeys(): array {
		return array( self::SETTING_ATTRIBUTE_MAPPING, self::SETTING_SOURCE_ORDER, self::SETTING_BUILD_DISCOUNT, self::SETTING_FIXED_COUPONS, self::SETTING_RATE_LIMIT, self::SETTING_PROXY_HEADER, self::SETTING_KIT_DEFAULTS, self::SETTING_RECOMMENDED_ORDER );
	}
}
