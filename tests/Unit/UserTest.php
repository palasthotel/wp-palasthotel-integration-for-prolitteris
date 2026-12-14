<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey\Functions;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\User;
use PHPUnit\Framework\Attributes\DataProvider;

class UserTest extends TestCase {

	private User $user;

	protected function setUp(): void {
		parent::setUp();
		Functions\stubs( [
			'wp_unslash'          => 'stripslashes',
			'sanitize_text_field' => 'trim',
		] );
		// the constructor registers hooks, which Brain Monkey accepts
		$this->user = new User( $this->makePlugin() );
	}

	/**
	 * Capabilities and nonce as a legitimate request has them.
	 */
	private function allowRequest( int $userId = 7 ): void {
		Functions\expect( 'current_user_can' )->once()->with( 'edit_user', $userId )->andReturn( true );
		Functions\expect( 'wp_verify_nonce' )->once()->with( 'abc', 'update-user_' . $userId )->andReturn( 1 );
		$_POST['_wpnonce'] = 'abc';
	}

	public function test_without_edit_user_capability_nothing_happens(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'edit_user', 7 )->andReturn( false );
		Functions\expect( 'wp_verify_nonce' )->never();
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = '1234';

		$this->user->save( 7 );
	}

	public function test_invalid_nonce_writes_nothing(): void {
		Functions\expect( 'current_user_can' )->andReturn( true );
		Functions\expect( 'wp_verify_nonce' )->once()->with( 'abc', 'update-user_7' )->andReturn( false );
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();
		$_POST['_wpnonce']                          = 'abc';
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = '1234';

		$this->user->save( 7 );
	}

	public function test_missing_nonce_is_verified_as_empty_string(): void {
		Functions\expect( 'current_user_can' )->andReturn( true );
		Functions\expect( 'wp_verify_nonce' )->once()->with( '', 'update-user_7' )->andReturn( false );
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = '1234';

		$this->user->save( 7 );
	}

	public function test_fields_that_were_not_submitted_keep_their_values(): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();

		$this->user->save( 7 );
	}

	public function test_non_string_values_are_skipped(): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ]      = [ '1234' ];
		$_POST[ Plugin::USER_META_PRO_LITTERIS_NAME ]    = [ 'Erika' ];
		$_POST[ Plugin::USER_META_PRO_LITTERIS_SURNAME ] = [ 'a' => [ 'b' ] ];

		$this->user->save( 7 );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function validIds(): array {
		return [
			'plain digits'  => [ '1234', '1234' ],
			'leading zeros' => [ '001234', '1234' ],
			'surrounding whitespace' => [ ' 1234 ', '1234' ],
		];
	}

	#[DataProvider( 'validIds' )]
	public function test_valid_member_id_is_stored_without_leading_zeros( string $submitted, string $stored ): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_ID, $stored );
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = $submitted;

		$this->user->save( 7 );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function invalidIds(): array {
		return [
			'trailing letter' => [ '1234S' ],
			'negative'        => [ '-5' ],
			'decimal'         => [ '1.5' ],
			'exponent'        => [ '1e3' ],
			'arabic-indic digits' => [ '١٢٣' ],
		];
	}

	#[DataProvider( 'invalidIds' )]
	public function test_invalid_member_id_leaves_the_stored_one_untouched( string $submitted ): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->never();
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = $submitted;

		$this->user->save( 7 );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function emptyIds(): array {
		return [
			'zero'  => [ '0' ],
			'zeros' => [ '000' ],
			'empty' => [ '' ],
		];
	}

	#[DataProvider( 'emptyIds' )]
	public function test_empty_member_id_clears_it( string $submitted ): void {
		$this->allowRequest();
		Functions\expect( 'delete_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_ID );
		Functions\expect( 'update_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ] = $submitted;

		$this->user->save( 7 );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function nameKeys(): array {
		return [
			'first name' => [ Plugin::USER_META_PRO_LITTERIS_NAME ],
			'last name'  => [ Plugin::USER_META_PRO_LITTERIS_SURNAME ],
		];
	}

	#[DataProvider( 'nameKeys' )]
	public function test_name_is_stored( string $key ): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->once()->with( 7, $key, 'Erika' );
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ $key ] = 'Erika';

		$this->user->save( 7 );
	}

	/**
	 * @return array<string, array{string, string}>
	 */
	public static function clearedNames(): array {
		$cases = [];
		foreach ( [ 'empty' => '', 'zero' => '0' ] as $label => $value ) {
			foreach ( self::nameKeys() as $keyLabel => [ $key ] ) {
				$cases[ "$keyLabel $label" ] = [ $key, $value ];
			}
		}

		return $cases;
	}

	#[DataProvider( 'clearedNames' )]
	public function test_empty_name_clears_it( string $key, string $submitted ): void {
		$this->allowRequest();
		Functions\expect( 'delete_user_meta' )->once()->with( 7, $key );
		Functions\expect( 'update_user_meta' )->never();
		$_POST[ $key ] = $submitted;

		$this->user->save( 7 );
	}

	public function test_slashes_added_by_wordpress_are_removed(): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_SURNAME, "Muster'mann" );
		$_POST[ Plugin::USER_META_PRO_LITTERIS_SURNAME ] = "Muster\\'mann";

		$this->user->save( 7 );
	}

	public function test_invalid_member_id_does_not_stop_the_other_fields(): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_NAME, 'Erika' );
		Functions\expect( 'delete_user_meta' )->never();
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ]   = '12x';
		$_POST[ Plugin::USER_META_PRO_LITTERIS_NAME ] = 'Erika';

		$this->user->save( 7 );
	}

	public function test_all_fields_are_handled_independently(): void {
		$this->allowRequest();
		Functions\expect( 'update_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_ID, '1234' );
		Functions\expect( 'update_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_NAME, 'Erika' );
		Functions\expect( 'delete_user_meta' )->once()->with( 7, Plugin::USER_META_PRO_LITTERIS_SURNAME );
		$_POST[ Plugin::USER_META_PRO_LITTERIS_ID ]      = '1234';
		$_POST[ Plugin::USER_META_PRO_LITTERIS_NAME ]    = 'Erika';
		$_POST[ Plugin::USER_META_PRO_LITTERIS_SURNAME ] = '';

		$this->user->save( 7 );
	}
}
