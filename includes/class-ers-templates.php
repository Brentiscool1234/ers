<?php
/**
 * Template routing.
 *
 * Loads the plugin's bundled templates for product single pages, the shop
 * archive, and category/tag archives — unless the active theme provides its
 * own override. Themes can override any template by copying it into an
 * `ers/` folder inside the theme.
 *
 * @package ERS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class ERS_Templates
 */
class ERS_Templates {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'template_include', array( $this, 'template_include' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Decide which template file to load.
	 *
	 * @param string $template Resolved template path.
	 * @return string
	 */
	public function template_include( $template ) {
		$file = '';

		if ( is_singular( ERS_Post_Types::PRODUCT ) ) {
			$file = 'single-product.php';
		} elseif ( is_post_type_archive( ERS_Post_Types::PRODUCT ) ) {
			$file = 'archive-product.php';
		} elseif ( is_tax( ERS_Post_Types::CATEGORY ) || is_tax( ERS_Post_Types::TAG ) ) {
			$file = 'archive-product.php';
		}

		if ( ! $file ) {
			return $template;
		}

		return $this->locate( $file, $template );
	}

	/**
	 * Locate a template, letting the theme override it.
	 *
	 * @param string $file     Template filename.
	 * @param string $fallback Fallback path.
	 * @return string
	 */
	public function locate( $file, $fallback = '' ) {
		// 1. Theme override: /your-theme/ers/{file}.
		$theme = locate_template( array( 'ers/' . $file ) );
		if ( $theme ) {
			return $theme;
		}
		// 2. Plugin default.
		$plugin = ERS_PLUGIN_DIR . 'templates/' . $file;
		if ( file_exists( $plugin ) ) {
			return $plugin;
		}
		return $fallback ? $fallback : $plugin;
	}

	/**
	 * Load a partial from theme override or plugin.
	 *
	 * @param string $file Partial filename (relative to templates/).
	 * @param array  $args Variables to expose.
	 */
	public static function part( $file, $args = array() ) {
		$located = '';
		$theme   = locate_template( array( 'ers/' . $file ) );
		if ( $theme ) {
			$located = $theme;
		} elseif ( file_exists( ERS_PLUGIN_DIR . 'templates/' . $file ) ) {
			$located = ERS_PLUGIN_DIR . 'templates/' . $file;
		}
		if ( ! $located ) {
			return;
		}
		if ( ! empty( $args ) && is_array( $args ) ) {
			extract( $args, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		}
		include $located;
	}

	/**
	 * Add helpful body classes on store pages.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		if ( is_singular( ERS_Post_Types::PRODUCT ) || is_post_type_archive( ERS_Post_Types::PRODUCT ) || is_tax( ERS_Post_Types::CATEGORY ) || is_tax( ERS_Post_Types::TAG ) ) {
			$classes[] = 'ers-store';
		}
		return $classes;
	}
}
