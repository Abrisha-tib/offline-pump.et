# Secure Coding Standard (Project)

This document defines the secure coding standard for this project and the minimum controls expected during development, review, and deployment.

## Baseline Standards

- OWASP Secure Coding Practices
- OWASP Top 10 (focus on access control, authentication, injection, XSS, security misconfiguration, logging/monitoring, and dependency risk)

## Core Security Principles

- Least privilege by default
- Deny by default (explicit allow)
- Validate all inputs and encode outputs
- Encrypt sensitive data at rest
- Ensure tenant isolation for all tenant-scoped data
- Security logging for key events without leaking secrets

## Access Control (RBAC / ABAC)

### RBAC

- Role-based access is enforced using middleware and permission checks.
- All new protected routes must be placed behind:
  - Authentication (`auth`)
  - Correct role/permission middleware

### Tenant Isolation (ABAC-like)

- Tenant context is resolved by middleware (biller code) and used to scope data.
- All tenant-scoped reads/writes must be constrained to the active tenant (`biller_id`).
- Do not introduce raw queries or shared queries that bypass tenant constraints.

## Input Validation and Output Encoding

- Use FormRequests (`FormRequest`) or `$request->validate()` for all state-changing operations.
- Validate:
  - type (string/int/date)
  - format
  - max length
  - allow-list values
  - existence constraints (FKs)
- Output encoding:
  - Use Blade escaped output by default.
  - Avoid rendering untrusted input as raw HTML.

## Preventing Common Web Vulnerabilities

### SQL Injection (SQLi)

- Use Eloquent ORM / Query Builder parameter binding.
- Avoid building SQL strings from user input.
- If raw expressions are unavoidable, keep user input parameterized and validated.

### Cross-Site Scripting (XSS)

- Use Blade escaped output.
- Prefer server-side rendering and avoid injecting user input into scripts.
- Keep Content Security Policy (CSP) aligned with allowed external assets.

### Cross-Site Request Forgery (CSRF)

- Use Laravel CSRF protection on all web form submissions.
- Avoid state changes via GET.

## Authentication, Passwords, and Sessions

- Passwords must be hashed (Laravel hashing).
- Use strong password rules for account changes.
- Session cookies should be configured in production with:
  - Secure
  - HttpOnly
  - SameSite
- Session lifetime must be set per policy.

## Multi-Factor Authentication (MFA)

- Super Admin accounts must have MFA enabled and verified.
- MFA secrets and recovery codes must be encrypted at rest.

## Secure Communications (TLS)

- HTTPS must be enforced in production.
- When behind reverse proxies/CDN (e.g., Cloudflare), ensure trusted proxy headers are configured so the application can correctly detect HTTPS.

## Security Headers

- Apply security headers (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy).
- Enable HSTS when serving over HTTPS.

## Logging and Audit Trail

- Record security-relevant and business-critical events in audit logs.
- Do not log secrets, tokens, passwords, MFA codes, or sensitive PII.
- Encrypt sensitive audit fields at rest where feasible.

## File Handling (Uploads / Downloads)

- Store generated documents (e.g., receipts) outside the public web root.
- Access to stored files must be controlled by authenticated, authorized routes.
- Validate file paths and never allow path traversal.

## Dependency and Patch Management

- Keep PHP and Laravel versions supported and patched.
- Regularly run:
  - `composer audit`
  - `composer outdated --direct`
- Apply updates through staging before production.

## Deployment and Environment Controls

- Do not commit `.env` files.
- Protect `APP_KEY` and any provider secrets.
- Restrict admin panels with rate limiting and strong passwords, and prefer MFA.

## Review Checklist (Minimum)

- New route has correct middleware (auth, role/permission, tenant)
- Request validation exists (FormRequest or validate)
- Tenant scoping enforced for all tenant data
- No secrets or sensitive PII in logs
- Encrypted storage used for sensitive fields
- Security headers remain correct after adding external assets
- Dependency changes reviewed and audited
