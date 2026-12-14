<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Palasthotel\ProLitteris\Plugin;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The Plugin stub copies the constants of the real class. The main file can't be
 * included (it registers hooks and starts the plugin), so it is read as text.
 */
class PluginStubTest extends TestCase {

	/**
	 * @return array<string, string>
	 */
	private function constantsOfMainFile(): array {
		$file = dirname( __DIR__, 2 ) . '/public/palasthotel-integration-for-prolitteris.php';
		$code = file_get_contents( $file );
		$this->assertNotFalse( $code );

		preg_match_all( '/^\s*(?:(?:final|public|protected|private)\s+)*const\s+(\w+)\s*=\s*(["\'])(.*?)\2\s*;/m', $code, $matches, PREG_SET_ORDER );
		$this->assertNotEmpty( $matches, 'No constants found in the main plugin file.' );

		$constants = [];
		foreach ( $matches as $match ) {
			$constants[ $match[1] ] = $match[3];
		}

		return $constants;
	}

	public function test_stub_has_the_constants_of_the_main_file(): void {
		$constants = $this->constantsOfMainFile();
		$stub      = ( new ReflectionClass( Plugin::class ) )->getConstants();

		foreach ( $constants as $name => $value ) {
			$this->assertArrayHasKey( $name, $stub, "Plugin stub misses $name" );
			$this->assertSame( $value, $stub[ $name ], "Plugin stub differs in $name" );
		}
	}

	public function test_main_file_has_the_constants_of_the_stub(): void {
		$constants = $this->constantsOfMainFile();
		$stub      = ( new ReflectionClass( Plugin::class ) )->getConstants();

		foreach ( $stub as $name => $value ) {
			$this->assertArrayHasKey( $name, $constants, "Plugin stub has $name, the main file does not" );
			$this->assertSame( $constants[ $name ], $value, "Plugin stub differs in $name" );
		}
	}
}
