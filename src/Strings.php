<?php
/**
 * Central catalogue of core user-facing strings.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core;

/**
 * Provides translated strings for the shared core.
 *
 * The literal domain `cokama-tools-core` lets translation tools extract every
 * string. Each consuming plugin's build rewrites that literal to the plugin's
 * own slug inside its bundled vendor-prefixed copy.
 */
final class Strings {

	/**
	 * Return a translated string by key.
	 *
	 * @param string               $key  Catalogue key.
	 * @param array<string,string> $vars Optional placeholders as {name} => value.
	 * @return string
	 */
	public static function get( $key, array $vars = array() ) {
		$catalogue  = self::catalogue();
		$translated = isset( $catalogue[ $key ] ) ? $catalogue[ $key ] : $key;

		if ( empty( $vars ) ) {
			return $translated;
		}

		$search  = array();
		$replace = array();
		foreach ( $vars as $name => $value ) {
			$search[]  = '{' . $name . '}';
			$replace[] = (string) $value;
		}

		return str_replace( $search, $replace, $translated );
	}

	/**
	 * Default English catalogue. Keys are stable; values are translated sources.
	 *
	 * @return array<string,string>
	 */
	private static function catalogue() {
		return array(
			'menu_title'          => __( 'Cokama Tools', 'cokama-tools-core' ),
			'overview'            => __( 'Overview', 'cokama-tools-core' ),
			'open'                => __( 'Open', 'cokama-tools-core' ),
			'more_tools'          => __( 'More free Cokama plugins by iWorks Ireland', 'cokama-tools-core' ),
			'more_plugins'        => __( 'More free Cokama plugins by iWorks Ireland →', 'cokama-tools-core' ),
			'rate_plugin'         => __( 'Rate this plugin', 'cokama-tools-core' ),
			'status_good'         => __( 'Good', 'cokama-tools-core' ),
			'status_recommended'  => __( 'Recommended', 'cokama-tools-core' ),
			'status_critical'     => __( 'Critical', 'cokama-tools-core' ),
			'status_info'         => __( 'Info', 'cokama-tools-core' ),
			'why_it_matters'      => __( 'Why it matters', 'cokama-tools-core' ),
			'how_to_fix'          => __( 'How to fix', 'cokama-tools-core' ),
			'copy'                => __( 'Copy', 'cokama-tools-core' ),
			'copied'              => __( 'Copied', 'cokama-tools-core' ),
			'copy_report'         => __( 'Copy report', 'cokama-tools-core' ),
			'download_report'     => __( 'Download report', 'cokama-tools-core' ),
			'run_checks'          => __( 'Run checks', 'cokama-tools-core' ),
			'running'             => __( 'Running…', 'cokama-tools-core' ),
			/* translators: 1: current check number, 2: total checks */
			'checking_progress'   => __( 'Checking {current} of {total}…', 'cokama-tools-core' ),
			'cancel'              => __( 'Cancel', 'cokama-tools-core' ),
			'resume'              => __( 'Resume', 'cokama-tools-core' ),
			'start'               => __( 'Start', 'cokama-tools-core' ),
			'job_cancelled'       => __( 'Cancelled', 'cokama-tools-core' ),
			'job_done'            => __( 'Done', 'cokama-tools-core' ),
			/* translators: {message}: error message */
			'check_failed'        => __( 'Check failed: {message}', 'cokama-tools-core' ),
			'no_plugins'          => __( 'No Cokama Tools plugins are active yet.', 'cokama-tools-core' ),
			/* translators: {version}: version number */
			'version_label'       => __( 'Version {version}', 'cokama-tools-core' ),
			'unreadable_dir'      => __( 'Directory could not be read', 'cokama-tools-core' ),
			'dead_weight_backup'  => __( 'Looks like a backup folder that may not belong in production.', 'cokama-tools-core' ),
			'dead_weight_cache'   => __( 'Cache directory that can usually be rebuilt.', 'cokama-tools-core' ),
			'dead_weight_vcs'     => __( 'Version control metadata that should not ship to production.', 'cokama-tools-core' ),
			'dead_weight_node'    => __( 'Node.js dependencies folder, usually not needed on production.', 'cokama-tools-core' ),
			'dead_weight_log'     => __( 'Log file that can grow large and may contain sensitive data.', 'cokama-tools-core' ),
			'dead_weight_archive' => __( 'Archive file that may be leftover from a migration or backup.', 'cokama-tools-core' ),
			'dead_weight_sql'     => __( 'Large SQL dump that should not live in the web root.', 'cokama-tools-core' ),
			'progress_label'      => __( 'Progress', 'cokama-tools-core' ),
			'results_region'      => __( 'Check results', 'cokama-tools-core' ),
			'summary_label'       => __( 'Health summary', 'cokama-tools-core' ),
			'installed_plugins'   => __( 'Installed Cokama Tools plugins', 'cokama-tools-core' ),
			/* translators: {version}: version number */
			'plugin_version'      => __( 'v{version}', 'cokama-tools-core' ),
			'scan_starting'       => __( 'Starting scan…', 'cokama-tools-core' ),
			'scanning'            => __( 'Scanning…', 'cokama-tools-core' ),
			'scan_complete'       => __( 'Scan complete', 'cokama-tools-core' ),
			'scan_again'          => __( 'Scan again', 'cokama-tools-core' ),
			/* translators: {ago}: time since the scan finished */
			'scan_complete_ago'   => __( 'Scan complete, {ago}', 'cokama-tools-core' ),
			/* translators: {count}: number of extra items */
			'and_n_more'          => __( 'and {count} more', 'cokama-tools-core' ),
			'invalid_nonce'       => __( 'Invalid nonce.', 'cokama-tools-core' ),
			'not_allowed'         => __( 'Sorry, you are not allowed to access this page.', 'cokama-tools-core' ),
			'no_report'           => __( 'No report data.', 'cokama-tools-core' ),
			'assets_failed'       => __( 'Cokama Tools styles could not be loaded; please reinstall the plugin', 'cokama-tools-core' ),
			'empty_title'         => __( 'Run your first health check', 'cokama-tools-core' ),
			'empty_body'          => __( 'Takes about 10 seconds and changes nothing on your site.', 'cokama-tools-core' ),
			'run_first'           => __( 'Run checks', 'cokama-tools-core' ),
			/* translators: {count}: number of passed checks */
			'passed_checks'       => __( 'Passed checks ({count})', 'cokama-tools-core' ),
			/* translators: {count}: number of critical checks */
			'group_critical'      => __( 'Critical ({count})', 'cokama-tools-core' ),
			/* translators: {count}: number of recommended checks */
			'group_recommended'   => __( 'Recommended ({count})', 'cokama-tools-core' ),
			/* translators: {count}: number of info checks */
			'group_info'          => __( 'Info ({count})', 'cokama-tools-core' ),
			'filter_all'          => __( 'All', 'cokama-tools-core' ),
			'resume_prompt'       => __( 'A previous scan was interrupted. Resume where it left off?', 'cokama-tools-core' ),
		);
	}
}
