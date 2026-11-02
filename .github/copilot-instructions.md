# GitHub Copilot Instructions

Use [PROJECT_CONTEXT.md](../PROJECT_CONTEXT.md) as the first reference for the current project structure and feature status. Confirm implementation details in the relevant source files when needed.

## Working principles

- Understand the request and its scope before changing code.
- Prefer the simplest effective solution and reuse existing implementations, components, and helpers.
- Do not recreate working features or make unrelated refactors, optimizations, or design changes.
- Explore only files relevant to the task. Avoid rereading project-wide documentation or code already described in `PROJECT_CONTEXT.md` unless verification requires it.
- Follow existing Laravel, Blade, CSS, and JavaScript conventions and preserve compatibility with current behavior.
- Do not change project structure, dependencies, configuration, database schema, or unrelated features without a clear need and explicit authorization.
- Do not remove or replace existing behavior without checking its impact.
- Do not commit or push unless explicitly requested.
- If essential information is missing or requirements are ambiguous, ask for clarification before making assumptions or expanding the task scope.
- When completing a significant feature or changing the application architecture, update the relevant sections of `PROJECT_CONTEXT.md` to reflect the verified current state. Do not update unrelated sections. Keep the documentation concise and avoid duplicating source code details.

## Development

- Follow the Laravel patterns already used in this application.
- Use Blade for server-rendered pages, the existing CSS and JavaScript for customer UI, and Eloquent for database-backed features where appropriate.
- Keep code maintainable, focused, and non-duplicative. Do not introduce a frontend framework or package without approval.
- Treat `PROJECT_CONTEXT.md` as a factual starting point, not a substitute for checking current code when implementing a change.

## Security

- Consider the OWASP Top 10 and use OWASP ASVS Level 2 as a risk-adjusted verification reference; do not imply certification.
- Apply server-side validation, authentication and authorization where required, CSRF protection, output escaping/XSS prevention, and parameterized database access.
- Never trust prices, stock, quantities, or transaction data supplied by the browser; verify them on the server before any future order or payment operation.
- Keep credentials and sensitive configuration in environment-based secrets; never expose or commit them.
- Verify payment events server-side before treating a payment as successful.
- Add relevant security tests for features that handle authentication, authorization, orders, payments, or other sensitive data.

## Verification and reporting

- Run the narrowest relevant tests and checks for the change. Use Pint for changed PHP files, `node --check` for changed JavaScript, and `git diff --check`.
- Do not claim a check passed unless it was actually run.
- Stop when the requested criteria are met and verified.
- Report changed files, a brief summary, verification results, and any remaining risks concisely.
