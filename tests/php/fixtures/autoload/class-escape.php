<?php
/**
 * Must never be loaded: test-autoloader.php asks the plugin's autoloader for
 * a class name with ".." that would point here.
 *
 * @package Githuber\Tests
 */

$GLOBALS['githuber_autoload_escape_loaded'] = true;
