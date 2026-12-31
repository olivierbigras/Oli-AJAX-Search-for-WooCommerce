<?php
/**
 * Suggestion cache key tests.
 *
 * @package Oli_Ajax_Search
 */

use PHPUnit\Framework\TestCase;

/**
 * @covers Oli_AS_Cache
 */
class CacheKeyTest extends TestCase {

	/**
	 * Resets language fixtures.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['oli_as_test_filters'] = array(
			'oli_as_languages' => array( 'fr', 'en' ),
		);
		$GLOBALS['oli_as_test_options'] = array();
	}

	/**
	 * Resolved languages share a cache key.
	 *
	 * @return void
	 */
	public function test_key_uses_resolved_language() {
		$from_slug   = Oli_AS_Cache::key( 'Hoodie', 'fr' );
		$from_locale = Oli_AS_Cache::key( 'Hoodie', 'fr_FR' );
		$this->assertSame( $from_slug, $from_locale );
		$this->assertNotSame( $from_slug, Oli_AS_Cache::key( 'Hoodie', 'en' ) );
	}

	/**
	 * Query and language are hashed separately.
	 *
	 * @return void
	 */
	public function test_query_and_language_are_hashed_separately() {
		$left  = Oli_AS_Cache::key( 'foo|bar', 'en' );
		$right = Oli_AS_Cache::key( 'foo', 'bar|en' );
		$this->assertNotSame( $left, $right );
		$this->assertStringContainsString( md5( 'foo|bar' ), $left );
		$this->assertStringContainsString( md5( 'en' ), $left );
		$this->assertStringNotContainsString( '|', $left );
	}
}
