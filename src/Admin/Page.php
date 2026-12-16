<?php
/**
 * Standard admin screen layout.
 *
 * @package Cokama\Core
 */

namespace Cokama\Core\Admin;

use Cokama\Core\Core;
use Cokama\Core\Strings;
use Cokama\Core\UI;

/**
 * Renders the shared page chrome for plugin screens and Overview.
 */
final class Page {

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
	 * Render a standard Cokama Tools screen.
	 *
	 * @param array<string,mixed> $args    Screen options (title, version, tagline, tabs).
	 * @param callable            $content Callback that echoes the body.
	 * @return void
	 */
	public function render( array $args, $content ) {
		$title   = isset( $args['title'] ) ? (string) $args['title'] : (string) $this->core->config( 'name' );
		$version = isset( $args['version'] ) ? (string) $args['version'] : (string) $this->core->config( 'version' );
		$tagline = isset( $args['tagline'] ) ? (string) $args['tagline'] : (string) $this->core->config( 'tagline' );
		$tabs    = isset( $args['tabs'] ) && is_array( $args['tabs'] ) ? $args['tabs'] : array();
		$allowed = array_keys( $tabs );
		$active  = '';
		if ( ! empty( $tabs ) ) {
			$tab_nonce = (string) $this->core->config( 'prefix' ) . '_tab';
			$requested = '';
			if ( isset( $_GET['tab'], $_GET['_wpnonce'] )
				&& wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_GET['_wpnonce'] ) ), $tab_nonce ) ) {
				$requested = sanitize_key( wp_unslash( (string) $_GET['tab'] ) );
			}
			$active = in_array( $requested, $allowed, true ) ? $requested : (string) reset( $allowed );
		}

		echo '<div class="wrap iwt-page">';
		echo '<div class="iwt-page__header-band">';
		echo '<header class="iwt-page__header">';
		echo '<p class="iwt-page__eyebrow">' . esc_html( Strings::get( 'menu_title' ) ) . '</p>';
		echo '<div class="iwt-page__title-row">';
		echo '<h1 class="iwt-page__title">' . esc_html( $title ) . '</h1>';
		if ( '' !== $version ) {
			echo ' <span class="iwt-pill">' . esc_html( Strings::get( 'plugin_version', array( 'version' => $version ) ) ) . '</span>';
		}
		echo '</div>';
		if ( '' !== $tagline ) {
			echo '<p class="iwt-page__tagline">' . esc_html( $tagline ) . '</p>';
		}
		echo '</header>';

		if ( ! empty( $tabs ) ) {
			echo '<nav class="iwt-tabs" aria-label="' . esc_attr( $title ) . '">';
			foreach ( $tabs as $key => $label ) {
				$url       = wp_nonce_url( add_query_arg( 'tab', $key ), (string) $this->core->config( 'prefix' ) . '_tab' );
				$is_active = ( $key === $active );
				$class     = $is_active ? 'iwt-tabs__tab is-active' : 'iwt-tabs__tab';
				echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $is_active ? ' aria-current="page"' : '' ) . '>' . esc_html( (string) $label ) . '</a>';
			}
			echo '</nav>';
		}
		echo '</div>';
		// WordPress moves admin notices to just after .wp-header-end (or the first h1).
		// Place it after the whole header band so third-party notices sit below, not inside.
		echo '<hr class="wp-header-end" />';

		echo '<div class="iwt-notices" id="iwt-notices" aria-live="polite"></div>';
		echo '<div class="iwt-page__content">';
		call_user_func( $content, $active );
		echo '</div>';

		$this->render_footer();
		echo '</div>';
	}

	/**
	 * Shared footer: listing link, optional service line, optional rating link.
	 *
	 * Uses plugin config keys `site_page_url` and `service_line`. When either is
	 * missing, the service line is skipped. Both Cokama links carry the
	 * footer UTM action-row params.
	 *
	 * @return void
	 */
	private function render_footer() {
		$slug          = (string) $this->core->config( 'slug' );
		$site_page_url = (string) $this->core->config( 'site_page_url', '' );
		$service_line  = (string) $this->core->config( 'service_line', '' );
		$wporg         = (string) $this->core->config( 'wporg_url' );

		echo '<footer class="iwt-page__footer">';
		echo '<div class="iwt-page__footer-actions">';
		echo '<p><a href="' . esc_url( $this->with_footer_utm( 'https://cokama.com/tools/', $slug ) ) . '" rel="noopener noreferrer">' . esc_html( Strings::get( 'more_plugins' ) ) . '</a></p>';
		if ( '' !== $site_page_url && '' !== $service_line ) {
			echo '<p><a href="' . esc_url( $this->with_footer_utm( $site_page_url, $slug ) ) . '" rel="noopener noreferrer">' . esc_html( $service_line ) . '</a></p>';
		}
		if ( '' !== $wporg ) {
			$reviews = trailingslashit( $wporg ) . 'reviews/#new-post';
			echo '<p><a href="' . esc_url( $reviews ) . '" rel="noopener noreferrer">' . esc_html( Strings::get( 'rate_plugin' ) ) . '</a></p>';
		}
		echo '</div>';
		echo '</footer>';
	}

	/**
	 * Append the shared footer UTM params to an Cokama URL.
	 *
	 * @param string $url  Absolute URL.
	 * @param string $slug Plugin slug used as utm_medium.
	 * @return string
	 */
	private function with_footer_utm( $url, $slug ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wp-plugin',
				'utm_medium'   => $slug,
				'utm_campaign' => 'footer',
			),
			$url
		);
	}
}
