<?php
/**
 * Credential approval and current publication checks.
 *
 * @package ZoteroDisplay
 */

namespace Zotero_Display;

defined( 'ABSPATH' ) || exit;

/**
 * Match exact Zotero sources to administrator approvals and published blocks.
 */
class Source_Access {

	/** Resolve stored block attributes exactly as the renderer does. */
	public static function block_source( array $attrs, array $settings ) {
		return array(
			'library_type'  => ! empty( $attrs['libraryType'] ) ? $attrs['libraryType'] : $settings['library_type'],
			'library_id'    => ! empty( $attrs['libraryId'] ) ? $attrs['libraryId'] : $settings['library_id'],
			'collection'    => $attrs['collection'] ?? '',
			'sort'          => $attrs['sortBy'] ?? 'date',
			'direction'     => $attrs['sortDirection'] ?? 'desc',
			'cache_minutes' => $settings['cache_minutes'],
		);
	}

	/** Only exact, explicitly approved scopes receive the server credential. */
	public static function credential( array $args ) {
		$settings = Settings::get_settings();
		$scope    = $args['library_type'] . '/' . $args['library_id'];
		if ( '' !== ( $args['collection'] ?? '' ) ) {
			$scope .= '/' . $args['collection'];
		}
		return in_array( $scope, $settings['approved_sources'], true ) ? $settings['api_key'] : '';
	}

	/** Require a live publication, including on requests bearing an older signature. */
	public static function is_published( array $args ) {
		global $wpdb;
		$settings = Settings::get_settings();
		$source   = Sync::public_source_args( $args );
		// A cached ID is a lookup hint only. Recheck its current visibility and content.
		$key   = 'zotero_display_publication_' . md5( wp_json_encode( $source ) );
		$hint  = (int) get_transient( $key );
		$owner = $hint ? get_post( $hint ) : null;
		if ( $owner && 'publish' === $owner->post_status && '' === $owner->post_password && self::post_contains_source( $owner, $source, $settings ) ) {
			return true;
		}

		$after = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Locate candidate posts in bounded batches; parse the exact block before granting access.
			$posts = $wpdb->get_results( $wpdb->prepare( "SELECT ID, post_content, post_type FROM %i WHERE ID > %d AND post_status = 'publish' AND post_password = '' AND (post_content LIKE %s OR post_content LIKE %s) ORDER BY ID LIMIT 50", $wpdb->posts, $after, '%<!-- wp:zotero-display/library%', '%<!-- wp:block %' ) );
			if ( ! is_array( $posts ) ) {
				return false;
			}
			foreach ( $posts as $post ) {
				$after = (int) $post->ID;
				if ( self::post_contains_source( $post, $source, $settings ) ) {
					set_transient( $key, $after, DAY_IN_SECONDS );
					return true;
				}
			}
		} while ( 50 === count( $posts ) );
		if ( $hint ) {
			delete_transient( $key );
		}
		return false;
	}

	/** Verify the post type and the current source block together. */
	private static function post_contains_source( $post, array $source, array $settings ) {
		return is_post_type_viewable( $post->post_type ) && self::contains_source( parse_blocks( $post->post_content ), $source, $settings, array() );
	}

	/** Walk nested blocks and published synced patterns, avoiding circular references. */
	private static function contains_source( array $blocks, array $source, array $settings, array $seen ) {
		foreach ( $blocks as $block ) {
			$attrs = $block['attrs'];
			if ( false === ( $attrs['metadata']['blockVisibility'] ?? null ) ) {
				continue;
			}
			if ( 'zotero-display/library' === $block['blockName'] ) {
				$candidate = self::block_source( $attrs, $settings );
				if ( true === Sync::validate_source_args( $candidate ) && Sync::public_source_args( $candidate ) === $source ) {
					return true;
				}
			}
			if ( 'core/block' === $block['blockName'] && ! empty( $attrs['ref'] ) ) {
				$id = (int) $attrs['ref'];
				if ( ! isset( $seen[ $id ] ) ) {
					$pattern = get_post( $id );
					if ( $pattern && 'wp_block' === $pattern->post_type && 'publish' === $pattern->post_status && '' === $pattern->post_password ) {
						$seen[ $id ] = true;
						if ( self::contains_source( parse_blocks( $pattern->post_content ), $source, $settings, $seen ) ) {
							return true;
						}
					}
				}
			}
			if ( $block['innerBlocks'] && self::contains_source( $block['innerBlocks'], $source, $settings, $seen ) ) {
				return true;
			}
		}
		return false;
	}
}
