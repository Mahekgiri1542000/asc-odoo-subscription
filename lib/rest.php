<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Rest_Library {
	private $api_key;
	private $api_domain;
	private $api_authorization_key;

	public function __construct( $api_domain, $api_key ) {
		$this->api_domain = rtrim( $api_domain, '/' );
		$this->api_key    = $api_key;
	}

	private function get_headers() {
		$bearer = $this->api_authorization_key ? $this->api_authorization_key : $this->api_key;

		return [
			'Authorization' => 'Bearer ' . $bearer,
			'Content-Type'  => 'application/json',
		];
	}

	public function authenticate() {
		$response = $this->post('auth', []);
	
		if ( $response['success'] ) {
			$headers = $response['headers'];
	
			if ( isset( $headers['x-api-authorization-token'] ) ) {
				$this->api_authorization_key = $headers['x-api-authorization-token'];
				return true;
			}
		}
	
		error_log('Failed to authenticate with Odoo API: ' . print_r($response, true));
		return false;
	}
	

	public function get( $endpoint, $params = [] ) {
		$url = $this->api_domain . '/' . ltrim( $endpoint, '/' );

		if ( ! empty( $params ) ) {
			$url = add_query_arg( $params, $url );
		}

		$response = wp_remote_get( $url, [
			'headers' => $this->get_headers(),
		] );

		return $this->handle_response( $response );
	}

	public function post( $endpoint, $body = [] ) {
		$url = $this->api_domain . '/' . ltrim( $endpoint, '/' );

		$response = wp_remote_post( $url, [
			'headers' => $this->get_headers(),
			'body'    => wp_json_encode( $body ),
		] );

		return $this->handle_response( $response );
	}

	public function delete( $endpoint ) {
		$url = $this->api_domain . '/' . ltrim( $endpoint, '/' );

		$response = wp_remote_request( $url, [
			'method'  => 'DELETE',
			'headers' => $this->get_headers(),
		] );

		return $this->handle_response( $response );
	}

	private function handle_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return [
				'success' => false,
				'error'   => $response->get_error_message(),
			];
		}

		$code    = wp_remote_retrieve_response_code( $response );
		$body    = json_decode( wp_remote_retrieve_body( $response ), true );
		$headers = wp_remote_retrieve_headers( $response );

		return [
			'success' => $code >= 200 && $code < 300,
			'code'    => $code,
			'body'    => $body,
			'headers' => $headers,
		];
	}
}
