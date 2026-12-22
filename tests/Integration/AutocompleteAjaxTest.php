<?php
/**
 * Tests the Redirect To suggestions on the edit screen.
 *
 * @package safe-redirect-manager
 */

/**
 * The wp_ajax_srm_autocomplete handler.
 *
 * @since x.x.x
 */
class SRM_Test_Autocomplete_Ajax extends WP_Ajax_UnitTestCase {

	/**
	 * Clears the request arguments a test set.
	 *
	 * @since x.x.x
	 */
	public function tear_down() {
		unset( $_GET['security'], $_GET['term'] );

		parent::tear_down();
	}

	/**
	 * Creates matching content of several kinds and returns the titles the
	 * suggestions contain.
	 *
	 * @since x.x.x
	 *
	 * @return string[]
	 */
	private function suggested_titles() {
		self::factory()->post->create( array( 'post_title' => 'Findme post' ) );
		self::factory()->post->create(
			array(
				'post_title' => 'Findme page',
				'post_type'  => 'page',
			)
		);
		self::factory()->post->create(
			array(
				'post_title'  => 'Findme draft',
				'post_status' => 'draft',
			)
		);
		self::factory()->post->create(
			array(
				'post_title' => 'Findme rule',
				'post_type'  => 'redirect_rule',
			)
		);

		$_GET['security'] = wp_create_nonce( 'srm_autocomplete_nonce' );
		$_GET['term']     = '/findme';

		try {
			$this->_handleAjax( 'srm_autocomplete' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		}

		$titles = wp_list_pluck( (array) json_decode( $this->_last_response, true ), 'post_title' );
		sort( $titles );

		return $titles;
	}

	/**
	 * An administrator gets published content, never other redirect rules.
	 *
	 * @since x.x.x
	 */
	public function test_suggests_published_content_but_not_redirect_rules() {
		$this->_setRole( 'administrator' );

		$this->assertSame( array( 'Findme page', 'Findme post' ), $this->suggested_titles() );
	}

	/**
	 * A user who can't manage redirects gets no suggestions.
	 *
	 * @since x.x.x
	 */
	public function test_user_without_capability_gets_no_suggestions() {
		$this->_setRole( 'editor' );

		$this->assertSame( array(), $this->suggested_titles() );
		$this->assertSame( '[]', $this->_last_response );
	}
}
