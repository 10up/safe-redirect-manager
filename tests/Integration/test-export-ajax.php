<?php
/**
 * Tests access to the admin export download.
 *
 * @package safe-redirect-manager
 */

/**
 * The wp_ajax_srm_export handler refuses requests before it exports.
 *
 * The allowed path streams the file and exits, so it is covered by the E2E
 * export test.
 *
 * @since x.x.x
 */
class SRM_Test_Export_Ajax extends WP_Ajax_UnitTestCase {

	/**
	 * Clears the request arguments a test set.
	 *
	 * @since x.x.x
	 */
	public function tear_down() {
		unset( $_GET['_wpnonce'], $_GET['export_format'] );

		parent::tear_down();
	}

	/**
	 * Runs the export request and returns the message it stopped with.
	 *
	 * No redirect rules exist, so a request that got past the checks stops
	 * with the "no redirects" message rather than streaming a file.
	 *
	 * @since x.x.x
	 *
	 * @param string $nonce Nonce to send.
	 * @return string
	 */
	private function run_export( $nonce ) {
		$_GET['_wpnonce']      = $nonce;
		$_GET['export_format'] = 'csv';

		try {
			$this->_handleAjax( 'srm_export' );
		} catch ( WPAjaxDieStopException $e ) {
			return $e->getMessage();
		}

		$this->fail( 'The export request must stop before streaming anything.' );
	}

	/**
	 * A request without a valid nonce is refused.
	 *
	 * The administrator passes every other check, so a request that got past
	 * the nonce check would stop with the "no redirects" message instead.
	 *
	 * @since x.x.x
	 */
	public function test_request_without_valid_nonce_is_refused() {
		$this->_setRole( 'administrator' );

		$message = $this->run_export( 'not-a-nonce' );

		$this->assertNotSame( '', $message );
		$this->assertStringNotContainsString( 'There are no redirects to export', $message );
		$this->assertSame( '', $this->_last_response );
	}

	/**
	 * A user who can't manage redirects is refused.
	 *
	 * @since x.x.x
	 */
	public function test_user_without_capability_is_refused() {
		$this->_setRole( 'editor' );

		$this->assertStringContainsString( 'You do not have permission to export redirects', $this->run_export( wp_create_nonce( 'srm_export' ) ) );
		$this->assertSame( '', $this->_last_response );
	}
}
