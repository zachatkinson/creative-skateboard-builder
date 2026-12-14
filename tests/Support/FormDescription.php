<?php
/**
 * The admin forms' descriptions, read from a page as the admin kit's script reads them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use PHPUnit\Framework\Assert;

/**
 * One reader of `<script type="application/json" class="cbuild-form__description">`, where four tests each wrote
 * their own under another name, out of jscpd's sight (the 1.11.0 audit's ALL-L3-12).
 */
final class FormDescription {

	private const string SCRIPT = '<script type="application/json" class="cbuild-form__description">(.*?)</script>';

	/**
	 * Every description in the page, by its form's id.
	 *
	 * @param string $html The page.
	 * @return array<string, array<string, mixed>>
	 */
	public static function byId( string $html ): array {
		preg_match_all( '#' . self::SCRIPT . '#s', $html, $found );
		$forms = array();
		foreach ( $found[1] as $json ) {
			$form = self::decoded( $json );
			Assert::assertIsString( $form['id'] ?? null, 'a description names its form' );
			$forms[ $form['id'] ] = $form;
		}
		return $forms;
	}

	/**
	 * The one description in a panel, or the one after the mount of the form named.
	 *
	 * @param string      $html  The panel or page.
	 * @param string|null $mount The form's mount, `data-cbuild-form`, where the page has more than one.
	 * @return array<string, mixed>
	 */
	public static function one( string $html, ?string $mount = null ): array {
		$pattern = null === $mount ? '#' . self::SCRIPT . '#s' : '#data-cbuild-form="' . preg_quote( $mount, '#' ) . '">.*?' . self::SCRIPT . '#s';
		Assert::assertSame( 1, preg_match( $pattern, $html, $found ), null === $mount ? 'the panel carries its description' : 'the mount and its description' );
		return self::decoded( $found[1] );
	}

	/**
	 * The page with its descriptions taken out, to read what the server drew alone.
	 *
	 * @param string $html The page.
	 */
	public static function without( string $html ): string {
		return (string) preg_replace( '#' . self::SCRIPT . '#s', '', $html );
	}

	/**
	 * A description's JSON, decoded.
	 *
	 * @param string $json The script's text.
	 * @return array<string, mixed>
	 */
	private static function decoded( string $json ): array {
		$form = json_decode( $json, true );
		Assert::assertIsArray( $form );
		return $form;
	}
}
