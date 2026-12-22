<?php
/**
 * Tests how the admin CSV import turns rows into redirect rules.
 *
 * @package safe-redirect-manager
 */

/**
 * SRM_Import::import_rows().
 *
 * @since x.x.x
 */
class SRM_Test_Import extends WP_UnitTestCase {

	/**
	 * Sets an administrator as the importing user.
	 *
	 * @since x.x.x
	 */
	public function set_up() {
		parent::set_up();

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Builds a CSV row in the export column order from the given fields.
	 *
	 * @since x.x.x
	 *
	 * @param array $fields Values keyed by export field; missing fields are empty.
	 * @return string
	 */
	private function csv_row( $fields ) {
		$row = array();
		foreach ( srm_get_export_fields() as $field ) {
			$row[] = '"' . str_replace( '"', '""', (string) ( $fields[ $field ] ?? '' ) ) . '"';
		}

		return implode( ',', $row );
	}

	/**
	 * Imports rows with the export header.
	 *
	 * @since x.x.x
	 *
	 * @param string[] $rows CSV rows.
	 * @return array Created and skipped counts.
	 */
	private function import( $rows ) {
		return SRM_Import::factory()->import_rows( srm_get_export_fields(), $rows );
	}

	/**
	 * Returns the rule stored for a Redirect From, in any status.
	 *
	 * @since x.x.x
	 *
	 * @param string $from Redirect From.
	 * @return int Rule ID, or 0.
	 */
	private function rule_id( $from ) {
		$ids = get_posts(
			array(
				'post_type'   => 'redirect_rule',
				'post_status' => 'any',
				'fields'      => 'ids',
				'meta_key'    => '_redirect_rule_from', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $from, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Rows that can't become a rule are counted as skipped and not saved.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_rows_that_cannot_become_a_rule
	 *
	 * @param string $row CSV row.
	 */
	public function test_rows_that_cannot_become_a_rule_are_skipped( $row ) {
		$this->assertSame(
			array(
				'created' => 0,
				'skipped' => 1,
			),
			$this->import( array( $row ) )
		);
		$this->assertSame( 0, $this->rule_id( '/bad-row' ) );
	}

	/**
	 * Rows the importer must skip.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_rows_that_cannot_become_a_rule() {
		return array(
			'no redirect from'              => array( $this->csv_row( array( 'redirect_to' => '/somewhere', 'status_code' => 301 ) ) ),
			'redirect without a destination' => array( $this->csv_row( array( 'redirect_from' => '/bad-row', 'status_code' => 301 ) ) ),
			'unknown status code'           => array( $this->csv_row( array( 'redirect_from' => '/bad-row', 'redirect_to' => '/somewhere', 'status_code' => 999 ) ) ),
			'wrong number of columns'       => array( '"/bad-row","/somewhere"' ),
		);
	}

	/**
	 * A 403, 404 or 410 rule imports without a destination and keeps its
	 * message.
	 *
	 * @since x.x.x
	 */
	public function test_error_status_rule_imports_without_destination() {
		$counts = $this->import(
			array(
				$this->csv_row(
					array(
						'redirect_from' => '/retired',
						'status_code'   => 410,
						'message'       => 'This page has been retired.',
					)
				),
			)
		);

		$rule_id = $this->rule_id( '/retired' );
		$this->assertSame( 1, $counts['created'] );
		$this->assertSame( '410', get_post_meta( $rule_id, '_redirect_rule_status_code', true ) );
		$this->assertFalse( metadata_exists( 'post', $rule_id, '_redirect_rule_to' ), 'A 410 rule has no destination.' );
		$this->assertSame( 'This page has been retired.', get_post_meta( $rule_id, '_redirect_rule_message', true ) );
	}

	/**
	 * Only publish, draft, pending and private are imported as given; any
	 * other status becomes publish.
	 *
	 * @since x.x.x
	 *
	 * @dataProvider data_post_statuses
	 *
	 * @param string $status   Status in the CSV.
	 * @param string $expected Status the rule gets.
	 */
	public function test_post_status_is_limited_to_known_statuses( $status, $expected ) {
		$this->import(
			array(
				$this->csv_row(
					array(
						'redirect_from' => '/status-row',
						'redirect_to'   => '/somewhere',
						'status_code'   => 301,
						'post_status'   => $status,
					)
				),
			)
		);

		$this->assertSame( $expected, get_post_status( $this->rule_id( '/status-row' ) ) );
	}

	/**
	 * Statuses in the CSV and what the rule gets.
	 *
	 * @since x.x.x
	 *
	 * @return array
	 */
	public function data_post_statuses() {
		return array(
			'draft kept'         => array( 'draft', 'draft' ),
			'private kept'       => array( 'private', 'private' ),
			'trash becomes live' => array( 'trash', 'publish' ),
			'empty becomes live' => array( '', 'publish' ),
		);
	}

	/**
	 * Force https, the regex flag and the regex source are imported as given.
	 *
	 * @since x.x.x
	 */
	public function test_force_https_and_regex_source_are_imported() {
		$this->import(
			array(
				$this->csv_row(
					array(
						'redirect_from' => '^blog/(.*)$',
						'redirect_to'   => '/news/$1',
						'status_code'   => 301,
						'enable_regex'  => 1,
						'force_https'   => 1,
					)
				),
			)
		);

		$rule_id = $this->rule_id( '^blog/(.*)$' );
		$this->assertNotSame( 0, $rule_id, 'The regex source is stored as entered.' );
		$this->assertTrue( (bool) get_post_meta( $rule_id, '_redirect_rule_from_regex', true ) );
		$this->assertTrue( (bool) get_post_meta( $rule_id, '_force_https', true ) );
	}

	/**
	 * Once the rule cap is reached, the remaining rows are skipped.
	 *
	 * @since x.x.x
	 */
	public function test_rows_past_the_max_are_skipped() {
		add_filter(
			'srm_max_redirects',
			static function () {
				return 2;
			}
		);
		srm_create_redirect( '/existing', '/somewhere' );

		$counts = $this->import(
			array(
				$this->csv_row( array( 'redirect_from' => '/fits', 'redirect_to' => '/a', 'status_code' => 301 ) ),
				$this->csv_row( array( 'redirect_from' => '/past-max', 'redirect_to' => '/b', 'status_code' => 301 ) ),
			)
		);

		$this->assertSame(
			array(
				'created' => 1,
				'skipped' => 1,
			),
			$counts
		);
		$this->assertSame( 0, $this->rule_id( '/past-max' ) );
	}
}
