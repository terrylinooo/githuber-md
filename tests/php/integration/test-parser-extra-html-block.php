<?php
/**
 * Raw HTML blocks that PHP 8 refuses.
 *
 * ParsedownExtra reshapes a raw HTML block with DOMDocument and assumes the
 * document it loaded has an <html><body>… chain. A block that starts with a
 * bare <head>, or whose first child is not an element, leaves that chain
 * null; until 0.8.1 the code dereferenced it, which PHP 8 reports as
 * "DOMNode::replaceChild(): Argument #1 ($node) must be of type DOMNode,
 * null given" and turns a save or a preview into a 500. Parser_Extra
 * checks the chain and hands the block back untouched when it is not there.
 *
 * @package Githuber\Tests
 */

/**
 * Covers the guard around ParsedownExtra's processTag().
 */
class Test_Parser_Extra_Html_Block extends Githuber_Test_Case {

	/**
	 * Log in with Markdown Extra on and load the posting hooks.
	 */
	public function set_up() {
		parent::set_up();
		$this->apply_profile( Golden_File::profiles()['markdown-extra'] );
		$this->load_markdown_hooks();
	}

	/**
	 * A block that starts with <head> is stored, not fatal.
	 */
	public function test_head_block_is_stored() {
		$markdown = "<head>\n<meta name=\"viewport\" content=\"width=device-width\">\n</head>\n\nText after the block.";

		$post_id = $this->save_markdown_post( $markdown );
		$row     = $this->get_raw_post( $post_id );

		$this->assertStringContainsString( '<head>', $row->post_content );
		$this->assertStringContainsString( 'Text after the block.', $row->post_content );
	}

	/**
	 * A complete element keeps its output: the guard changes nothing.
	 */
	public function test_complete_block_keeps_its_output() {
		$markdown = "<div class=\"note\">\nA note.\n</div>";

		$post_id = $this->save_markdown_post( $markdown );
		$row     = $this->get_raw_post( $post_id );

		$this->assertStringContainsString( '<div class="note">', $row->post_content );
		$this->assertStringContainsString( 'A note.', $row->post_content );
	}
}
