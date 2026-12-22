<?php
/**
 * Tests the redirect loop warning.
 *
 * @package safe-redirect-manager
 */

/**
 * SRM_Loop_Detection::detect_redirect_loops().
 *
 * @since x.x.x
 */
class SRM_Test_Loop_Detection extends WP_UnitTestCase {

	/**
	 * Gives the site a plain host name.
	 *
	 * The test environment's URL has a port, which the detection doesn't
	 * account for (logged in the findings), so it is set to a typical site URL.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		add_filter(
			'pre_option_home',
			static function () {
				return 'http://example.org';
			}
		);
	}

	/**
	 * IDs of the rules reported as part of a loop.
	 *
	 * @since x.x.x
	 *
	 * @return int[]
	 */
	private function looping_rule_ids() {
		$ids = wp_list_pluck( SRM_Loop_Detection::detect_redirect_loops(), 'id' );
		sort( $ids );

		return array_map( 'intval', $ids );
	}

	/**
	 * Two rules that send visitors back and forth are reported.
	 *
	 * @since x.x.x
	 */
	public function test_two_rules_pointing_at_each_other_are_a_loop() {
		srm_create_redirect( '/loop-a', '/loop-b' );
		$back = srm_create_redirect( '/loop-b', '/loop-a' );

		$this->assertSame( array( $back ), $this->looping_rule_ids() );
	}

	/**
	 * A rule that redirects to its own path is reported, also when the
	 * destination is a full URL on this site.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_self_destinations
	 *
	 * @param string $to Redirect To.
	 */
	public function test_rule_redirecting_to_itself_is_a_loop( $to ) {
		$rule_id = srm_create_redirect( '/self', $to );

		$this->assertSame( array( $rule_id ), $this->looping_rule_ids() );
	}

	/**
	 * Destinations that point back at /self.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_self_destinations() {
		return array(
			'path'                => array( '/self' ),
			'full URL, this site' => array( 'http://example.org/self' ),
		);
	}

	/**
	 * Rules that chain or meet at the same destination, without coming back,
	 * are not loops.
	 *
	 * @since x.x.x
	 */
	public function test_chains_without_a_cycle_are_not_loops() {
		srm_create_redirect( '/chain-1', '/chain-2' );
		srm_create_redirect( '/chain-2', '/chain-3' );
		srm_create_redirect( '/chain-4', '/chain-3' );

		$this->assertSame( array(), $this->looping_rule_ids() );
	}

	/**
	 * Fixing one of the rules clears the warning.
	 *
	 * @since x.x.x
	 */
	public function test_fixing_a_loop_clears_the_warning() {
		srm_create_redirect( '/loop-a', '/loop-b' );
		srm_create_redirect( '/loop-b', '/loop-a' );
		$this->assertNotEmpty( $this->looping_rule_ids() );

		srm_create_redirect( '/loop-b', '/somewhere-else' );

		$this->assertSame( array(), $this->looping_rule_ids() );
	}
}
