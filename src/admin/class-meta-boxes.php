<?php
/**
 * Meta boxes on the edit screen.
 *
 * @package Githuber
 */

namespace Githuber\Admin;

use Githuber\Post\Post_Meta;
use Githuber\Settings;
use Githuber\View;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * The "Enable Markdown" switch, "HTML to Markdown" and "Fetch Remote Image"
 * boxes. Admin decides which are added; each needs `edit_posts`.
 */
final class Meta_Boxes {

	/**
	 * Plugin settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * False when richeditor_by_default chose the rich editor for this
	 * request; the switch then shows as off.
	 *
	 * @var bool
	 */
	private $markdown_this_post;

	/**
	 * Set up the collaborators.
	 *
	 * @param Settings $settings           Plugin settings.
	 * @param bool     $markdown_this_post See the property.
	 */
	public function __construct( Settings $settings, $markdown_this_post ) {
		$this->settings           = $settings;
		$this->markdown_this_post = $markdown_this_post;
	}

	/**
	 * Add the per-post Markdown switch.
	 */
	public function add_markdown_switch() {
		$this->add( 'markdown_this_post_meta_box', __( 'Enable Markdown', 'wp-githuber-md' ), array( $this, 'show_markdown_switch' ) );
	}

	/**
	 * Add the HTML to Markdown tool.
	 */
	public function add_html_to_markdown() {
		$this->add( 'html2markdown_meta_box', __( 'HTML to Markdown', 'wp-githuber-md' ), array( $this, 'show_html_to_markdown' ) );
	}

	/**
	 * Add the remote image checkbox.
	 */
	public function add_remote_image() {
		$this->add( 'remote_image_meta_box', __( 'Fetch Remote Image', 'wp-githuber-md' ), array( $this, 'show_remote_image' ) );
	}

	/**
	 * Print the per-post Markdown switch.
	 *
	 * @param WP_Post $post Post being edited.
	 */
	public function show_markdown_switch( $post ) {
		$args = array(
			'choice'             => Post_Meta::enabled( $post->ID ),
			'markdown_this_post' => $this->markdown_this_post,
			'mathjax'            => $this->settings->is_yes( 'support_mathjax', 'githuber_modules' ),
		);

		echo View::render( 'metabox/markdown-per-post', $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes its output.
	}

	/**
	 * Print the HTML to Markdown tool.
	 */
	public function show_html_to_markdown() {
		echo View::render( 'metabox/html-to-markdown' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes its output.
	}

	/**
	 * Print the remote image checkbox.
	 */
	public function show_remote_image() {
		echo View::render( 'metabox/fetch-remote-image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes its output.
	}

	/**
	 * Add a box to the side column of the current screen, for users who can
	 * edit posts.
	 *
	 * @param string   $id       Meta box ID.
	 * @param string   $title    Title.
	 * @param callable $callback Prints the box.
	 */
	private function add( $id, $title, $callback ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		add_meta_box( $id, esc_html( $title ) . '<div class="bg-icon-md"></div>', $callback, null, 'side', 'high' );
	}
}
