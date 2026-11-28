<?php
/**
 * Keeps the Markdown in revisions.
 *
 * @package Githuber
 */

namespace Githuber\Post;

defined( 'ABSPATH' ) || exit;

/**
 * Revision screen and restore (docs/architecture.md 5.4).
 */
final class Revisions {

	/**
	 * `_wp_post_revision_fields`: show and keep post_content_filtered.
	 *
	 * @param array $fields Post fields pertinent to revisions.
	 * @return array
	 */
	public function revision_fields( $fields ) {
		$fields['post_content_filtered'] = __( 'Markdown content', 'wp-githuber-md' );
		return $fields;
	}

	/**
	 * `wp_restore_post_revision`: put the revision's Markdown back.
	 *
	 * Core restored the revision's HTML into post_content. The post is saved
	 * again with the Markdown in post_content, which the save path converts,
	 * without creating a revision; then the latest revision gets the
	 * Markdown back in post_content_filtered.
	 *
	 * @param int $post_id     Post ID.
	 * @param int $revision_id ID of the restored revision.
	 */
	public function restore( $post_id, $revision_id ) {
		if ( ! Post_Meta::has_markdown( $revision_id ) ) {
			return;
		}

		$revision = get_post( $revision_id, ARRAY_A );
		$post     = get_post( $post_id, ARRAY_A );

		$post['post_content'] = $revision['post_content_filtered'];

		add_filter( 'wp_revisions_to_keep', '__return_false', 99 );
		wp_update_post( $post );
		$this->fix_latest_revision( $post_id );
		remove_filter( 'wp_revisions_to_keep', '__return_false', 99 );
	}

	/**
	 * Give the latest revision the post's Markdown in post_content_filtered.
	 *
	 * @param int $post_id Post ID.
	 */
	private function fix_latest_revision( $post_id ) {
		$post          = get_post( $post_id );
		$last_revision = $this->latest_revision_row( $post->ID );

		$last_revision->post_content_filtered = $post->post_content_filtered;
		wp_insert_post( (array) $last_revision );
	}

	/**
	 * The newest revision as a raw row.
	 *
	 * The function get_posts() is not used: it defaults to post_status = publish while
	 * revisions are `inherit`, orders differently unless told, and returns a
	 * WP_Post whose array form carries extra keys into wp_insert_post().
	 *
	 * @param int $post_id Post ID.
	 * @return object|null
	 */
	private function latest_revision_row( $post_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- A fresh row is needed right after the update; the table name is interpolated.
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE post_type = 'revision' AND post_parent = %d ORDER BY ID DESC", $post_id ) );
	}
}
