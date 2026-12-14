<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey\Functions;
use Palasthotel\ProLitteris\Options;
use Palasthotel\ProLitteris\Plugin;
use PHPUnit\Framework\Attributes\DataProvider;

class OptionsTest extends TestCase {

	public function test_negative_pixel_pool_size_is_rejected(): void {
		Functions\expect( 'update_option' )->never();

		$this->assertFalse( Options::setPixelPoolSize( -1 ) );
	}

	/**
	 * @return array<string, array{int}>
	 */
	public static function allowedSizes(): array {
		return [
			'zero' => [ 0 ],
			'five' => [ 5 ],
		];
	}

	#[DataProvider( 'allowedSizes' )]
	public function test_pixel_pool_size_is_stored( int $size ): void {
		Functions\expect( 'update_option' )->once()->with( Plugin::OPTION_PIXEL_POOL_SIZE, $size )->andReturn( true );

		$this->assertTrue( Options::setPixelPoolSize( $size ) );
	}

	public function test_negative_min_char_count_is_rejected(): void {
		Functions\expect( 'update_option' )->never();

		$this->assertFalse( Options::setMinCharCount( -1 ) );
	}

	#[DataProvider( 'allowedSizes' )]
	public function test_min_char_count_is_stored( int $count ): void {
		Functions\expect( 'update_option' )->once()->with( Plugin::OPTION_MIN_CHAR_COUNT, $count )->andReturn( false );

		// the result of update_option is passed through (false: value unchanged)
		$this->assertFalse( Options::setMinCharCount( $count ) );
	}

	public function test_pixel_pool_size_defaults_to_20_and_is_an_int(): void {
		Functions\expect( 'get_option' )->once()->with( Plugin::OPTION_PIXEL_POOL_SIZE, 20 )->andReturn( '7' );

		$this->assertSame( 7, Options::getPixelPoolSize() );
	}

	public function test_min_char_count_defaults_to_1500_and_is_an_int(): void {
		Functions\expect( 'get_option' )->once()->with( Plugin::OPTION_MIN_CHAR_COUNT, 1500 )->andReturn( '7' );

		$this->assertSame( 7, Options::getMinCharCount() );
	}
}
