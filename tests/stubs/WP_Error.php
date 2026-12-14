<?php

/**
 * Minimal stand-in for WordPress' WP_Error: just what the plugin and its tests use.
 */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {

		/** @var array<string|int, string[]> */
		protected array $errors = [];

		/** @var array<string|int, mixed> */
		protected array $error_data = [];

		public function __construct( $code = '', $message = '', $data = '' ) {
			if ( empty( $code ) ) {
				return;
			}
			$this->errors[ $code ][] = $message;
			if ( ! empty( $data ) ) {
				$this->error_data[ $code ] = $data;
			}
		}

		public function has_errors(): bool {
			return ! empty( $this->errors );
		}

		public function get_error_code() {
			$codes = array_keys( $this->errors );

			return $codes[0] ?? '';
		}

		public function get_error_message( $code = '' ) {
			if ( empty( $code ) ) {
				$code = $this->get_error_code();
			}

			return $this->errors[ $code ][0] ?? '';
		}

		public function get_error_data( $code = '' ) {
			if ( empty( $code ) ) {
				$code = $this->get_error_code();
			}

			return $this->error_data[ $code ] ?? null;
		}
	}
}
