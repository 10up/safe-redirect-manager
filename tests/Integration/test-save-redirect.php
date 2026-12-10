<?php
/**
 * Tests saving a redirect rule from its edit screen.
 *
 * @package safe-redirect-manager
 */

/**
 * SRM_Post_Type::action_save_post() with the edit screen's form fields.
 *
 * @since x.x.x
 */
class SRM_Test_Save_Redirect extends WP_UnitTestCase {

	/**
	 * Logs in an administrator.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Clears the form fields a test posted.
	 *
	 * @since x.x.x
	 */
	public function tear_down() {
		$_POST = array();

		parent::tear_down();
	}

	/**
	 * Saves a rule the way the edit screen submits it.
	 *
	 * @since x.x.x
	 *
	 * @param int   $rule_id Redirect rule ID.
	 * @param array $fields  Form fields, unslashed.
	 * @param bool  $nonce   Whether to send the edit screen's nonce.
	 */
	private function save_from_edit_screen( $rule_id, $fields, $nonce = true ) {
		$_POST = wp_slash( $fields );
		if ( $nonce ) {
			$_POST['srm_redirect_nonce'] = wp_create_nonce( 'srm-save-redirect-meta' );
		}

		wp_update_post(
			array(
				'ID'          => $rule_id,
				'post_status' => 'publish',
			)
		);
	}

	/**
	 * Creates an empty redirect rule post, as "Create Redirect Rule" does.
	 *
	 * @since x.x.x
	 *
	 * @return int
	 */
	private function new_rule() {
		return self::factory()->post->create(
			array(
				'post_type'   => 'redirect_rule',
				'post_status' => 'draft',
			)
		);
	}

	/**
	 * The edit screen stores each field sanitized.
	 *
	 * @since x.x.x
	 */
	public function test_edit_screen_stores_sanitized_fields() {
		$rule_id = $this->new_rule();

		$this->save_from_edit_screen(
			$rule_id,
			array(
				'srm_redirect_rule_from'        => ' old-page ',
				'srm_redirect_rule_to'          => 'new-page',
				'srm_redirect_rule_status_code' => '301abc',
				'srm_redirect_rule_message'     => "Gone\n<b>for good</b>",
				'srm_redirect_rule_notes'       => '<script>x</script>Moved in the redesign',
				'srm_force_https'               => '1',
			)
		);

		$this->assertSame( '/old-page', get_post_meta( $rule_id, '_redirect_rule_from', true ) );
		$this->assertSame( '/new-page', get_post_meta( $rule_id, '_redirect_rule_to', true ) );
		$this->assertSame( '301', get_post_meta( $rule_id, '_redirect_rule_status_code', true ) );
		$this->assertSame( 'Gone for good', get_post_meta( $rule_id, '_redirect_rule_message', true ) );
		$this->assertSame( 'Moved in the redesign', get_post_meta( $rule_id, '_redirect_rule_notes', true ) );
		$this->assertTrue( (bool) get_post_meta( $rule_id, '_force_https', true ) );
		$this->assertSame( '/new-page', srm_match_redirect( '/old-page' )['redirect_to'] );
	}

	/**
	 * A regex Redirect From is stored as entered; without the regex box it is
	 * stored as a path from the site root.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_regex_box
	 *
	 * @param bool   $regex    Whether the regex box is ticked.
	 * @param string $expected Stored Redirect From.
	 */
	public function test_regex_box_decides_how_redirect_from_is_stored( $regex, $expected ) {
		$rule_id = $this->new_rule();
		$fields  = array(
			'srm_redirect_rule_from'        => '^blog/(.*)$',
			'srm_redirect_rule_to'          => '/news/$1',
			'srm_redirect_rule_status_code' => '301',
		);
		if ( $regex ) {
			$fields['srm_redirect_rule_from_regex'] = '1';
		}

		$this->save_from_edit_screen( $rule_id, $fields );

		$this->assertSame( $expected, get_post_meta( $rule_id, '_redirect_rule_from', true ) );
		$this->assertSame( $regex, (bool) get_post_meta( $rule_id, '_redirect_rule_from_regex', true ) );
	}

	/**
	 * Regex box states and the Redirect From they store.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_regex_box() {
		return array(
			'regex'     => array( true, '^blog/(.*)$' ),
			'not regex' => array( false, '/^blog/(.*)$' ),
		);
	}

	/**
	 * Unticked boxes and emptied fields remove what was stored before.
	 *
	 * @since x.x.x
	 */
	public function test_unticked_boxes_and_empty_fields_are_cleared() {
		$rule_id = srm_create_redirect( '^old/(.*)$', '/new/$1', 403, true, 'publish', 0, 'Old note', 1, true );
		update_post_meta( $rule_id, '_force_https', true );
		update_post_meta( $rule_id, '_redirect_rule_message', 'No access' );

		$this->save_from_edit_screen(
			$rule_id,
			array(
				'srm_redirect_rule_from'        => '/old-path',
				'srm_redirect_rule_to'          => '/new-path',
				'srm_redirect_rule_status_code' => '302',
			)
		);

		$this->assertSame( '/old-path', get_post_meta( $rule_id, '_redirect_rule_from', true ) );
		foreach ( array( '_redirect_rule_from_regex', '_force_https', '_redirect_rule_message', '_redirect_rule_notes' ) as $key ) {
			$this->assertFalse( metadata_exists( 'post', $rule_id, $key ), "{$key} must be removed when its field is empty." );
		}
	}

	/**
	 * Without the edit screen's nonce the form fields are ignored.
	 *
	 * @since x.x.x
	 */
	public function test_fields_without_nonce_are_ignored() {
		$rule_id = srm_create_redirect( '/kept', '/kept-target' );

		$this->save_from_edit_screen(
			$rule_id,
			array(
				'srm_redirect_rule_from'        => '/changed',
				'srm_redirect_rule_to'          => '/changed-target',
				'srm_redirect_rule_status_code' => '301',
			),
			false
		);

		$this->assertSame( '/kept', get_post_meta( $rule_id, '_redirect_rule_from', true ) );
		$this->assertSame( '/kept-target', get_post_meta( $rule_id, '_redirect_rule_to', true ) );
		$this->assertSame( '/kept-target', srm_match_redirect( '/kept' )['redirect_to'] );
	}
}
