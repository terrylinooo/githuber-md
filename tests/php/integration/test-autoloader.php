<?php
/**
 * The plugin's autoloader.
 *
 * @package Githuber\Tests
 */

/**
 * Pins how Githuber\Autoloader maps class names to files, and that a class
 * name cannot point it outside src/.
 */
class Test_Autoloader extends Githuber_Test_Case {

	/**
	 * Class names map to WPCS file names under src/.
	 */
	public function test_maps_namespaces_to_folders_and_file_names() {
		$this->assertTrue( class_exists( Githuber\Post\Save_Handler::class ) );
		$this->assertTrue( trait_exists( Githuber\Markdown\Parser_Extensions::class ) );

		$reflection = new ReflectionClass( Githuber\Post\Save_Handler::class );
		$this->assertSame( GITHUBER_PLUGIN_DIR . 'src/post/class-save-handler.php', $reflection->getFileName() );
	}

	/**
	 * A name with characters a class name cannot have is ignored, so ".."
	 * cannot reach a file outside src/.
	 */
	public function test_rejects_names_that_could_leave_src() {
		unset( $GLOBALS['githuber_autoload_escape_loaded'] );

		$this->assertFileExists( GITHUBER_PLUGIN_DIR . 'tests/php/fixtures/autoload/class-escape.php' );

		// Without the check this maps to src/../tests/php/fixtures/autoload/class-escape.php.
		Githuber\Autoloader::load( 'Githuber\\..\\tests\\php\\fixtures\\autoload\\Escape' );

		$this->assertArrayNotHasKey( 'githuber_autoload_escape_loaded', $GLOBALS );
	}

	/**
	 * The prefixed Parsedown classes load from vendor-prefixed/, where
	 * Strauss wrote them (issue #409).
	 */
	public function test_loads_the_prefixed_parsedown() {
		foreach ( Githuber\Autoloader::VENDOR_CLASSES as $class => $file ) {
			$this->assertTrue( class_exists( $class ), $class );

			$reflection = new ReflectionClass( $class );
			$this->assertSame( GITHUBER_PLUGIN_DIR . 'vendor-prefixed/' . $file, $reflection->getFileName() );
		}
	}

	/**
	 * Names outside the plugin's namespace are left to other loaders.
	 */
	public function test_ignores_other_namespaces() {
		$this->assertFalse( class_exists( 'Githuberx\\Post\\Save_Handler' ) );
	}
}
