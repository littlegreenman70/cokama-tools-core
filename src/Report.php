<?php
/**
 * Plain-text / Markdown report builder and download handler.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core;

use Cokama\Core\Checks\Result;

/**
 * Builds Markdown reports and handles secure downloads.
 */
final class Report {

	/**
	 * @var Core
	 */
	private $core;

	/**
	 * @param Core $core Core instance.
	 */
	public function __construct( Core $core ) {
		$this->core = $core;
	}

	/**
	 * Register download handler.
	 *
	 * @return void
	 */
	public function hooks() {
		$prefix = (string) $this->core->config( 'prefix' );
		add_action( 'admin_post_' . $prefix . '_download_report', array( $this, 'download' ) );
	}

	/**
	 * Build a Markdown report from results.
	 *
	 * @param string                   $title   Report title.
	 * @param array<int|string,Result> $results Results.
	 * @param array<string,string>     $meta    Extra metadata.
	 * @return string
	 */
	public static function from_results( $title, array $results, array $meta = array() ) {
		$lines   = array();
		$lines[] = '# ' . $title;
		$lines[] = '';
		$site    = isset( $meta['site'] ) ? $meta['site'] : ( function_exists( 'home_url' ) ? home_url( '/' ) : '' );
		$wp      = isset( $meta['wp'] ) ? $meta['wp'] : ( function_exists( 'get_bloginfo' ) ? get_bloginfo( 'version' ) : '' );
		$php     = isset( $meta['php'] ) ? $meta['php'] : PHP_VERSION;
		$date    = isset( $meta['date'] ) ? $meta['date'] : gmdate( 'c' );

		$lines[] = '- ' . __( 'Site', 'cokama-tools-core' ) . ': ' . $site;
		$lines[] = '- WordPress: ' . $wp;
		$lines[] = '- PHP: ' . $php;
		$lines[] = '- ' . __( 'Date', 'cokama-tools-core' ) . ': ' . $date;
		$lines[] = '';

		$grouped = array();
		foreach ( $results as $result ) {
			if ( ! $result instanceof Result ) {
				continue;
			}
			$status = $result->status();
			if ( ! isset( $grouped[ $status ] ) ) {
				$grouped[ $status ] = array();
			}
			$grouped[ $status ][] = $result;
		}

		$status_labels = array(
			'critical'    => Strings::get( 'status_critical' ),
			'recommended' => Strings::get( 'status_recommended' ),
			'good'        => Strings::get( 'status_good' ),
			'info'        => Strings::get( 'status_info' ),
		);

		$order = array( 'critical', 'recommended', 'good', 'info' );
		foreach ( $order as $status ) {
			if ( empty( $grouped[ $status ] ) ) {
				continue;
			}
			$lines[] = '## ' . ( isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : $status );
			$lines[] = '';
			foreach ( $grouped[ $status ] as $result ) {
				$lines[] = '### ' . $result->label();
				$lines[] = $result->description();
				if ( '' !== $result->why() ) {
					$lines[] = '';
					$lines[] = '**' . Strings::get( 'why_it_matters' ) . ':** ' . $result->why();
				}
				if ( '' !== $result->fix() ) {
					$lines[] = '';
					$lines[] = '**' . Strings::get( 'how_to_fix' ) . ':** ' . $result->fix();
				}
				$lines[] = '';
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * admin-post download handler. Only serves single-use server-stored reports.
	 *
	 * @return void
	 */
	public function download() {
		$prefix = (string) $this->core->config( 'prefix' );
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ), $prefix . '_download_report' ) ) {
			wp_die( esc_html( Strings::get( 'invalid_nonce' ) ), 403 );
		}
		if ( ! current_user_can( (string) $this->core->config( 'capability' ) ) ) {
			wp_die( esc_html( Strings::get( 'not_allowed' ) ), 403 );
		}

		$key = isset( $_GET['key'] ) ? sanitize_key( wp_unslash( (string) $_GET['key'] ) ) : '';
		if ( '' === $key ) {
			wp_die( esc_html( Strings::get( 'no_report' ) ), 400 );
		}

		$transient_key = $prefix . '_report_' . $key;
		$stored        = get_transient( $transient_key );
		delete_transient( $transient_key );

		$raw     = '';
		$user_id = 0;
		if ( is_array( $stored ) && isset( $stored['content'] ) ) {
			$raw     = (string) $stored['content'];
			$user_id = isset( $stored['user_id'] ) ? (int) $stored['user_id'] : 0;
		} elseif ( is_string( $stored ) ) {
			// Legacy format: reject (no user binding).
			$raw = '';
		}

		if ( '' === $raw || (int) get_current_user_id() !== $user_id ) {
			wp_die( esc_html( Strings::get( 'no_report' ) ), 400 );
		}

		$filename = sanitize_file_name( (string) $this->core->config( 'slug' ) . '-report.md' );
		nocache_headers();
		header( 'Content-Type: text/markdown; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		$out = fopen( 'php://output', 'wb' );
		if ( false !== $out ) {
			fwrite( $out, $raw ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Markdown download to php://output, not a filesystem path.
			fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Markdown download to php://output, not a filesystem path.
		}
		exit;
	}

	/**
	 * Store report content briefly (tied to current user, single-use) and return a download URL.
	 *
	 * @param string $markdown Report body.
	 * @return string
	 */
	public function store_for_download( $markdown ) {
		$prefix = (string) $this->core->config( 'prefix' );
		$key    = function_exists( 'wp_generate_password' ) ? wp_generate_password( 12, false, false ) : bin2hex( random_bytes( 6 ) );
		$ttl    = defined( 'MINUTE_IN_SECONDS' ) ? 10 * MINUTE_IN_SECONDS : 600;
		set_transient(
			$prefix . '_report_' . $key,
			array(
				'content' => (string) $markdown,
				'user_id' => (int) get_current_user_id(),
			),
			$ttl
		);
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . $prefix . '_download_report&key=' . rawurlencode( $key ) ),
			$prefix . '_download_report'
		);
	}
}
