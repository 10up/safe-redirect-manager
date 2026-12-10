/**
 * ESLint flat config. Extends the `@wordpress/scripts` default config.
 */

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/scripts/config/eslint.config.cjs';

export default [
	{
		ignores: [
			'artifacts/**',
			'docs-built/**',
			'node_modules/**',
			'release/**',
			'vendor/**',
		],
	},
	...defaultConfig,
	{
		files: [ 'assets/js/**/*.js' ],
		languageOptions: {
			globals: {
				FileReader: 'readonly',
				jQuery: 'readonly',
				// wp-admin/js/inline-edit-post.js, loaded on the redirect list screen.
				inlineEditPost: 'readonly',
				// Localized by the plugin with wp_localize_script().
				redirectValidation: 'readonly',
			},
		},
	},
];
