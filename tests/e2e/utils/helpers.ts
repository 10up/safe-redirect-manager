/**
 * Helpers shared by the E2E specs.
 */

/**
 * External dependencies
 */
import { execFileSync } from 'child_process';
import { expect } from '@playwright/test';
import type { APIRequestContext, Page } from '@playwright/test';

/**
 * WordPress dependencies
 */
import type { Admin } from '@wordpress/e2e-test-utils-playwright';

/** A redirect rule as the admin form takes it. */
export type RedirectRule = {
	from: string;
	to?: string;
	notes?: string;
	status?: string;
	message?: string;
	forceHttps?: boolean;
};

/**
 * Runs a WP-CLI command in the test environment's cli container.
 *
 * @param args WP-CLI arguments, without the leading `wp`.
 * @return The command's standard output.
 */
export function wpCli( args: string[] ): string {
	return execFileSync(
		'npm',
		[ 'run', '--silent', 'wp-env:test', '--', 'run', 'cli', 'wp', ...args ],
		{ encoding: 'utf8', stdio: [ 'ignore', 'pipe', 'pipe' ] }
	);
}

/**
 * Deletes every redirect rule and the plugin's cached rule list, so each test
 * starts without rules (redirect rules are not in the REST API).
 */
export function deleteAllRedirectRules() {
	wpCli( [
		'eval',
		`foreach ( get_posts( array( 'post_type' => 'redirect_rule', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) { wp_delete_post( $id, true ); } srm_flush_cache();`,
	] );
}

/**
 * Creates a redirect rule through the "Create Redirect Rule" screen.
 *
 * @param admin Admin fixture.
 * @param page  Page fixture.
 * @param rule  The rule to create.
 */
export async function createRedirectRule(
	admin: Admin,
	page: Page,
	rule: RedirectRule
) {
	const {
		from,
		to = '',
		notes = '',
		status = '302',
		message = '',
		forceHttps = false,
	} = rule;

	await admin.visitAdminPage( 'post-new.php', 'post_type=redirect_rule' );

	await page.locator( '#srm_redirect_rule_from' ).fill( from );
	if ( '' !== to ) {
		await page.locator( '#srm_redirect_rule_to' ).fill( to );
	}
	await page
		.locator( '#srm_redirect_rule_status_code' )
		.selectOption( status );
	await page.locator( '#srm_redirect_rule_notes' ).fill( notes );

	if ( forceHttps ) {
		await page.getByRole( 'checkbox', { name: 'Force https' } ).check();
	}

	if ( '' !== message ) {
		await page.locator( '#srm_redirect_rule_message' ).fill( message );
	}

	// Publish stays disabled until the "Redirect From" value is validated.
	await page.getByRole( 'button', { name: 'Publish', exact: true } ).click();
	await expect( page.locator( '#message.updated' ) ).toBeVisible();
}

/**
 * Asserts that a request for the path, with and without a trailing slash,
 * ends up on a URL containing the target.
 *
 * @param page Page fixture.
 * @param from Requested path, without slashes.
 * @param to   Part of the URL the request must end up on.
 */
export async function verifyRedirectRule(
	page: Page,
	from: string,
	to: string
) {
	for ( const path of [ `/${ from }`, `/${ from }/` ] ) {
		await page.goto( path );
		await expect( page ).toHaveURL( ( url ) => url.href.includes( to ) );
	}
}

/**
 * Asserts the status code a request for the path gets, without following
 * redirects.
 *
 * @param request Request fixture.
 * @param from    Requested path, without slashes.
 * @param status  Expected HTTP status code.
 */
export async function verifyStatusCode(
	request: APIRequestContext,
	from: string,
	status: number
) {
	const response = await request.get( `/${ from }`, { maxRedirects: 0 } );
	expect( response.status() ).toBe( status );
}

/**
 * Asserts that the path ends in a wp_die() page showing the message.
 *
 * @param page    Page fixture.
 * @param from    Requested path, without slashes.
 * @param message Message the rule shows.
 */
export async function verifyEndpointDead(
	page: Page,
	from: string,
	message: string
) {
	await page.goto( `/${ from }/` );
	await expect( page.locator( '.wp-die-message' ) ).toContainText( message );
}
