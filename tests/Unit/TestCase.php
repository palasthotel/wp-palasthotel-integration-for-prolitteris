<?php

namespace Palasthotel\ProLitteris\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Palasthotel\ProLitteris\Plugin;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;

abstract class TestCase extends PHPUnitTestCase {

	use MockeryPHPUnitIntegration;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->stubWordPressHelpers();
	}

	/**
	 * Translation and escaping functions return their input. A test that sets expectations
	 * on one of them (esc_url_raw, for example) overrides this: Brain Monkey ignores
	 * expectations on a function that is already stubbed.
	 */
	protected function stubWordPressHelpers(): void {
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
	}

	protected function tearDown(): void {
		$_POST = [];
		Monkey\tearDown();
		parent::tearDown();
	}

	protected function makePlugin(): Plugin {
		return new Plugin();
	}
}
