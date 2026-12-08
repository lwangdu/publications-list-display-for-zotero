<?php
/**
 * Run with wp eval-file on a disposable WordPress installation with the plugin active.
 * Create .zotero-disposable-test in that installation first. This changes its settings and index.
 *
 * @package ZoteroDisplay
 */

use Zotero_Display\Settings;
use Zotero_Display\Source_Access;
use Zotero_Display\Sync;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! file_exists( ABSPATH . '.zotero-disposable-test' ) ) {
	exit( 1 );
}

function zotero_display_check_access( $passed, $label ) {
	if ( ! $passed ) {
		throw new RuntimeException( $label );
	}
	WP_CLI::log( 'PASS ' . $label );
}

$admin = get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID;
$user  = wp_insert_user(
	array(
		'user_login' => wp_unique_id( 'contributor_' ) . wp_rand(),
		'user_pass'  => wp_generate_password(),
		'role'       => 'contributor',
	)
);
$scope = 'group/112233/ABCD1234';
$attrs = array( 'libraryType' => 'group', 'libraryId' => '112233', 'collection' => 'ABCD1234' );
$block = '<!-- wp:zotero-display/library ' . wp_json_encode( $attrs ) . ' /-->';
$args  = Source_Access::block_source( $attrs, Settings::get_settings() );
$input = array( 'api_key' => 'fixture-key', 'approved_sources' => $scope );
wp_set_current_user( $user );
$stored = get_option( Settings::OPTION_KEY );
zotero_display_check_access( $stored === Settings::instance()->sanitize_settings( $input ), 'contributor cannot change approval list' );
wp_set_current_user( $admin );
update_option( Settings::OPTION_KEY, Settings::instance()->sanitize_settings( $input ) );
zotero_display_check_access( 'fixture-key' === Source_Access::credential( $args ), 'approved collection receives fixture credential' );
foreach ( array( '', 'EFGH5678' ) as $other ) {
	zotero_display_check_access( '' === Source_Access::credential( array_merge( $args, array( 'collection' => $other ) ) ), 'whole library and sibling scopes stay anonymous' );
}

$headers = array();
add_filter(
	'pre_http_request',
	static function ( $response, $request, $url ) use ( &$headers ) {
		if ( ! str_starts_with( $url, 'https://api.zotero.org/' ) ) {
			return $response;
		}
		$headers[] = $request['headers']['Zotero-API-Key'] ?? '';
		return array(
			'headers'  => array( 'total-results' => '1' ),
			'response' => array( 'code' => 200 ),
			'body'     => wp_json_encode( array( array( 'key' => 'FIXTURE1', 'data' => array( 'title' => 'Fixture bibliography', 'itemType' => 'book' ) ) ) ),
		);
	},
	10,
	3
);
foreach ( array( $args, array_merge( $args, array( 'collection' => 'EFGH5678' ) ) ) as $source ) {
	Sync::ensure_scheduled( $source );
	$key = array_search( Sync::public_source_args( $source ), array_map( static fn( $row ) => Sync::public_source_args( $row['args'] ), Sync::diagnostics()['sources'] ), true );
	Sync::run_batch( $key );
}
zotero_display_check_access( array( 'fixture-key', '' ) === $headers, 'workers use credentials only for the approved scope' );

$signature = Sync::source_signature( $args );
$check     = static function ( $expected, $label ) use ( $args, $signature ) {
	foreach ( array( 'items', 'authors' ) as $route ) {
		$request = new WP_REST_Request( 'GET', '/zotero-display/v1/' . $route );
		$request->set_query_params( $args + array( 'source_signature' => $signature, 'search' => '' ) );
		$response = rest_do_request( $request );
		zotero_display_check_access( $expected === $response->get_status(), "$label ($route)" );
	}
};

$post = array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Grant fixture', 'post_content' => $block );
$one  = wp_insert_post( $post );
$ref  = wp_insert_post( array_merge( $post, array( 'post_type' => 'wp_block' ) ) );
$two  = wp_insert_post( array_merge( $post, array( 'post_content' => '<!-- wp:group --><div class="wp-block-group"><!-- wp:block {"ref":' . (int) $ref . '} /--></div><!-- /wp:group -->' ) ) );
wp_set_current_user( 0 );
$check( 200, 'published pages grant reads' );
zotero_display_check_access( str_contains( do_blocks( $block ), 'Fixture bibliography' ), 'published block renders indexed private fixture and primes its fragment' );
wp_update_post( array( 'ID' => $one, 'post_status' => 'draft' ) );
$check( 200, 'remaining nested synced pattern retains reads' );
wp_update_post( array( 'ID' => $two, 'post_password' => 'test-password' ) );
$check( 403, 'password on last public page revokes saved signature' );
wp_set_current_user( $user );
$check( 403, 'contributor cannot read unpublished index' );
zotero_display_check_access( '' === do_blocks( $block ), 'cached frontend fragment cannot disclose unpublished index' );
wp_update_post( array( 'ID' => $two, 'post_password' => '' ) );
$check( 200, 'restoring publication restores reads' );
wp_update_post( array( 'ID' => $ref, 'post_content' => '' ) );
$check( 403, 'removing block from last referenced pattern revokes reads' );
wp_update_post( array( 'ID' => $one, 'post_status' => 'publish' ) );
wp_update_post( array( 'ID' => $one, 'post_status' => 'draft' ) );
$check( 403, 'unpublishing final page revokes both routes' );
wp_set_current_user( $admin );
$check( 200, 'administrator retains preview access' );
update_option( Settings::OPTION_KEY, Settings::instance()->sanitize_settings( array( 'approved_sources' => '' ) ) );
zotero_display_check_access( '' === Source_Access::credential( $args ) && false === Sync::get_results( $args, array(), 1, 1 ), 'removing approval prevents reuse of private index' );
