<?php

namespace Palasthotel\ProLitteris\Tests\Unit\Model;

use Palasthotel\ProLitteris\Model\Message;
use Palasthotel\ProLitteris\Model\PushMessageResponse;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class PushMessageResponseTest extends TestCase {

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function incompleteResponses(): array {
		return [
			'pixelUid missing'         => [ '{"title":"A title","participants":[{"memberId":"1234"}]}', 'No pixelUid in response.' ],
			'pixelUid empty'           => [ '{"pixelUid":"","title":"A title","participants":[{"memberId":"1234"}]}', 'No pixelUid in response.' ],
			'pixelUid not a string'    => [ '{"pixelUid":5,"title":"A title","participants":[{"memberId":"1234"}]}', 'No pixelUid in response.' ],
			'title missing'            => [ '{"pixelUid":"uid1","participants":[{"memberId":"1234"}]}', 'No title in response.' ],
			'participants missing'     => [ '{"pixelUid":"uid1","title":"A title"}', 'No Participants in response.' ],
			'participants not an array' => [ '{"pixelUid":"uid1","title":"A title","participants":"Erika Muster"}', 'No Participants in response.' ],
			'participants empty'       => [ '{"pixelUid":"uid1","title":"A title","participants":[]}', 'No Participants in response.' ],
			'invalid json'             => [ 'not json', 'No pixelUid in response.' ],
		];
	}

	#[DataProvider( 'incompleteResponses' )]
	public function test_incomplete_response_is_an_error( string $raw, string $expectedMessage ): void {
		$response = new PushMessageResponse( $raw, 42 );

		$this->assertInstanceOf( \WP_Error::class, $response->error );
		$this->assertSame( Plugin::ERROR_CODE_RESPONSE, $response->error->get_error_code() );
		$message = $response->error->get_error_message();
		$this->assertStringContainsString( $expectedMessage, $message );
		$this->assertStringContainsString( $raw, $message );
		$this->assertStringContainsString( 'post_id: 42', $message );
	}

	/**
	 * $message is a declared property, so assigning it raises no "Creation of dynamic
	 * property" deprecation on PHP 8.2+.
	 */
	public function test_valid_response_yields_the_message(): void {
		$raw      = '{"pixelUid":"uid1","title":"A title","participants":[{"memberId":"1234"}]}';
		$response = new PushMessageResponse( $raw, 42 );

		$this->assertNull( $response->error );
		$this->assertInstanceOf( Message::class, $response->message );
		$this->assertSame( 'uid1', $response->message->pixelUid );
		$this->assertSame( 'A title', $response->message->title );
		$this->assertCount( 1, $response->message->participants );
		$this->assertIsInt( $response->message->reported );
	}

	public function test_incomplete_response_leaves_message_null(): void {
		$response = new PushMessageResponse( 'not json', 42 );

		$this->assertNull( $response->message );
	}
}
