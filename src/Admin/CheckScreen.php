<?php
/**
 * The Catalogue check, at WooCommerce > Builder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Admin\Check\FindingRows;
use CreativeBranding\SkateboardBuilder\Admin\Check\Findings;
use CreativeBranding\SkateboardBuilder\Admin\Check\FindingsTable;
use CreativeBranding\SkateboardBuilder\Admin\Check\ImageHost;
use CreativeBranding\SkateboardBuilder\Admin\Check\LastRun;
use CreativeBranding\SkateboardBuilder\Admin\Check\Offer;
use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Port\CheckRuns;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartsKeptOut;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Answers WordPress's requests for the Catalogue check tab (spec: Admin, Catalogue check).
 *
 * A button runs the check, and the tab shows what it found: each finding a sentence, with a link to where it is
 * fixed. The check reads and writes nothing, so its answer is drawn in the request that asked, and asking is a post
 * with a nonce so that nothing but a person starts it. Nothing here needs a script. `Check\Findings` sorts what it
 * found into the tab's lists, `Check\FindingRows` makes their rows, `Check\FindingsTable` the admin kit's table,
 * `Check\LastRun` keeps a run until the next and `Check\Offer` offers parts kept out again.
 *
 * @since 0.3.0
 */
final class CheckScreen {

	/**
	 * The form's nonce action.
	 */
	public const NONCE = 'cbuild_check';

	/**
	 * The most findings each list shows.
	 */
	public const SHOWN = 500;

	/**
	 * The screen's style handle, the plugin's own (D-450).
	 */
	private const STYLE = 'cbuild-check';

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
	 * What this request offered in the builder again, or null when it was not asked to.
	 *
	 * @var array{offered: int, left: int}|null
	 */
	private ?array $offered = null;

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
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Offer keeps only whole numbers above zero.
			$this->offered = ( new Offer( $this->kept ) )->picked( isset( $_POST['cbuild_parts'] ) ? wp_unslash( $_POST['cbuild_parts'] ) : array() );
			$this->run();
		}
		return null;
	}

	/**
	 * The kinds of finding, as the table names them.
	 *
	 * @since 1.5.0
	 * @api The previous release's container (PreviousContainerTest, D-208); `Check\FindingsTable::kinds()` is their home.
	 *
	 * @return array<string, string>
	 */
	public static function kinds(): array {
		return FindingsTable::kinds();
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
		$ran       = null !== $this->found;
		$all       = $this->found ?? array();
		$kits      = $this->kits->all();
		$found     = Findings::of( $all );
		$listed    = new FindingRows( $kits, self::url() );
		$rows      = self::shown( $listed, $found->fixes );
		$more      = count( $found->fixes ) - count( $rows );
		$count     = count( $found->fixes );
		$bare      = self::shown( $listed, $found->layers );
		$past      = count( $found->layers ) - count( $bare );
		$unlaid    = $found->unlaid();
		$scene     = self::shown( $listed, $found->scenes );
		$drawn     = count( $found->scenes ) - count( $scene );
		$alike     = self::shown( $listed, $found->looks );
		$beyond    = count( $found->looks ) - count( $alike );
		$kept      = self::shown( $listed, $found->out );
		$aside     = count( $found->out ) - count( $kept );
		$table     = $ran && array() !== $all ? FindingsTable::of( $found->all(), $listed ) : null;
		$others    = $found->others();
		$tabs      = BuilderHooks::tabs( BuilderHooks::TAB_CHECK );
		$nonce     = self::NONCE;
		$back      = self::url();
		$none      = array() === $kits;
		$asked     = $this->asked;
		$when      = $this->when();
		$stale     = $this->stale;
		$offered   = $this->offered['offered'] ?? null;
		$left      = $this->offered['left'] ?? 0;
		$most      = Offer::LIMIT;
		$offer     = FindingsTable::OFFER;
		$elsewhere = ImageHost::elsewhere( $kits );
		include CBUILD_PATH . 'templates/admin/check.php';
	}

	/**
	 * A list's rows, as far as the page lists them.
	 *
	 * @param FindingRows        $listed   Makes the rows.
	 * @param list<CheckFinding> $findings The list's findings.
	 * @return list<array{kit: string, about: string, name: string, sku: string, link: string, says: string, part: int}>
	 */
	private static function shown( FindingRows $listed, array $findings ): array {
		return $listed->of( array_slice( $findings, 0, self::SHOWN ) );
	}

	/**
	 * Run the check, and note when.
	 */
	private function run(): void {
		$this->found = $this->check->run();
		$this->ran   = $this->clock->now();
		$this->last()?->keep( $this->ran, $this->found );
	}

	/**
	 * The last run, where the check did not run in this request (the M15 walkthrough's #4, D-790).
	 */
	private function recall(): void {
		$last = null === $this->found ? $this->last()?->recalled() : null;
		if ( null === $last ) {
			return;
		}
		$this->found = $last['found'];
		$this->ran   = $last['ran'];
		$this->stale = $last['stale'];
	}

	/**
	 * The last run, kept until the next, or null in a copy an earlier release's container built (D-880).
	 */
	private function last(): ?LastRun {
		return null === $this->runs ? null : new LastRun( $this->runs );
	}

	/**
	 * When the findings shown were made: the Clock's moment, in the site's own date and time formats and time zone
	 * (D-653), or ''.
	 */
	private function when(): string {
		$said = null === $this->ran ? null : SiteTime::said( $this->ran );
		return null === $said ? '' : sprintf(
			/* translators: 1: a date, as the site writes dates, such as November 29, 2026. 2: a time, as the site writes times, such as 2:02 pm. */
			__( 'Last run on %1$s at %2$s', 'creative-skateboard-builder' ),
			$said[0],
			$said[1]
		);
	}
}
