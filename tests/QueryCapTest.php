<?php
/**
 * Public query cap tests.
 *
 * @package Oli_Ajax_Search
 */

use PHPUnit\Framework\TestCase;

/**
 * @covers Oli_AS_Rest
 */
class QueryCapTest extends TestCase {

	/**
	 * Queries longer than 100 characters are cut with mb_substr.
	 *
	 * @return void
	 */
	public function test_caps_query_to_100_characters() {
		$query  = str_repeat( 'é', 120 );
		$capped = Oli_AS_Rest::cap_query( $query );
		$this->assertSame( 100, mb_strlen( $capped, 'UTF-8' ) );
	}

	/**
	 * Only the first eight words are kept.
	 *
	 * @return void
	 */
	public function test_caps_query_to_eight_words() {
		$capped = Oli_AS_Rest::cap_query( 'one two three four five six seven eight nine ten' );
		$this->assertSame( 'one two three four five six seven eight', $capped );
	}

	/**
	 * Short queries stay unchanged.
	 *
	 * @return void
	 */
	public function test_short_query_is_unchanged() {
		$this->assertSame( 'blue hoodie', Oli_AS_Rest::cap_query( '  blue hoodie  ' ) );
	}
}
