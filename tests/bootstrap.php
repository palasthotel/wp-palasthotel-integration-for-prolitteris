<?php

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

foreach ( glob( __DIR__ . '/stubs/*.php' ) ?: [] as $stub ) {
	require_once $stub;
}
