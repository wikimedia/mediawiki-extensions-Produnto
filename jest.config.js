'use strict';

module.exports = {
	clearMocks: true,
	moduleFileExtensions: [ 'js', 'json', 'vue' ],
	moduleNameMapper: {
		'codex.js$': '@wikimedia/codex'
	},
	setupFiles: [ './tests/jest/jest.setup.js' ],
	testEnvironment: 'jsdom',
	testEnvironmentOptions: {
		customExportConditions: [ 'node', 'node-addons' ]
	},
	testMatch: [ '<rootDir>/tests/jest/**/*.test.js' ],
	transform: {
		'^.+\\.vue$': '@vue/vue3-jest'
	}
};
