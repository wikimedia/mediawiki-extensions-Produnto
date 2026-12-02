'use strict';

const { defineConfig, globalIgnores } = require( 'eslint/config' );
const wikimedia = require( 'eslint-config-wikimedia/flat' );

// Directories with their own config, which other configs don't apply to.
// These were directories with `"root": true` in .eslintrc.json.
const rootDirs = {
	resources: [ 'resources/**' ],
	qunit: [ 'tests/qunit/**' ],
	jest: [ 'tests/jest/**' ]
};

module.exports = defineConfig( [
	globalIgnores( [ 'vendor/**', 'node_modules/**' ] ),

	// Gruntfile.js, etc.
	{
		ignores: Object.values( rootDirs ).flat(),
		extends: [ wikimedia( 'server' ) ]
	},

	// Code which runs in MediaWiki
	{
		files: rootDirs.resources,
		extends: [ wikimedia( 'client', 'jquery', 'mediawiki' ) ],
		rules: {
			'vue/singleline-html-element-content-newline': 'off',
			'vue/multiline-html-element-content-newline': 'off',
			'comma-dangle': 'off',
			'computed-property-spacing': 'off',
			'no-multiple-empty-lines': 'off'
		}
	},

	// Tests
	{
		files: rootDirs.qunit,
		extends: [ wikimedia( 'mediawiki/qunit' ) ],
		rules: {
			'comma-dangle': 'off',
			'computed-property-spacing': 'off',
			'no-multiple-empty-lines': 'off'
		}
	},
	{
		files: rootDirs.jest,
		extends: [ wikimedia( 'jest' ) ]
	}
] );
