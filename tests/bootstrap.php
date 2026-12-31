<?php
/**
 * PHPUnit bootstrap for WordPress-free unit tests.
 *
 * @package Oli_Ajax_Search
 */

define( 'OLI_AS_TEST_BOOTSTRAP', true );

if ( ! function_exists( '__' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function __( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'esc_html__' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function esc_html__( $text ) {
		return $text;
	}
}

if ( ! function_exists( 'absint' ) ) {
	/**
	 * Test stub.
	 *
	 * @param mixed $value Value.
	 * @return int
	 */
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	}
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function wp_strip_all_tags( $text ) {
		return trim( strip_tags( (string) $text ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
	}
}

if ( ! function_exists( 'wp_trim_words' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $text  Text.
	 * @param int    $count Word count.
	 * @return string
	 */
	function wp_trim_words( $text, $count = 18 ) {
		$words = preg_split( '/\s+/', trim( (string) $text ) );
		if ( ! is_array( $words ) ) {
			return '';
		}
		return implode( ' ', array_slice( $words, 0, (int) $count ) );
	}
}

if ( ! function_exists( 'has_filter' ) ) {
	/**
	 * Test stub.
	 *
	 * @return bool
	 */
	function has_filter() {
		return false;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $hook  Hook.
	 * @param mixed  $value Value.
	 * @return mixed
	 */
	function apply_filters( $hook, $value ) {
		if ( isset( $GLOBALS['oli_as_test_filters'][ $hook ] ) ) {
			return $GLOBALS['oli_as_test_filters'][ $hook ];
		}
		return $value;
	}
}

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key     Option name.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_option( $key, $default = false ) {
		if ( class_exists( 'Oli_AS_Settings' ) && Oli_AS_Settings::OPTION === $key ) {
			$defaults                 = Oli_AS_Settings::defaults();
			$defaults['show_excerpt'] = '1';
			return $defaults;
		}
		return $default;
	}
}

if ( ! function_exists( 'get_locale' ) ) {
	/**
	 * Test stub.
	 *
	 * @return string
	 */
	function get_locale() {
		return 'en_US';
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	/**
	 * Test stub.
	 *
	 * @param mixed $value Value.
	 * @return mixed
	 */
	function wp_unslash( $value ) {
		return $value;
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $key ) );
	}
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/oli-as-tests/' );
}

if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! function_exists( 'get_transient' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key Transient.
	 * @return mixed
	 */
	function get_transient( $key ) {
		return isset( $GLOBALS['oli_as_test_transients'][ $key ] ) ? $GLOBALS['oli_as_test_transients'][ $key ] : false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key   Transient.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function set_transient( $key, $value ) {
		$GLOBALS['oli_as_test_transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key Transient.
	 * @return bool
	 */
	function delete_transient( $key ) {
		unset( $GLOBALS['oli_as_test_transients'][ $key ] );
		return true;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Test stub.
	 *
	 * @param string $key   Option.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function update_option( $key, $value ) {
		$GLOBALS['oli_as_test_options'][ $key ] = $value;
		return true;
	}
}

require dirname( __DIR__ ) . '/includes/class-oli-as-tokenizer.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-synonyms.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-relevance.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-index-engine.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-language.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-settings.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-visibility.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-rate-limit.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-install.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-cache.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-search.php';
require dirname( __DIR__ ) . '/includes/compat/class-oli-as-compat-wpml.php';
require dirname( __DIR__ ) . '/includes/compat/class-oli-as-compat-translatepress.php';
require dirname( __DIR__ ) . '/includes/compat/class-oli-as-compat-polylang.php';
require dirname( __DIR__ ) . '/includes/compat/class-oli-as-compat-qtranslate.php';
require dirname( __DIR__ ) . '/includes/class-oli-as-rest.php';
