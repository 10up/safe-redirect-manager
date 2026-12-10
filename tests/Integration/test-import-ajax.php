<?php
/**
 * Tests the admin CSV import request.
 *
 * @package safe-redirect-manager
 */

/**
 * The wp_ajax_srm_import handler.
 *
 * @since x.x.x
 */
class SRM_Test_Import_Ajax extends WP_Ajax_UnitTestCase {

	/**
	 * Fills $_POST with a one-row import, as assets/js/import.js sends it.
	 *
	 * @since x.x.x
	 *
	 * @param string $nonce Nonce to send.
	 */
	private function set_import_request( $nonce ) {
		$_POST['_ajax_nonce'] = $nonce;
		$_POST['header']      = 'redirect_from,redirect_to,status_code';
		$_POST['rows']        = array( '/imported-from,/imported-to,301' );
	}

	/**
	 * Runs the import request and returns the decoded JSON response, or the
	 * message the request died with.
	 *
	 * @since x.x.x
	 *
	 * @return array|string
	 */
	private function run_import() {
		try {
			$this->_handleAjax( 'srm_import' );
		} catch ( WPAjaxDieContinueException $e ) {
			return json_decode( $this->_last_response, true );
		} catch ( WPAjaxDieStopException $e ) {
			return $e->getMessage();
		}

		return $this->_last_response;
	}

	/**
	 * Number of redirect rules in the database, in any status.
	 *
	 * @since x.x.x
	 *
	 * @return int
	 */
	private function count_rules() {
		return count(
			get_posts(
				array(
					'post_type'   => 'redirect_rule',
					'post_status' => 'any',
					'numberposts' => -1,
					'fields'      => 'ids',
				)
			)
		);
	}

	/**
	 * An administrator's import creates the rows and reports the counts.
	 *
	 * @since x.x.x
	 */
	public function test_administrator_imports_rows() {
		$this->_setRole( 'administrator' );
		$this->set_import_request( wp_create_nonce( 'srm_import' ) );

		$response = $this->run_import();

		$this->assertTrue( $response['success'] );
		$this->assertSame(
			array(
				'created' => 1,
				'skipped' => 0,
			),
			$response['data']
		);
		$this->assertSame( '/imported-to', srm_match_redirect( '/imported-from' )['redirect_to'] );
	}

	/**
	 * A user who can't manage redirects is refused and nothing is imported.
	 *
	 * @since x.x.x
	 */
	public function test_user_without_capability_cannot_import() {
		$this->_setRole( 'editor' );
		$this->set_import_request( wp_create_nonce( 'srm_import' ) );

		$response = $this->run_import();

		$this->assertFalse( $response['success'] );
		$this->assertSame( 0, $this->count_rules() );
	}

	/**
	 * A request without a valid nonce is refused and nothing is imported.
	 *
	 * @since x.x.x
	 */
	public function test_request_without_valid_nonce_cannot_import() {
		$this->_setRole( 'administrator' );
		$this->set_import_request( 'not-a-nonce' );

		$this->assertSame( '-1', $this->run_import() );
		$this->assertSame( 0, $this->count_rules() );
	}
}
