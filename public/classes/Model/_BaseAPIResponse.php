<?php

namespace Palasthotel\ProLitteris\Model;

use Palasthotel\ProLitteris\Plugin;
use WP_Error;

/**
 * @property string raw
 */
class _BaseAPIResponse {

	/**
	 * @var string
	 */
	var $raw;

	/**
	 * @var WP_Error|null
	 */
	var $error = null;

	/**
	 * @var object|null
	 */
	var $data = null;

	/**
	 * _BaseAPIResponse constructor.
	 *
	 * @param string $response
	 */
	public function __construct( string $response ) {
		$this->raw  = $response;
		$this->data = json_decode( $response );
		if ( is_object( $this->data ) && ! empty( $this->data->error ) ) {
			$this->error = $this->buildError( $this->data->error, $response );
		}
	}

	/**
	 * Builds a WP_Error from the "error" value of an API response. Code and message are only
	 * used when they are usable, otherwise a generic fallback is used, so the WP_Error is
	 * never empty.
	 *
	 * @param mixed  $apiError
	 * @param string $response
	 *
	 * @return WP_Error
	 */
	private function buildError( $apiError, string $response ): WP_Error {
		$fallback = "Unknown error in response: " . $response;
		$code     = $apiError;
		$message  = $apiError;

		if ( is_object( $apiError ) ) {
			$code    = $apiError->code ?? null;
			$message = $apiError->message ?? null;
		} else {
			$code = null;
		}

		// WP_Error drops a code that is empty() - "0" included - and with it the message.
		$validCode = ( is_string( $code ) || is_int( $code ) ) && ! empty( $code ) && trim( (string) $code ) !== '';

		return new WP_Error(
			$validCode ? $code : Plugin::ERROR_CODE_RESPONSE,
			is_string( $message ) && trim( $message ) !== '' ? $message : $fallback
		);
	}
}
