<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use Mockery\MockInterface;
use Palasthotel\ProLitteris\Config;
use Palasthotel\ProLitteris\Model\Pixel;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Repository;
use Palasthotel\ProLitteris\TrackingPixel;
use Palasthotel\ProLitteris\WP_REST;
use PHPUnit\Framework\Attributes\DataProvider;

class WP_RESTTest extends TestCase {

	private Plugin $plugin;

	/** @var MockInterface&TrackingPixel */
	private $pixel;

	/** @var MockInterface&Repository */
	private $repository;

	/**
	 * Arguments of register_rest_field() by field name.
	 *
	 * @var array<string, array{0: mixed, 1: array<string, callable>}>
	 */
	private array $fields = [];

	protected function setUp(): void {
		parent::setUp();
		$this->plugin             = $this->makePlugin();
		$this->pixel              = Mockery::mock( TrackingPixel::class );
		$this->repository         = Mockery::mock( Repository::class );
		$this->plugin->pixel      = $this->pixel;
		$this->plugin->repository = $this->repository;
	}

	private function enableIntegration( bool $enabled = true ): void {
		Functions\when( 'get_option' )->alias(
			fn( $name, $default = false ) => Config::OPTION_ENABLED === $name ? $enabled : $default
		);
	}

	/**
	 * Runs init() and captures the registered REST fields.
	 *
	 * @param string[] $postTypes
	 */
	private function initWith( array $postTypes = [ 'post' ] ): void {
		$this->enableIntegration();
		$this->pixel->shouldReceive( 'enabledPostTypes' )->andReturn( $postTypes );
		Functions\expect( 'register_rest_field' )->andReturnUsing(
			function ( $objectType, $name, $args ) {
				$this->fields[ $name ] = [ $objectType, $args ];
			}
		);

		( new WP_REST( $this->plugin ) )->init();
	}

	private function fieldCallback( string $callback ): callable {
		$this->assertArrayHasKey( Plugin::REST_FIELD, $this->fields );

		return $this->fields[ Plugin::REST_FIELD ][1][ $callback ];
	}

	// ------------------------------------------------------------------
	// init
	// ------------------------------------------------------------------

	public function test_nothing_is_registered_while_the_integration_is_disabled(): void {
		$this->enableIntegration( false );
		$this->pixel->shouldReceive( 'enabledPostTypes' )->never();
		Functions\expect( 'register_rest_field' )->never();

		( new WP_REST( $this->plugin ) )->init();
	}

	public function test_nothing_is_registered_without_post_types(): void {
		$this->enableIntegration();
		$this->pixel->shouldReceive( 'enabledPostTypes' )->once()->andReturn( [] );
		Functions\expect( 'register_rest_field' )->never();

		( new WP_REST( $this->plugin ) )->init();
	}

	public function test_fields_are_registered_for_the_enabled_post_types(): void {
		$this->initWith( [ 'post', 'page' ] );

		$this->assertSame( [ 'post', 'page' ], $this->fields[ Plugin::REST_FIELD ][0] );
		$this->assertSame( 'attachment', $this->fields[ Plugin::REST_FIELD_ATTACHMENT_AUTHOR ][0] );
	}

	// ------------------------------------------------------------------
	// update_callback
	// ------------------------------------------------------------------

	private function post( int $id = 5, string $type = 'news' ): \stdClass {
		return (object) [ 'ID' => $id, 'post_type' => $type ];
	}

	private function postTypeObject( string $publishCap = 'publish_news' ): \stdClass {
		return (object) [ 'cap' => (object) [ 'publish_posts' => $publishCap ] ];
	}

	/**
	 * @return array<string, array{mixed}>
	 */
	public static function valuesWithoutPushMessage(): array {
		return [
			'null'               => [ null ],
			'string'             => [ 'pushMessage' ],
			'empty array'        => [ [] ],
			'unrelated key'      => [ [ 'other' => true ] ],
		];
	}

	#[DataProvider( 'valuesWithoutPushMessage' )]
	public function test_update_without_push_message_does_nothing( $value ): void {
		$this->initWith();
		$this->repository->shouldReceive( 'reportPost' )->never();

		$this->assertNull( $this->fieldCallback( 'update_callback' )( $value, $this->post() ) );
	}

	public function test_draft_cannot_be_reported(): void {
		$this->initWith();
		Functions\when( 'get_post_type_object' )->justReturn( $this->postTypeObject() );
		Functions\when( 'get_post_status' )->justReturn( 'draft' );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'rest_authorization_required_code' )->justReturn( 401 );
		$this->repository->shouldReceive( 'reportPost' )->never();

		$result = $this->fieldCallback( 'update_callback' )( [ 'pushMessage' => true ], $this->post() );

		$this->assertForbidden( $result );
	}

	public function test_unknown_post_type_cannot_be_reported(): void {
		$this->initWith();
		Functions\when( 'get_post_type_object' )->justReturn( null );
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'rest_authorization_required_code' )->justReturn( 401 );
		$this->repository->shouldReceive( 'reportPost' )->never();

		$result = $this->fieldCallback( 'update_callback' )( [ 'pushMessage' => true ], $this->post() );

		$this->assertForbidden( $result );
	}

	public function test_published_post_cannot_be_reported_without_publish_capability(): void {
		$this->initWith();
		Functions\when( 'get_post_type_object' )->justReturn( $this->postTypeObject() );
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		Functions\expect( 'current_user_can' )->once()->with( 'publish_news' )->andReturn( false );
		Functions\when( 'rest_authorization_required_code' )->justReturn( 401 );
		$this->repository->shouldReceive( 'reportPost' )->never();

		$result = $this->fieldCallback( 'update_callback' )( [ 'pushMessage' => true ], $this->post() );

		$this->assertForbidden( $result );
	}

	/**
	 * @return array<string, array{string}>
	 */
	public static function reportableStatuses(): array {
		return [
			'published' => [ 'publish' ],
			'private'   => [ 'private' ],
		];
	}

	#[DataProvider( 'reportableStatuses' )]
	public function test_post_is_reported_by_someone_who_may_publish_it( string $status ): void {
		$this->initWith();
		Functions\when( 'get_post_type_object' )->justReturn( $this->postTypeObject() );
		Functions\expect( 'get_post_status' )->with( 5 )->andReturn( $status );
		Functions\expect( 'current_user_can' )->once()->with( 'publish_news' )->andReturn( true );
		$this->repository->shouldReceive( 'reportPost' )->once()->with( 5, true );

		$this->assertNull( $this->fieldCallback( 'update_callback' )( [ 'pushMessage' => true ], $this->post() ) );
	}

	/**
	 * @param mixed $result
	 */
	private function assertForbidden( $result ): void {
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'rest_forbidden', $result->get_error_code() );
		$this->assertSame( [ 'status' => 401 ], $result->get_error_data() );
	}

	// ------------------------------------------------------------------
	// get_callback
	// ------------------------------------------------------------------

	public function test_editor_gets_pixel_message_and_no_push_error(): void {
		$this->initWith();
		Functions\expect( 'current_user_can' )->once()->with( 'edit_post', 5 )->andReturn( true );
		Functions\when( 'get_post_meta' )->justReturn( '' );
		$this->plugin->post     = Mockery::mock( \Palasthotel\ProLitteris\Post::class );
		$this->plugin->database = Mockery::mock( \Palasthotel\ProLitteris\Database::class );
		$stored                 = (object) [ 'pixelUid' => 'uid1' ];
		$this->plugin->post->shouldReceive( 'getPostText' )->once()->with( 5 )->andReturn( 'Some text' );
		$this->plugin->post->shouldReceive( 'getPostMessage' )->never();
		$this->repository->shouldReceive( 'getPostPixel' )->once()->with( 5, true )->andReturn( Pixel::build( 'pixel.test', 'uid1', 5 ) );
		$this->plugin->database->shouldReceive( 'getMessage' )->once()->with( 'uid1' )->andReturn( $stored );

		$response = $this->fieldCallback( 'get_callback' )( [ 'id' => 5 ] );

		$this->assertEquals(
			(object) [
				'pixel'   => [
					'uid'    => 'uid1',
					'domain' => 'pixel.test',
					'url'    => 'https://pixel.test/na/uid1',
				],
				'message' => $stored,
			],
			$response
		);
	}

	public function test_attachment_author_is_hidden_from_visitors(): void {
		$this->initWith();
		Functions\expect( 'current_user_can' )->once()->with( 'edit_post', 9 )->andReturn( false );
		$this->plugin->media = Mockery::mock( \Palasthotel\ProLitteris\Media::class );
		$this->plugin->media->shouldReceive( 'getAuthor' )->never();

		$callback = $this->fields[ Plugin::REST_FIELD_ATTACHMENT_AUTHOR ][1]['get_callback'];

		$this->assertNull( $callback( [ 'id' => 9 ] ) );
	}

	public function test_attachment_author_is_returned_to_editors(): void {
		$this->initWith();
		Functions\expect( 'current_user_can' )->once()->with( 'edit_post', 9 )->andReturn( true );
		$this->plugin->media = Mockery::mock( \Palasthotel\ProLitteris\Media::class );
		$this->plugin->media->shouldReceive( 'getAuthor' )->once()->with( 9 )->andReturn( 'Erika Muster' );

		$callback = $this->fields[ Plugin::REST_FIELD_ATTACHMENT_AUTHOR ][1]['get_callback'];

		$this->assertSame( 'Erika Muster', $callback( [ 'id' => 9 ] ) );
	}

	public function test_visitors_only_get_the_pixel(): void {
		$this->initWith();
		Functions\expect( 'current_user_can' )->once()->with( 'edit_post', 5 )->andReturn( false );
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		$this->repository->shouldReceive( 'getPostPixel' )->once()->with( 5, true )->andReturn( Pixel::build( 'pixel.test', 'uid1', 5 ) );
		// the message draft and the authors' member ids are for editors only
		$this->plugin->post     = Mockery::mock( \Palasthotel\ProLitteris\Post::class );
		$this->plugin->database = Mockery::mock( \Palasthotel\ProLitteris\Database::class );
		$this->plugin->post->shouldReceive( 'getPostText' )->never();
		$this->plugin->post->shouldReceive( 'getPostMessage' )->never();
		$this->plugin->database->shouldReceive( 'getMessage' )->never();

		$response = $this->fieldCallback( 'get_callback' )( [ 'id' => 5 ] );

		$this->assertEquals(
			(object) [
				'pixel' => [
					'uid'    => 'uid1',
					'domain' => 'pixel.test',
					'url'    => 'https://pixel.test/na/uid1',
				],
			],
			$response
		);
	}

	public function test_visitors_do_not_trigger_a_pixel_assignment_for_unpublished_posts(): void {
		$this->initWith();
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'get_post_status' )->justReturn( 'draft' );
		$this->repository->shouldReceive( 'getPostPixel' )->once()->with( 5, false )->andReturn( null );

		$this->assertNull( $this->fieldCallback( 'get_callback' )( [ 'id' => 5 ] ) );
	}

	public function test_visitors_get_null_if_the_post_has_no_pixel(): void {
		$this->initWith();
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\when( 'get_post_status' )->justReturn( 'publish' );
		$this->repository->shouldReceive( 'getPostPixel' )->once()->with( 5, true )->andReturn( new \WP_Error( 'x', 'no pixel' ) );

		$this->assertNull( $this->fieldCallback( 'get_callback' )( [ 'id' => 5 ] ) );
	}
}
