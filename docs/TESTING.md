# Testing

## Local commands

```powershell
php artisan test
vendor\bin\pint --test
npm.cmd run build
composer validate --strict
```

## Test layers

- Unit tests for calculations and domain rules.
- Feature tests for routes, validation and authorization.
- Livewire tests for component actions.
- Integration tests for payment providers and workflows.
- Regression tests for fixed defects.

## Stage 1-2 baseline

Public and protected routes, health endpoint, academy defaults and the
responsive public shell are covered by `tests/Feature/FoundationTest.php`.

Verified on 2026-12-11:

- `php artisan test`: 6 passed, 11 assertions.
- `npm.cmd run build`: passed.
- `composer validate --strict`: passed.
- `vendor\bin\pint --test`: passed.
- `git diff --check`: passed.
