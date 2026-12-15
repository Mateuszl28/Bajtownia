<?php
/**
 * Spina moduły pluginu.
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class Plugin {

	public function init(): void {
		( new Settings() )->init();
		( new Inbox() )->init();
		( new Admin() )->init();
		( new ChatApi() )->init();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'bajtownia-ai', Cli::class );
		}
	}
}
