<?php
/**
 * Frontend search request guards.
 *
 * @package Oli_Ajax_Search
 */

use PHPUnit\Framework\TestCase;

/**
 * Guards stale suggestions, abort, and the see-all footer.
 */
class FrontendSearchTest extends TestCase {

	/**
	 * Reads a plugin file.
	 *
	 * @param string $relative Relative path.
	 * @return string
	 */
	protected function read( $relative ) {
		$path = dirname( __DIR__ ) . '/' . $relative;
		$src  = file_get_contents( $path );
		$this->assertNotFalse( $src );
		return (string) $src;
	}

	/**
	 * Pretty URL uses a trailing slash to avoid a 301.
	 *
	 * @return void
	 */
	public function test_pretty_url_has_trailing_slash() {
		$src = $this->read( 'includes/class-oli-as-assets.php' );
		$this->assertStringContainsString( "home_url( '/oli-as/suggest/' )", $src );
		$this->assertStringContainsString( 'Oli_AS_Language::instance()->url', $src );
	}

	/**
	 * Input numbering is immediate, debounce still gates the network.
	 *
	 * @return void
	 */
	public function test_frontend_invalidates_stale_suggestions() {
		$src = $this->read( 'assets/js/frontend.js' );
		$this->assertStringContainsString( 'inputSeq += 1', $src );
		$this->assertStringContainsString( 'AbortController', $src );
		$this->assertStringContainsString( 'seq !== inputSeq', $src );
		$this->assertStringContainsString( 'showSearching()', $src );
		$this->assertStringContainsString( 'searching || paintedSeq !== inputSeq', $src );
		$this->assertStringContainsString( 'var onInput = debounce', $src );
		$this->assertStringContainsString( "input.addEventListener('input', function ()", $src );
		$this->assertStringContainsString( 'var raw = String(text == null ? \'\' : text);', $src );
		$this->assertStringContainsString( 'escapeHtml(raw.slice(range[0], range[1]))', $src );
	}

	/**
	 * See-all lives in a footer after the scrolling list.
	 *
	 * @return void
	 */
	public function test_see_all_footer_markup_and_css() {
		$php = $this->read( 'includes/class-oli-as-shortcode.php' );
		$css = $this->read( 'assets/css/frontend.css' );
		$js  = $this->read( 'assets/js/frontend.js' );

		$this->assertStringContainsString( 'oli-as-footer', $php );
		$this->assertMatchesRegularExpression( '/oli-as-suggestions[\s\S]+oli-as-footer/', $php );
		$this->assertStringContainsString( 'flex-direction: column', $css );
		$this->assertStringContainsString( 'min-height: 44px', $css );
		$this->assertStringContainsString( 'border-top: 1px solid #e5e5e5', $css );
		$this->assertStringContainsString( '.oli-as-panel[hidden]', $css );
		$this->assertStringContainsString( 'display: none', $css );
		$this->assertStringContainsString( 'aria-activedescendant', $js );
		$this->assertStringNotContainsString( 'html += \'<a class="oli-as-see-all"', $js );
	}

	/**
	 * Escape from a result or the see-all footer closes the panel.
	 *
	 * @return void
	 */
	public function test_escape_from_result_or_see_all_dismisses_panel() {
		$src = $this->read( 'assets/js/frontend.js' );
		$this->assertStringContainsString( 'function dismissPanel()', $src );
		$this->assertStringContainsString( "root.addEventListener('keydown', onRootKeydown)", $src );
		$this->assertStringContainsString( 'oli-as-see-all', $src );
		$this->assertStringContainsString( 'skipFocusOpen', $src );
		$this->assertStringContainsString( 'clearSuggestions()', $src );
		$this->assertStringContainsString( 'abortPending()', $src );
	}
}
