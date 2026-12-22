<?php
/**
 * Tests srm_create_redirect(), which importers and other plugins call.
 *
 * @package safe-redirect-manager
 */

/**
 * The srm_create_redirect() function.
 *
 * @since x.x.x
 */
class SRM_Test_Create_Redirect extends WP_UnitTestCase {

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
	 * Invalid input returns an error and saves nothing.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_invalid_rules
	 *
	 * @param string $from   Redirect From.
	 * @param string $to     Redirect To.
	 * @param int    $status Status code.
	 */
	public function test_invalid_rule_is_rejected( $from, $to, $status ) {
		$result = srm_create_redirect( $from, $to, $status );

		$this->assertWPError( $result );
		$this->assertSame( 0, $this->count_rules() );
	}

	/**
	 * Rules srm_create_redirect() must reject.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_invalid_rules() {
		return array(
			'empty redirect from'          => array( '', '/to', 301 ),
			'redirect from starting with .' => array( '.hidden', '/to', 301 ),
			'unknown status code'          => array( '/from', '/to', 999 ),
		);
	}

	/**
	 * The srm_additional_status_codes filter adds status codes rules may use.
	 *
	 * @since x.x.x
	 */
	public function test_additional_status_codes_become_valid() {
		$this->assertWPError( srm_create_redirect( '/permanent', '/to', 308 ) );

		add_filter(
			'srm_additional_status_codes',
			static function ( $codes ) {
				$codes[308] = 'Permanent Redirect';
				return $codes;
			}
		);

		$rule_id = srm_create_redirect( '/permanent', '/to', 308 );

		$this->assertIsInt( $rule_id );
		$this->assertSame( 308, srm_match_redirect( '/permanent' )['status_code'] );
	}

	/**
	 * Creating a rule for a Redirect From that already has one updates that
	 * rule instead of adding a second.
	 *
	 * @since x.x.x
	 */
	public function test_same_redirect_from_updates_existing_rule() {
		$first  = srm_create_redirect( '/moved', '/first-target', 302 );
		$second = srm_create_redirect( '/moved', '/second-target', 301 );

		$this->assertSame( $first, $second );
		$this->assertSame( 1, $this->count_rules() );
		$this->assertSame( '/second-target', srm_match_redirect( '/moved' )['redirect_to'] );
		$this->assertSame( 301, srm_match_redirect( '/moved' )['status_code'] );
	}
}
