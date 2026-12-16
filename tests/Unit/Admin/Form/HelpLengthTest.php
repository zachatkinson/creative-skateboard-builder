<?php
/**
 * The admin kit's 140 characters of help, held where the plugin writes the words: in its code and in the translations
 * it ships.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Field;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\InBuilderFields;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Inputs;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__, 4 ) . '/tools/i18n-lib.php';

/**
 * M15's principle 4 (help of 140 characters at most) is a rule for the plugin's own words. `Field::help()` and
 * `Card::help()` draw what they are given, since a translation from elsewhere can be longer and must never stop a
 * shop's screen (D-740). So the rule is held here, in CI: every help's words carry a translators' comment that gives
 * the limit, which the POT passes on to translators; each such msgid is within the limit in English, and in every
 * translation in `languages/`.
 */
final class HelpLengthTest extends TestCase {

	private const TRANSLATES = array( '__', '_x', 'esc_html__', 'esc_html_x', 'esc_attr__', 'esc_attr_x' );

	/**
	 * The words of a translators' comment that marks a help.
	 */
	public static function marker(): string {
		return Field::HELP_LIMIT . ' characters at most.';
	}

	public function test_every_help_the_code_writes_carries_the_limit_for_translators(): void {
		$unmarked = array();
		foreach ( self::sources() as $file ) {
			foreach ( self::helpCalls( $file ) as $call ) {
				if ( ! $call['marked'] ) {
					$unmarked[] = "{$call['where']}: \"{$call['id']}\"";
				}
			}
		}
		self::assertSame( array(), $unmarked, "each help's words have /* translators: … " . self::marker() . ' */ before them' );
	}

	/**
	 * The 1.11.0 release audit's ALL-K2-27: a `->help(` handed words from elsewhere escaped the mark's check. Each file
	 * that does is named, so a new one is seen and its words' own translation call is marked where it is written, which
	 * the length checks then read (`marked()`).
	 */
	public function test_a_help_given_its_words_from_elsewhere_is_in_a_file_named_here(): void {
		$passed = array();
		foreach ( self::sources() as $file ) {
			if ( array() !== self::passedHelps( $file ) ) {
				$passed[] = substr( $file, strlen( SourceCode::path( 'src/' ) ) );
			}
		}
		self::assertSame(
			array(
				'Admin/BuildTab/Assembly.php',
				'Admin/BuildTab/Layout.php',
				'Admin/BuildTab/Rules.php',
				'Admin/BuildTab/Switches.php',
				'Admin/BuildTab/ThreeCard.php',
				'Admin/BuildTab/WidthGuideCard.php',
				'Admin/Form/FittedHelp.php',
				'Admin/PartSpecs/InBuilderFields.php',
				'Admin/PartSpecs/PackForm.php',
				'Admin/Settings/TabForm.php',
				'Admin/Settings/TermField.php',
			),
			$passed
		);
	}

	public function test_every_help_is_within_the_limit_in_english(): void {
		$helps = self::helps();
		self::assertGreaterThan( 40, count( $helps ), 'the helps are found' );
		$over = array();
		foreach ( $helps as $help ) {
			if ( mb_strlen( $help['id'], 'UTF-8' ) > Field::HELP_LIMIT ) {
				$over[] = "{$help['where']}: \"{$help['id']}\"";
			}
		}
		self::assertSame( array(), $over, 'help over ' . Field::HELP_LIMIT . ' characters' );
	}

	public function test_every_help_is_within_the_limit_in_each_shipped_translation(): void {
		$files = glob( dirname( __DIR__, 4 ) . '/languages/*.po' );
		self::assertNotEmpty( $files, 'fr_CA ships' );
		self::assertSame( array(), self::over( self::helps(), (array) $files ) );
	}

	/**
	 * The 1.9.0 release audit's COH-B2-16 (D-2332): `FittedHelp` drops a note over the limit without a word, which is
	 * right only for a note that names the shop's own attributes and charts. The plugin's fixed words are a help
	 * marked for translators and held to the limit here, so they are drawn as one, never fitted.
	 */
	public function test_a_note_is_fitted_only_where_it_names_the_shops_own_words(): void {
		$fitted = array();
		foreach ( self::sources() as $file ) {
			if ( str_contains( (string) file_get_contents( $file ), 'FittedHelp::on(' ) ) {
				$fitted[] = basename( $file );
			}
		}
		self::assertSame( array( 'SpecsFields.php' ), $fitted );
	}

	public function test_the_boxes_fixed_notes_are_marked_helps(): void {
		$marked = array_column( self::helps(), 'id' );
		$notes  = array(
			InBuilderFields::offer( true, false, array(), Inputs::product() )['note'] ?? '',
			InBuilderFields::offer( true, true, array(), Inputs::product() )['note'] ?? '',
			// #303: the box is for a blank deck, whose picture the shopper's graphic takes the place of.
			'Tick for a blank deck. Where a kit\'s Your own graphic switch is on, a shopper\'s graphic is printed on it in place of this deck\'s picture.',
			'Ticked, with no wheel listed, faces come from the first four gallery photos, or from a product photo of all four in a square or a row.',
		);
		foreach ( $notes as $note ) {
			self::assertContains( $note, $marked );
		}
	}

	public function test_a_shipped_translation_over_the_limit_is_named(): void {
		$po = (string) tempnam( sys_get_temp_dir(), 'cbuild-po' );
		file_put_contents( $po, "msgid \"Help.\"\nmsgstr \"" . str_repeat( 'é', Field::HELP_LIMIT + 1 ) . "\"\n\nmsgctxt \"c\"\nmsgid \"Help.\"\nmsgstr \"" . str_repeat( 'é', Field::HELP_LIMIT ) . "\"\n\nmsgid \"Other.\"\nmsgstr \"" . str_repeat( 'a', 300 ) . "\"\n" );
		try {
			$helps = array(
				array(
					'ctx'   => '',
					'id'    => 'Help.',
					'where' => 'a.php:1',
				),
				array(
					'ctx'   => 'c',
					'id'    => 'Help.',
					'where' => 'a.php:2',
				),
			);
			self::assertSame( array( basename( $po ) . ': "Help." (a.php:1) is ' . ( Field::HELP_LIMIT + 1 ) . ' characters' ), self::over( $helps, array( $po ) ), 'over the limit, by characters not bytes, with its context; another string is no help' );
		} finally {
			unlink( $po );
		}
	}

	public function test_a_help_is_read_with_its_context_and_its_escapes(): void {
		$file = (string) tempnam( sys_get_temp_dir(), 'cbuild-src' );
		file_put_contents(
			$file,
			"<?php\n\$f->help( /* translators: A help, " . self::marker() . " */ __( 'The shop\\'s own.', 'd' ) );\n"
			. "\$f->help( /* translators: Not one. */ _x( \"A \\\"word\\\"\", 'ctx', 'd' ) );\n"
			. "\$x = array( /* translators: A help, " . self::marker() . " */ esc_html_x( 'Far.', 'side', 'd' ) );\n"
			. "\$f->help( \$x );\n"
		);
		try {
			$calls = self::helpCalls( $file );
			self::assertSame( array( "The shop's own.", 'A "word"' ), array_column( $calls, 'id' ) );
			self::assertSame( array( true, false ), array_column( $calls, 'marked' ), 'a translators\' comment without the limit is no mark' );
			self::assertSame( array( '', 'ctx' ), array_column( $calls, 'ctx' ) );
			$marked = self::marked( $file );
			self::assertSame( array( "The shop's own.", 'Far.' ), array_column( $marked, 'id' ), 'a help passed in a variable is found by its mark' );
			self::assertSame( array( '', 'side' ), array_column( $marked, 'ctx' ) );
			self::assertSame( basename( $file ) . ':2', $calls[0]['where'], 'named by its file and line' );
			self::assertSame( array( basename( $file ) . ':5' ), self::passedHelps( $file ), 'a help given a variable, and no other' );
		} finally {
			unlink( $file );
		}
	}

	/**
	 * Where each help is over the limit in a translation.
	 *
	 * @param list<array{ctx: string, id: string, where: string}> $helps The helps.
	 * @param list<string>                                         $files The translations.
	 * @return list<string>
	 */
	private static function over( array $helps, array $files ): array {
		$over = array();
		foreach ( $files as $file ) {
			$entries = cbuild_po_entries( $file );
			foreach ( $helps as $help ) {
				foreach ( $entries[ $help['ctx'] . "\4" . $help['id'] ]['strs'] ?? array() as $str ) {
					$length = mb_strlen( $str, 'UTF-8' );
					if ( $length > Field::HELP_LIMIT ) {
						$over[] = basename( $file ) . ": \"{$help['id']}\" ({$help['where']}) is {$length} characters";
					}
				}
			}
		}
		return $over;
	}

	/**
	 * Every help the plugin's code marks.
	 *
	 * @return list<array{ctx: string, id: string, where: string}>
	 */
	private static function helps(): array {
		$helps = array();
		foreach ( self::sources() as $file ) {
			array_push( $helps, ...self::marked( $file ) );
		}
		return $helps;
	}

	/**
	 * The plugin's PHP files.
	 *
	 * @return list<string>
	 */
	private static function sources(): array {
		// Read whole, comments and all: a help's mark is a translators' comment.
		return array_map( static fn( string $file ): string => SourceCode::path( $file ), SourceCode::files() );
	}

	/**
	 * Every translation call in a file that a help's translators' comment marks, wherever it is passed from.
	 *
	 * @param string $file The file.
	 * @return list<array{ctx: string, id: string, where: string}>
	 */
	private static function marked( string $file ): array {
		$tokens = self::tokens( $file );
		$found  = array();
		foreach ( array_keys( $tokens ) as $at ) {
			$call = self::translation( $tokens, $at, $file );
			if ( null !== $call && $call['marked'] ) {
				$found[] = array(
					'ctx'   => $call['ctx'],
					'id'    => $call['id'],
					'where' => $call['where'],
				);
			}
		}
		return $found;
	}

	/**
	 * Where each `->help(` is written with no translation call inside its parentheses.
	 *
	 * @param string $file The file.
	 * @return list<string>
	 */
	private static function passedHelps( string $file ): array {
		$tokens = self::tokens( $file );
		$passed = array();
		foreach ( array_keys( $tokens ) as $at ) {
			$token = $tokens[ $at ];
			if ( is_array( $token ) && T_OBJECT_OPERATOR === $token[0] && is_array( $tokens[ $at + 1 ] ?? null ) && 'help' === $tokens[ $at + 1 ][1] && '(' === ( $tokens[ $at + 2 ] ?? null ) && array() === self::translationsIn( $tokens, $at + 2, $file ) ) {
				$passed[] = basename( $file ) . ':' . $token[2];
			}
		}
		return $passed;
	}

	/**
	 * Every translation call written inside the parentheses of a `->help(`.
	 *
	 * @param string $file The file.
	 * @return list<array{ctx: string, id: string, where: string, marked: bool}>
	 */
	private static function helpCalls( string $file ): array {
		$tokens = self::tokens( $file );
		$calls  = array();
		$count  = count( $tokens );
		for ( $at = 0; $at < $count; $at++ ) {
			if ( ! ( is_array( $tokens[ $at ] ) && T_OBJECT_OPERATOR === $tokens[ $at ][0] && is_array( $tokens[ $at + 1 ] ?? null ) && 'help' === $tokens[ $at + 1 ][1] && '(' === ( $tokens[ $at + 2 ] ?? null ) ) ) {
				continue;
			}
			array_push( $calls, ...self::translationsIn( $tokens, $at + 2, $file ) );
		}
		return $calls;
	}

	/**
	 * Every translation call inside the parentheses that open at a token.
	 *
	 * @param list<array{0: int, 1: string, 2: int}|string> $tokens The file's tokens.
	 * @param int                                            $open   The `(`.
	 * @param string                                         $file   The file, for where.
	 * @return list<array{ctx: string, id: string, where: string, marked: bool}>
	 */
	private static function translationsIn( array $tokens, int $open, string $file ): array {
		$calls = array();
		$count = count( $tokens );
		$depth = 0;
		for ( $in = $open; $in < $count; $in++ ) {
			$depth += '(' === $tokens[ $in ] ? 1 : ( ')' === $tokens[ $in ] ? -1 : 0 );
			if ( 0 === $depth ) {
				break;
			}
			$call = self::translation( $tokens, $in, $file );
			if ( null !== $call ) {
				$calls[] = $call;
			}
		}
		return $calls;
	}

	/**
	 * The translation call that starts at a token, if one does: its msgid and context, and whether a help's
	 * translators' comment comes just before it.
	 *
	 * @param list<array{0: int, 1: string, 2: int}|string> $tokens The file's tokens.
	 * @param int                                            $at     The token.
	 * @param string                                         $file   The file, for where.
	 * @return array{ctx: string, id: string, where: string, marked: bool}|null
	 */
	private static function translation( array $tokens, int $at, string $file ): ?array {
		$token = $tokens[ $at ];
		if ( ! is_array( $token ) || T_STRING !== $token[0] || ! in_array( $token[1], self::TRANSLATES, true ) || '(' !== self::next( $tokens, $at ) ) {
			return null;
		}
		$strings = array();
		$count   = count( $tokens );
		for ( $in = $at + 2, $depth = 1; $in < $count && 0 < $depth; $in++ ) {
			$depth += '(' === $tokens[ $in ] ? 1 : ( ')' === $tokens[ $in ] ? -1 : 0 );
			if ( 1 === $depth && is_array( $tokens[ $in ] ) && T_CONSTANT_ENCAPSED_STRING === $tokens[ $in ][0] ) {
				$strings[] = self::unquote( $tokens[ $in ][1] );
			}
		}
		$before = $at - 1;
		while ( 0 <= $before && is_array( $tokens[ $before ] ) && T_WHITESPACE === $tokens[ $before ][0] ) {
			--$before;
		}
		$comment = 0 <= $before && is_array( $tokens[ $before ] ) && T_COMMENT === $tokens[ $before ][0] ? $tokens[ $before ][1] : '';
		return array(
			'ctx'    => str_ends_with( $token[1], '_x' ) ? (string) ( $strings[1] ?? '' ) : '',
			'id'     => (string) ( $strings[0] ?? '' ),
			'where'  => basename( $file ) . ':' . $token[2],
			'marked' => str_contains( $comment, 'translators:' ) && str_contains( $comment, self::marker() ),
		);
	}

	/**
	 * The next token that is not whitespace.
	 *
	 * @param list<array{0: int, 1: string, 2: int}|string> $tokens The tokens.
	 * @param int                                            $at     After this one.
	 * @return array{0: int, 1: string, 2: int}|string|null
	 */
	private static function next( array $tokens, int $at ): array|string|null {
		$count = count( $tokens );
		for ( $in = $at + 1; $in < $count; $in++ ) {
			if ( ! ( is_array( $tokens[ $in ] ) && T_WHITESPACE === $tokens[ $in ][0] ) ) {
				return $tokens[ $in ];
			}
		}
		return null;
	}

	/**
	 * A string literal's value.
	 *
	 * @param string $literal As written, quotes and all.
	 */
	private static function unquote( string $literal ): string {
		$inner = substr( $literal, 1, -1 );
		return "'" === $literal[0] ? str_replace( array( '\\\\', "\\'" ), array( '\\', "'" ), $inner ) : stripcslashes( $inner );
	}

	/**
	 * A file's tokens.
	 *
	 * @param string $file The file.
	 * @return list<array{0: int, 1: string, 2: int}|string>
	 */
	private static function tokens( string $file ): array {
		return token_get_all( (string) file_get_contents( $file ) );
	}
}
