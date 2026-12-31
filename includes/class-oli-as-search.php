<?php
/**
 * Database-backed search.
 *
 * @package Oli_Ajax_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Queries the inverted index and hydrates suggestions.
 *
 * @since 0.1.0
 */
class Oli_AS_Search {

	/**
	 * Runs a grouped suggestion search.
	 *
	 * @since 0.1.0
	 *
	 * @param string $query Raw query.
	 * @param string $lang  Language.
	 * @return array<string, mixed>
	 */
	public function suggest( $query, $lang = '' ) {
		$start = microtime( true );
		$lang  = Oli_AS_Language::instance()->from_request( $lang );
		$query = trim( wp_unslash( $query ) );

		$tokens = Oli_AS_Tokenizer::tokenize( $query );
		$tokens = Oli_AS_Tokenizer::remove_stopwords( $tokens, Oli_AS_Settings::stopwords() );
		$tokens = Oli_AS_Synonyms::expand( $tokens, Oli_AS_Settings::synonym_groups() );

		$groups = array(
			'products'   => array(),
			'categories' => array(),
			'tags'       => array(),
			'brands'     => array(),
			'attributes' => array(),
			'posts'      => array(),
			'pages'      => array(),
		);

		if ( empty( $tokens ) ) {
			return $this->payload( $query, $lang, $groups, 0, $start );
		}

		$limit  = max( 1, (int) Oli_AS_Settings::get( 'suggestions_limit', 7 ) );
		$limits = array(
			'product'   => $limit,
			'category'  => Oli_AS_Settings::enabled( 'show_categories' ) ? min( 5, $limit ) : 0,
			'tag'       => Oli_AS_Settings::enabled( 'show_tags' ) ? min( 5, $limit ) : 0,
			'attribute' => min( 5, (int) Oli_AS_Settings::get( 'max_attributes', 3 ) ),
			'brand'     => Oli_AS_Settings::enabled( 'show_brands' ) ? min( 5, $limit ) : 0,
			'post'      => Oli_AS_Settings::enabled( 'show_posts' ) ? min( 5, $limit ) : 0,
			'page'      => Oli_AS_Settings::enabled( 'show_pages' ) ? min( 5, $limit ) : 0,
		);

		$scored = $this->query_index( $tokens, $lang, array_sum( $limits ) + 20 );
		$this->prime_result_caches( $scored );
		$bucket = array(
			'product'   => array(),
			'category'  => array(),
			'tag'       => array(),
			'attribute' => array(),
			'brand'     => array(),
			'post'      => array(),
			'page'      => array(),
		);

		foreach ( $scored as $row ) {
			$type = $row['object_type'];
			if ( ! isset( $bucket[ $type ] ) ) {
				continue;
			}
			if ( count( $bucket[ $type ] ) >= $limits[ $type ] ) {
				continue;
			}
			$item = $this->hydrate( $row, $query );
			if ( null === $item ) {
				continue;
			}
			$bucket[ $type ][] = $item;
		}

		$groups['products']   = $bucket['product'];
		$groups['categories'] = $bucket['category'];
		$groups['tags']       = $bucket['tag'];
		$groups['brands']     = $bucket['brand'];
		$groups['attributes'] = $bucket['attribute'];
		$groups['posts']      = $bucket['post'];
		$groups['pages']      = $bucket['page'];

		$total = 0;
		foreach ( $groups as $items ) {
			$total += count( $items );
		}

		return $this->payload( $query, $lang, $groups, $total, $start );
	}

	/**
	 * Returns matching product IDs in relevance order.
	 *
	 * @since 0.1.0
	 *
	 * @param string $query Raw query.
	 * @param string $lang  Language.
	 * @param int    $limit Limit.
	 * @return array<int, int>
	 */
	public function product_ids( $query, $lang = '', $limit = 100 ) {
		$lang   = Oli_AS_Language::instance()->from_request( $lang );
		$tokens = Oli_AS_Tokenizer::tokenize( $query );
		$tokens = Oli_AS_Tokenizer::remove_stopwords( $tokens, Oli_AS_Settings::stopwords() );
		$tokens = Oli_AS_Synonyms::expand( $tokens, Oli_AS_Settings::synonym_groups() );

		if ( empty( $tokens ) ) {
			return array();
		}

		$rows = $this->query_index( $tokens, $lang, $limit, array( 'product' ) );
		$ids  = array();
		foreach ( $rows as $row ) {
			$ids[] = (int) $row['object_id'];
		}
		$ids = array_values( array_unique( $ids ) );

		if ( Oli_AS_Compat_WPML::is_active() ) {
			$ids = Oli_AS_Compat_WPML::dedupe_ids( $ids, $lang );
		}

		return $ids;
	}

	/**
	 * Queries the inverted index.
	 *
	 * @since 0.1.0
	 *
	 * @param array<int, string> $tokens Query tokens.
	 * @param string             $lang   Language.
	 * @param int                $limit  Max documents.
	 * @param array<int, string> $types  Optional type filter.
	 * @return array<int, array<string, mixed>>
	 */
	protected function query_index( $tokens, $lang, $limit, $types = array() ) {
		global $wpdb;

		$inv  = Oli_AS_Install::inv_table();
		$docs = Oli_AS_Install::docs_table();
		$dict = Oli_AS_Install::terms_table();

		$term_set = $this->expand_index_terms( $tokens, $lang, $dict );
		if ( empty( $term_set ) ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $term_set ), '%s' ) );
		$params       = array_merge( array( $lang ), array_keys( $term_set ) );

		$limit = max( 1, min( 200, (int) $limit ) );

		$type_sql = '';
		if ( ! empty( $types ) ) {
			$type_sql = ' AND d.object_type IN (' . implode( ',', array_fill( 0, count( $types ), '%s' ) ) . ')';
			$params   = array_merge( $params, $types );
		}

		$wpml_join  = '';
		$wpml_where = '';
		$wpml_langs = array();
		if ( Oli_AS_Compat_WPML::has_translations_table() ) {
			$icl        = Oli_AS_Compat_WPML::translations_table();
			$posts      = $wpdb->posts;
			$wpml_langs = Oli_AS_Compat_WPML::language_codes( $lang );
			$lang_in    = implode( ',', array_fill( 0, count( $wpml_langs ), '%s' ) );
			$wpml_join  = " LEFT JOIN {$icl} oli_wpml_self
				ON ranked.object_type = 'product'
				AND oli_wpml_self.element_type = 'post_product'
				AND oli_wpml_self.element_id = ranked.object_id
			LEFT JOIN (
				SELECT t.trid,
					COALESCE(
						MIN(CASE WHEN t.language_code IN ({$lang_in}) AND p.post_status = 'publish' THEN t.element_id END),
						MIN(t.element_id)
					) AS keep_id
				FROM {$icl} t
				LEFT JOIN {$posts} p ON p.ID = t.element_id
				WHERE t.element_type = 'post_product'
				GROUP BY t.trid
			) oli_wpml_keep ON oli_wpml_keep.trid = oli_wpml_self.trid";
			$wpml_where = " WHERE (
				ranked.object_type <> 'product'
				OR oli_wpml_self.translation_id IS NULL
				OR ranked.object_id = oli_wpml_keep.keep_id
			)";
		}

		$sql = "SELECT ranked.object_key, ranked.object_id, ranked.object_type, ranked.language, ranked.title, ranked.sku, ranked.excerpt, ranked.url, ranked.image_id, ranked.parent_id, ranked.extra, ranked.score, ranked.coverage
			FROM (
				SELECT d.object_key, d.object_id, d.object_type, d.language, d.title, d.sku, d.excerpt, d.url, d.image_id, d.parent_id, d.extra,
					SUM(i.weight * CASE
						WHEN i.term = i_term.qterm THEN 3
						WHEN i.term LIKE CONCAT(i_term.qterm, '%') THEN 1.6
						ELSE 0.55
					END) AS score,
					COUNT(DISTINCT i_term.qterm) AS coverage
				FROM {$inv} i
				INNER JOIN {$docs} d ON d.object_key = i.object_key
				INNER JOIN (
					{$this->term_union_sql( $term_set )}
				) i_term ON i.term = i_term.iterm
				WHERE i.language = %s
				AND i.term IN ({$placeholders})
				{$type_sql}
				GROUP BY d.object_key, d.object_id, d.object_type, d.language, d.title, d.sku, d.excerpt, d.url, d.image_id, d.parent_id, d.extra
			) ranked
			{$wpml_join}
			{$wpml_where}
			ORDER BY (ranked.coverage * 15) + ranked.score DESC
			LIMIT {$limit}";

		$prepare_params = array_merge( $this->term_union_params( $term_set ), $params );
		if ( ! empty( $wpml_langs ) ) {
			$prepare_params = array_merge( $prepare_params, $wpml_langs );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $prepare_params ), ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Primes post and product caches for suggestion rows.
	 *
	 * @since 0.2.3
	 *
	 * @param array<int, array<string, mixed>> $rows Ranked rows.
	 * @return void
	 */
	protected function prime_result_caches( $rows ) {
		$product_ids = array();
		$image_ids   = array();

		foreach ( (array) $rows as $row ) {
			if ( isset( $row['object_type'] ) && 'product' === $row['object_type'] && ! empty( $row['object_id'] ) ) {
				$product_ids[] = absint( $row['object_id'] );
			}
			if ( ! empty( $row['image_id'] ) ) {
				$image_ids[] = absint( $row['image_id'] );
			}
		}

		$product_ids = array_values( array_unique( array_filter( $product_ids ) ) );
		$image_ids   = array_values( array_unique( array_filter( $image_ids ) ) );

		if ( ! empty( $product_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $product_ids, false, true );
		}
		if ( ! empty( $image_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $image_ids, false, true );
		}
		if ( ! empty( $product_ids ) && function_exists( 'wc_get_products' ) ) {
			wc_get_products(
				array(
					'include' => $product_ids,
					'limit'   => count( $product_ids ),
					'status'  => 'publish',
					'return'  => 'objects',
				)
			);
		}
	}

	/**
	 * Expands tokens to exact, prefix, and fuzzy index terms.
	 *
	 * @since 0.1.0
	 *
	 * @param array<int, string> $tokens Query tokens.
	 * @param string             $lang   Language.
	 * @param string             $dict   Terms table.
	 * @return array<string, string> index_term => query_token
	 */
	protected function expand_index_terms( $tokens, $lang, $dict ) {
		global $wpdb;

		$map   = array();
		$level = Oli_AS_Settings::fuzzy_level();
		$fuzzy = ( 'off' !== $level );

		foreach ( $tokens as $token ) {
			$map[ $token ] = $token;

			$like = $wpdb->esc_like( $token ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$prefix_terms = $wpdb->get_col( $wpdb->prepare( "SELECT term FROM {$dict} WHERE term LIKE %s AND language = %s LIMIT 40", $like, $lang ) );
			if ( is_array( $prefix_terms ) ) {
				foreach ( $prefix_terms as $term ) {
					$map[ $term ] = $token;
				}
			}

			if ( ! $fuzzy || mb_strlen( $token, 'UTF-8' ) < 3 ) {
				continue;
			}

			$prefix = mb_substr( $token, 0, 3, 'UTF-8' );
			$plike  = $wpdb->esc_like( $prefix ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$candidates = $wpdb->get_col( $wpdb->prepare( "SELECT term FROM {$dict} WHERE term LIKE %s AND language = %s LIMIT 80", $plike, $lang ) );
			if ( is_array( $candidates ) ) {
				foreach ( $candidates as $candidate ) {
					if ( Oli_AS_Relevance::is_fuzzy_match( $token, $candidate, $level ) ) {
						$map[ $candidate ] = $token;
					}
				}
			}
		}

		return $map;
	}

	/**
	 * Builds a UNION of (index term, query token) pairs.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, string> $term_set Map.
	 * @return string
	 */
	protected function term_union_sql( $term_set ) {
		$parts = array();
		foreach ( $term_set as $ignored ) { // phpcs:ignore VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable
			$parts[] = 'SELECT %s AS iterm, %s AS qterm';
		}
		return implode( ' UNION ALL ', $parts );
	}

	/**
	 * Parameters for the term UNION.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, string> $term_set Map.
	 * @return array<int, string>
	 */
	protected function term_union_params( $term_set ) {
		$params = array();
		foreach ( $term_set as $iterm => $qterm ) {
			$params[] = $iterm;
			$params[] = $qterm;
		}
		return $params;
	}

	/**
	 * Hydrates a document row for the frontend.
	 *
	 * @since 0.1.0
	 *
	 * @param array<string, mixed> $row   Database row.
	 * @param string               $query Raw query used for exact variation SKU matches.
	 * @return array<string, mixed>|null
	 */
	protected function hydrate( $row, $query = '' ) {
		$extra = array();
		if ( ! empty( $row['extra'] ) ) {
			$decoded = json_decode( $row['extra'], true );
			$extra   = is_array( $decoded ) ? $decoded : array();
		}

		$item = array(
			'id'              => (int) $row['object_id'],
			'type'            => $row['object_type'],
			'title'           => html_entity_decode( wp_strip_all_tags( (string) $row['title'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'url'             => $row['url'],
			'sku'             => Oli_AS_Settings::enabled( 'show_sku' ) ? $row['sku'] : '',
			'excerpt'         => Oli_AS_Settings::enabled( 'show_excerpt' ) ? wp_trim_words( html_entity_decode( wp_strip_all_tags( (string) $row['excerpt'] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 18 ) : '',
			'image'           => Oli_AS_Settings::enabled( 'show_image' ) ? $this->image_url( (int) $row['image_id'] ) : '',
			'score'           => isset( $row['score'] ) ? (float) $row['score'] : 0.0,
			'stock'           => isset( $extra['stock'] ) ? $extra['stock'] : '',
			'in_stock'        => ! empty( $extra['in_stock'] ),
			'price_html'      => '',
			'add_to_cart_url' => '',
			'on_sale'         => ! empty( $extra['on_sale'] ),
			'featured'        => ! empty( $extra['featured'] ),
		);

		if ( 'product' === $row['object_type'] && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( (int) $row['object_id'] );
			if ( ! $product || ! Oli_AS_Visibility::is_searchable_product( $product ) ) {
				return null;
			}

			if ( Oli_AS_Settings::enabled( 'show_price' ) ) {
				$item['price_html'] = Oli_AS_Compat_Multicurrency::price_html( $product );
			}
			if ( Oli_AS_Settings::enabled( 'show_sku' ) ) {
				$item['sku'] = $product->get_sku();
			}
			$item['stock']           = $product->get_stock_status();
			$item['in_stock']        = $product->is_in_stock();
			$item['on_sale']         = $product->is_on_sale();
			$item['featured']        = $product->is_featured();
			$item['add_to_cart_url'] = Oli_AS_Settings::enabled( 'show_add_to_cart' ) ? $product->add_to_cart_url() : '';
			if ( Oli_AS_Settings::enabled( 'show_image' ) && empty( $item['image'] ) ) {
				$item['image'] = wc_placeholder_img_src( 'woocommerce_thumbnail' );
			}

			$matched = $this->matching_variation( $query, $extra );
			if ( $matched ) {
				$variation = wc_get_product( $matched['id'] );
				if ( $variation ) {
					if ( Oli_AS_Settings::enabled( 'show_sku' ) ) {
						$item['sku'] = $variation->get_sku();
					}
					$item['url'] = $matched['url'];
					if ( Oli_AS_Settings::enabled( 'show_add_to_cart' ) ) {
						$item['add_to_cart_url'] = $variation->add_to_cart_url();
					}
					if ( Oli_AS_Settings::enabled( 'show_price' ) ) {
						$item['price_html'] = Oli_AS_Compat_Multicurrency::price_html( $variation );
					}
					$item['type'] = 'product';
				}
			}
		}

		if ( in_array( $row['object_type'], array( 'post', 'page' ), true ) ) {
			$post = get_post( (int) $row['object_id'] );
			if ( ! Oli_AS_Visibility::is_searchable_post( $post ) ) {
				return null;
			}
		}

		return $item;
	}

	/**
	 * Finds an exact variation SKU match for the raw query.
	 *
	 * @since 0.1.1
	 *
	 * @param string               $query Raw query.
	 * @param array<string, mixed> $extra Extra document data.
	 * @return array<string, mixed>|null
	 */
	protected function matching_variation( $query, $extra ) {
		if ( empty( $extra['variation_skus'] ) || ! is_array( $extra['variation_skus'] ) ) {
			return null;
		}

		$needle = strtolower( trim( (string) $query ) );
		foreach ( $extra['variation_skus'] as $sku => $data ) {
			if ( strtolower( (string) $sku ) === $needle && is_array( $data ) ) {
				return $data;
			}
		}
		return null;
	}

	/**
	 * Thumbnail URL.
	 *
	 * @since 0.1.0
	 *
	 * @param int $image_id Attachment ID.
	 * @return string
	 */
	protected function image_url( $image_id ) {
		if ( $image_id < 1 ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
		if ( ! $url ) {
			$url = wp_get_attachment_image_url( $image_id, 'thumbnail' );
		}
		return $url ? $url : '';
	}

	/**
	 * Suggestion payload.
	 *
	 * @since 0.1.0
	 *
	 * @param string               $query  Query.
	 * @param string               $lang   Language.
	 * @param array<string, mixed> $groups Groups.
	 * @param int                  $total  Result count.
	 * @param float                $start  Timer.
	 * @return array<string, mixed>
	 */
	protected function payload( $query, $lang, $groups, $total, $start ) {
		$results_url = $this->results_url( $query, $lang );

		return array(
			'query'       => $query,
			'language'    => $lang,
			'groups'      => $groups,
			'total'       => $total,
			'results_url' => $results_url,
			'took_ms'     => (int) round( ( microtime( true ) - $start ) * 1000 ),
		);
	}

	/**
	 * "See all results" URL, language-prefixed when possible.
	 *
	 * @since 0.1.0
	 *
	 * @param string $query Query.
	 * @param string $lang  Language.
	 * @return string
	 */
	public function results_url( $query, $lang ) {
		$url = add_query_arg(
			array(
				's'         => $query,
				'post_type' => 'product',
				'oli_as'    => '1',
			),
			home_url( '/' )
		);

		return Oli_AS_Language::instance()->url( $url, $lang );
	}
}
