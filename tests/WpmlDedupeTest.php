<?php
/**
 * WPML product deduplication tests.
 *
 * @package Oli_Ajax_Search
 */

use PHPUnit\Framework\TestCase;

/**
 * @covers Oli_AS_Compat_WPML
 */
class WpmlDedupeTest extends TestCase {

	/**
	 * Without WPML, payloads stay unchanged.
	 *
	 * @return void
	 */
	public function test_inactive_wpml_leaves_payload_unchanged() {
		$payload = array(
			'language' => 'fr',
			'total'    => 2,
			'groups'   => array(
				'products' => array(
					array( 'id' => 10, 'title' => 'A' ),
					array( 'id' => 11, 'title' => 'B' ),
				),
			),
		);

		$this->assertFalse( Oli_AS_Compat_WPML::is_active() );
		$this->assertSame( $payload, Oli_AS_Compat_WPML::dedupe_payload( $payload ) );
	}

	/**
	 * Published translation in the requested language wins.
	 *
	 * @return void
	 */
	public function test_pick_group_prefers_published_requested_language() {
		$keep = Oli_AS_Compat_WPML::pick_group_id(
			array(
				array(
					'id'        => 20,
					'language'  => 'en',
					'published' => true,
				),
				array(
					'id'        => 8,
					'language'  => 'fr',
					'published' => true,
				),
			),
			array( 'fr', 'fr_fr' )
		);

		$this->assertSame( 8, $keep );
	}

	/**
	 * Missing language translation falls back to the smallest ID.
	 *
	 * @return void
	 */
	public function test_pick_group_falls_back_to_smallest_id() {
		$keep = Oli_AS_Compat_WPML::pick_group_id(
			array(
				array(
					'id'        => 44,
					'language'  => 'en',
					'published' => true,
				),
				array(
					'id'        => 12,
					'language'  => 'de',
					'published' => true,
				),
			),
			array( 'fr' )
		);

		$this->assertSame( 12, $keep );
	}

	/**
	 * Duplicate IDs and sibling translations collapse, and total is recounted.
	 *
	 * @return void
	 */
	public function test_dedupe_groups_prefers_displayed_language_and_uniques_ids() {
		$groups = array(
			'products'   => array(
				array( 'id' => 5, 'title' => 'EN hoodie' ),
				array( 'id' => 5, 'title' => 'EN hoodie again' ),
				array( 'id' => 9, 'title' => 'FR hoodie' ),
				array( 'id' => 15, 'title' => 'Other' ),
			),
			'categories' => array(
				array( 'id' => 3, 'title' => 'Cat' ),
				array( 'id' => 3, 'title' => 'Cat again' ),
			),
		);
		$map    = array(
			5  => array(
				'trid'      => 100,
				'language'  => 'en',
				'published' => true,
			),
			9  => array(
				'trid'      => 100,
				'language'  => 'fr',
				'published' => true,
			),
			15 => array(
				'trid'      => 200,
				'language'  => 'fr',
				'published' => true,
			),
		);

		$clean = Oli_AS_Compat_WPML::dedupe_groups( $groups, 'fr', $map );

		$this->assertCount( 2, $clean['products'] );
		$this->assertSame( 9, $clean['products'][0]['id'] );
		$this->assertSame( 15, $clean['products'][1]['id'] );
		$this->assertCount( 1, $clean['categories'] );
	}
}
