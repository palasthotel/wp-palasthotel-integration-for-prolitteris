<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey\Functions;
use Palasthotel\ProLitteris\MessageUtils;
use Palasthotel\ProLitteris\Plugin;
use PHPUnit\Framework\Attributes\DataProvider;

class MessageUtilsTest extends TestCase {

	// ------------------------------------------------------------------
	// buildParticipant / buildMessage
	// ------------------------------------------------------------------

	/**
	 * @return array<string, array{mixed, string}>
	 */
	public static function participations(): array {
		return [
			'author'           => [ 'AUTHOR', 'AUTHOR' ],
			'translator'       => [ 'TRANSLATOR', 'TRANSLATOR' ],
			'image originator' => [ 'IMAGE_ORIGINATOR', 'IMAGE_ORIGINATOR' ],
			'unknown'          => [ 'EDITOR', 'AUTHOR' ],
			'null'             => [ null, 'AUTHOR' ],
		];
	}

	#[DataProvider( 'participations' )]
	public function test_build_participant( $given, string $expected ): void {
		$this->assertSame(
			[
				'memberId'               => '1234',
				'internalIdentification' => '42',
				'participation'          => $expected,
				'firstName'              => 'Erika',
				'surName'                => 'Muster',
			],
			MessageUtils::buildParticipant( '1234', '42', $given, 'Erika', 'Muster' )
		);
	}

	public function test_build_message(): void {
		$participants = [ MessageUtils::buildParticipant( '1234', '42', 'AUTHOR', 'Erika', 'Muster' ) ];

		$this->assertSame(
			[
				'title'        => 'A title',
				'messageText'  => [ 'plainText' => 'dGV4dA==' ],
				'participants' => $participants,
				'pixelUid'     => 'uid1',
			],
			MessageUtils::buildMessage( 'A title', 'dGV4dA==', $participants, 'uid1' )
		);
	}

	// ------------------------------------------------------------------
	// isMessageValid
	// ------------------------------------------------------------------

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'get_option' )->alias( function ( $name, $default = false ) {
			return Plugin::OPTION_MIN_CHAR_COUNT === $name ? 10 : $default;
		} );
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function validParticipant(): array {
		return MessageUtils::buildParticipant( '1234', '42', 'AUTHOR', 'Erika', 'Muster' );
	}

	/**
	 * @param array<string, mixed> $overrides
	 *
	 * @return array<string, mixed>
	 */
	private static function validMessage( array $overrides = [] ): array {
		return array_merge(
			MessageUtils::buildMessage( 'A title', base64_encode( str_repeat( 'a', 10 ) ), [ self::validParticipant() ], 'uid1' ),
			$overrides
		);
	}

	/**
	 * @param array<string, mixed> $message
	 */
	private static function without( array $message, string $key ): array {
		unset( $message[ $key ] );

		return $message;
	}

	public function test_valid_message_is_valid(): void {
		$this->assertTrue( MessageUtils::isMessageValid( self::validMessage() ) );
	}

	/**
	 * @return array<string, array{mixed, string}>
	 */
	public static function invalidMessages(): array {
		$valid = self::validMessage();

		return [
			'not an array'               => [ 'message', 'Message is not an array' ],
			'title missing'              => [ self::without( $valid, 'title' ), 'Message has no or empty title' ],
			'title empty'                => [ self::validMessage( [ 'title' => '' ] ), 'Message has no or empty title' ],
			'title zero'                 => [ self::validMessage( [ 'title' => '0' ] ), 'Message has no or empty title' ],
			'messageText missing'        => [ self::without( $valid, 'messageText' ), 'Message text is not valid' ],
			'messageText not an array'   => [ self::validMessage( [ 'messageText' => 'text' ] ), 'Message text is not valid' ],
			'plainText missing'          => [ self::validMessage( [ 'messageText' => [] ] ), 'Message text is not valid' ],
			'plainText empty'            => [ self::validMessage( [ 'messageText' => [ 'plainText' => '' ] ] ), 'Message text is not valid' ],
			'text one char too short'    => [ self::validMessage( [ 'messageText' => [ 'plainText' => base64_encode( str_repeat( 'a', 9 ) ) ] ] ), 'Message text is not valid' ],
			'pixelUid missing'           => [ self::without( $valid, 'pixelUid' ), 'Message pixelUid is missing or empty' ],
			'pixelUid empty'             => [ self::validMessage( [ 'pixelUid' => '' ] ), 'Message pixelUid is missing or empty' ],
			'participants missing'       => [ self::without( $valid, 'participants' ), 'Message participants are missing' ],
			'participants not an array'  => [ self::validMessage( [ 'participants' => 'Erika Muster' ] ), 'Message participants are missing' ],
			'participants empty'         => [ self::validMessage( [ 'participants' => [] ] ), 'Message participants are missing' ],
			'one invalid participant'    => [
				self::validMessage( [ 'participants' => [ self::validParticipant(), [ 'memberId' => '1234' ] ] ] ),
				'Message invalid participants',
			],
		];
	}

	#[DataProvider( 'invalidMessages' )]
	public function test_invalid_message_returns_error( $message, string $errorMessage ): void {
		$result = MessageUtils::isMessageValid( $message );

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 400, $result->get_error_code() );
		$this->assertSame( $errorMessage, $result->get_error_message() );
	}

	// ------------------------------------------------------------------
	// isParticipantValid
	// ------------------------------------------------------------------

	public function test_valid_participant(): void {
		$this->assertTrue( MessageUtils::isParticipantValid( self::validParticipant() ) );
	}

	/**
	 * @return array<string, array{array<string, mixed>}>
	 */
	public static function invalidParticipants(): array {
		$cases = [];
		foreach ( [ 'memberId', 'internalIdentification', 'participation', 'firstName', 'surName' ] as $field ) {
			$cases["$field missing"] = [ self::without( self::validParticipant(), $field ) ];
			$cases["$field empty"]   = [ array_merge( self::validParticipant(), [ $field => '' ] ) ];
		}
		$cases['unknown participation'] = [ array_merge( self::validParticipant(), [ 'participation' => 'EDITOR' ] ) ];

		return $cases;
	}

	/**
	 * @param array<string, mixed> $participant
	 */
	#[DataProvider( 'invalidParticipants' )]
	public function test_invalid_participant( array $participant ): void {
		$this->assertFalse( MessageUtils::isParticipantValid( $participant ) );
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function nonArrayParticipants(): array {
		return [
			'null'   => [ null ],
			'string' => [ 'x' ],
		];
	}

	#[DataProvider( 'nonArrayParticipants' )]
	public function test_participant_that_is_no_array_is_invalid( $participant ): void {
		$this->assertFalse( MessageUtils::isParticipantValid( $participant ) );
	}
}
