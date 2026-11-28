# Keeping the Test Suite Green

- Before each commit, run the tests affected by the change: `php artisan test --compact tests/Feature/SomeTest.php` or `--filter=testName`. They must pass.
- Before pushing, or when a feature is finished, run the whole suite with `composer test:fast` (parallel, Xdebug off). It must end with zero failures and zero errors.
- CI runs the whole suite on every push. If a CI run fails, fix it before starting new work.
- Never commit tests you know are failing. Fix the code or the test, and state which one changed and why.
- Never delete or empty a test directory listed in `phpunit.xml`. If the last test in a directory is removed, keep a `.gitkeep` file there so the directory still exists.
- A skipped test must be explained by configuration (e.g. `skipUnlessFortifyHas()` while Fortify registration is disabled). Never add a skip to hide a failure.
- When behaviour changes, update the existing tests in the same commit. Do not delete tests without approval.
