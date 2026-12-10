/**
 * WordPress dependencies
 */
import { test, expect } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { createRedirectRule, deleteAllRedirectRules } from '../utils/helpers';

test.describe( 'Admin can login and make sure plugin is activated', () => {
	test.beforeEach( () => {
		deleteAllRedirectRules();
	} );

	test( 'Can see "Safe Redirect Manager" menu item under Tools menu', async ( {
		admin,
		page,
	} ) => {
		await admin.visitAdminPage( 'tools.php' );

		await expect(
			page.locator( '#menu-tools ul.wp-submenu' ).getByRole( 'link', {
				name: 'Safe Redirect Manager',
				exact: true,
			} )
		).toHaveCount( 1 );
	} );

	test( 'Can switch the export format and get a matching download link', async ( {
		admin,
		page,
	} ) => {
		await createRedirectRule( admin, page, {
			from: '/export-test',
			to: '/export-test-2',
			notes: 'export rule note',
		} );
		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );

		// Option values are opaque format keys, never the URLs themselves.
		const format = page.locator( '#srm-export-format' );
		await expect( format.locator( 'option' ) ).toHaveCount( 2 );
		expect(
			await format
				.locator( 'option' )
				.evaluateAll( ( options ) =>
					options.map(
						( option ) => ( option as HTMLOptionElement ).value
					)
				)
		).toEqual( [ 'csv', 'json' ] );

		// The href comes from the localized map, not from the option value.
		const button = page.locator( '#srm-export-btn' );
		await expect( button ).toHaveAttribute( 'href', /export_format=csv/ );
		await expect( button ).toHaveAttribute( 'href', /_wpnonce=/ );

		await format.selectOption( 'json' );

		await expect( button ).toHaveAttribute( 'href', /export_format=json/ );
		await expect( button ).toHaveAttribute( 'href', /_wpnonce=/ );
	} );

	test( 'Exports the rules as CSV and JSON', async ( { admin, page } ) => {
		await createRedirectRule( admin, page, {
			from: '/export-me',
			to: '/exported',
			notes: '=1+2',
		} );
		await admin.visitAdminPage( 'edit.php', 'post_type=redirect_rule' );

		const button = page.locator( '#srm-export-btn' );
		const csv = await page.request.get(
			( await button.getAttribute( 'href' ) ) as string
		);

		expect( csv.status() ).toBe( 200 );
		expect( csv.headers()[ 'content-type' ] ).toContain( 'text/csv' );
		const lines = ( await csv.text() ).trim().split( '\n' );
		expect( lines[ 0 ] ).toBe(
			'ID,redirect_from,redirect_to,status_code,enable_regex,post_status,notes,message,force_https,menu_order'
		);
		expect( lines ).toHaveLength( 2 );
		// Spreadsheet apps read a cell starting with = as a formula, so the
		// export prefixes it with an apostrophe to keep it as text.
		expect( lines[ 1 ] ).toContain(
			",/export-me,/exported,302,,publish,'=1+2,"
		);

		await page.locator( '#srm-export-format' ).selectOption( 'json' );
		const json = await page.request.get(
			( await button.getAttribute( 'href' ) ) as string
		);

		expect( json.status() ).toBe( 200 );
		expect( await json.json() ).toEqual( [
			expect.objectContaining( {
				redirect_from: '/export-me',
				redirect_to: '/exported',
				status_code: 302,
				notes: '=1+2',
			} ),
		] );
	} );
} );
