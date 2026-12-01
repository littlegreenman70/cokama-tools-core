<?php
/**
 * Plugin Name:       Cokama Example One
 * Description:       Demo consumer of cokama-tools-core (version 1.0.0).
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * License:           GPL-2.0-or-later
 * Text Domain:       cokama-example-one
 *
 * @package Cokama\ExampleOne
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_readable( __DIR__ . '/vendor-prefixed/autoload.php' ) ) {
	return;
}
require_once __DIR__ . '/vendor-prefixed/autoload.php';

require_once __DIR__ . '/src/DummyChecks.php';
require_once __DIR__ . '/src/CountJob.php';

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\ExampleOne\Vendor\Cokama\Core\Core' ) ) {
			return;
		}

		$core = \Cokama\ExampleOne\Vendor\Cokama\Core\Core::boot(
			array(
				'plugin_file' => __FILE__,
				'slug'        => 'cokama-example-one',
				'prefix'      => 'cokama_eo',
				'name'        => 'Example One',
				'version'     => '1.0.0',
				'text_domain' => 'cokama-example-one',
				'description' => 'Demo plugin bundling tools-core 1.0.0.',
				'icon'        => 'dashicons-yes-alt',
				'tagline'     => 'Dummy checks and a resumable job.',
			)
		);

		$core->checks()->add( new \Cokama\ExampleOne\DummyGoodCheck() );
		$core->checks()->add( new \Cokama\ExampleOne\DummyRecommendedCheck() );
		$core->jobs()->add( new \Cokama\ExampleOne\CountJob() );

		$core->menu()->add_submenu(
			'Example One',
			'Example One',
			'cokama-example-one',
			static function () use ( $core ) {
				$ui       = '\Cokama\ExampleOne\Vendor\Cokama\Core\UI';
				$strings  = '\Cokama\ExampleOne\Vendor\Cokama\Core\Strings';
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
						echo '<button type="button" class="button button-primary" data-iwt-job-start data-job="count_to_100" data-progress="example-one-job">' . esc_html( $strings::get( 'start' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-job-resume data-job="count_to_100" data-progress="example-one-job">' . esc_html( $strings::get( 'resume' ) ) . '</button>';
						echo '<button type="button" class="button" data-iwt-job-cancel>' . esc_html( $strings::get( 'cancel' ) ) . '</button>';
						echo '</div>';
						echo wp_kses( $ui::progress( 'example-one-job' ), $ui::allowed_html() );
						echo '<pre id="iwt-report-source"></pre>';
					}
				);
			}
		);
	},
	5
);
