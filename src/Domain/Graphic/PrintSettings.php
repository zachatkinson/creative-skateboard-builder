<?php
/**
 * The shop's settings for proving, approving and printing shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Rounding;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TextLength;

/**
 * Every value A3 leaves to the shop or its print supplier (spec: Proof, rights, approval and the print file (A3);
 * D-2194, D-2200): whether white prints white or shows the wood, the refusal reasons, the print file's resolution,
 * bleed and type, and the extra days a one-off deck takes. Each is stored under its key in `cbuild_settings`,
 * and one stored out of its range reads as its default, so the owner's answers change settings alone.
 *
 * @since 1.10.0
 */
final readonly class PrintSettings {

	/**
	 * Whether white prints white or shows the wood: `wood` or `white`.
	 *
	 * @since 1.10.0
	 */
	public const string WHITE_KEY = 'graphic_white';

	/**
	 * The reasons staff may refuse a graphic for, one a line; empty for the plugin's own.
	 *
	 * @since 1.10.0
	 */
	public const string REASONS_KEY = 'graphic_refusals';

	/**
	 * The print file's pixels an inch.
	 *
	 * @since 1.10.0
	 */
	public const string DPI_KEY = 'graphic_print_dpi';

	/**
	 * The print file's bleed past the cut line, in inches as typed, such as `0.125`.
	 *
	 * @since 1.10.0
	 */
	public const string BLEED_KEY = 'graphic_print_bleed';

	/**
	 * The print file's type: `png` or `jpeg`.
	 *
	 * @since 1.10.0
	 */
	public const string TYPE_KEY = 'graphic_print_type';

	/**
	 * The days a one-off deck adds to the build's lead time.
	 *
	 * @since 1.10.0
	 */
	public const string LEAD_KEY = 'graphic_lead_days';

	/**
	 * Each whole number's key, with its least, its most and its default: 300 pixels an inch, as Boardpusher suggests,
	 * and 21 days, the start of CustomSkateboards.com's three to four weeks for one to nine decks (D-2200); from 1.11.0
	 * the floor, 100 dots an inch from 50 to the sharp line (`PrintFloor`, D-3182).
	 *
	 * @since 1.10.0
	 */
	public const array WHOLE = array(
		self::DPI_KEY   => array( 150, 600, 300 ),
		PrintFloor::KEY => array( PrintFloor::LEAST, PrintBand::SHARP, PrintBand::SOFT ),
		self::LEAD_KEY  => array( 0, 120, 21 ),
	);

	/**
	 * Each choice's key, with its choices, its default first: white shows the wood, as Boardpusher prints a natural
	 * deck; a PNG, which loses nothing and both of WordPress's image editors write (D-2200). The file is sRGB alone (D-2503).
	 *
	 * @since 1.10.0
	 */
	public const array CHOICES = array(
		self::WHITE_KEY => array( 'wood', 'white' ),
		self::TYPE_KEY  => array( 'png', 'jpeg' ),
	);

	/**
	 * The bleed's default as typed: 1/8 in, the usual figure (docs/UX-RESEARCH.md, Print rules).
	 *
	 * @since 1.10.0
	 */
	public const string BLEED_DEFAULT = '0.125';

	/**
	 * The most bleed, in thousandths of an inch: 1/2 in.
	 *
	 * @since 1.10.0
	 */
	public const int BLEED_MOST = 500;

	/**
	 * The most refusal reasons.
	 *
	 * @since 1.10.0
	 */
	public const int REASONS_MOST = 10;

	/**
	 * The longest refusal reason, in characters.
	 *
	 * @since 1.10.0
	 */
	public const int REASON_LONGEST = 200;

	/**
	 * The code of a setting sent wrong, after its key, as `graphic_print_dpi_invalid`.
	 *
	 * @since 1.10.0
	 */
	public const string INVALID = SettingRanges::INVALID;

	/**
	 * Constructor.
	 *
	 * @param array<string, int|string> $values Each setting as stored, by key: the whole numbers as numbers, the rest as
	 *                                          text.
	 */
	private function __construct( public array $values ) {}

	/**
	 * From the stored settings: each one stored right, the rest their defaults.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $stored The settings, by key.
	 */
	public static function read( mixed $stored ): self {
		$stored = is_array( $stored ) ? $stored : array();
		$values = SettingRanges::read( self::WHOLE, $stored );
		foreach ( self::CHOICES as $key => $choices ) {
			$value          = $stored[ $key ] ?? null;
			$values[ $key ] = is_string( $value ) && \in_array( $value, $choices, true ) ? $value : $choices[0];
		}
		$bleed                       = $stored[ self::BLEED_KEY ] ?? null;
		$values[ self::BLEED_KEY ]   = is_string( $bleed ) && null !== self::thousandths( $bleed ) ? $bleed : self::BLEED_DEFAULT;
		$reasons                     = $stored[ self::REASONS_KEY ] ?? null;
		$values[ self::REASONS_KEY ] = is_string( $reasons ) && null !== self::lines( $reasons ) ? $reasons : '';
		return new self( $values );
	}

	/**
	 * From what the screen sent: the settings, or the code of each one sent wrong by its key. One not sent keeps the
	 * stored one.
	 *
	 * @since 1.10.0
	 *
	 * @param array<string, string> $sent   What was typed or chosen, by key.
	 * @param self                  $stored The settings as they are.
	 * @return array{settings: self|null, wrong: array<string, string>}
	 */
	public static function sent( array $sent, self $stored ): array {
		$values = $stored->values;
		$wrong  = array();
		foreach ( array_intersect_key( $sent, array_flip( self::keys() ) ) as $key => $text ) {
			$value          = self::typed( $key, $text );
			$wrong          = null === $value ? $wrong + array( $key => $key . self::INVALID ) : $wrong;
			$values[ $key ] = $value ?? $values[ $key ];
		}
		return array(
			'settings' => array() === $wrong ? new self( $values ) : null,
			'wrong'    => $wrong,
		);
	}

	/**
	 * Whether white in a graphic prints white, rather than leaving the wood to show.
	 *
	 * @since 1.10.0
	 */
	public function whitePrints(): bool {
		return 'white' === $this->values[ self::WHITE_KEY ];
	}

	/**
	 * The days a one-off deck adds to the build's lead time.
	 *
	 * @since 1.10.0
	 */
	public function leadDays(): int {
		return (int) $this->values[ self::LEAD_KEY ];
	}

	/**
	 * The print file's pixels an inch.
	 *
	 * @since 1.10.0
	 */
	public function dpi(): int {
		return (int) $this->values[ self::DPI_KEY ];
	}

	/**
	 * The print file's bleed past the cut line, in thousandths of an inch.
	 *
	 * @since 1.10.0
	 */
	public function bleed(): int {
		// `read()` and `sent()` keep only a bleed that reads.
		return (int) self::thousandths( (string) $this->values[ self::BLEED_KEY ] );
	}

	/**
	 * The bleed in micrometres, as a deck is measured, for the editor's and the proof's guides (D-2511).
	 *
	 * @since 1.10.0
	 */
	public function bleedMicrometres(): int {
		return Rounding::halfUp( $this->bleed() * ArtSize::INCH, 1000 );
	}

	/**
	 * The print file's type: `png` or `jpeg`.
	 *
	 * @since 1.10.0
	 */
	public function type(): string {
		return (string) $this->values[ self::TYPE_KEY ];
	}

	/**
	 * The reasons staff may refuse a graphic for, one a line; none where the shop keeps the plugin's own.
	 *
	 * @since 1.10.0
	 *
	 * @return list<string>
	 */
	public function reasons(): array {
		return self::lines( (string) $this->values[ self::REASONS_KEY ] ) ?? array();
	}

	/**
	 * Every key, the whole numbers first, then the choices, the bleed and the reasons.
	 *
	 * @since 1.10.0
	 *
	 * @return list<string>
	 */
	public static function keys(): array {
		return array( ...array_keys( self::WHOLE ), ...array_keys( self::CHOICES ), self::BLEED_KEY, self::REASONS_KEY );
	}

	/**
	 * A setting as sent, as it is stored, or null where it is wrong.
	 *
	 * @param string $key   Its key.
	 * @param string $typed What was sent.
	 */
	private static function typed( string $key, string $typed ): int|string|null {
		if ( isset( self::WHOLE[ $key ] ) ) {
			[ $least, $most ] = self::WHOLE[ $key ];
			return TypedWhole::within( $typed, $least, $most );
		}
		if ( isset( self::CHOICES[ $key ] ) ) {
			return \in_array( $typed, self::CHOICES[ $key ], true ) ? $typed : null;
		}
		if ( self::BLEED_KEY === $key ) {
			$typed = \str_replace( ',', '.', \trim( $typed ) );
			return null === self::thousandths( $typed ) ? null : $typed;
		}
		// Stored one a line, as `lines()` reads them: at most the most lines, each the longest, and the breaks between
		// them, which is the schema's `maxLength`, however many blank lines were typed (ALL-R-3, ALL-R-9, D-3025).
		$lines = self::lines( \str_replace( "\r", '', $typed ) );
		return null === $lines ? null : \implode( "\n", $lines );
	}

	/**
	 * Inches typed with up to three decimals, from 0 to 1/2 in, as thousandths of an inch; null for anything else.
	 *
	 * @param string $typed The inches.
	 */
	private static function thousandths( string $typed ): ?int {
		if ( '' === $typed || 1 !== \preg_match( '/\A0?(?:\.(\d{1,3}))?\z/', $typed, $parts ) ) {
			return null;
		}
		$thousandths = (int) str_pad( $parts[1] ?? '', 3, '0' );
		return $thousandths <= self::BLEED_MOST ? $thousandths : null;
	}

	/**
	 * The reasons one a line, blank lines left out; null where there are too many or one is too long. A reason is counted
	 * in characters as the domain counts text, by `TextLength`'s pattern, so one that is not UTF-8 is refused (D-3877).
	 *
	 * @param string $text The reasons.
	 * @return list<string>|null
	 */
	private static function lines( string $text ): ?array {
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ), static fn( string $line ): bool => '' !== $line ) );
		if ( count( $lines ) > self::REASONS_MOST ) {
			return null;
		}
		foreach ( $lines as $line ) {
			if ( TextLength::over( $line, self::REASON_LONGEST ) ) {
				return null;
			}
		}
		return $lines;
	}
}
