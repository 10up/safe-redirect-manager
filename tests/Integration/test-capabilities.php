<?php
/**
 * Tests who can manage redirect rules.
 *
 * @package safe-redirect-manager
 */

/**
 * The capability that guards redirect rules.
 *
 * @since x.x.x
 */
class SRM_Test_Capabilities extends WP_UnitTestCase {

	/**
	 * Registers the post type again so a test's srm_restrict_to_capability
	 * filter doesn't outlive it.
	 *
	 * @since x.x.x
	 */
	public function tear_down() {
		parent::tear_down();

		SRM_Post_Type::factory()->action_register_post_types();
	}

	/**
	 * Whether a user can edit, publish and delete a redirect rule.
	 *
	 * @since x.x.x
	 *
	 * @param int $user_id User ID.
	 * @param int $rule_id Redirect rule ID.
	 * @return bool[] Keyed by action.
	 */
	private function rule_caps( $user_id, $rule_id ) {
		$caps = get_post_type_object( 'redirect_rule' )->cap;

		return array(
			'create'  => user_can( $user_id, $caps->create_posts ),
			'edit'    => user_can( $user_id, 'edit_post', $rule_id ),
			'publish' => user_can( $user_id, $caps->publish_posts ),
			'delete'  => user_can( $user_id, 'delete_post', $rule_id ),
		);
	}

	/**
	 * Administrators can manage redirect rules.
	 *
	 * @since x.x.x
	 */
	public function test_administrator_can_manage_rules() {
		$admin_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$rule_id  = srm_create_redirect( '/caps', '/elsewhere' );

		$this->assertSame(
			array(
				'create'  => true,
				'edit'    => true,
				'publish' => true,
				'delete'  => true,
			),
			$this->rule_caps( $admin_id, $rule_id )
		);
	}

	/**
	 * Other roles cannot create, edit, publish or delete redirect rules.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_other_roles
	 *
	 * @param string $role Role name.
	 */
	public function test_other_roles_cannot_manage_rules( $role ) {
		$user_id = self::factory()->user->create( array( 'role' => $role ) );
		$rule_id = srm_create_redirect( '/caps', '/elsewhere' );

		$this->assertSame(
			array(
				'create'  => false,
				'edit'    => false,
				'publish' => false,
				'delete'  => false,
			),
			$this->rule_caps( $user_id, $rule_id )
		);
	}

	/**
	 * Roles below administrator.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_other_roles() {
		return array(
			'editor'      => array( 'editor' ),
			'author'      => array( 'author' ),
			'contributor' => array( 'contributor' ),
			'subscriber'  => array( 'subscriber' ),
		);
	}

	/**
	 * The srm_restrict_to_capability filter decides which capability
	 * manages redirect rules.
	 *
	 * @since x.x.x
	 */
	public function test_restrict_to_capability_filter_changes_who_can_manage_rules() {
		$editor_id = self::factory()->user->create( array( 'role' => 'editor' ) );
		$author_id = self::factory()->user->create( array( 'role' => 'author' ) );
		$rule_id   = srm_create_redirect( '/caps', '/elsewhere' );

		add_filter(
			'srm_restrict_to_capability',
			static function () {
				return 'edit_others_posts';
			}
		);
		SRM_Post_Type::factory()->action_register_post_types();

		$this->assertTrue( user_can( $editor_id, 'edit_post', $rule_id ), 'Editors have edit_others_posts.' );
		$this->assertFalse( user_can( $author_id, 'edit_post', $rule_id ), 'Authors do not have edit_others_posts.' );
	}
}
