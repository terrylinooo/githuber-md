<?php
/**
 * Fixture theme setup: one widget area, for the TOC widget.
 *
 * @package Githuber\Tests
 */

add_action(
	'widgets_init',
	static function () {
		register_sidebar(
			array(
				'id'   => 'githuber-sidebar',
				'name' => 'Sidebar',
			)
		);
	}
);
