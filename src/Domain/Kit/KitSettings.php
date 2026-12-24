<?php
/**
 * A kit's settings from 1.2.0.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Guide\WheelGuide;

/**
 * The kit's settings that came after its layout (D-354): from 1.2.0 the page its builder is on (#113, D-348), whether
 * its parts' pages show "Build a complete with this deck" (#115, D-349), the width guide (#114, D-350) and the
 * assembly time in business days (#142, D-375); from 1.3.0 the wheel guide the guided start reads (#134), and whether
 * the builder shows "Help me choose", the cards' ready-build picks and their ratings (D-409); from 1.4.0 whether it
 * offers the 3D view and, with it, the trick buttons (#139, D-474); from 1.5.0 where the 3D view opens (D-660),
 * whether its review offers Save build and the build's link (the options audit's S1 and S2, D-650), who decides
 * assembly (B6, D-651), each slot's own question (C1, D-652) and the board's view, 2D, 3D or both (#156, D-690). From the
 * `_cbuild_settings` document (`schema/kit-settings.json`), which the release before never reads, so a rollback leaves
 * the kit readable; a kit with none has the defaults. A setting this release does not know is passed over, so a
 * later release can add one here.
 *
 * @since 1.2.0
 * @since 1.3.0 The wheel guide, and the switches for Help me choose and the cards' picks and ratings.
 * @since 1.4.0 The 3D view and its trick buttons.
 * @since 1.5.0 Where the 3D view opens, Save build, the build's link, who decides assembly, each slot's question and
 *              the board's view.
 * @since 1.8.0 Which of the 3D view's controls it offers.
 * @since 1.13.0 The most common adult width.
 */
final readonly class KitSettings {

	/**
	 * The most characters the assembly time is read from: as many as the lead time takes, so anything typed is read and named.
	 */
	private const int TYPED = Assembly::MAX_LEAD_TIME;

	/**
	 * The most characters a slot's question may have, as many as its label (`slot_questions`, D-652).
	 *
	 * @since 1.5.0
	 */
	public const int MAX_QUESTION = Slot::MAX_LABEL;

	/**
	 * Whether the builder offers the 3D view at all (1.4.0, `view_3d`, #139, D-474): from 1.5.0, where its board view is
	 * the 3D view or both (D-690). Off by default, so an update changes no builder.
	 *
	 * @since 1.4.0
	 *
	 * @var bool
	 */
	public bool $view3d;

	/**
	 * Constructor.
	 *
	 * @param bool                  $startButton Whether the kit may place "Build a complete with this deck" on its parts'
	 *                                           pages. Off, another kit that offers the part may still place it.
	 * @param int|null              $builderPage The page the kit's builder is on, by its ID, or null for the kit's own page.
	 *                                           Whether the page may be used is asked each time it is.
	 * @param SizeGuide             $guide       The width guide under the deck step's width question.
	 * @param LeadDays|null         $leadDays    How many business days putting a build together takes, or null where the kit
	 *                                           says none (#142).
	 * @param WheelGuide            $wheels      The wheel sizes the guided start recommends for each riding style (1.3.0, #134).
	 * @param bool                  $swaps       Whether the builder offers smart swaps (from 1.3.0, #135, D-397). Off, the
	 *                                           state route offers none and the builder shows no swap control.
	 * @param bool                  $guided      Whether the builder offers "Help me choose" at its start (1.3.0, `guide`, D-409).
	 * @param bool                  $cardPicks   Whether a card says the ready builds that pick its part (1.3.0, `picks`, D-409).
	 * @param bool                  $cardRatings Whether a card shows its part's rating (1.3.0, `ratings`, D-409).
	 * @param BoardView             $board       How the builder shows the board: the 2D picture, the 3D view or both (1.5.0,
	 *                                           `board_view`, #156, D-690). The 2D picture by default, so an update changes
	 *                                           no builder.
	 * @param bool                  $tricks      Whether the 3D view offers its trick buttons (1.4.0, `tricks`, D-474). On by
	 *                                           default; it matters only with the 3D view on.
	 * @param ViewControls          $controls    Which of the 3D view's controls it offers (1.8.0, D-1951): each trick under
	 *                                           `tricks`, zoom, pan and each view button, every one on by default.
	 * @param string                $view3dOpens Where the 3D view opens, a `ViewOpens` case's value (1.5.0, `view_3d_opens`,
	 *                                           D-660). The build by default, and from 1.8.0 where that view's button is
	 *                                           off; it matters only with the 3D view on.
	 * @param bool                  $ar          Whether the 3D view offers See it at real size, the board in the room (1.6.0,
	 *                                           `ar`, D-909). On by default, for a kit saved before 1.6.0 too; it matters only
	 *                                           with the 3D view on, and the device's own test decides whether it shows.
	 * @param bool                  $saves       Whether the review offers Save build (1.5.0, `save_build`, S1, D-650). Off, it
	 *                                           offers neither the form nor the way to sign in, and a save is refused.
	 * @param bool                  $shares      Whether the review offers the build's link and Copy link (1.5.0, `build_link`,
	 *                                           S2, D-650). Off, a link already shared still opens.
	 * @param AssemblyChoice        $assembly   Who decides assembly: the shopper, as before 1.5.0, or the kit, always or never
	 *                                          (1.5.0, `assembly`, B6, D-651).
	 * @param array<string, string> $questions Each slot's question as its step's heading asks it, by the slot's key, for
	 *                                   the slots the owner gave one (1.5.0, `slot_questions`, C1, D-652).
	 * @param int                   $commonWidth The shop's most common adult deck width, in ten-thousandths of an inch,
	 *                                           which "I don't know the size" names (1.13.0, `common_width`, #381,
	 *                                           D-3887). Read it through `HelpAsked::of()`, as a request begun
	 *                                           on 1.12.0 holds a `KitSettings` with none (D-3807).
	 */
	private function __construct(
		public bool $startButton,
		public ?int $builderPage,
		public SizeGuide $guide,
		public ?LeadDays $leadDays,
		public WheelGuide $wheels,
		public bool $swaps,
		public bool $guided,
		public bool $cardPicks,
		public bool $cardRatings,
		public BoardView $board,
		/**
		 * The Trick buttons switch, the master of each trick's own (D-1951).
		 *
		 * @api 1.7.0's ThreeSwitches reads it (`src/Front/BuilderView/ThreeSwitches.php:56` at v1.7.0), and its code may
		 *      run on this class in the request that replaces the files; this release reads `$controls->tricks()`.
		 */
		public bool $tricks,
		public ViewControls $controls,
		public string $view3dOpens,
		public bool $ar,
		public bool $saves,
		public bool $shares,
		public AssemblyChoice $assembly,
		private array $questions,
		public int $commonWidth = CommonWidth::DEFAULT
	) {
		$this->view3d = $board->offers3d();
	}

	/**
	 * The question a slot's step asks in its heading, as the owner typed it, or empty where they typed none and the
	 * builder asks in its own words (C1, D-652).
	 *
	 * @since 1.5.0
	 *
	 * @param string $slot The slot's key.
	 */
	public function question( string $slot ): string {
		return $this->questions[ $slot ] ?? '';
	}

	/**
	 * From the decoded document, or the defaults where there is none.
	 *
	 * @since 1.2.0
	 *
	 * @param mixed $document The decoded `_cbuild_settings` document, or null.
	 *
	 * @throws InvalidDocument When it breaks the document's shape.
	 */
	public static function fromDocument( mixed $document ): self {
		// No document reads as an empty one, so the defaults are written once, below (the 1.6.0 audit's S1-14).
		$root = Fields::document( $document ?? array( 'schema_version' => Fields::VERSION ) );
		// A switch the document leaves out is on, each from the release named beside it.
		$shows = static fn( string $key ): bool => ! $root->has( $key ) || $root->flag( $key );
		// A kit with no start_button shows the button on its parts' pages, as one saved before 1.2.0 did.
		$starts = $shows( SettingsKeys::START_BUTTON );
		// One with no width_guide shows the plugin's rows.
		$guide = $root->has( SettingsDocumentKeys::WIDTH_GUIDE ) ? SizeGuide::fromFields( $root->object( SettingsDocumentKeys::WIDTH_GUIDE ) ) : SizeGuide::plugins();
		// One with no lead_days has no assembly time (#142).
		$days = $root->has( SettingsDocumentKeys::LEAD_DAYS ) ? LeadDays::kept( $root->text( SettingsDocumentKeys::LEAD_DAYS, self::TYPED ), $root->path( SettingsDocumentKeys::LEAD_DAYS ) ) : null;
		// One with no wheel_guide, as every kit saved before 1.3.0, has the plugin's wheel sizes.
		$wheels = $root->has( SettingsDocumentKeys::WHEEL_GUIDE ) ? WheelGuide::fromFields( $root->object( SettingsDocumentKeys::WHEEL_GUIDE ) ) : WheelGuide::plugins();
		// One with no swaps offers them, as one saved before 1.3.0 is read.
		$swaps = $shows( SettingsKeys::SWAPS );
		// One with no guide, picks or ratings shows each, as one saved before 1.3.0 is read (D-409).
		// One with no view_3d, as every kit saved before 1.4.0, offers no 3D view; one with no tricks offers them with it
		// (D-474).
		$view3d = $root->has( SettingsKeys::VIEW_3D ) && $root->flag( SettingsKeys::VIEW_3D );
		// From 1.5.0 the board's view (D-690): one with no board_view reads from view_3d, on as both, off as the 2D
		// picture. A save writes both, so a rollback to 1.4.0 reads view_3d; where they disagree, as once 1.4.0 has
		// turned the 3D view off or on, or where board_view names a view this release does not know, view_3d wins.
		$board = BoardView::read( self::board( $root ), $root->has( SettingsKeys::VIEW_3D ) ? $view3d : null );
		// One with no assembly, as every kit saved before 1.5.0, leaves it to the shopper (D-651).
		$chooses = AssemblyChoice::from( $root->choice( ChoiceKeys::ASSEMBLY, array_column( AssemblyChoice::cases(), 'value' ) ) );
		// One with no slot_questions, as every kit saved before 1.5.0, asks each step in the builder's words (D-652).
		$asked     = $root->objectOrEmpty( SettingsDocumentKeys::SLOT_QUESTIONS );
		$questions = KeyedFields::of( $asked, static fn( string $slot ): string => $asked->text( $slot, self::MAX_QUESTION ) );
		// One with no key for a 3D control, as every kit saved before 1.8.0, offers it; where the view it opens on has
		// its button off, it opens on the build (D-1951).
		$controls = ViewControls::fromFields( $root, $shows( SettingsKeys::TRICKS ) );
		// One with no builder_page has its builder on the kit's own page; one with no save_build or build_link, as every kit
		// saved before 1.5.0, offers both (D-650); one with no ar, as every kit saved before 1.6.0, offers See it at real
		// size with its 3D view (D-909).
		return new self(
			startButton: $starts,
			builderPage: $root->idOrNull( SettingsDocumentKeys::BUILDER_PAGE ),
			guide: $guide,
			leadDays: $days,
			wheels: $wheels,
			swaps: $swaps,
			guided: $shows( SettingsKeys::GUIDE ),
			cardPicks: $shows( SettingsKeys::PICKS ),
			cardRatings: $shows( SettingsKeys::RATINGS ),
			board: $board,
			tricks: $shows( SettingsKeys::TRICKS ),
			controls: $controls,
			view3dOpens: $controls->opens( ViewOpens::from( self::opens( $root ) ) )->value,
			ar: $shows( SettingsKeys::AR ),
			saves: $shows( SettingsKeys::SAVE_BUILD ),
			shares: $shows( SettingsKeys::BUILD_LINK ),
			assembly: $chooses,
			questions: $questions,
			// One with no common_width, as every kit saved before 1.13.0, names 8.25″ (D-3887).
			commonWidth: CommonWidth::read( $root ),
		);
	}

	/**
	 * Where the 3D view opens. One with no view_3d_opens, as every kit saved before 1.5.0, opens it on the build; so
	 * does one that names a place this release does not know, as a later one might add, so the kit stays readable
	 * after a rollback (D-660).
	 *
	 * @param Fields $root The document.
	 */
	private static function opens( Fields $root ): string {
		try {
			return $root->choice( ChoiceKeys::VIEW_OPENS, ViewOpens::values() );
		} catch ( InvalidDocument ) {
			return ViewOpens::Build->value;
		}
	}

	/**
	 * The board's view the document names, the 2D picture where it names none, or null where it names one this release
	 * does not know (D-690). One left out reads as the 2D picture, which BoardView::read() takes only where view_3d, if
	 * there is one, agrees, as it does for a kit saved before 1.4.0, which has neither.
	 *
	 * @param Fields $root The document.
	 */
	private static function board( Fields $root ): ?BoardView {
		try {
			return BoardView::from( $root->choice( ShopSwitches::BOARD, array_column( BoardView::cases(), 'value' ) ) );
		} catch ( InvalidDocument ) {
			return null;
		}
	}
}
