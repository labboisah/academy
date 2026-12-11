# KernelBridge Academy Portal - Agent Instructions

1. Read this file, `README.md`, and relevant `docs/` before changes.
2. Inspect repository and Git status. Preserve working code.
3. Use a modular monolith. Keep business rules in domain Actions/Services,
   authorization in policies and permissions, and UI interactions in Livewire.
4. Use verified installed versions and Laravel conventions.
5. Use MySQL-compatible migrations, foreign keys, indexes, transactions and
   `DECIMAL(15,2)` for money. Never use floating-point financial calculations.
6. Validate input and authorize every protected operation server-side.
7. Use after-commit events for cross-domain workflows and idempotent callbacks.
8. Build accessible Tailwind/Flux interfaces with loading, empty and error states.
9. Add positive, negative, authorization and boundary tests with features.
10. Never claim a check succeeded unless it was run.
11. Never commit `.env`, secrets or unnecessary personal data.
12. Record scope decisions in `docs/DECISIONS.md` and stage results in
    `docs/IMPLEMENTATION_LOG.md`.

## Quality gates

- `composer validate --strict`
- `vendor/bin/pint --test`
- `php artisan test`
- `npm run build`
- `git diff --stat && git diff --check`
