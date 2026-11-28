<?php
/**
 * GitHub-flavoured task lists.
 *
 * @package Githuber
 */

namespace Githuber\Markdown;

defined( 'ABSPATH' ) || exit;

/**
 * Turns `[ ]` and `[x]` list items into checkboxes. The expressions are
 * pinned by the golden files, including their odd character class.
 */
final class Task_List {

	/**
	 * Replace task-list markers in rendered HTML.
	 *
	 * @param string $text HTML content.
	 * @return string Filtered HTML content.
	 */
	public static function parse( $text ) {
		$open_item = '<li class="gfm-task-list"><input type="checkbox">$1$2';
		$done_item = '<li class="gfm-task-list"><input type="checkbox" checked>$1$2';

		$text = preg_replace( '#<li>\[\s\] (.*?)([</li>|<ul>])#', $open_item, $text );
		$text = preg_replace( '#<li>\[[x]\] (.*?)([</li>|<ul>])#', $done_item, $text );
		return $text;
	}
}
