<?php
/**
 * Tests redirects on subsites that are not active.
 *
 * @package safe-redirect-manager
 */

/**
 * SRM_Redirect::multisite_checks(): visitors to an archived, deleted or spam
 * subsite get the main site's rules.
 *
 * @since x.x.x
 *
 * @group ms-required
 */
class SRM_Test_Multisite extends WP_UnitTestCase {

	/**
	 * Creates a main-site rule, then runs the subsite checks for a request on
	 * a subsite and returns the destination they redirect to.
	 *
	 * @since x.x.x
	 *
	 * @param string $status  Subsite status flag to set (archived, deleted,
	 *                        spam), or '' for an active subsite.
	 * @param int    $user_id User to run the request as; 0 for a visitor.
	 * @return string|null Destination, or null when nothing redirects.
	 */
	private function subsite_request( $status, $user_id = 0 ) {
		srm_create_redirect( '/main-site-path', '/main-site-target' );

		$blog_id = self::factory()->blog->create();
		if ( '' !== $status ) {
			update_blog_status( $blog_id, $status, '1' );
		}

		$destination = null;
		add_action(
			'srm_do_redirect',
			static function ( $requested_path, $redirected_to ) use ( &$destination ) {
				$destination = $redirected_to;
			},
			10,
			2
		);

		switch_to_blog( $blog_id );
		wp_set_current_user( $user_id );
		$_SERVER['REQUEST_URI'] = '/main-site-path';

		SRM_Redirect::factory()->multisite_checks();

		while ( ms_is_switched() ) {
			restore_current_blog();
		}

		return $destination;
	}

	/**
	 * Visitors to an inactive subsite are redirected by the main site's rules.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_inactive_statuses
	 *
	 * @param string $status Subsite status flag.
	 */
	public function test_visitor_on_inactive_subsite_gets_main_site_rules( $status ) {
		$this->assertSame( '/main-site-target', $this->subsite_request( $status ) );
	}

	/**
	 * Status flags that make a subsite inactive.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_inactive_statuses() {
		return array(
			'archived' => array( 'archived' ),
			'deleted'  => array( 'deleted' ),
			'spam'     => array( 'spam' ),
		);
	}

	/**
	 * An active subsite does not use the main site's rules.
	 *
	 * @since x.x.x
	 */
	public function test_active_subsite_does_not_get_main_site_rules() {
		$this->assertNull( $this->subsite_request( '' ) );
	}

	/**
	 * Logged-in users on an inactive subsite are not redirected by the main
	 * site's rules.
	 *
	 * @since x.x.x
	 */
	public function test_logged_in_user_on_inactive_subsite_is_not_redirected() {
		$user_id = self::factory()->user->create( array( 'role' => 'subscriber' ) );

		$this->assertNull( $this->subsite_request( 'archived', $user_id ) );
	}
}
