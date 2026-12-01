<?php
/**
 * Plugin Name:       Cokama Example Two
 * Description:       Demo consumer of cokama-tools-core pretending to ship core 1.0.1.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * License:           GPL-2.0-or-later
 * Text Domain:       cokama-example-two
 *
 * @package Cokama\ExampleTwo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cokama_et_autoload = __DIR__ . '/vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_et_autoload ) ) {
	return;
}
require_once $cokama_et_autoload;

require_once __DIR__ . '/src/DummyChecks.php';
require_once __DIR__ . '/src/CountJob.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\ExampleTwo\Vendor\Cokama\Core\Core' ) ) {
			return;
		}

		$core = \Cokama\ExampleTwo\Vendor\Cokama\Core\Core::boot(
			array(
				'plugin_file' => __FILE__,
				'slug'        => 'cokama-example-two',
				'prefix'      => 'cokama_et',
				'name'        => 'Example Two',
				'version'     => '1.0.0',
				'text_domain' => 'cokama-example-two',
				'description' => 'Demo plugin bundling tools-core 1.0.1 (version election winner).',
				'icon'        => 'dashicons-star-filled',
				'tagline'     => 'Higher core version owns the Overview menu.',
			)
		);

		$core->checks()->add( new \Cokama\ExampleTwo\DummyGoodCheck() );
		$core->checks()->add( new \Cokama\ExampleTwo\DummyRecommendedCheck() );
		$core->jobs()->add( new \Cokama\ExampleTwo\CountJob() );

		$core->menu()->add_submenu(
			'Example Two',
			'Example Two',
			'cokama-example-two',
			static function () use ( $core ) {
				$ui       = '\Cokama\ExampleTwo\Vendor\Cokama\Core\UI';
				$strings  = '\Cokama\ExampleTwo\Vendor\Cokama\Core\Strings';
				$prefix   = (string) $core->config( 'prefix' );
				$download = wp_nonce_url(
					admin_url( 'admin-post.php?action=' . $prefix . '_download_report' ),
					$prefix . '_download_report'
				);

				$core->page()->render(
					array(
						'title'   => (string) $core->config( 'name' ),
						'version' => (string) $core->config( 'version' ),
						'tagline' => (string) $core->config( 'tagline' ),
					),
					static function () use ( $ui, $strings, $download ) {
						echo '<div class="iwt-toolbar">';
						echo '<button type="button" class="button button-primary" data-iwt-run-checks>' . esc_html( $strings::get( 'run_checks' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-copy="iwt-report-source">' . esc_html( $strings::get( 'copy_report' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-download-report data-url="' . esc_url( $download ) . '">' . esc_html( $strings::get( 'download_report' ) ) . '</button>';
						echo '</div>';
						echo wp_kses( $ui::summary_bar( 0, 0, 0 ), $ui::allowed_html() );
						echo '<div data-iwt-results aria-live="polite" aria-label="' . esc_attr( $strings::get( 'results_region' ) ) . '"></div>';
						echo '<h2>Dummy job</h2>';
						echo '<div class="iwt-toolbar">';
						echo '<button type="button" class="button button-primary" data-iwt-job-start data-job="count_to_100" data-progress="example-two-job">' . esc_html( $strings::get( 'start' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-job-resume data-job="count_to_100" data-progress="example-two-job">' . esc_html( $strings::get( 'resume' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-job-cancel>' . esc_html( $strings::get( 'cancel' ) ) . '</button>';
						echo '</div>';
						echo wp_kses( $ui::progress( 'example-two-job' ), $ui::allowed_html() );
						echo '<pre id="iwt-report-source"></pre>';
					}
				);
			}
		);
	},
	5
);
