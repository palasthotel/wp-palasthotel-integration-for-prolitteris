<?php

namespace Palasthotel\ProLitteris\Tests\Unit\Model;

use Palasthotel\ProLitteris\Model\_BaseAPIResponse;
use Palasthotel\ProLitteris\Model\FetchPixelsResponse;
use Palasthotel\ProLitteris\Model\Message;
use Palasthotel\ProLitteris\Model\PushMessageResponse;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class BaseAPIResponseTest extends TestCase {

	private const API_ERROR = '{"error":{"code":"E1","message":"boom"}}';

	public function test_response_without_error_key_has_no_error(): void {
		$response = new _BaseAPIResponse( '{"domain":"pixel.test"}' );

		$this->assertNull( $response->error );
		$this->assertSame( '{"domain":"pixel.test"}', $response->raw );
		$this->assertSame( 'pixel.test', $response->data->domain );
	}

	public function test_invalid_json_has_no_error_and_no_data(): void {
		$response = new _BaseAPIResponse( 'not json' );

		$this->assertNull( $response->error );
		$this->assertNull( $response->data );
	}

	// ------------------------------------------------------------------
	// An "error" object in the API response is mapped to a WP_Error. The subclasses
	// (FetchPixelsResponse, PushMessageResponse) return early after parent::__construct(),
	// so the API error is not overwritten by their own "Unknown response" errors.
	// ------------------------------------------------------------------

	public function test_api_error_is_mapped_to_wp_error(): void {
		$response = new _BaseAPIResponse( self::API_ERROR );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	public function test_api_error_wins_when_fetching_pixels(): void {
		$response = new FetchPixelsResponse( self::API_ERROR );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	public function test_api_error_wins_when_pushing_a_message(): void {
		$response = new PushMessageResponse( self::API_ERROR, 42 );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	public function test_api_error_without_code_and_message_falls_back(): void {
		$raw      = '{"error":{"foo":"bar"}}';
		$response = new _BaseAPIResponse( $raw );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertStringContainsString( $raw, $response->error->get_error_message() );
	}

	public function test_api_error_as_string_is_used_as_message(): void {
		$response = new _BaseAPIResponse( '{"error":"boom"}' );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	public function test_api_error_leaves_pixels_empty_when_fetching_pixels(): void {
		$response = new FetchPixelsResponse( self::API_ERROR );

		$this->assertSame( [], $response->pixels );
	}

	public function test_api_error_leaves_message_null_when_pushing_a_message(): void {
		$response = new PushMessageResponse( self::API_ERROR, 42 );

		$this->assertNull( $response->message );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function invalidCodes(): array {
		return [
			'array'  => [ '[1]' ],
			'object' => [ '{"a":1}' ],
			'float'  => [ '1.5' ],
			'empty'  => [ '""' ],
			'blank'  => [ '"  "' ],
			'zero'   => [ '0' ],
			'string zero' => [ '"0"' ],
			'bool'   => [ 'true' ],
		];
	}

	#[DataProvider( 'invalidCodes' )]
	public function test_invalid_api_error_code_falls_back( string $code ): void {
		$response = new _BaseAPIResponse( '{"error":{"code":' . $code . ',"message":"boom"}}' );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertTrue( $response->error->has_errors() );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	public function test_integer_api_error_code_is_kept(): void {
		$response = new _BaseAPIResponse( '{"error":{"code":500,"message":"boom"}}' );

		$this->assertTrue( $response->error->has_errors() );
		$this->assertSame( 500, $response->error->get_error_code() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function invalidMessages(): array {
		return [
			'array'  => [ '["x"]' ],
			'object' => [ '{"a":1}' ],
			'empty'  => [ '""' ],
			'blank'  => [ '"  "' ],
			'number' => [ '5' ],
		];
	}

	#[DataProvider( 'invalidMessages' )]
	public function test_invalid_api_error_message_falls_back( string $message ): void {
		$raw      = '{"error":{"code":"E1","message":' . $message . '}}';
		$response = new _BaseAPIResponse( $raw );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertTrue( $response->error->has_errors() );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertIsString( $response->error->get_error_message() );
		$this->assertStringContainsString( $raw, $response->error->get_error_message() );
	}

	public function test_blank_api_error_string_falls_back(): void {
		$raw      = '{"error":"  "}';
		$response = new _BaseAPIResponse( $raw );

		$this->assertTrue( $response->error->has_errors() );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$this->assertStringContainsString( $raw, $response->error->get_error_message() );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function emptyErrorValues(): array {
		return [
			'null'         => [ 'null' ],
			'false'        => [ 'false' ],
			'empty string' => [ '""' ],
			'empty array'  => [ '[]' ],
		];
	}

	#[DataProvider( 'emptyErrorValues' )]
	public function test_empty_error_value_is_no_error_for_valid_pixels( string $error ): void {
		$response = new FetchPixelsResponse( '{"error":' . $error . ',"domain":"pixel.test","pixelUids":["a"]}' );

		$this->assertNull( $response->error );
		$this->assertCount( 1, $response->pixels );
	}

	#[DataProvider( 'emptyErrorValues' )]
	public function test_empty_error_value_is_no_error_for_valid_message( string $error ): void {
		$raw      = '{"error":' . $error . ',"pixelUid":"uid1","title":"A title","participants":[{"memberId":"1234"}]}';
		$response = new PushMessageResponse( $raw, 42 );

		$this->assertNull( $response->error );
		$this->assertInstanceOf( Message::class, $response->message );
	}

	public function test_api_error_wins_over_valid_pixels(): void {
		$response = new FetchPixelsResponse( '{"error":{"code":"E1","message":"boom"},"domain":"pixel.test","pixelUids":["a"]}' );

		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( [], $response->pixels );
	}

	public function test_api_error_wins_over_valid_message(): void {
		$raw      = '{"error":{"code":"E1","message":"boom"},"pixelUid":"uid1","title":"A title","participants":[{"memberId":"1234"}]}';
		$response = new PushMessageResponse( $raw, 42 );

		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertNull( $response->message );
	}
}
