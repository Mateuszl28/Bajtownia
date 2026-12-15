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
		( new ProductWriter() )->init();
		Catalog::init();
		( new Analytics\Dashboard() )->init();
		Analytics\WeeklyReport::init();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'bajtownia-ai', Cli::class );
		}
	}
}
