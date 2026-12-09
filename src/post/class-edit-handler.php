<?php
/**
 * Gives the editor Markdown instead of HTML.
 *
 * @package Githuber
 */

namespace Githuber\Post;

use Githuber\Markdown\Converter;

defined( 'ABSPATH' ) || exit;

/**
 * The edit path.
 */
final class Edit_Handler {

	/**
	 * Markdown converter.
	 *
	 * @var Converter
	 */
	private $converter;

	/**
	 * Set up the collaborators.
	 *
	 * @param Converter $converter Markdown converter.
	 */
	public function __construct( Converter $converter ) {
		$this->converter = $converter;
	}

	/**
	 * `edit_post_content`: a Markdown post opens with its Markdown, when it is
	 * edited as Markdown (Post_Meta::is_markdown_active(), 5.6).
	 *
	 * @param string $content Post content.
	 * @param int    $id      Post ID.
	 * @return string
	 */
	public function edit_post_content( $content, $id ) {
		if ( Post_Meta::has_markdown( $id ) && Post_Meta::is_markdown_active( (int) $id, (string) get_post_type( $id ) ) ) {
			$post = get_post( $id );
			// '0' is Markdown too.
			if ( $post && '' !== (string) $post->post_content_filtered ) {
				return $this->markdown_for_editing( $post->post_content_filtered );
			}
		}
		return $content;
	}

	/**
	 * `edit_post_content_filtered`: passes the field through.
	 *
	 * In 1.x this emptied the field when Markdown was switched off for
	 * posts, which cannot happen while these hooks are registered. The
	 * filter stays registered with the others, so the set of hooks the
	 * plugin adds does not change (tests/php/integration/test-editor-decision.php).
	 *
	 * @param string $content Post content_filtered.
	 * @return string
	 */
	public function edit_post_content_filtered( $content ) {
		return $content;
	}

	/**
	 * The stored Markdown as the editor needs it: code blocks unescaped and
	 * blockquote markers restored.
	 *
	 * @param string $markdown post_content_filtered.
	 * @return string
	 */
	private function markdown_for_editing( $markdown ) {
		$markdown = $this->converter->restore_code_blocks( $markdown );

		return preg_replace( '/^&gt; /m', '> ', $markdown );
	}
}
