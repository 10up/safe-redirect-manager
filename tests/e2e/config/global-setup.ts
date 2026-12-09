/**
 * Runs once before the E2E suite.
 *
 * Logs in as admin and saves the storage state every spec reuses, then resets
 * the site to a known state. Each test starts without redirect rules.
 */

/**
 * External dependencies
 */
import { request } from '@playwright/test';
import type { FullConfig } from '@playwright/test';

/**
 * WordPress dependencies
 */
import { RequestUtils } from '@wordpress/e2e-test-utils-playwright';

/**
 * Internal dependencies
 */
import { wpCli } from '../utils/helpers';

async function globalSetup( config: FullConfig ) {
	const { storageState, baseURL } = config.projects[ 0 ].use;
	const storageStatePath =
		typeof storageState === 'string' ? storageState : undefined;

	const requestContext = await request.newContext( { baseURL } );
	const requestUtils = new RequestUtils( requestContext, {
		storageStatePath,
	} );

	// Authenticate and save the storageState to disk.
	await requestUtils.setupRest();

	await requestUtils.resetPreferences();

	/*
	 * The specs request paths such as /first-blog/, which only reach the
	 * plugin's matcher as a path with pretty permalinks. permalink_structure
	 * isn't in /wp/v2/settings, so set it with WP-CLI.
	 */
	wpCli( [ 'rewrite', 'structure', '/%postname%/' ] );

	await requestContext.dispose();
}

export default globalSetup;
