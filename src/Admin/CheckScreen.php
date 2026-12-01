<?php
/**
 * The Catalogue check, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A button that runs the check, and what it found: each finding a sentence, with a link to where it is fixed (spec:
 * Admin, Catalogue check). The check reads and writes nothing, so its answer is drawn in the request that asked,
 * and asking is a post with a nonce so that nothing but a person starts it. Nothing here needs a script.
 *
 * @since 0.3.0
 */
final class CheckScreen {

	/**
	 * The form's nonce action.
	 */
	public const NONCE = 'cbuild_check';

	/**
	 * The most findings the page lists.
	 */
	public const SHOWN = 500;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-check';

	/**
	 * The kinds of finding the kit's table filters by (D-633), and the kinds it opens on: the things to fix, which the
	 * notice counts as Site Health does (D-532).
	 */
	public const KIND_OUT      = 'out';
	public const KIND_DISAGREE = 'disagree';
	public const KIND_LAYER    = 'layer';
	public const KIND_SHARED   = 'shared';
	public const KIND_KEPT     = 'kept';
	public const KIND_SCENE    = 'scene';

	/**
	 * The id of the button that offers the parts picked in the builder again, which the kit's action presses (D-633).
	 */
	public const OFFER = 'cbuild-offer';

	/**
	 * The most parts one press offers again. Each is checked, saved through WooCommerce's CRUD and said changed, then
	 * the check runs again, all in the request; the rest picked are left for the next press, and the page says how
	 * many (M15's audit, D-803).
	 */
	public const OFFER_LIMIT = 100;

	/**
	 * What the check found, null when it has not been run in this request.
	 *
	 * @var list<CheckFinding>|null
	 */
	private ?array $found = null;

	/**
	 * Whether a reindex was asked for in this request.
	 *
	 * @var bool
	 */
	private bool $asked = false;

	/**
	 * How many parts this request offered in the builder again, or null when it was not asked to.
	 *
	 * @var int|null
	 */
	private ?int $offered = null;

	/**
	 * How many parts picked this request left for the next press, past the most one press offers (D-803).
	 *
	 * @var int
	 */
	private int $left = 0;

	/**
	 * When the check ran in this request, or its last run, or null.
	 *
	 * @var \DateTimeImmutable|null
	 */
	private ?\DateTimeImmutable $ran = null;

	/**
	 * Whether the findings shown are the last run's and the catalogue changed since (D-790).
	 *
	 * @var bool
	 */
	private bool $stale = false;

	/**
	 * Where the last run is kept, or null in a copy an earlier release's container built (D-880).
	 *
	 * @var CheckRuns|null
	 */
	private ?CheckRuns $runs = null;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param CatalogueCheck $check   The check.
	 * @param Kits           $kits    The kits, for their names.
	 * @param Reindex        $reindex Asks for every part to be read again.
	 * @param PartsKeptOut   $kept    Offers parts kept out in the builder again (1.5.0, D-633).
	 * @param Clock          $clock   When the check ran (1.5.0, D-633).
	 */
	public function __construct( private CatalogueCheck $check, private Kits $kits, private Reindex $reindex, private PartsKeptOut $kept, private Clock $clock ) {}

	/**
	 * The same screen, keeping its last run until the next (D-790). Only 1.5.0's container calls it: a copy built by
	 * 1.4.0's, in the request that replaces the files, keeps the constructor that container can build, recalls no run
	 * and keeps none, and shows a run's findings in its own request alone, as before (D-208, D-880).
	 *
	 * @since 1.5.0
	 *
	 * @param CheckRuns $runs The last run, kept until the next.
	 */
	public function withRuns( CheckRuns $runs ): self {
		$screen       = clone $this;
		$screen->runs = $runs;
		return $screen;
	}

	/**
	 * The tab's address.
	 *
	 * @since 0.3.0
	 */
	public static function url(): string {
		return add_query_arg(
			array(
				'page' => BuilderHooks::PAGE,
				'tab'  => BuilderHooks::TAB_CHECK,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Style the table, as the import's tab does.
	 *
	 * @since 0.3.0
	 */
	public function styles(): void {
		// A handle of the plugin's own with no file, not one another enqueues: WordPress prints what is added to it
		// and asks for nothing (D-450).
		wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
		wp_add_inline_style( self::STYLE, '.cbuild-scroll{overflow-x:auto;margin:0 0 16px}.cbuild-check__run{display:flex;flex-wrap:wrap;gap:4px 16px;align-items:center}.cbuild-check__run .submit{margin:0;padding:0}.cbuild-check__run p{margin:0}' );
		wp_enqueue_style( self::STYLE );
		// The admin kit draws every finding in one table in front of the server's lists (D-633).
		Assets::enqueue( 'check', CBUILD_PATH, CBUILD_URL );
	}

	/**
	 * Run the check, or ask for every part to be read again, when the form for it was sent.
	 *
	 * @since 0.3.0
	 *
	 * @return null Always: the page that asked draws the answer.
	 */
	public function handle(): null {
		if ( ! isset( $_POST['cbuild_action'] ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return null;
		}
		check_admin_referer( self::NONCE );
		if ( 'check' === $_POST['cbuild_action'] ) {
			$this->run();
		} elseif ( 'reindex' === $_POST['cbuild_action'] ) {
			$this->reindex->requestReindex();
			$this->asked = true;
		} elseif ( 'offer' === $_POST['cbuild_action'] ) {
			// "Offer in the builder again" (Zach, 26 November): the parts picked lose the box that keeps them out, then
			// the check runs again, so the page shows what is left.
			$picked        = self::picked();
			$this->left    = max( 0, count( $picked ) - self::OFFER_LIMIT );
			$this->offered = count( $this->kept->offer( ...self::mayEdit( array_slice( $picked, 0, self::OFFER_LIMIT ) ) ) );
			$this->run();
		}
		return null;
	}

	/**
	 * Run the check, and note when.
	 */
	private function run(): void {
		$this->found = $this->check->run();
		$this->ran   = $this->clock->now();
		$this->runs?->keep( $this->ran->getTimestamp(), array_map( self::stored( ... ), $this->found ) );
	}

	/**
	 * The last run, where the check did not run in this request: its findings and when, and whether the catalogue
	 * changed since (the M15 walkthrough's #4, D-790).
	 */
	private function recall(): void {
		$last = null === $this->found ? $this->runs?->last() : null;
		if ( null === $last ) {
			return;
		}
		$this->found = array_values( array_filter( array_map( self::recalled( ... ), $last['findings'] ) ) );
		// The moment kept, read back from its seconds: a moment the Clock gave, not a reading of the time (gate 3).
		$at          = \DateTimeImmutable::createFromFormat( 'U', (string) $last['ran'] );
		$this->ran   = false === $at ? null : $at;
		$this->stale = ! $last['fresh'];
	}

	/**
	 * A finding as it is kept: its code and IDs, never words, so it is said in the reader's language when shown.
	 *
	 * @param CheckFinding $finding The finding.
	 * @return array<string, mixed>
	 */
	private static function stored( CheckFinding $finding ): array {
		return array(
			'code'   => $finding->code,
			'part'   => $finding->part,
			'kit'    => $finding->kit,
			'slot'   => $finding->slot,
			'spec'   => $finding->spec,
			'values' => $finding->values,
		);
	}

	/**
	 * A kept finding, or null where it can't be read.
	 *
	 * @param array<mixed> $kept The finding as kept.
	 */
	private static function recalled( array $kept ): ?CheckFinding {
		$values = array();
		foreach ( is_array( $kept['values'] ?? null ) ? $kept['values'] : array() as $name => $value ) {
			if ( is_string( $name ) && is_string( $value ) ) {
				$values[ $name ] = $value;
			}
		}
		if ( ! is_string( $kept['code'] ?? null ) || '' === $kept['code'] ) {
			return null;
		}
		return new CheckFinding(
			$kept['code'],
			is_int( $kept['part'] ?? null ) ? $kept['part'] : 0,
			is_int( $kept['kit'] ?? null ) ? $kept['kit'] : 0,
			is_string( $kept['slot'] ?? null ) ? $kept['slot'] : '',
			is_string( $kept['spec'] ?? null ) ? $kept['spec'] : '',
			$values
		);
	}

	/**
	 * The parts the form picked: whole numbers above zero, each once.
	 *
	 * @return list<int>
	 */
	private static function picked(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce is checked in handle(); each value is matched below as a whole number, and nothing else is kept.
		$sent = isset( $_POST['cbuild_parts'] ) && is_array( $_POST['cbuild_parts'] ) ? wp_unslash( $_POST['cbuild_parts'] ) : array();
		$ids  = array();
		foreach ( is_array( $sent ) ? $sent : array() as $one ) {
			$id = is_string( $one ) && 1 === preg_match( '/^[1-9][0-9]{0,18}$/', $one ) ? (int) $one : 0;
			if ( $id > 0 ) {
				$ids[ $id ] = $id;
			}
		}
		return array_values( $ids );
	}

	/**
	 * The parts this user may edit: a variation by its product, as WooCommerce's own screen asks. `edit_post` maps to the
	 * product type's own capability.
	 *
	 * @param list<int> $ids The parts.
	 * @return list<int>
	 */
	private static function mayEdit( array $ids ): array {
		return array_values(
			array_filter(
				$ids,
				static function ( int $id ): bool {
					$product = wc_get_product( $id );
					if ( ! $product instanceof \WC_Product ) {
						return false;
					}
					$owner = 0 === $product->get_parent_id() ? $product->get_id() : $product->get_parent_id();
					return current_user_can( 'edit_post', $owner );
				}
			)
		);
	}

	/**
	 * Draw the tab.
	 *
	 * @since 0.3.0
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$this->recall();
		$ran   = null !== $this->found;
		$found = $this->found ?? array();
		$kits  = $this->kits->all();
		// Parts with no layer image are listed apart, each list cut at its own length: on a large catalogue they would
		// otherwise fill the page after what keeps a part out (Cowork's M7 review, F4; D-211).
		// A size only the 3D view assumes leaves the part offered and drawn: listed apart and not counted as a thing to
		// fix, so the count is Site Health's (D-485, the M14 walkthrough's #7, D-532). Each part's are one row, naming
		// every size it leaves out (Cowork's 1.4.0 review, F52, #191; D-633).
		$scenic = static fn( CheckFinding $finding ): bool => CatalogueCheck::ASSUMED === $finding->code && CatalogueCheck::SCENE_ASSUMED === ( $finding->values['note'] ?? '' );
		$fixes  = array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => ! $scenic( $finding ) && ! in_array( $finding->code, array( CatalogueCheck::LAYER_MISSING, CatalogueCheck::LOOK_SHARED, CatalogueCheck::NOT_OFFERED ), true ) ) );
		$scenes = self::grouped( array_values( array_filter( $found, $scenic ) ) );
		$scene  = $this->rows( array_slice( $scenes, 0, self::SHOWN ), $kits );
		$drawn  = count( $scenes ) - count( $scene );
		$layers = array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => CatalogueCheck::LAYER_MISSING === $finding->code ) );
		// Variations that share a card, in a list of their own after the layers: what the builder does, not a fix (D-281).
		$looks  = array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => CatalogueCheck::LOOK_SHARED === $finding->code ) );
		$alike  = $this->rows( array_slice( $looks, 0, self::SHOWN ), $kits );
		$beyond = count( $looks ) - count( $alike );
		// Parts the shop keeps out, in a list of their own: what it chose, not a fix (#116).
		$out    = array_values( array_filter( $found, static fn( CheckFinding $finding ): bool => CatalogueCheck::NOT_OFFERED === $finding->code ) );
		$kept   = $this->rows( array_slice( $out, 0, self::SHOWN ), $kits );
		$aside  = count( $out ) - count( $kept );
		$rows   = $this->rows( array_slice( $fixes, 0, self::SHOWN ), $kits );
		$more   = count( $fixes ) - count( $rows );
		$count  = count( $fixes );
		$bare   = $this->rows( array_slice( $layers, 0, self::SHOWN ), $kits );
		$past   = count( $layers ) - count( $bare );
		$unlaid = count( array_unique( array_map( static fn( CheckFinding $finding ): int => $finding->part, $layers ) ) );
		// The kit's one table of every finding (D-633): the lists' rows again, past their cuts, each with its kind.
		$table = $ran && array() !== $found ? $this->table( array_merge( $fixes, $layers, $scenes, $looks, $out ), $kits ) : null;
		$tabs  = BuilderHooks::tabs( BuilderHooks::TAB_CHECK );
		$nonce = self::NONCE;
		$back  = self::url();
		$none  = array() === $kits;
		$asked = $this->asked;
		// When the lists were made: the Clock's moment, in the site's own date and time formats and time zone (D-653).
		$said = null === $this->ran ? null : SiteTime::said( $this->ran );
		$when = null === $said ? '' : sprintf(
			/* translators: 1: a date, as the site writes dates, such as November 29, 2026. 2: a time, as the site writes times, such as 2:02 pm. */
			__( 'Last run on %1$s at %2$s', 'creative-skateboard-builder' ),
			$said[0],
			$said[1]
		);
		$stale = $this->stale;
		// The table's rows its Kind filter leaves out as it opens: every finding but the things to fix (the walkthrough's #19).
		$others    = count( $layers ) + count( $scenes ) + count( $looks ) + count( $out );
		$offered   = $this->offered;
		$left      = $this->left;
		$most      = self::OFFER_LIMIT;
		$elsewhere = self::elsewhere( $kits );
		$offer     = self::OFFER;
		include CBUILD_PATH . 'templates/admin/check.php';
	}

	/**
	 * The sizes only the 3D view assumes, one finding for each part in each kit's slot, naming every size it leaves out
	 * (F52, D-633).
	 *
	 * @param list<CheckFinding> $found The findings, each one size.
	 * @return list<CheckFinding>
	 */
	private static function grouped( array $found ): array {
		$groups = array();
		foreach ( $found as $finding ) {
			$at                       = $finding->part . ' ' . $finding->kit . ' ' . $finding->slot;
			$groups[ $at ]          ??= array(
				'finding' => $finding,
				'specs'   => array(),
			);
			$groups[ $at ]['specs'][] = $finding->spec;
		}
		return array_values(
			array_map(
				static fn( array $group ): CheckFinding => new CheckFinding(
					$group['finding']->code,
					$group['finding']->part,
					$group['finding']->kit,
					$group['finding']->slot,
					$group['finding']->spec,
					array_merge( $group['finding']->values, array( 'specs' => implode( ',', array_unique( $group['specs'] ) ) ) )
				),
				$groups
			)
		);
	}

	/**
	 * The host the 3D view's images come from, where it is not the shop's own and a kit offers the view; '' otherwise.
	 * The view draws another host's image only where that host allows the shop to (D-592; F54, #193; D-633).
	 *
	 * @param array<int, array{name: string, kit: Kit}> $kits The kits that read, by ID.
	 */
	private static function elsewhere( array $kits ): string {
		$viewed = array_filter( $kits, static fn( array $kit ): bool => $kit['kit']->settings->view3d );
		if ( array() === $viewed ) {
			return '';
		}
		$uploads = wp_get_upload_dir();
		$base    = is_string( $uploads['baseurl'] ?? null ) ? $uploads['baseurl'] : '';
		$origin  = static function ( string $url ): string {
			$parts = wp_parse_url( $url );
			if ( ! is_array( $parts ) || ! isset( $parts['host'] ) ) {
				return '';
			}
			return strtolower( ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) );
		};
		$theirs  = $origin( $base );
		if ( '' === $theirs || $origin( home_url( '/' ) ) === $theirs ) {
			return '';
		}
		return (string) wp_parse_url( $base, PHP_URL_HOST );
	}

	/**
	 * Every finding as the kit's table (D-633): the part and the field that fixes it, its kit and slot, its kind and what
	 * to do. It opens on the things to fix, filters by kind, kit and slot, searches the part's name and SKU, and keeps
	 * each user's view. Parts kept out on purpose can be picked and offered again.
	 *
	 * @param list<CheckFinding>                        $found The findings, in the lists' order.
	 * @param array<int, array{name: string, kit: Kit}> $kits  The kits that read, by ID.
	 */
	private function table( array $found, array $kits ): Table {
		$rows   = array();
		$named  = array();
		$slots  = array();
		$listed = $this->rows( $found, $kits );
		foreach ( $found as $at => $finding ) {
			$row  = $listed[ $at ];
			$slot = '';
			if ( '' !== $finding->slot ) {
				$slot           = self::slotLabel( $finding, $kits );
				$slots[ $slot ] = $slot;
			}
			if ( '' !== $row['kit'] ) {
				$named[ $row['kit'] ] = $row['kit'];
			}
			$kind = self::kind( $finding );
			// A part kept out is its own row's id, so the rows picked post the parts; every other row's id is its place.
			$rows[] = array(
				'id'   => self::KIND_KEPT === $kind ? (string) $finding->part : 'f' . $at,
				'part' => $row['name'],
				'sku'  => $row['sku'],
				'link' => $row['link'],
				'kit'  => $row['kit'],
				'slot' => $slot,
				'kind' => $kind,
				'says' => $row['says'],
			);
		}
		ksort( $named );
		ksort( $slots );
		$table = Table::of(
			'cbuild-findings',
			__( 'What it found', 'creative-skateboard-builder' ),
			array(
				'part' => __( 'Part', 'creative-skateboard-builder' ),
				'sku'  => __( 'SKU', 'creative-skateboard-builder' ),
				'kit'  => __( 'Kit', 'creative-skateboard-builder' ),
				'slot' => __( 'Slot', 'creative-skateboard-builder' ),
				'kind' => __( 'Kind', 'creative-skateboard-builder' ),
				'says' => __( 'What to fix', 'creative-skateboard-builder' ),
			)
		)
			->linked( 'part', 'link' )
			->opens(
				'part',
				__( 'Fix', 'creative-skateboard-builder' ),
				/* translators: %s: what a finding is about, such as a part's name. Read by a screen reader as a button's name. */
				__( 'Fix %s', 'creative-skateboard-builder' )
			)
			// The part's name as the title at every width, its SKU under it in grey, as core's tables have it; what to
			// fix wraps between 16 and 24 rem, so the name keeps the room (D-1000).
			->titled( 'part', 'sku' )
			->sized( 'says', '16rem', '24rem' )
			// A phone shows the part, what to fix under it, and the kind (D-792).
			->narrow( 'part', 'says', array( 'kind' ) )
			->searched( array( 'part', 'sku' ), __( 'Search by name or SKU', 'creative-skateboard-builder' ) )
			->filtered( 'kind', self::kinds(), array( self::KIND_OUT, self::KIND_DISAGREE ) )
			->filtered( 'kit', $named )
			->filtered( 'slot', $slots )
			->picked(
				'cbuild_parts[]',
				self::OFFER,
				'kind',
				array( self::KIND_KEPT ),
				array(
					'label'   => __( 'Offer in the builder again', 'creative-skateboard-builder' ),
					'lead'    => __( 'Not offered in the builder is unticked on the parts picked, or on their product, and each kit whose slots take them offers them again.', 'creative-skateboard-builder' ),
					/* translators: %s: how many parts are picked. */
					'count'   => __( 'Parts picked: %s', 'creative-skateboard-builder' ),
					'confirm' => __( 'Offer them again', 'creative-skateboard-builder' ),
					'cancel'  => __( 'Cancel', 'creative-skateboard-builder' ),
				)
			)
			->kept( 'check' )
			->paged( 50 )
			->empty( __( 'No finding matches. Change the filters to see the others.', 'creative-skateboard-builder' ) )
			->listed( $rows );
		return $table->beyond() > 0
			/* translators: %s: how many more rows a list has than it shows. */
			? $table->footnote( sprintf( _n( 'And %s more.', 'And %s more.', $table->beyond(), 'creative-skateboard-builder' ), number_format_i18n( $table->beyond() ) ) )
			: $table;
	}

	/**
	 * The kinds of finding, as the table names them.
	 *
	 * @since 1.5.0
	 *
	 * @return array<string, string>
	 */
	public static function kinds(): array {
		return array(
			self::KIND_OUT      => __( 'Keeps a part out', 'creative-skateboard-builder' ),
			self::KIND_DISAGREE => __( 'Sources disagree', 'creative-skateboard-builder' ),
			self::KIND_LAYER    => __( 'No layer image', 'creative-skateboard-builder' ),
			self::KIND_SCENE    => __( 'Sizes the 3D view assumes', 'creative-skateboard-builder' ),
			self::KIND_SHARED   => __( 'Shares a card', 'creative-skateboard-builder' ),
			self::KIND_KEPT     => __( 'Kept out on purpose', 'creative-skateboard-builder' ),
		);
	}

	/**
	 * A finding's kind.
	 *
	 * @param CheckFinding $finding The finding.
	 */
	private static function kind( CheckFinding $finding ): string {
		if ( CatalogueCheck::ASSUMED === $finding->code && CatalogueCheck::SCENE_ASSUMED === ( $finding->values['note'] ?? '' ) ) {
			return self::KIND_SCENE;
		}
		return array(
			CatalogueCheck::DISAGREE      => self::KIND_DISAGREE,
			CatalogueCheck::LAYER_MISSING => self::KIND_LAYER,
			CatalogueCheck::LOOK_SHARED   => self::KIND_SHARED,
			CatalogueCheck::NOT_OFFERED   => self::KIND_KEPT,
		)[ $finding->code ] ?? self::KIND_OUT;
	}

	/**
	 * Where a finding about a part is put right: the field of its Part specs that fixes it, its stock, or the variation
	 * that holds them (the M15 walkthrough's #5, D-791). A variation is reached by its row; one kept out by its
	 * product's box, on the product's.
	 *
	 * @param CheckFinding $finding The finding.
	 * @param \WC_Product  $product The part.
	 */
	private static function fixedAt( CheckFinding $finding, \WC_Product $product ): string {
		$owner = 0 === $product->get_parent_id() ? $product->get_id() : $product->get_parent_id();
		$edit  = (string) get_edit_post_link( $owner, 'raw' );
		if ( CatalogueCheck::LOOK_SHARED === $finding->code ) {
			// The variations' own photos tell them apart: the first of them, on the Variations tab.
			$first = (int) strtok( $finding->values['parts'] ?? '', ', ' );
			return $edit . ( $first > 0 ? '#cbuild_variation_' . $first : '#cbuild_part_specs' );
		}
		if ( $owner !== $product->get_id() && PartsKeptOut::PRODUCT !== ( $finding->values['from'] ?? '' ) ) {
			return $edit . '#cbuild_variation_' . $product->get_id();
		}
		$reason = $finding->values['reason'] ?? '';
		return $edit . match ( true ) {
			CatalogueCheck::PRESET === $finding->code => '#cbuild_stock',
			CatalogueCheck::LAYER_MISSING === $finding->code => '#cbuild-spec-layer',
			CatalogueCheck::NOT_OFFERED === $finding->code => '#cbuild-spec-not-offered',
			in_array( $reason, array( StoredSpecs::TABLE_MISSING, StoredSpecs::SIZE_MISSING ), true ) => '#cbuild-spec-chart',
			'' !== $finding->spec => '#cbuild-spec-' . str_replace( '_', '-', $finding->spec ),
			default => '#cbuild_part_specs',
		};
	}

	/**
	 * The label of the slot a finding names, as the kit's Slots card shows it, or its key where the kit has none.
	 *
	 * @param CheckFinding                              $finding The finding.
	 * @param array<int, array{name: string, kit: Kit}> $kits    The kits that read, by ID.
	 */
	private static function slotLabel( CheckFinding $finding, array $kits ): string {
		if ( '' === $finding->slot ) {
			return '';
		}
		$label = isset( $kits[ $finding->kit ] ) ? $kits[ $finding->kit ]['kit']->slots->get( $finding->slot )?->label : null;
		return null === $label || '' === $label ? $finding->slot : $label;
	}

	/**
	 * Findings as the table's rows.
	 *
	 * @param list<CheckFinding>                        $found The findings.
	 * @param array<int, array{name: string, kit: Kit}> $kits  The kits that read, by ID.
	 * @return list<array{kit: string, about: string, name: string, sku: string, link: string, says: string, part: int}>
	 */
	private function rows( array $found, array $kits ): array {
		// The parts, their terms, their meta and their parents read together, so the table asks no query a row (the M9 audit's
		// minor 11). WooCommerce reads a product from these caches.
		$ids = array_values( array_unique( array_filter( array_map( static fn( CheckFinding $finding ): int => $finding->part, $found ), static fn( int $part ): bool => $part > 0 ) ) );
		if ( array() !== $ids ) {
			_prime_post_caches( $ids, true, true );
			$parents = array();
			foreach ( $ids as $id ) {
				$post = get_post( $id );
				if ( $post instanceof \WP_Post && $post->post_parent > 0 ) {
					$parents[] = $post->post_parent;
				}
			}
			_prime_post_caches( array_values( array_unique( $parents ) ), true, true );
		}
		$rows = array();
		foreach ( $found as $finding ) {
			$product = 0 === $finding->part ? null : wc_get_product( $finding->part );
			$about   = '';
			$name    = '';
			$sku     = '';
			$link    = '';
			$build   = 0 === $finding->kit ? '' : (string) get_edit_post_link( $finding->kit, 'raw' );
			if ( $product instanceof \WC_Product ) {
				// The page with no script names a part with its SKU in brackets; the kit's table, its SKU under its name.
				$name  = $product->get_name();
				$sku   = $product->get_sku();
				$about = '' === $sku ? $name : $name . ' (' . $sku . ')';
				$link  = self::fixedAt( $finding, $product );
			} elseif ( 0 !== $finding->part ) {
				/* translators: %s: a product's ID. */
				$about = sprintf( __( 'Product %s', 'creative-skateboard-builder' ), (string) $finding->part );
			} elseif ( 0 === $finding->kit ) {
				$about = __( 'Background work', 'creative-skateboard-builder' );
				$link  = array(
					// Started again from this page, by its own button.
					CatalogueCheck::REINDEX_FAILED => self::url() . '#cbuild-reindex',
					CatalogueCheck::IMPORT_FAILED  => ImportScreen::url(),
				)[ $finding->code ] ?? admin_url( 'admin.php?page=wc-status&tab=action-scheduler&status=failed' );
			} else {
				// A slot with no parts, or none in stock: what fills it is chosen on the kit's Slots card (the walkthrough's #6).
				$about = __( 'The kit\'s slots', 'creative-skateboard-builder' );
				$link  = $build . '#cbuild-kit-slots';
			}
			// A preset that names a part no longer in its slot, or that no longer fits, is put right on the kit's
			// Presets card; one that names a part sold out, on the part's stock (#5).
			if ( CatalogueCheck::PRESET === $finding->code && 'part_sold_out' !== ( $finding->values['problem'] ?? '' ) && '' !== $build ) {
				$link = $build . '#cbuild-kit-presets';
			}
			$kit = 0 === $finding->kit ? '' : ( $kits[ $finding->kit ]['name'] ?? '' );
			if ( 0 !== $finding->kit && '' === $kit ) {
				// A kit that does not read has no name among those that do: its product's, and a link to its Build tab.
				$kit   = get_the_title( $finding->kit );
				$about = __( 'The kit\'s Build tab', 'creative-skateboard-builder' );
				$name  = '';
				$sku   = '';
				$link  = $build . '#cbuild_build';
			}
			$rows[] = array(
				'kit'   => $kit,
				'about' => $about,
				'name'  => '' === $name ? $about : $name,
				'sku'   => $sku,
				'link'  => $link,
				'says'  => Sentences::finding( $finding, self::slotLabel( $finding, $kits ) ),
				'part'  => $finding->part,
			);
		}
		return $rows;
	}
}
