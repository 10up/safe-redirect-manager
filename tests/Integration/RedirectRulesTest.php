<?php
/**
 * Tests which redirect rule applies to a request.
 *
 * @package safe-redirect-manager
 */

/**
 * Rule selection: order, status, the rule cap, 404-only mode, query strings
 * and regex sources saved from the edit screen.
 *
 * @since x.x.x
 */
class SRM_Test_Redirect_Rules extends WP_UnitTestCase {

	/**
	 * Runs the front-end matcher for a path and returns the destination it
	 * would redirect to.
	 *
	 * @since x.x.x
	 *
	 * @param string $path Requested path, including any query string.
	 * @return string|null Destination, or null when no rule applies.
	 */
	private function redirect_for( $path ) {
		$_SERVER['REQUEST_URI'] = $path;
		$destination            = null;

		$capture = static function ( $requested_path, $redirected_to ) use ( &$destination ) {
			$destination = $redirected_to;
		};
		add_action( 'srm_do_redirect', $capture, 10, 2 );

		SRM_Redirect::factory()->maybe_redirect();

		remove_action( 'srm_do_redirect', $capture, 10 );

		return $destination;
	}

	/**
	 * Sets a rule's Order (menu_order) the way the edit screen saves it.
	 *
	 * @since x.x.x
	 *
	 * @param int $rule_id    Redirect rule ID.
	 * @param int $menu_order New order.
	 */
	private function set_order( $rule_id, $menu_order ) {
		wp_update_post(
			array(
				'ID'         => $rule_id,
				'menu_order' => $menu_order,
			)
		);
	}

	/**
	 * When several rules match, the one with the lowest Order wins, whatever
	 * kind of rule it is.
	 *
	 * @since x.x.x
	 */
	public function test_lowest_order_wins_among_matching_rules() {
		$exact    = srm_create_redirect( '/promo/summer', '/exact', 302, false, 'publish', 5 );
		$wildcard = srm_create_redirect( '/promo*', '/wildcard', 302, false, 'publish', 1 );

		$this->assertSame( '/wildcard', $this->redirect_for( '/promo/summer' ), 'The wildcard has the lower Order, so it must win over the exact rule.' );

		$this->set_order( $exact, 0 );
		$this->set_order( $wildcard, 3 );

		$this->assertSame( '/exact', $this->redirect_for( '/promo/summer' ), 'After reordering, the exact rule must win.' );
	}

	/**
	 * Matching rules with the same Order are tried oldest first.
	 *
	 * @since x.x.x
	 */
	public function test_equal_order_falls_back_to_oldest_rule() {
		srm_create_redirect( '/sale*', '/first', 302, false, 'publish', 0 );
		srm_create_redirect( '/sale/shoes', '/second', 302, false, 'publish', 0 );

		$this->assertSame( '/first', $this->redirect_for( '/sale/shoes' ) );
	}

	/**
	 * Only published rules redirect.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_unpublished_statuses
	 *
	 * @param string $status Post status the rule is saved with.
	 */
	public function test_unpublished_rules_do_not_redirect( $status ) {
		srm_create_redirect( '/unpublished', '/gone-somewhere', 302, false, $status );

		$this->assertNull( $this->redirect_for( '/unpublished' ) );
	}

	/**
	 * Statuses a redirect rule can have besides publish.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_unpublished_statuses() {
		return array(
			'draft'   => array( 'draft' ),
			'pending' => array( 'pending' ),
			'private' => array( 'private' ),
		);
	}

	/**
	 * A rule moved to the trash stops redirecting straight away.
	 *
	 * @since x.x.x
	 */
	public function test_trashed_rule_stops_redirecting() {
		$rule_id = srm_create_redirect( '/to-trash', '/somewhere' );
		$this->assertSame( '/somewhere', $this->redirect_for( '/to-trash' ) );

		wp_trash_post( $rule_id );

		$this->assertNull( $this->redirect_for( '/to-trash' ) );
	}

	/**
	 * Rules past the srm_max_redirects cap (by Order) never redirect, and
	 * raising the cap brings them back.
	 *
	 * @since x.x.x
	 */
	public function test_rules_past_the_max_are_ignored_until_the_cap_is_raised() {
		$max = static function () {
			return 2;
		};
		add_filter( 'srm_max_redirects', $max );

		srm_create_redirect( '/cap-one', '/one', 302, false, 'publish', 0 );
		srm_create_redirect( '/cap-two', '/two', 302, false, 'publish', 1 );
		srm_create_redirect( '/cap-three', '/three', 302, false, 'publish', 2 );

		$this->assertSame( '/two', $this->redirect_for( '/cap-two' ) );
		$this->assertNull( $this->redirect_for( '/cap-three' ), 'The third rule is past the cap of 2.' );
		$this->assertTrue( srm_max_redirects_reached() );

		remove_filter( 'srm_max_redirects', $max );

		$this->assertSame( '/three', $this->redirect_for( '/cap-three' ), 'With the default cap the third rule applies.' );
		$this->assertFalse( srm_max_redirects_reached() );
	}

	/**
	 * With srm_redirect_only_on_404 on, only requests that would 404 are
	 * redirected.
	 *
	 * @since x.x.x
	 */
	public function test_only_on_404_mode_leaves_existing_pages_alone() {
		add_filter( 'srm_redirect_only_on_404', '__return_true' );
		srm_create_redirect( '/maybe-missing', '/fallback' );

		$this->assertNull( $this->redirect_for( '/maybe-missing' ), 'A request that is not a 404 must not be redirected.' );

		$GLOBALS['wp_query']->set_404();

		$this->assertSame( '/fallback', $this->redirect_for( '/maybe-missing' ) );
	}

	/**
	 * A rule whose Redirect From has a query string matches that query only,
	 * and the query is not forwarded again.
	 *
	 * @since x.x.x
	 */
	public function test_rule_with_query_string_matches_that_query_only() {
		srm_create_redirect( '/page?ref=x', '/landing' );

		$this->assertSame( '/landing', $this->redirect_for( '/page?ref=x' ) );
		$this->assertNull( $this->redirect_for( '/page' ) );
		$this->assertNull( $this->redirect_for( '/page?ref=y' ) );
	}

	/**
	 * The request's query string is not appended to a destination that
	 * already has one.
	 *
	 * @since x.x.x
	 */
	public function test_query_string_is_not_appended_to_destination_with_query() {
		srm_create_redirect( '/campaign', '/landing?utm=1' );

		$this->assertSame( '/landing?utm=1', $this->redirect_for( '/campaign?ref=abc' ) );
	}

	/**
	 * A regex Redirect From saved without a leading slash, as the edit screen
	 * stores it, matches with and without a trailing slash.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_regex_without_leading_slash
	 *
	 * @param string $from      Regex as entered.
	 * @param string $to        Redirect To as entered.
	 * @param string $requested Requested path.
	 * @param string $expected  Expected destination.
	 */
	public function test_regex_without_leading_slash_matches( $from, $to, $requested, $expected ) {
		srm_create_redirect( $from, $to, 302, true, 'publish', 0, '', 1, true );

		$this->assertSame( $from, get_post_meta( srm_get_redirects()[0]['ID'], '_redirect_rule_from', true ), 'The regex must be stored as entered.' );
		$this->assertSame( $expected, $this->redirect_for( $requested ) );
	}

	/**
	 * Regex rules without a leading slash (issue #269).
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_regex_without_leading_slash() {
		return array(
			'no trailing slash'                   => array( 'blog/(.*)', 'hello-world', '/blog/1', '/hello-world' ),
			'trailing slash, request without one' => array( 'blog-3/(.*)/', 'hello-world/', '/blog-3/1', '/hello-world/' ),
			'trailing slash, request with one'    => array( 'blog-3/(.*)/', 'hello-world/', '/blog-3/1/', '/hello-world/' ),
		);
	}
}
