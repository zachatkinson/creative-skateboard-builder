<?php
/**
 * The plugin's own `keptInputs`: the digest of the lists `KeptNames` reads, so PHPStan's result cache is made again when
 * one changes (D-4125, tools/phpstan/kept-digest.php).
 *
 * @package CreativeBranding\SkateboardBuilder\Tools
 */

declare( strict_types=1 );

return ( require __DIR__ . '/kept-digest.php' )( dirname( __DIR__, 2 ) );
