<?php

namespace Palasthotel\ProLitteris\Tests\Unit\Model;

use Palasthotel\ProLitteris\Model\_BaseAPIResponse;
use Palasthotel\ProLitteris\Model\FetchPixelsResponse;
use Palasthotel\ProLitteris\Model\PushMessageResponse;
use Palasthotel\ProLitteris\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\Group;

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
	// KNOWN BUG: _BaseAPIResponse::__construct() checks `$response->error`, but $response
	// is the raw JSON string, not the decoded object ($this->data). An API error is never
	// turned into a WP_Error. The tests below assert the correct behaviour and fail until
	// that is fixed. The fix has two parts: _BaseAPIResponse has to check
	// `$this->data->error`, and both subclasses (FetchPixelsResponse, PushMessageResponse)
	// need an early `if ( $this->error instanceof WP_Error ) return;` after
	// parent::__construct(). Otherwise they overwrite the API error with their own
	// "Unknown response" error and the "API error wins" tests still fail.
	// ------------------------------------------------------------------

	#[Group( 'known-bug' )]
	public function test_api_error_is_mapped_to_wp_error(): void {
		$response = new _BaseAPIResponse( self::API_ERROR );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	#[Group( 'known-bug' )]
	public function test_api_error_wins_when_fetching_pixels(): void {
		$response = new FetchPixelsResponse( self::API_ERROR );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}

	#[Group( 'known-bug' )]
	public function test_api_error_wins_when_pushing_a_message(): void {
		$response = new PushMessageResponse( self::API_ERROR, 42 );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( 'E1', $response->error->get_error_code() );
		$this->assertSame( 'boom', $response->error->get_error_message() );
	}
}
