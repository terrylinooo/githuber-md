<?php
/**
 * Stand-ins for another plugin's copies of the libraries Githuber MD
 * bundles (issue #409): the global Parsedown and ParsedownExtra classes and
 * League\HTMLToMarkdown\HtmlConverter. Making any of them throws, so a test
 * fails if the plugin uses one of them instead of its own prefixed copy.
 *
 * @package Githuber\Tests
 */

// phpcs:ignoreFile -- Written as the libraries are: a global and a namespaced block in one file, and the libraries' own class and constant names.

namespace {

	class Parsedown {
		const version = '1.8.0';

		public function __construct() {
			throw new LogicException( "Another plugin's Parsedown was used." );
		}
	}

	class ParsedownExtra extends Parsedown {
		const version = '0.8.1';
	}
}

namespace League\HTMLToMarkdown {

	class HtmlConverter {
		public function __construct() {
			throw new \LogicException( "Another plugin's HtmlConverter was used." );
		}
	}
}
