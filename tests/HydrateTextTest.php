<?php
/**
 * Suggestion title and excerpt decoding tests.
 *
 * @package Oli_Ajax_Search
 */

use PHPUnit\Framework\TestCase;

/**
 * @covers Oli_AS_Search
 */
class HydrateTextTest extends TestCase {

	/**
	 * Invokes the protected hydrate() helper.
	 *
	 * @param array<string, mixed> $row Document row.
	 * @return array<string, mixed>|null
	 */
	protected function hydrate_row( $row ) {
		$search = new Oli_AS_Search();
		$method = new ReflectionMethod( 'Oli_AS_Search', 'hydrate' );
		$method->setAccessible( true );
		return $method->invoke( $search, $row, '' );
	}

	/**
	 * Builds a non-product document row.
	 *
	 * @param string $title   Title.
	 * @param string $excerpt Excerpt.
	 * @return array<string, mixed>
	 */
	protected function row( $title, $excerpt = '' ) {
		return array(
			'object_id'   => 12,
			'object_type' => 'category',
			'title'       => $title,
			'url'         => 'https://example.test/cat',
			'sku'         => '',
			'excerpt'     => $excerpt,
			'image_id'    => 0,
			'extra'       => '',
			'score'       => 1,
		);
	}

	/**
	 * Numeric entities in titles become readable characters.
	 *
	 * @return void
	 */
	public function test_title_decodes_html_entities() {
		$item = $this->hydrate_row( $this->row( 'Hoodie &#8211; Blue &#8221; 12&#8243;', 'Soft &#8211; cotton &#8221;' ) );
		$this->assertIsArray( $item );
		$this->assertSame( 'Hoodie – Blue ” 12″', $item['title'] );
		$this->assertSame( 'Soft – cotton ”', $item['excerpt'] );
	}

	/**
	 * Encoded tags stay text after decode and never become markup.
	 *
	 * @return void
	 */
	public function test_encoded_img_onerror_stays_text() {
		$item = $this->hydrate_row( $this->row( '&lt;img src=x onerror=alert(1)&gt;' ) );
		$this->assertIsArray( $item );
		$this->assertSame( '<img src=x onerror=alert(1)>', $item['title'] );
		$this->assertStringNotContainsString( '<img', wp_strip_all_tags( '&lt;img src=x onerror=alert(1)&gt;' ) );

		$escaped = htmlspecialchars( $item['title'], ENT_QUOTES, 'UTF-8' );
		$this->assertSame( '&lt;img src=x onerror=alert(1)&gt;', $escaped );
		$this->assertStringNotContainsString( '<img', $escaped );
	}

	/**
	 * Frontend highlight keeps decoded markup escaped.
	 *
	 * @return void
	 */
	public function test_frontend_highlight_escapes_decoded_title() {
		$script = dirname( __DIR__ ) . '/tests/js/highlight-xss.js';
		$node   = trim( (string) shell_exec( 'command -v node' ) );
		if ( '' === $node ) {
			$this->markTestSkipped( 'node is required to execute frontend highlight().' );
		}

		$output = shell_exec( escapeshellarg( $node ) . ' ' . escapeshellarg( $script ) );
		$this->assertIsString( $output );
		$this->assertStringContainsString( 'PASS', $output );
		$this->assertStringNotContainsString( 'FAIL', $output );
	}
}
