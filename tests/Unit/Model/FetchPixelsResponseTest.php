<?php

namespace Palasthotel\ProLitteris\Tests\Unit\Model;

use Palasthotel\ProLitteris\Model\FetchPixelsResponse;
use Palasthotel\ProLitteris\Model\Pixel;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class FetchPixelsResponseTest extends TestCase {

	public function test_valid_response_yields_pixels(): void {
		$raw      = '{"domain":"pixel.test","pixelUids":["a","b"]}';
		$response = new FetchPixelsResponse( $raw );

		$this->assertNull( $response->error );
		$this->assertSame( $raw, $response->raw );
		$this->assertCount( 2, $response->pixels );
		$this->assertContainsOnlyInstancesOf( Pixel::class, $response->pixels );
		$this->assertSame( 'pixel.test', $response->pixels[0]->domain );
		$this->assertSame( 'a', $response->pixels[0]->uid );
		$this->assertSame( 'b', $response->pixels[1]->uid );
	}

	/**
	 * A response with a domain but without "pixelUids" is an error response and must not
	 * raise an "Undefined property" warning.
	 */
	public function test_response_without_pixel_uids_is_an_error(): void {
		$raw      = '{"domain":"pixel.test"}';
		$response = new FetchPixelsResponse( $raw );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertStringContainsString( $raw, $response->error->get_error_message() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function unusableResponses(): array {
		return [
			'domain missing'       => [ '{"pixelUids":["a"]}' ],
			'domain empty'         => [ '{"domain":"","pixelUids":["a"]}' ],
			'no pixel uids'        => [ '{"domain":"pixel.test","pixelUids":[]}' ],
			'pixel uids no array'  => [ '{"domain":"pixel.test","pixelUids":"a"}' ],
			'invalid json'         => [ 'not json' ],
			'empty body'           => [ '' ],
		];
	}

	#[DataProvider( 'unusableResponses' )]
	public function test_unusable_response_is_an_error( string $raw ): void {
		$response = new FetchPixelsResponse( $raw );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertStringContainsString( $raw, $response->error->get_error_message() );
		$this->assertSame( [], $response->pixels );
	}
}
