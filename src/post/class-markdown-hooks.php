<?php
/**
 * The hooks that make a post Markdown.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use Githuber\Markdown\Converter;
use Githuber\Markdown\Feature_Detector;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the save, edit and revision hooks as one set. The admin decides
 * per request whether they are registered.
 */
final class Markdown_Hooks {

	/**
	 * Save path.
	 *
	 * @var Save_Handler
	 */
	private $save_handler;

	/**
	 * Edit path.
	 *
	 * @var Edit_Handler
	 */
	private $edit_handler;

	/**
	 * Revision screen and restore.
	 *
	 * @var Revisions
	 */
	private $revisions;

	/**
	 * Build the handlers.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$converter = new Converter( $settings );

		$this->save_handler = new Save_Handler( $settings, $converter, new Feature_Detector( $settings ) );
		$this->edit_handler = new Edit_Handler( $converter );
		$this->revisions    = new Revisions();
	}

	/**
	 * The save handler, for code that runs its filters directly.
	 *
	 * @return Save_Handler
	 */
	public function save_handler() {
		return $this->save_handler;
	}

	/**
	 * The edit handler, for code that hands out the Markdown of a post.
	 *
	 * @return Edit_Handler
	 */
	public function edit_handler() {
		return $this->edit_handler;
	}

	/**
	 * Add the hooks.
	 */
	public function register() {
		add_action( 'wp_insert_post', array( $this->save_handler, 'mark_saved_post' ) );
		add_filter( 'wp_insert_post_data', array( $this->save_handler, 'filter_post_data' ), 10, 2 );
		add_filter( 'wp_insert_attachment_data', array( $this->save_handler, 'filter_attachment_data' ), PHP_INT_MIN, 2 );
		add_filter( 'edit_post_content', array( $this->edit_handler, 'edit_post_content' ), 10, 2 );
		add_filter( 'edit_post_content_filtered', array( $this->edit_handler, 'edit_post_content_filtered' ), 10, 2 );
		add_action( 'wp_restore_post_revision', array( $this->revisions, 'restore' ), 10, 2 );
		add_filter( '_wp_post_revision_fields', array( $this->revisions, 'revision_fields' ) );
		add_filter( 'content_save_pre', array( $this->save_handler, 'preserve_code_blocks' ), 1 );
		add_filter( 'content_save_pre', array( $this->save_handler, 'record_filtered_content' ), PHP_INT_MAX );
	}

	/**
	 * The save hooks without the edit ones, for a path that hands out the
	 * Markdown itself (Rest_Saves). Code outside that path that reads a post
	 * for editing gets the stored content, and saving it back is not
	 * converted. Restoring a revision is left to core, which copies both
	 * fields back (revision_fields()): Revisions::restore() saves the
	 * Markdown for the save path to convert, and on this path that save is
	 * not converted. unregister() removes these too.
	 */
	public function register_save_path() {
		add_action( 'wp_insert_post', array( $this->save_handler, 'mark_saved_post' ) );
		add_filter( 'wp_insert_post_data', array( $this->save_handler, 'filter_post_data' ), 10, 3 );
		add_filter( 'wp_insert_attachment_data', array( $this->save_handler, 'filter_attachment_data' ), PHP_INT_MIN, 2 );
		add_filter( '_wp_post_revision_fields', array( $this->revisions, 'revision_fields' ) );
		add_filter( 'content_save_pre', array( $this->save_handler, 'preserve_code_blocks' ), 1 );
		add_filter( 'content_save_pre', array( $this->save_handler, 'record_filtered_content' ), PHP_INT_MAX );
	}

	/**
	 * For a request whose post is not edited as Markdown, in place of
	 * register(): only the clearing of stale Markdown (decision A1), and only
	 * when that post has the Markdown flag and the per-post value `no`.
	 * Nothing else of the save path runs, so the post is stored as sent.
	 *
	 * @param int $post_id The request's post.
	 */
	public function register_rich_save( $post_id ) {
		if ( 'no' !== Post_Meta::enabled( $post_id ) || ! Post_Meta::has_markdown( $post_id ) ) {
			return;
		}

		add_filter( 'wp_insert_post_data', array( $this->save_handler, 'clear_stale_markdown' ), 10, 2 );
		add_action( 'wp_insert_post', array( $this->save_handler, 'mark_saved_post' ) );
	}

	/**
	 * Remove the hooks.
	 */
	public function unregister() {
		remove_action( 'wp_insert_post', array( $this->save_handler, 'mark_saved_post' ) );
		remove_filter( 'wp_insert_post_data', array( $this->save_handler, 'filter_post_data' ), 10 );
		remove_filter( 'wp_insert_attachment_data', array( $this->save_handler, 'filter_attachment_data' ), PHP_INT_MIN );
		remove_filter( 'edit_post_content', array( $this->edit_handler, 'edit_post_content' ), 10 );
		remove_filter( 'edit_post_content_filtered', array( $this->edit_handler, 'edit_post_content_filtered' ), 10 );
		remove_action( 'wp_restore_post_revision', array( $this->revisions, 'restore' ), 10 );
		remove_filter( '_wp_post_revision_fields', array( $this->revisions, 'revision_fields' ) );
		remove_filter( 'content_save_pre', array( $this->save_handler, 'preserve_code_blocks' ), 1 );
		remove_filter( 'content_save_pre', array( $this->save_handler, 'record_filtered_content' ), PHP_INT_MAX );
	}

	/**
	 * In a bulk edit the posts arrive without their Markdown; unregister so
	 * the stored Markdown and HTML stay as they are.
	 */
	public function maybe_unregister_for_bulk_edit() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether to convert; core checks the bulk edit nonce.
		if ( isset( $_REQUEST['bulk_edit'] ) ) {
			$this->unregister();
		}
	}
}
