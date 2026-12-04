# Release Notes

## [v2.3.0](https://github.com/mivaprofsrvcs/laravel-lumis/compare/2.2.0...2.3.0) - 2026-12-04

- feat: SSL certificate verification is now on by default. `config/miva.php` defaults `verify_ssl` to `true` when `MM_API_VERIFY_SSL` is unset, a connection without `verify_ssl` verifies, and `lumis:install` prints `MM_API_VERIFY_SSL=true`. Apps with a published `config/miva.php` and `MM_API_VERIFY_SSL` set keep their current behavior; set it to `false` only for a local dev store with a self-signed certificate
- build: raise the PHPStan dev floor to `^2.4.0`

## [v2.2.0](https://github.com/mivaprofsrvcs/laravel-lumis/compare/2.1.0...2.2.0) - 2026-12-03

- fix: register the raw `pdeans\Miva\Api\Client` binding with the deferred `MivaApiServiceProvider`, so it resolves before `ApiClientService` has been used
- fix: keep HTTP Basic auth when the store username or password is `"0"`
- fix: treat filter lists with gaps in their keys (for example after `array_filter`) as lists instead of sending a filter named after the key
- fix: `lumis:install` reports when `config/miva.php` already exists instead of claiming it was published
- feat: pass the `timestamp` connection option through to the Miva client
- feat: default Guzzle's request `timeout` to 300 seconds, or to the Miva `timeout` plus 60 seconds when that is longer, unless `http_client` sets one, so a stalled store can't hang a worker indefinitely
- fix: require `pdeans/miva-api` `^3.1.1`, so a request that fails (for example on a connection error) no longer leaves its queued functions on the shared connection to be sent with the next caller's request; also brings Guzzle 8 support and the Guzzle security floor
- docs: correct the `range` example to `Operations=1-100` and document `timeout`, `timestamp`, and the Guzzle timeout in `config/miva.php`
- build: test PHP 8.3, 8.4, and 8.5 on Laravel 12 and 13 with lowest and highest dependencies; bump `actions/checkout` to v6 and `actions/cache` to v5; raise dev dependency floors
- chore: `CLAUDE.md` imports `AGENTS.md` instead of duplicating it

## [v2.1.0](https://github.com/mivaprofsrvcs/laravel-lumis/compare/2.0.0...2.1.0) - 2026-06-09

- feat: add Laravel 13 support (`illuminate/support: ^13.0`)
- build: widen `orchestra/testbench` to `^10.8|^11.0` so the suite runs against Laravel 12 and 13

## [v2.0.0](https://github.com/mivaprofsrvcs/laravel-lumis/compare/1.0.0...2.0.0) - 2025-12-12

- chore: bump `pdeans/miva-api` dependency to `^3.0` and expose new client options (`timeout`, `binary_encoding`, `range`, `ssh_auth`, `http_client`)
- docs: add configuration guidance for new Miva client options and update `README.md`
- tests: expand coverage for invalid connections, client swapping via facade, install command output, and `StoreService` path normalization
- build: align PHPStan/Pint annotations and linting fixes for new client surface
- build: add Pint/PHPStan tooling

## v1.0.0 - 2025-11-07

- feat: initial Lumis for Laravel release with Miva API/Store managers, service providers, and facades
- feat: add `ApiClientService::listLoadQuery()` helpers for filters, sorting, count/offset, and on-demand columns
- feat: publishable `config/miva.php` with env-driven connection settings and `verify_ssl` support
- feat: add `lumis:install` console command with next steps and `.env` guidance
- build: add Pest test suite and GitHub Actions workflow
