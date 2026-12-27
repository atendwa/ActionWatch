---
title: Releasing
summary: How a change reaches the applications that use it.
kind: reference
---

1. A branch from `develop`, and a pull request to it. CI runs the tests with a coverage minimum of 95 %, the checks of `composer quality`, and PHP
   Insights with a minimum of 90.
2. Write what changed under `Unreleased` in `CHANGELOG.md`. Another name for the same action is a **major** change: its old figures no longer add up
   with the new ones.
3. When it is time to release, rename `Unreleased` to `[2.1.0] - 2027-01-31`, with the right version and date, and merge `develop` into `main`.
   `.github/workflows/release.yml` then makes the tag `v2.1.0` and a release with that section as its text. Packagist takes the version from the tag.

Merging without a new version in the changelog releases nothing. Nothing but `develop` goes into `main`.

The tests run on Laravel 13 with PHP 8.4, and on Laravel 12 with PHP 8.3. Pest 5 does not install next to Laravel 12, so `tests.yml` takes Pest 4 there.

`.gitattributes` leaves out tests, tools and this book. A new file at the top must be added there, or it ends up in every `vendor` folder.

## Where to continue

- Queued jobs are not measured by themselves. Pulse shows slow jobs already; inside a job, use `measure`.
- The figures are added up by the database each time the page opens. With millions of rows, lower the days they are kept or the sample.
