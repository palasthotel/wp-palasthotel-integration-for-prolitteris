<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey\Functions;
use Palasthotel\ProLitteris\Config;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Settings;
use PHPUnit\Framework\Attributes\DataProvider;

class SettingsTest extends TestCase {

	private Settings $settings;

	protected function setUp(): void {
		parent::setUp();
		$this->settings = new Settings( $this->makePlugin() );
	}

	protected function stubWordPressHelpers(): void {
		// no escape stubs: the tests set expectations on esc_url_raw
		Functions\stubTranslationFunctions();
	}

	// ------------------------------------------------------------------
	// sanitizeSystem
	// ------------------------------------------------------------------

	public function test_system_url_loses_its_trailing_slash(): void {
		Functions\expect( 'esc_url_raw' )->once()->with( 'https://example.test/api/', [ 'https' ] )->andReturn( 'https://example.test/api/' );
		Functions\when( 'untrailingslashit' )->alias( fn( $value ) => rtrim( $value, '/\\' ) );
		Functions\expect( 'add_settings_error' )->never();

		$this->assertSame( 'https://example.test/api', $this->settings->sanitizeSystem( 'https://example.test/api/' ) );
	}

	public function test_system_url_is_trimmed_before_it_is_escaped(): void {
		Functions\expect( 'esc_url_raw' )->once()->with( 'https://example.test', [ 'https' ] )->andReturn( 'https://example.test' );
		Functions\when( 'untrailingslashit' )->alias( fn( $value ) => rtrim( $value, '/\\' ) );

		$this->assertSame( 'https://example.test', $this->settings->sanitizeSystem( "  https://example.test \n" ) );
	}

	public function test_rejected_system_url_keeps_the_stored_one_and_reports_an_error(): void {
		Functions\expect( 'esc_url_raw' )->once()->with( 'http://example.test', [ 'https' ] )->andReturn( '' );
		Functions\expect( 'add_settings_error' )->once()->with( Settings::GROUP, 'system', 'The API URL has to start with https://.' );
		Functions\expect( 'get_option' )->once()->with( Config::OPTION_SYSTEM, Config::DEFAULT_SYSTEM )->andReturn( 'https://stored.test' );

		$this->assertSame( 'https://stored.test', $this->settings->sanitizeSystem( 'http://example.test' ) );
	}

	// ------------------------------------------------------------------
	// sanitizePassword
	// ------------------------------------------------------------------

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function emptyPasswords(): array {
		return [
			'empty string' => [ '' ],
			'whitespace'   => [ '   ' ],
			'null'         => [ null ],
			'array'        => [ [] ],
		];
	}

	#[DataProvider( 'emptyPasswords' )]
	public function test_empty_password_keeps_the_stored_one( $submitted ): void {
		Functions\expect( 'get_option' )->once()->with( Config::OPTION_PASSWORD, '' )->andReturn( 'stored-secret' );

		$this->assertSame( 'stored-secret', $this->settings->sanitizePassword( $submitted ) );
	}

	public function test_empty_password_without_stored_one_is_empty(): void {
		Functions\expect( 'get_option' )->once()->with( Config::OPTION_PASSWORD, '' )->andReturn( '' );

		$this->assertSame( '', $this->settings->sanitizePassword( '' ) );
	}

	public function test_new_password_is_trimmed_and_replaces_the_stored_one(): void {
		Functions\expect( 'get_option' )->never();

		$this->assertSame( 's3cret', $this->settings->sanitizePassword( ' s3cret ' ) );
	}

	// ------------------------------------------------------------------
	// register
	// ------------------------------------------------------------------

	/**
	 * Runs register() and returns the registered arguments by option name.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function registeredSettings(): array {
		$registered = [];
		Functions\expect( 'register_setting' )->andReturnUsing(
			function ( $group, $option, $args ) use ( &$registered ) {
				$this->assertSame( Settings::GROUP, $group );
				$registered[ $option ] = $args;
			}
		);

		$this->settings->register();

		return $registered;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	private function sanitize( string $option, $value ) {
		$registered = $this->registeredSettings();
		$this->assertArrayHasKey( $option, $registered );

		return call_user_func( $registered[ $option ]['sanitize_callback'], $value );
	}

	public function test_all_settings_are_registered_with_a_sanitize_callback_and_default(): void {
		$registered = $this->registeredSettings();

		$this->assertEqualsCanonicalizing(
			[
				Config::OPTION_ENABLED,
				Config::OPTION_SYSTEM,
				Config::OPTION_MEMBER_ID,
				Config::OPTION_USERNAME,
				Config::OPTION_PASSWORD,
				Config::OPTION_AUTO_MESSAGES,
				Plugin::OPTION_MIN_CHAR_COUNT,
				Plugin::OPTION_PIXEL_POOL_SIZE,
			],
			array_keys( $registered )
		);
		foreach ( $registered as $args ) {
			$this->assertArrayHasKey( 'default', $args );
		}
		// sanitize_text_field is passed by name (it does not exist in these tests), the
		// component methods as callables, the rest as closures
		$this->assertSame( 'sanitize_text_field', $registered[ Config::OPTION_USERNAME ]['sanitize_callback'] );
		$this->assertSame( [ $this->settings, 'sanitizeSystem' ], $registered[ Config::OPTION_SYSTEM ]['sanitize_callback'] );
		$this->assertSame( [ $this->settings, 'sanitizePassword' ], $registered[ Config::OPTION_PASSWORD ]['sanitize_callback'] );
		foreach ( [ Config::OPTION_ENABLED, Config::OPTION_MEMBER_ID, Config::OPTION_AUTO_MESSAGES, Plugin::OPTION_MIN_CHAR_COUNT, Plugin::OPTION_PIXEL_POOL_SIZE ] as $option ) {
			$this->assertInstanceOf( \Closure::class, $registered[ $option ]['sanitize_callback'] );
		}
		$this->assertSame( 20, $registered[ Plugin::OPTION_PIXEL_POOL_SIZE ]['default'] );
		$this->assertSame( 1500, $registered[ Plugin::OPTION_MIN_CHAR_COUNT ]['default'] );
		$this->assertSame( Config::DEFAULT_SYSTEM, $registered[ Config::OPTION_SYSTEM ]['default'] );
	}

	/**
	 * @return array<string, array{string, mixed, mixed}>
	 */
	public static function sanitizedValues(): array {
		$cases = [];
		foreach ( [ Config::OPTION_ENABLED, Config::OPTION_AUTO_MESSAGES ] as $option ) {
			$cases["$option checked"]   = [ $option, '1', true ];
			$cases["$option unchecked"] = [ $option, '', false ];
			$cases["$option missing"]   = [ $option, null, false ];
		}

		return $cases + [
			'member id keeps digits only'    => [ Config::OPTION_MEMBER_ID, ' 12-34 x5 ', '12345' ],
			'member id from null'            => [ Config::OPTION_MEMBER_ID, null, '' ],
			'min chars'                      => [ Plugin::OPTION_MIN_CHAR_COUNT, '1500', 1500 ],
			'min chars negative'             => [ Plugin::OPTION_MIN_CHAR_COUNT, '-5', 0 ],
			'min chars not numeric'          => [ Plugin::OPTION_MIN_CHAR_COUNT, 'abc', 0 ],
			'pool size'                      => [ Plugin::OPTION_PIXEL_POOL_SIZE, '20', 20 ],
			'pool size negative'             => [ Plugin::OPTION_PIXEL_POOL_SIZE, '-1', 0 ],
			'pool size upper limit'          => [ Plugin::OPTION_PIXEL_POOL_SIZE, '100', 100 ],
			'pool size above the limit'      => [ Plugin::OPTION_PIXEL_POOL_SIZE, '101', 100 ],
		];
	}

	/**
	 * @param mixed $value
	 * @param mixed $expected
	 */
	#[DataProvider( 'sanitizedValues' )]
	public function test_registered_sanitize_callbacks( string $option, $value, $expected ): void {
		$this->assertSame( $expected, $this->sanitize( $option, $value ) );
	}

	public function test_username_is_sanitized_with_wordpress_function(): void {
		$registered = $this->registeredSettings();

		$this->assertSame( 'sanitize_text_field', $registered[ Config::OPTION_USERNAME ]['sanitize_callback'] );
	}

	public function test_system_and_password_use_the_component_methods(): void {
		$registered = $this->registeredSettings();

		$this->assertSame( [ $this->settings, 'sanitizeSystem' ], $registered[ Config::OPTION_SYSTEM ]['sanitize_callback'] );
		$this->assertSame( [ $this->settings, 'sanitizePassword' ], $registered[ Config::OPTION_PASSWORD ]['sanitize_callback'] );
	}
}
