<?php

namespace Palasthotel\ProLitteris\Tests\Unit\Model;

use Brain\Monkey\Filters;
use Palasthotel\ProLitteris\Model\Pixel;
use Palasthotel\ProLitteris\Plugin;
use Palasthotel\ProLitteris\Tests\Unit\TestCase;

class PixelTest extends TestCase {

	public function test_build_sets_domain_uid_and_post_id(): void {
		$pixel = Pixel::build( 'pixel.test', 'uid1', 42 );

		$this->assertSame( 'pixel.test', $pixel->domain );
		$this->assertSame( 'uid1', $pixel->uid );
		$this->assertSame( 42, $pixel->post_id );
	}

	public function test_build_without_post_id(): void {
		$this->assertNull( Pixel::build( 'pixel.test', 'uid1' )->post_id );
	}

	public function test_url_of_a_post_without_paywall(): void {
		$this->assertSame( 'https://pixel.test/na/uid1', Pixel::build( 'pixel.test', 'uid1' )->toUrl() );
	}

	public function test_url_of_a_post_behind_a_paywall(): void {
		Filters\expectApplied( Plugin::FILTER_POST_HAS_PAYWALL )->once()->with( false, 42 )->andReturn( true );

		$this->assertSame( 'https://pixel.test/pw/uid1', Pixel::build( 'pixel.test', 'uid1', 42 )->toUrl() );
	}
}
