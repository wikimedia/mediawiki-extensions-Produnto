Package manager for Scribunto and Gadgets

## Testing

PHP tests and lint, can be run with:

```bash
composer test
composer phan
```

Run PHPUnit tests from the MediaWiki core directory:

```bash
php vendor/bin/phpunit extensions/Produnto/tests/phpunit
```

JavaScript lint and tests, from this directory:

```bash
npm test
```
or for specific tests

```bash
npm run test:lint  # eslint, stylelint, banana
npm run test:jest
```

QUnit tests (`tests/qunit/`) cover `Client.js` and `compareVersions.js`. They run in the
browser via `Special:JavaScriptTest`.

Jest tests (`tests/jest/`) are configured in `tests/jest/jest.setup.js` and
`jest.config.js`. See [Vue.js/Testing](https://www.mediawiki.org/wiki/Vue.js/Testing) and [Jest](https://www.mediawiki.org/wiki/Jest) documentation pages on Mediawiki.org.
