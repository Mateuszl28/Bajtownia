<?php
/**
 * Prompty systemowe w plikach prompts/{nazwa}-{wersja}.md.
 *
 * Każda poprawka promptu to nowy plik, więc wyniki ewaluacji zawsze wskazują
 * dokładną wersję, a stare wersje zostają w historii Gita.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Prompts {

	public static function get( string $name, string $version ): string {
		$version = preg_replace( '/[^a-z0-9]/', '', strtolower( $version ) );
		$file    = BAJTOWNIA_AI_PATH . "prompts/{$name}-{$version}.md";
		if ( ! is_readable( $file ) ) {
			throw new \InvalidArgumentException( "Brak promptu {$name}-{$version}." );
		}
		return trim( file_get_contents( $file ) );
	}

	/** Wersje dostępne dla danego promptu, np. ['v1', 'v2']. */
	public static function versions( string $name ): array {
		$versions = array();
		foreach ( glob( BAJTOWNIA_AI_PATH . "prompts/{$name}-v*.md" ) as $file ) {
			$versions[] = substr( basename( $file, '.md' ), strlen( $name ) + 1 );
		}
		natsort( $versions );
		return array_values( $versions );
	}
}
