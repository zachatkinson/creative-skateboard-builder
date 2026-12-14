<?php
/**
 * The state route's words: the language asked for and the owner's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use WP_Locale_Switcher;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;

/**
 * Spec, French and other languages: the answer, the picture's description and the status in the language asked
 * for, and a plugin that answers for the owner's words.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteWordsTest extends StateRouteCase {

	// Spec review of milestone 7, should-fix: the picture's written description had no test in French. Spec, The
	// picture: "a written description of the build"; Internationalisation: no sentence is built by joining words.
	public function test_the_pictures_description_and_the_status_after_it_are_in_the_language_asked_for(): void {
		add_filter( 'get_available_languages', static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) ) );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
		$french = array(
			'The build so far: %s.' => 'Votre planche jusqu’ici : %s.',
			'%1$s: %2$s'            => '%1$s : %2$s',
			'%1$s Total: %2$s.'     => '%1$s Total : %2$s.',
			'Deck'                  => 'Planche',
			'Trucks'                => 'Trucks',
		);
		add_filter(
			'gettext_creative-skateboard-builder',
			static fn( string $translation, string $text ): string => 'fr_CA' === determine_locale() ? ( $french[ $text ] ?? $translation ) : $translation,
			10,
			2
		);
		add_filter(
			'gettext_with_context_creative-skateboard-builder',
			static fn( string $translation, string $text, string $context ): string => 'fr_CA' === determine_locale() && 'between the parts of a build' === $context ? ' ; ' : $translation,
			10,
			3
		);
		$body = $this->answer(
			array(
				'locale' => 'fr_CA',
				'cbuild' => array(
					'deck'   => (string) $this->parts['deck 8.5'],
					'trucks' => (string) $this->parts['truck 139'],
					'step'   => 'review',
				),
			)
		);
		$description = (string) $body['view']['picture']['description'];
		self::assertMatchesRegularExpression( '/^Votre planche jusqu’ici : \S.* : .+ ; .+ : .+\.$/u', $description, 'the pattern, each part by its slot, and the separator, all in French' );
		self::assertStringStartsWith( $description . ' Total : ', (string) $body['view']['status'], 'the status says the description, then the total, in French' );
	}

	public function test_the_answer_is_in_the_language_asked_for_when_the_site_has_it_and_the_sites_own_otherwise(): void {
		add_filter( 'get_available_languages', static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) ) );
		$GLOBALS['wp_locale_switcher'] = new WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();

		$during = array();
		$spy    = static function ( string $translation ) use ( &$during ): string {
			$during[ determine_locale() ] = true;
			return $translation;
		};
		add_filter( 'gettext_creative-skateboard-builder', $spy );
		$query = array(
			'picks' => array( 'deck' => $this->parts['deck 8.5'] ),
			'step'  => 'trucks',
		);

		$this->answer( array( 'locale' => 'fr_CA' ) + $query );
		self::assertSame( array( 'fr_CA' ), array_keys( $during ), 'Every sentence of the answer was made in French.' );
		self::assertFalse( is_locale_switched(), 'And the request is handed back in the language it came in.' );
		self::assertSame( 'en_US', determine_locale() );

		// A language the site does not have, and no language at all: the site's own.
		foreach ( array( array( 'locale' => 'tlh' ), array() ) as $asked ) {
			$during = array();
			$this->answer( $asked + $query );
			self::assertSame( array( 'en_US' ), array_keys( $during ) );
			self::assertFalse( is_locale_switched() );
		}

		// A refusal is in the language asked for too, and hands the request back as it came.
		foreach ( array( 400 => array( 'step' => 'sail' ), 404 => array() ) as $status => $asked ) {
			$during = array();
			self::assertSame( $status, $this->ask( array( 'locale' => 'fr_CA' ) + $asked, 404 === $status ? 999999 : null )->get_status() );
			self::assertSame( array( 'fr_CA' ), array_keys( $during ) );
			self::assertFalse( is_locale_switched() );
		}
		remove_filter( 'gettext_creative-skateboard-builder', $spy );
	}

	public function test_a_plugin_that_answers_for_the_owners_words_changes_what_the_route_says(): void {
		// A Street with every part its slot's, so the answer offers it (#104).
		$this->kit = $this->whole()['kit'];
		$plain     = $this->answer();
		self::assertSame( 'Trucks', $plain['steps'][1]['label'] );
		self::assertSame( 'Sold in pairs.', $plain['steps'][1]['help'] );
		self::assertSame( 'Street', $plain['presets'][0]['name'] );
		self::assertSame( 'For ledges.', $plain['presets'][0]['description'] );
		self::assertSame( 'Two working days.', $plain['texts']['lead_time'] );
		self::assertSame( 'An assembled board goes back whole.', $plain['texts']['returns_notice'] );

		$kit = $this->kit;
		add_filter( 'cbuild_slot_label', static fn( string $label, string $slot, int $id ): string => 'trucks' === $slot && $kit === $id ? 'Trucks (paire)' : $label, 10, 3 );
		add_filter( 'cbuild_preset_label', static fn( string $name, int $position, int $id ): string => 0 === $position && $kit === $id ? 'Rue' : $name, 10, 3 );
		add_filter(
			'cbuild_kit_text',
			static fn( string $text, string $field, int $id, string $of ): string => array(
				'slot_help trucks'     => 'Vendus en paires.',
				'preset_description 0' => 'Pour les rebords.',
				'lead_time '           => 'Deux jours ouvrables.',
				'returns_notice '      => 'Une planche assemblée revient entière.',
			)[ "{$field} {$of}" ] ?? $text,
			10,
			4
		);

		$said = $this->answer();
		self::assertSame( 'Deck', $said['steps'][0]['label'], 'A label the plugin did not answer for is the owner\'s.' );
		self::assertSame( 'Trucks (paire)', $said['steps'][1]['label'] );
		self::assertSame( 'Vendus en paires.', $said['steps'][1]['help'] );
		self::assertSame( 'Rue', $said['presets'][0]['name'] );
		self::assertSame( 'Pour les rebords.', $said['presets'][0]['description'] );
		self::assertSame( 'Deux jours ouvrables.', $said['texts']['lead_time'] );
		self::assertSame( 'Une planche assemblée revient entière.', $said['texts']['returns_notice'] );
		self::assertContains( 'Trucks (paire): nothing is chosen yet. Choose a part.', array_column( $said['problems'], 'message' ) );
	}
}
