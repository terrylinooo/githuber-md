<?php
/**
 * Which editor an edit request gets.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Post\Post_Meta;
use Githuber\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * The per-request decision tree of 1.x (docs/architecture.md F2, 5.5),
 * moved as it is.
 *
 * The decision is taken from the request (`post`, `post_ID`, `post_type`).
 * The editor choice follows Post_Meta::prefers_rich_editor(), the same rule
 * the save path uses (decision A2, 5.6), so a post that already is Markdown
 * stays in the Markdown editor under richeditor_by_default. The flag
 * `reached_markdown_branch` keeps its own derivation in every phase, because
 * the autosave rule reads it (5.4, decision C6).
 */
final class Editor_Switch {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings Plugin settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Decide for the current request.
	 *
	 * @return array {
	 *     @type bool $rich_editor             Allow the rich editor (user_can_richedit).
	 *     @type bool $block_editor            Use the block editor where the post type can.
	 *     @type bool $markdown_this_post      False when richeditor_by_default chose the rich editor.
	 *     @type bool $reached_markdown_branch The post type is empty or supports Markdown, and the
	 *                                         per-post value is not 'no': the Markdown editor, the
	 *                                         save hooks and the HTML to Markdown tool load.
	 * }
	 */
	public function decide() {
		$post_id       = $this->request_post_id();
		$per_post      = Post_Meta::enabled( $post_id );
		$post_type     = $this->request_post_type();
		$block_capable = $this->can_use_block_editor( $post_type );

		$decision = array(
			'rich_editor'             => false,
			'block_editor'            => false,
			'markdown_this_post'      => true,
			'reached_markdown_branch' => false,
		);

		// Feature request #98: the rich editor unless the post chose Markdown
		// or already is Markdown (decision A2).
		if ( $this->settings->is_yes( 'richeditor_by_default', 'githuber_preferences' ) && Post_Meta::prefers_rich_editor( $post_id, $this->settings ) ) {
			$decision['rich_editor']        = true;
			$decision['block_editor']       = '' === $post_type || $block_capable;
			$decision['markdown_this_post'] = false;
		}

		if ( '' !== $post_type && ! post_type_supports( $post_type, Post_Meta::POST_TYPE_SUPPORT ) ) {
			$decision['rich_editor']  = true;
			$decision['block_editor'] = $decision['block_editor'] || $block_capable;
		} elseif ( 'no' === $per_post ) {
			$decision['rich_editor']  = true;
			$decision['block_editor'] = $decision['block_editor'] || $block_capable;
		} else {
			$decision['reached_markdown_branch'] = true;
		}

		return $decision;
	}

	/**
	 * Post type of the request, as far as it is known at wp_loaded and
	 * admin_init: the global post, the screen globals (not set yet on normal
	 * admin screens), then `post_type`, then the type of `post`.
	 *
	 * @return string '' when unknown.
	 */
	public function request_post_type() {
		global $post, $typenow, $current_screen;

		$post_type = '';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: picks the editor for the screen.
		if ( ! empty( $post ) && ! empty( $post->post_type ) ) {
			$post_type = $post->post_type;
		} elseif ( ! empty( $typenow ) ) {
			$post_type = $typenow;
		} elseif ( ! empty( $current_screen ) && ! empty( $current_screen->post_type ) ) {
			$post_type = $current_screen->post_type;
		} elseif ( ! empty( $_REQUEST['post_type'] ) ) {
			$post_type = sanitize_key( $_REQUEST['post_type'] );
		} elseif ( ! empty( $_REQUEST['post'] ) ) {
			$post_type = get_post_type( (int) $_REQUEST['post'] );
		}
		// phpcs:enable

		return sanitize_text_field( (string) $post_type );
	}

	/**
	 * Post the request is about: the global post, then `post`, then
	 * `post_ID`.
	 *
	 * @return int 0 when none.
	 */
	public function request_post_id() {
		global $post;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only: picks the editor for the screen.
		if ( ! empty( $post ) ) {
			return (int) $post->ID;
		}

		if ( ! empty( $_REQUEST['post'] ) ) {
			return (int) $_REQUEST['post'];
		}

		if ( ! empty( $_REQUEST['post_ID'] ) ) {
			return (int) $_REQUEST['post_ID'];
		}
		// phpcs:enable

		return 0;
	}

	/**
	 * Post a save in this request is about, for the fast path of the save
	 * decision (5.6): the request's post, else the heartbeat autosave's
	 * `data[wp_autosave][post_id]`. A bulk edit names several posts and
	 * gives 0. Not used for `reached_markdown_branch`.
	 *
	 * @return int 0 when none.
	 */
	public function saved_post_id() {
		// phpcs:disable WordPress.Security.NonceVerification -- Read-only: decides whether the save hooks load; core checks the nonces.
		// Bulk edit sends post[]; (int) of that array is 1, a post the request is not about.
		if ( isset( $_REQUEST['post'] ) && is_array( $_REQUEST['post'] ) ) {
			return 0;
		}

		$post_id = $this->request_post_id();

		if ( ! $post_id && isset( $_POST['data']['wp_autosave']['post_id'] ) && is_scalar( $_POST['data']['wp_autosave']['post_id'] ) ) {
			$post_id = absint( $_POST['data']['wp_autosave']['post_id'] );
		}
		// phpcs:enable

		return (int) $post_id;
	}

	/**
	 * Whether the block editor may be switched on for the post type: post,
	 * page, and public custom types shown in REST.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private function can_use_block_editor( $post_type ) {
		if ( 'post' === $post_type || 'page' === $post_type ) {
			return true;
		}

		$custom_post_types = get_post_types(
			array(
				'public'       => true,
				'_builtin'     => false,
				'show_in_rest' => true,
			)
		);

		return in_array( $post_type, $custom_post_types, true );
	}
}
