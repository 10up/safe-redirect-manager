<?php
/**
 * Tests searching the redirect rule list.
 *
 * @package safe-redirect-manager
 */

/**
 * The admin list search, which looks in Redirect From and Redirect To.
 *
 * @since x.x.x
 */
class SRM_Test_Admin_Search extends WP_UnitTestCase {

	/**
	 * Sets up the redirect list screen for an administrator.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'edit-redirect_rule' );
		SRM_Post_Type::factory()->init_search_filters();
	}

	/**
	 * Leaves the admin screen.
	 *
	 * @since x.x.x
	 */
	public function tear_down() {
		set_current_screen( 'front' );

		parent::tear_down();
	}

	/**
	 * Searching finds rules whose Redirect From or Redirect To contains the
	 * term, and no others.
	 *
	 * @since x.x.x
	 */
	public function test_search_matches_redirect_from_and_redirect_to() {
		$by_from = srm_create_redirect( '/needle-from', '/elsewhere' );
		$by_to   = srm_create_redirect( '/somewhere', '/needle-to' );
		srm_create_redirect( '/unrelated', '/also-unrelated' );

		$query = new WP_Query(
			array(
				'post_type'   => 'redirect_rule',
				'post_status' => 'any',
				's'           => 'needle',
				'fields'      => 'ids',
			)
		);

		$found = array_map( 'intval', $query->posts );
		sort( $found );

		$this->assertSame( array( $by_from, $by_to ), $found );
	}
}
