<?php
/**
 * WPML compatibility.
 *
 * @package Oli_Ajax_Search
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads WPML languages, translated posts, and permalinks.
 *
 * @since 0.1.0
 */
class Oli_AS_Compat_WPML {

	/**
	 * Whether WPML is available.
	 *
	 * @since 0.1.0
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'ICL_SITEPRESS_VERSION' )
			|| function_exists( 'icl_get_languages' )
			|| has_filter( 'wpml_object_id' )
			|| has_filter( 'wpml_current_language' );
	}

	/**
	 * In-request memo for translations table detection.
	 *
	 * @since 0.2.3
	 * @var bool|null
	 */
	protected static $table_exists = null;

	/**
	 * In-request memo for keep-id maps, keyed by language signature.
	 *
	 * @since 0.2.3
	 * @var array<string, array<int, int>>
	 */
	protected static $keep_ids = array();

	/**
	 * Transient name for translations table detection.
	 *
	 * @since 0.2.3
	 * @var string
	 */
	const TABLE_TRANSIENT = 'oli_as_wpml_icl_table';

	/**
	 * WPML translations table name.
	 *
	 * @since 0.2.3
	 *
	 * @return string
	 */
	public static function translations_table() {
		global $wpdb;
		return $wpdb->prefix . 'icl_translations';
	}

	/**
	 * Whether the WPML translations table can be queried.
	 *
	 * @since 0.2.3
	 *
	 * @return bool
	 */
	public static function has_translations_table() {
		global $wpdb;

		if ( ! self::is_active() || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return false;
		}

		if ( null !== self::$table_exists ) {
			return self::$table_exists;
		}

		$cached = get_transient( self::TABLE_TRANSIENT );
		if ( '1' === $cached || '0' === $cached ) {
			self::$table_exists = ( '1' === $cached );
			return self::$table_exists;
		}

		$table = self::translations_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found  = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		$exists = is_string( $found ) && strtolower( $found ) === strtolower( $table );

		self::$table_exists = $exists;
		set_transient( self::TABLE_TRANSIENT, $exists ? '1' : '0', 12 * HOUR_IN_SECONDS );

		return $exists;
	}

	/**
	 * Clears memoized WPML table detection and keep-id maps.
	 *
	 * @since 0.2.3
	 *
	 * @return void
	 */
	public static function flush_runtime_cache() {
		self::$table_exists = null;
		self::$keep_ids     = array();
		delete_transient( self::TABLE_TRANSIENT );
		delete_transient( 'oli_as_wpml_keep_ids' );
	}

	/**
	 * Product IDs that should be kept for the requested language.
	 *
	 * The icl_translations grouping is computed once and reused until the
	 * suggestion cache is bumped.
	 *
	 * @since 0.2.3
	 *
	 * @param string $lang Requested language.
	 * @return array<int, int>
	 */
	public static function keep_product_ids( $lang ) {
		global $wpdb;

		$langs = self::language_codes( $lang );
		$sig   = implode( ',', $langs );

		if ( isset( self::$keep_ids[ $sig ] ) ) {
			return self::$keep_ids[ $sig ];
		}

		$cached = get_transient( 'oli_as_wpml_keep_ids' );
		if ( is_array( $cached ) && isset( $cached[ $sig ] ) && is_array( $cached[ $sig ] ) ) {
			self::$keep_ids[ $sig ] = array_map( 'absint', $cached[ $sig ] );
			return self::$keep_ids[ $sig ];
		}

		if ( ! self::has_translations_table() ) {
			self::$keep_ids[ $sig ] = array();
			return self::$keep_ids[ $sig ];
		}

		$table    = self::translations_table();
		$posts    = $wpdb->posts;
		$lang_in  = implode( ',', array_fill( 0, count( $langs ), '%s' ) );
		$params   = $langs;
		$params[] = 'post_product';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT COALESCE( MIN(CASE WHEN t.language_code IN ({$lang_in}) AND p.post_status = 'publish' THEN t.element_id END), MIN(t.element_id) ) AS keep_id FROM {$table} t LEFT JOIN {$posts} p ON p.ID = t.element_id WHERE t.element_type = %s GROUP BY t.trid", $params ) );

		$ids = array();
		if ( is_array( $rows ) ) {
			foreach ( $rows as $id ) {
				$id = absint( $id );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}

		self::$keep_ids[ $sig ] = $ids;
		$store                  = is_array( $cached ) ? $cached : array();
		$store[ $sig ]          = $ids;
		set_transient( 'oli_as_wpml_keep_ids', $store, 12 * HOUR_IN_SECONDS );

		return $ids;
	}

	/**
	 * Language codes that may identify the requested WPML language.
	 *
	 * @since 0.2.3
	 *
	 * @param string $lang Requested language.
	 * @return array<int, string>
	 */
	public static function language_codes( $lang ) {
		$lang  = strtolower( str_replace( '-', '_', trim( (string) $lang ) ) );
		$codes = array();

		if ( '' !== $lang ) {
			$codes[] = $lang;
		}

		if ( false !== strpos( $lang, '_' ) ) {
			$short = substr( $lang, 0, (int) strpos( $lang, '_' ) );
			if ( '' !== $short ) {
				$codes[] = $short;
			}
		}

		if ( empty( $codes ) ) {
			$current = strtolower( str_replace( '-', '_', (string) self::current_language() ) );
			if ( '' !== $current ) {
				$codes[] = $current;
				if ( false !== strpos( $current, '_' ) ) {
					$codes[] = substr( $current, 0, (int) strpos( $current, '_' ) );
				}
			}
		}

		$codes = array_values( array_unique( array_filter( $codes ) ) );

		return empty( $codes ) ? array( 'en' ) : $codes;
	}

	/**
	 * Picks the product ID to keep for one WPML translation group.
	 *
	 * Prefers a published translation in the requested language, otherwise
	 * the smallest product ID in the group.
	 *
	 * @since 0.2.3
	 *
	 * @param array<int, array<string, mixed>> $members Group members with id, language, published.
	 * @param array<int, string>               $langs   Requested language codes.
	 * @return int
	 */
	public static function pick_group_id( $members, $langs ) {
		$published_match = array();
		$all_ids         = array();

		foreach ( (array) $members as $member ) {
			$id = isset( $member['id'] ) ? absint( $member['id'] ) : 0;
			if ( $id < 1 ) {
				continue;
			}
			$all_ids[]   = $id;
			$member_lang = isset( $member['language'] ) ? strtolower( str_replace( '-', '_', (string) $member['language'] ) ) : '';
			$published   = ! empty( $member['published'] );
			if ( $published && self::language_matches( $member_lang, $langs ) ) {
				$published_match[] = $id;
			}
		}

		if ( ! empty( $published_match ) ) {
			return (int) min( $published_match );
		}

		return empty( $all_ids ) ? 0 : (int) min( $all_ids );
	}

	/**
	 * Whether a stored language code matches any requested code.
	 *
	 * @since 0.2.3
	 *
	 * @param string             $code  Stored language.
	 * @param array<int, string> $langs Requested codes.
	 * @return bool
	 */
	public static function language_matches( $code, $langs ) {
		$code = strtolower( str_replace( '-', '_', (string) $code ) );
		foreach ( (array) $langs as $lang ) {
			$lang = strtolower( str_replace( '-', '_', (string) $lang ) );
			if ( '' === $lang ) {
				continue;
			}
			if ( $code === $lang ) {
				return true;
			}
			if ( 0 === strpos( $code, $lang . '_' ) || 0 === strpos( $lang, $code . '_' ) ) {
				return true;
			}
			if ( strlen( $code ) >= 2 && strlen( $lang ) >= 2 && substr( $code, 0, 2 ) === substr( $lang, 0, 2 ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Removes duplicate and wrong-language products from a suggestion payload.
	 *
	 * Safe to call on cached payloads. No-op when WPML is absent.
	 *
	 * @since 0.2.3
	 *
	 * @param array<string, mixed>             $payload      Suggestion payload.
	 * @param array<int, array<string, mixed>> $translations Optional map id => {trid, language, published}.
	 * @return array<string, mixed>
	 */
	public static function dedupe_payload( $payload, $translations = null ) {
		if ( ! is_array( $payload ) ) {
			return $payload;
		}

		if ( ! self::is_active() ) {
			return $payload;
		}

		$lang   = isset( $payload['language'] ) ? (string) $payload['language'] : '';
		$groups = isset( $payload['groups'] ) && is_array( $payload['groups'] ) ? $payload['groups'] : array();

		if ( null === $translations ) {
			$translations = self::load_translations_for_groups( $groups );
		}

		$payload['groups'] = self::dedupe_groups( $groups, $lang, is_array( $translations ) ? $translations : array() );

		$total = 0;
		foreach ( $payload['groups'] as $items ) {
			$total += is_array( $items ) ? count( $items ) : 0;
		}
		$payload['total'] = $total;

		return $payload;
	}

	/**
	 * Deduplicates grouped suggestion items.
	 *
	 * @since 0.2.3
	 *
	 * @param array<string, mixed>             $groups       Groups.
	 * @param string                           $lang         Displayed language.
	 * @param array<int, array<string, mixed>> $translations Translation map.
	 * @return array<string, mixed>
	 */
	public static function dedupe_groups( $groups, $lang, $translations ) {
		$langs = self::language_codes( $lang );
		$clean = array();

		foreach ( (array) $groups as $key => $items ) {
			if ( ! is_array( $items ) ) {
				$clean[ $key ] = $items;
				continue;
			}

			if ( 'products' === $key ) {
				$clean[ $key ] = self::dedupe_products( $items, $langs, $translations );
				continue;
			}

			$seen          = array();
			$clean[ $key ] = array();
			foreach ( $items as $item ) {
				$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
				if ( $id > 0 && isset( $seen[ $id ] ) ) {
					continue;
				}
				if ( $id > 0 ) {
					$seen[ $id ] = true;
				}
				$clean[ $key ][] = $item;
			}
		}

		return $clean;
	}

	/**
	 * Deduplicates product suggestion rows.
	 *
	 * @since 0.2.3
	 *
	 * @param array<int, array<string, mixed>> $items        Products.
	 * @param array<int, string>               $langs        Language codes.
	 * @param array<int, array<string, mixed>> $translations Translation map.
	 * @return array<int, array<string, mixed>>
	 */
	public static function dedupe_products( $items, $langs, $translations ) {
		$by_trid = array();
		$order   = array();

		foreach ( (array) $items as $item ) {
			$id = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			if ( $id < 1 ) {
				continue;
			}

			$trid = 0;
			if ( isset( $translations[ $id ]['trid'] ) ) {
				$trid = absint( $translations[ $id ]['trid'] );
			}
			$bucket = $trid > 0 ? 't' . $trid : 'i' . $id;

			if ( ! isset( $by_trid[ $bucket ] ) ) {
				$by_trid[ $bucket ] = array();
				$order[]            = $bucket;
			}
			$by_trid[ $bucket ][] = $item;
		}

		$kept = array();
		foreach ( $order as $bucket ) {
			$candidates = $by_trid[ $bucket ];
			$members    = array();
			foreach ( $candidates as $item ) {
				$id        = absint( $item['id'] );
				$meta      = isset( $translations[ $id ] ) && is_array( $translations[ $id ] ) ? $translations[ $id ] : array();
				$members[] = array(
					'id'        => $id,
					'language'  => isset( $meta['language'] ) ? (string) $meta['language'] : '',
					'published' => array_key_exists( 'published', $meta ) ? ! empty( $meta['published'] ) : true,
				);
			}

			$keep_id = self::pick_group_id( $members, $langs );
			$chosen  = null;
			foreach ( $candidates as $item ) {
				if ( absint( $item['id'] ) === $keep_id ) {
					$chosen = $item;
					break;
				}
			}
			if ( null === $chosen ) {
				$chosen = $candidates[0];
			}
			$kept[] = $chosen;
		}

		$unique = array();
		$seen   = array();
		foreach ( $kept as $item ) {
			$id = absint( $item['id'] );
			if ( isset( $seen[ $id ] ) ) {
				continue;
			}
			$seen[ $id ] = true;
			$unique[]    = $item;
		}

		return $unique;
	}

	/**
	 * Deduplicates a list of product IDs, preferring the displayed language.
	 *
	 * @since 0.2.3
	 *
	 * @param array<int, int> $ids  Product IDs.
	 * @param string          $lang Language.
	 * @return array<int, int>
	 */
	public static function dedupe_ids( $ids, $lang ) {
		if ( ! self::is_active() ) {
			return array_values( array_unique( array_map( 'absint', (array) $ids ) ) );
		}

		$items = array();
		foreach ( (array) $ids as $id ) {
			$items[] = array( 'id' => absint( $id ) );
		}

		$ids_only = array();
		foreach ( $items as $item ) {
			$ids_only[] = absint( $item['id'] );
		}
		$translations = self::load_translations_for_ids( $ids_only );
		$deduped      = self::dedupe_products( $items, self::language_codes( $lang ), $translations );
		$out          = array();
		foreach ( $deduped as $item ) {
			$out[] = absint( $item['id'] );
		}

		return $out;
	}

	/**
	 * Loads WPML translation rows for product IDs found in groups.
	 *
	 * @since 0.2.3
	 *
	 * @param array<string, mixed> $groups Groups.
	 * @return array<int, array<string, mixed>>
	 */
	protected static function load_translations_for_groups( $groups ) {
		$ids = array();
		if ( isset( $groups['products'] ) && is_array( $groups['products'] ) ) {
			foreach ( $groups['products'] as $item ) {
				if ( isset( $item['id'] ) ) {
					$ids[] = absint( $item['id'] );
				}
			}
		}
		return self::load_translations_for_ids( $ids );
	}

	/**
	 * Loads WPML translation metadata for product IDs.
	 *
	 * @since 0.2.3
	 *
	 * @param array<int, int> $ids Product IDs.
	 * @return array<int, array<string, mixed>>
	 */
	public static function load_translations_for_ids( $ids ) {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );
		if ( empty( $ids ) || ! self::has_translations_table() ) {
			return array();
		}

		$table        = self::translations_table();
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$params       = array_merge( array( 'post_product' ), $ids );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT t.element_id, t.trid, t.language_code, p.post_status FROM {$table} t LEFT JOIN {$wpdb->posts} p ON p.ID = t.element_id WHERE t.element_type = %s AND t.element_id IN ({$placeholders})", $params ), ARRAY_A );

		$map = array();
		if ( ! is_array( $rows ) ) {
			return $map;
		}

		foreach ( $rows as $row ) {
			$id = isset( $row['element_id'] ) ? absint( $row['element_id'] ) : 0;
			if ( $id < 1 ) {
				continue;
			}
			$map[ $id ] = array(
				'trid'      => isset( $row['trid'] ) ? absint( $row['trid'] ) : 0,
				'language'  => isset( $row['language_code'] ) ? (string) $row['language_code'] : '',
				'published' => isset( $row['post_status'] ) && 'publish' === $row['post_status'],
			);
		}

		return $map;
	}

	/**
	 * Current WPML language.
	 *
	 * @since 0.1.0
	 *
	 * @return string
	 */
	public static function current_language() {
		$lang = apply_filters( 'wpml_current_language', null );
		if ( is_string( $lang ) && '' !== $lang ) {
			return $lang;
		}
		if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
			return (string) ICL_LANGUAGE_CODE;
		}
		return get_locale();
	}

	/**
	 * Active languages.
	 *
	 * @since 0.1.0
	 *
	 * @return array<int, string>
	 */
	public static function languages() {
		$items = apply_filters( 'wpml_active_languages', null );
		if ( ! is_array( $items ) ) {
			return array( self::current_language() );
		}

		$codes = array();
		foreach ( $items as $code => $data ) {
			$codes[] = is_array( $data ) && ! empty( $data['code'] ) ? (string) $data['code'] : (string) $code;
		}

		return empty( $codes ) ? array( self::current_language() ) : $codes;
	}

	/**
	 * Translated object ID for a language.
	 *
	 * @since 0.1.0
	 *
	 * @param int    $id        Object ID.
	 * @param string $type      Element type.
	 * @param string $lang      Language.
	 * @return int
	 */
	public static function object_id( $id, $type, $lang ) {
		$translated = apply_filters( 'wpml_object_id', $id, $type, false, $lang );
		return $translated ? absint( $translated ) : 0;
	}

	/**
	 * WPML does not store string translations of post titles the same way as TRP.
	 *
	 * @since 0.1.0
	 *
	 * @param string $text Original text.
	 * @param string $lang Language.
	 * @return string
	 */
	public static function translate( $text, $lang ) {
		unset( $lang );
		return $text;
	}

	/**
	 * Language-specific permalink.
	 *
	 * @since 0.1.0
	 *
	 * @param string $url  URL.
	 * @param string $lang Language.
	 * @return string
	 */
	public static function url( $url, $lang ) {
		$converted = apply_filters( 'wpml_permalink', $url, $lang, true );
		return is_string( $converted ) && '' !== $converted ? $converted : $url;
	}
}
