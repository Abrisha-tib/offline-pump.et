<div class="card mb-4">
     <div class="card-body">
         <div class="fw-bold" style="font-size: 20px;">Security Testing Documentation</div>
         <div class="text-muted">System: Palaba Water and Sewage Utility Management Software</div>
         <div class="text-muted">Prepared for: Information Network Security Administration (INSA), Addis Ababa, Ethiopia</div>
         <div class="text-muted">Document Type: Security Testing Technical Submission Package</div>

         <div class="mt-3 fw-semibold">Document Control</div>
         <div class="table-responsive">
             <table class="table table-bordered table-sm align-middle">
                 <tbody>
                 <tr>
                     <th style="width: 220px;">Submitted To</th>
                     <td>Information Network Security Administration (INSA), Addis Ababa, Ethiopia</td>
                 </tr>
                 <tr>
                     <th style="width: 220px;">Owner</th>
                     <td>Palaba Software Solution, Arba Minch, Ethiopia</td>
                 </tr>
                 <tr>
                     <th>Version</th>
                     <td>1.8</td>
                 </tr>
                 <tr>
                     <th>Last Updated</th>
                     <td>2026-02-25</td>
                 </tr>
                 <tr>
                     <th>Environment</th>
                     <td>Staging</td>
                 </tr>
                 <tr>
                     <th>Confidentiality</th>
                     <td>Restricted (INSA submission)</td>
                 </tr>
                 </tbody>
             </table>
         </div>
     </div>
 </div>

 <div class="alert alert-primary mb-3" role="alert">
     <div class="fw-bold">Table of Contents</div>
     <div class="mt-2">
         <div><a href="#section-1" class="text-decoration-none">1. Background of Palaba Software Solution</a></div>
         <div><a href="#section-2" class="text-decoration-none">2. System Overview (Actors, Stores, and Data Sensitivity)</a></div>
         <div><a href="#section-3" class="text-decoration-none">3. Architecture and Data Flows (DFD, Deployment, Components, ERD)</a></div>
         <div><a href="#section-4" class="text-decoration-none">4. Security Functionality Document</a></div>
         <div><a href="#section-5" class="text-decoration-none">5. Testing Scope and Rules of Engagement</a></div>
         <div><a href="#section-5-1" class="text-decoration-none">5.1 Security Assumptions, Limitations, and Out-of-Scope</a></div>
         <div><a href="#section-6" class="text-decoration-none">6. Threat Modeling and Risk Assessment</a></div>
         <div><a href="#section-7" class="text-decoration-none">7. API Security Audit Appendix</a></div>
         <div><a href="#section-8" class="text-decoration-none">8. Previous Reports and Retesting Evidence</a></div>
         <div><a href="#section-9" class="text-decoration-none">9. Contacts and Communication</a></div>
     </div>
 </div>

 <div class="alert alert-info mb-3" role="alert" id="section-1">
    <div class="fw-bold">1. Background of Palaba Software Solution</div>
    <div class="mt-2">
        Palaba Software Solution, based in Arba Minch, Ethiopia, is a technology firm delivering secure, scalable, and standards-driven digital systems. The company designs and deploys enterprise web applications, multi-tenant platforms, API infrastructures, and payment-integrated solutions using security-by-design principles. Through structured architecture, embedded data protection controls, and compliance-oriented engineering practices, Palaba strengthens the reliability and resilience of digital services across regional public and private sectors.
    </div>
</div>

 <div class="alert alert-info mb-3" role="alert" id="section-2">
     <div class="fw-bold">2. System Overview (Actors, Stores, and Data Sensitivity)</div>
     <div class="mt-2">
         Palaba Water and Sewage Utility Management Software runs as a multi-tenant platform for Ethiopian water utilities ("Billers/Towns").
         Each town has its own space, and staff sign in to role-based portals (Super Admin, Admin, Worker, Gov) to handle billing, collect
         payments, issue receipts, run reports, and review audits.
     </div>

     <div class="mt-3 fw-semibold">External Actors</div>
     <div class="mt-1">The system is used by the following parties:</div>
     <div class="mt-1">
         <div>- Super Admin</div>
         <div>- Admin (tenant/biller scoped)</div>
         <div>- Worker (tenant/biller scoped)</div>
         <div>- Gov (tenant/biller scoped)</div>
         <div>- Customer / Payer</div>
         <div>- Payment Channel Provider (Telebirr)</div>
     </div>

     <div class="mt-3 fw-semibold">Primary Data Stores</div>
     <div class="mt-1">Core records live in the database, and artifacts like receipts are kept in storage:</div>
     <div class="mt-1">
         <div>- Application Database: `billers`, `users`, `customers`, `bills`, `payments`, `receipts`, `ledger_entries`, `audit_logs`</div>
         <div>- File Storage: generated receipt PDFs stored under `storage/app/receipts/*.pdf`</div>
     </div>

     <div class="mt-3 fw-semibold">Key Security Testing Focus Areas</div>
     <div class="mt-1">Security reviews for this system emphasize:</div>
     <div class="mt-1">
         <div>- Tenant isolation: biller/tenant is resolved (header/input/session/subdomain) and used for scoping queries.</div>
         <div>- Authentication & role authorization: role-based portals and protected routes for Admin/Worker/Gov/Super Admin.</div>
         <div>- Payment integrity: payment status transitions, transaction IDs, and reconciliation with bills and ledger entries.</div>
         <div>- Sensitive data: encrypted payment raw payload, receipt artifacts, and audit logs (with redaction for non-super admins).</div>
     </div>
 </div>

 <div class="alert alert-info mb-3" role="alert" id="section-3">
     <div class="fw-bold">3. Architecture and Data Flows</div>
     <div class="mt-2">
         This section captures the system boundary, core data flows, deployment components, and data model relationships used during
         security testing.
     </div>

     <div class="mt-3 fw-bold">3.1 Data Flow Diagrams (DFD)</div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-bold mb-2">Context-Level DFD (Level 0)</div>
        <div class="small text-muted mb-2">Traffic reaches the PWUMS Web Application over HTTPS. Telebirr callbacks return to the app.</div>
        <div class="text-center">
        <pre class="mermaid mb-0">flowchart LR
    SA[Super Admin] -->|Login / Manage billers, users, system settings, audits| SYS[PWUMS Web Application]
    A[Admin] -->|Login / Dashboards / Customers / Bills / Payments / Reports / Audits| SYS
    W[Worker] -->|Login / Dashboard / Customer lookup / Bill assign / Penalties| SYS
    G[Gov] -->|Login / Dashboards / Reports / Audits| SYS
    C[Customer / Payer] -->|Payment / Reference / Receipt Request| SYS
    SYS -->|Payment Initiation / Status / Txn ID| PG[Telebirr]
    PG -->|Callback / Status| SYS
    SYS -->|Read/Write Operational Data| DB[(Application Database)]
    SYS -->|Generate/Store Receipt PDF| FS[(File Storage)]
    SYS -->|Write Audit Events| AUD[(Audit Logs)]
        </pre>
        <div class="small text-muted mt-2">For high-quality PNG download, export this Mermaid diagram (the current PNG at /diagrams/dfd-level0.png is outdated).</div>
        </div>
        <div class="mt-3 fw-bold">3.2 Detailed DFD (Level 1) – Billing & Collections Flow</div>
        <div class="text-center">
        <pre class="mermaid mb-0">flowchart TD
    subgraph Actors
        A[Admin]
        W[Worker]
        G[Gov]
        C[Customer]
        PG[Payment Provider]
    end

    subgraph SYS["Palaba Web Application"]
        T[Resolve Tenant]
        AUTH[Authenticate and Authorize]
        CU[Customer Management]
        BI[Bill Issue and Update]
        PEN[Penalty Apply]
        PAY[Payment Processing]
        RCPT[Receipt Generation]
        LED[Ledger Posting]
        REP[Reporting]
        AUDIT[Audit Logging]
    end

    DB[(Application Database)]
    FS[(File Storage)]

    A --> T
    W --> T
    G --> T
    T --> AUTH

    AUTH --> CU
    CU --> DB

    AUTH --> BI
    BI --> DB
    BI --> LED
    LED --> DB

    AUTH --> PEN
    PEN --> DB

    C --> PAY
    PAY --> DB
    PAY --> PG
    PG --> PAY
    PAY --> RCPT
    RCPT --> FS
    PAY --> LED

    AUTH --> REP
    REP --> DB

    AUTH --> AUDIT
    AUDIT --> DB
        </pre>
        </div>
        <div class="mt-3 fw-bold">3.3 System Architecture Diagrams</div>
        <div class="mt-2">
            This section provides a high-level blueprint of the Palaba Water and Sewage Utility Management Software as deployed on shared hosting (cPanel), including
            application components, database, integrations, and security layers.
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-bold mb-2">Deployment Architecture (Shared Hosting / cPanel)</div>
        <div class="text-center">
        <pre class="mermaid mb-0">flowchart LR
    U[User Browser] --> INET[Internet]
    INET --> CF[Cloudflare Edge]
    CF --> H[Shared Hosting cPanel]

    subgraph H[Shared Hosting cPanel]
        WEB[Web Server]
        APP[PHP Laravel App]
        DB[(MySQL Database)]
        FS[(File Storage)]
    end

    WEB --> APP
    APP --> DB
    APP --> FS
    APP --> EXT1[Telebirr]
    APP --> EXT2[Email/SMS]
        </pre>
        </div>
        <div class="small text-muted mt-2">
            App-layer controls: Turnstile on login forms, MFA enforced for Super Admin, rate limits on Telebirr callbacks and report exports.
        </div>
        <div class="mt-3 fw-bold">3.4 Component Architecture (Modules and Integration Points)</div>
        <div class="text-center">
        <pre class="mermaid mb-0">flowchart TD
    UI[Web UI Blade Views] --> TEN[Tenant Resolution]
    TEN --> AUTH[Auth and Role Access]

    AUTH --> CUST[Customer]
    AUTH --> BILL[Billing]
    AUTH --> PAY[Payments]
    AUTH --> RCPT[Receipts]
    AUTH --> LED[Ledger]
    AUTH --> REP[Reports]
    AUTH --> AUD[Audit]

    TEN --> DB[(Database)]
    CUST --> DB
    BILL --> DB
    PAY --> DB
    LED --> DB
    AUD --> DB

    PAY --> EXT1[Payment Provider]
    RCPT --> FS[(File Storage)]
    REP --> EXP[Exports]
        </pre>
        </div>
        <div class="small text-muted mt-2">
            Notes: modules are implemented via controllers/services/models; role access is enforced via middleware and role checks.
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-bold mb-2">Security Layers (Perimeter and Controls)</div>
        <pre class="mermaid mb-0">flowchart LR
    U[User Browser] --> TLS[SSL TLS]
    TLS --> CF[Cloudflare Edge]
    CF --> EDGE[Hosting Edge]

    EDGE --> FW[Host Firewall]
    FW --> WAF[ModSecurity WAF]
    WAF --> WEB[Web Server]

    WEB --> APP[PHP Laravel App]
    APP --> DB[(MySQL Database)]
    APP --> FS[(File Storage)]

    IDS[IDS IPS if provided] -. monitoring .- EDGE
        </pre>
        <div class="small text-muted mt-2">
            Items marked “if enabled/used” depend on your hosting/provider configuration. Cloudflare is shown as an active edge layer.
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-3-5">
    <div class="fw-bold">3.5 Entity Relationship Diagram (ERD)</div>
    <div class="mt-2">
        The ERD below illustrates core data entities and their relationships. It also highlights sensitive fields that require encryption
        and access control.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-bold mb-2">Core ERD (high level)</div>
        <pre class="mermaid mb-0">erDiagram
    BILLERS ||--o{ USERS : has
    BILLERS ||--o{ CUSTOMERS : has
    BILLERS ||--o{ BILLS : has
    BILLERS ||--o{ PAYMENTS : has
    BILLERS ||--o{ LEDGER_ENTRIES : has
    BILLERS ||--o{ AUDIT_LOGS : has

    USERS ||--o{ CUSTOMERS : created_by
    USERS ||--o{ BILLS : issued_by
    USERS ||--o{ PAYMENTS : created_by
    USERS ||--o{ AUDIT_LOGS : caused

    CUSTOMERS ||--o{ BILLS : has
    CUSTOMERS ||--o{ PAYMENTS : has
    CUSTOMERS ||--o{ LEDGER_ENTRIES : has

    BILLS ||--o{ PAYMENTS : has
    BILLS ||--o{ LEDGER_ENTRIES : relates

    PAYMENTS ||--|| RECEIPTS : has
    PAYMENTS ||--o{ LEDGER_ENTRIES : relates

    ROLES ||--o{ ROLE_HAS_PERMISSIONS : map
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : map
    ROLES ||--o{ MODEL_HAS_ROLES : assign
    USERS ||--o{ MODEL_HAS_ROLES : assign

    BILLERS {
        bigint id PK
        string name
        string biller_code
        string merchant_id
        bool active
    }

    USERS {
        bigint id PK
        bigint biller_id FK
        string name
        string email
        string password
        string phone
        string role
        string remember_token
        string mfa_secret
        string mfa_recovery_codes
        bool mfa_enabled
        datetime mfa_confirmed_at
        datetime deleted_at
    }

    CUSTOMERS {
        bigint id PK
        bigint biller_id FK
        string reference_code
        string name
        string phone
        string email
        string kebele
        string address
        string meter_no
        string status
        bigint created_by FK
    }

    BILLS {
        bigint id PK
        bigint biller_id FK
        bigint customer_id FK
        date billing_month
        decimal amount
        decimal penalty_amount
        decimal total_amount
        string status
        date due_date
        bigint issued_by FK
        text notes
    }

    PAYMENTS {
        bigint id PK
        bigint biller_id FK
        bigint bill_id FK
        bigint customer_id FK
        string telebirr_txn_id
        decimal amount_paid
        string channel
        string status
        datetime paid_at
        string receipt_number
        json raw_payload
        bigint created_by FK
    }

    RECEIPTS {
        bigint id PK
        bigint payment_id FK
        longtext html
        string pdf_path
        datetime issued_at
    }

    LEDGER_ENTRIES {
        bigint id PK
        bigint biller_id FK
        uuid batch_id
        string event
        string account
        decimal debit
        decimal credit
        string reference_type
        bigint reference_id
        bigint customer_id FK
        bigint payment_id FK
        bigint bill_id FK
        datetime occurred_at
        text description
        json meta
    }

    AUDIT_LOGS {
        bigint id PK
        bigint biller_id FK
        bigint user_id FK
        string action
        string auditable_type
        bigint auditable_id
        string ip
        text user_agent
        json meta
    }

    TELEBIRR_CALLBACKS {
        bigint id PK
        bigint biller_id FK
        string telebirr_txn_id
        string status
        json payload
        string signature
        datetime processed_at
    }

    ROLES {
        bigint id PK
        string name
        string guard_name
    }

    PERMISSIONS {
        bigint id PK
        string name
        string guard_name
    }

    MODEL_HAS_ROLES {
        bigint role_id FK
        string model_type
        bigint model_id
    }

    ROLE_HAS_PERMISSIONS {
        bigint permission_id FK
        bigint role_id FK
    }
        </pre>
        <div class="small text-muted mt-2">Sensitive fields (encrypted or access-controlled)</div>
        <div class="small text-muted">
            <div>- Users: password (hashed), remember_token (encrypted), phone (encrypted), mfa_secret (encrypted), mfa_recovery_codes (encrypted)</div>
            <div>- Customers: phone (encrypted), email (encrypted), kebele (encrypted), address (encrypted)</div>
            <div>- Payments: raw_payload (encrypted)</div>
            <div>- Receipts: html (encrypted), pdf_path (encrypted)</div>
            <div>- Ledger entries: meta (encrypted)</div>
            <div>- Audit logs: ip (encrypted), user_agent (encrypted), meta (encrypted)</div>
            <div>- Billers: merchant_id (encrypted)</div>
            <div>- Telebirr callbacks: signature and payload (treat as sensitive)</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-4">
    <div class="fw-bold">4. Security Functionality Document</div>
    <div class="mt-2">
        This section describes the security controls implemented in the application and how each control is enforced technically.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">User roles and access control (RBAC / ABAC)</div>
        <div class="mb-3">
            <div>- RBAC: Roles and permissions are implemented using Spatie Laravel Permission middleware aliases (`role`, `permission`, `role_or_permission`).</div>
            <div>- Roles used by the system include: super-admin, admin, worker, gov.</div>
            <div>- Route protection: Admin/Worker/Gov/Super sections are grouped behind `auth` and role middleware in route files.</div>
            <div>- ABAC-like tenant scoping: most domain models are tenant-scoped by `biller_id` (multi-tenant isolation) and controllers filter by the current tenant.</div>
        </div>

        <div class="fw-semibold mb-2">Tenant isolation controls</div>
        <div class="mb-3">
            <div>- Tenant resolution is handled by middleware (`resolve_tenant`) using one of: request header `X-Biller-Code`, input `biller_code`, session value, or subdomain.</div>
            <div>- Tenant-required routes can enforce `require_tenant` and can additionally use `ensure_user_in_tenant` where applicable.</div>
            <div>- Database constraints: tenant-safe unique indexes exist for key identifiers (e.g., reference_code, meter_no, txn id, receipt number) using composite keys with `biller_id`.</div>
        </div>

        <div class="fw-semibold mb-2">Multi-factor authentication (MFA) for Super Admin</div>
        <div class="mb-3">
            <div>- Super Admin MFA is enforced by middleware alias `super_mfa` which requires MFA setup, confirmation, and a session flag indicating MFA verification has passed.</div>
            <div>- Secrets and recovery codes are stored using encrypted casts on the User model.</div>
        </div>

        <div class="fw-semibold mb-2">Input validation and sanitization</div>
        <div class="mb-3">
            <div>- FormRequest validation is used for key workflows (Admin/Worker/API), enforcing types, ranges, existence checks, and strong passwords.</div>
            <div>- Examples include:</div>
            <div class="ms-3">- Admin account updates enforce current-password checks and strong password rules (min length, mixed case, numbers, symbols, uncompromised).</div>
            <div class="ms-3">- Billing/payment-related requests validate required fields and expected formats.</div>
            <div>- Blade templates escape output by default, reducing XSS risk when rendering dynamic fields.</div>
        </div>

        <div class="fw-semibold mb-2">Session management</div>
        <div class="mb-3">
            <div>- Session driver defaults to `database`.</div>
            <div>- Session lifetime is controlled via `SESSION_LIFETIME` (default 120 minutes) and can optionally expire on browser close via `SESSION_EXPIRE_ON_CLOSE`.</div>
            <div>- Cookie flags are controlled via configuration/env:</div>
            <div class="ms-3">- `SESSION_SECURE_COOKIE` for Secure cookies (recommended true in production behind HTTPS/Cloudflare).</div>
            <div class="ms-3">- `SESSION_HTTP_ONLY` defaults to true.</div>
            <div class="ms-3">- `SESSION_SAME_SITE` defaults to `lax`.</div>
        </div>

        <div class="fw-semibold mb-2">Error handling, logging, and audit trail</div>
        <div class="mb-3">
            <div>- Operational logging uses Laravel logging (`Log::info`, `Log::warning`) for security and business events.</div>
            <div>- Audit logging is implemented via an `AuditService` writing to `audit_logs` with action, actor, tenant, and metadata.</div>
            <div>- Sensitive audit fields (ip, user agent, meta) are stored encrypted, and non-super-admin users viewing audit logs receive redacted fields.</div>
        </div>

        <div class="fw-semibold mb-2">Secure communications (TLS/SSL) and security headers</div>
        <div class="mb-3">
            <div>- HTTPS enforcement: `ForceHttps` middleware redirects non-secure requests to HTTPS in production (configurable via `FORCE_HTTPS`).</div>
            <div>- Proxy awareness: trusted proxy headers are configured at bootstrap to correctly detect HTTPS when behind Cloudflare/reverse proxies.</div>
            <div>- Security headers middleware sets CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy, and HSTS (when request is secure).</div>
        </div>

        <div class="fw-semibold mb-2">API endpoint protections and abuse prevention</div>
        <div>
            <div>- CORS is enabled for `api/*` paths and can be restricted via environment configuration.</div>
            <div>- Payment provider endpoints are protected with:</div>
            <div class="ms-3">- Tenant resolution and tenant requirement middleware.</div>
            <div class="ms-3">- IP allowlisting (Telebirr IP allowlist middleware) when configured.</div>
            <div class="ms-3">- Request throttling using rate-limit middleware for provider calls and callbacks.</div>
            <div>- Laravel Sanctum is installed but not currently used to protect active API endpoints in this deployment.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="fw-bold">4.1 Secure Coding Standard Documentation</div>
    <div class="mt-2">
        This section summarizes the secure coding standard followed for this project and the concrete technical practices used to prevent common web vulnerabilities.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Secure coding guideline baseline</div>
        <div class="mb-3">
            <div>- OWASP Secure Coding Practices (baseline)</div>
            <div>- OWASP Top 10 awareness for validation, auth, access control, cryptography, logging, and dependency risks</div>
        </div>

        <div class="fw-semibold mb-2">Internal rules and checklist (project-specific)</div>
        <div class="mb-3">
            <div>- Project secure coding standard file: `SECURITY.md`</div>
            <div>- All new routes must be protected by the correct middleware (auth + role + tenant middleware where applicable).</div>
            <div>- All tenant-scoped reads/writes must include `biller_id` scoping (via model scopes and explicit controller filtering).</div>
            <div>- Do not log secrets or sensitive PII; prefer audit logs with encrypted metadata where necessary.</div>
            <div>- Enforce validation through FormRequests or `$request->validate()` before persisting changes.</div>
        </div>

        <div class="fw-semibold mb-2">Practices preventing SQL injection (SQLi)</div>
        <div class="mb-3">
            <div>- Use Eloquent ORM / Query Builder parameter binding; avoid building raw SQL strings from user input.</div>
            <div>- Where raw expressions are necessary, keep inputs parameterized and validate types/ranges prior to query execution.</div>
        </div>

        <div class="fw-semibold mb-2">Practices preventing XSS</div>
        <div class="mb-3">
            <div>- Blade escapes output by default; avoid rendering raw HTML from untrusted sources.</div>
            <div>- Content Security Policy is applied via security headers middleware to reduce script injection impact.</div>
        </div>

        <div class="fw-semibold mb-2">Practices preventing CSRF</div>
        <div class="mb-3">
            <div>- Use Laravel CSRF protection for state-changing web requests (forms include CSRF tokens).</div>
            <div>- Prefer POST/PUT/DELETE for mutations and avoid sensitive state changes via GET requests.</div>
        </div>

        <div class="fw-semibold mb-2">Secure input handling</div>
        <div class="mb-3">
            <div>- Validate inputs (format, max length, allowed values, existence constraints) using FormRequests.</div>
            <div>- Use strong password rules for account updates, including current-password verification.</div>
            <div>- Apply throttling/rate limiting on sensitive endpoints (login, provider callbacks) where configured.</div>
        </div>

        <div class="fw-semibold mb-2">File upload/download controls</div>
        <div class="mb-3">
            <div>- Generated receipts are stored server-side (storage-backed) rather than publicly writable directories.</div>
            <div>- Receipt access should be enforced via authenticated routes and tenant scoping; avoid exposing direct paths under the public web root.</div>
        </div>

        <div class="fw-semibold mb-2">Authentication and session management</div>
        <div class="mb-3">
            <div>- Session-based auth for web portals with RBAC + tenant enforcement.</div>
            <div>- Secure cookie settings are supported (Secure, HttpOnly, SameSite) and should be enabled in production.</div>
            <div>- Super Admin MFA is enforced using middleware and session verification flags.</div>
        </div>

        <div class="fw-semibold mb-2">Regular patching and library validation</div>
        <div>
            <div>- Keep PHP and Laravel on supported versions and apply security updates regularly.</div>
            <div>- Validate dependencies routinely using Composer security tooling (e.g., `composer audit`) and dependency advisory packages.</div>
            <div>- Review direct dependency updates (`composer outdated --direct`) and apply changes through staging before production rollout.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-4-2">
    <div class="fw-bold">4.2 Functional Requirements</div>
    <div class="mt-2">
        This section provides documented functional behavior for audit and compliance review purposes, summarizing core workflows, validation rules, API endpoints, RBAC definitions, logging/auditing functionality, and error handling.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Core application workflows</div>
        <div class="mb-3">
            <div><strong>1. Tenant-based login (Admin/Worker/Gov):</strong> User navigates to <code>/login?biller_code=EXAMPLE</code>, enters email/password, authenticates via session (check User model, role), redirects to role dashboard (e.g., <code>/admin/dashboard</code>). Enforce tenant resolution middleware.</div>
            <div><strong>2. Super Admin login:</strong> Access <code>/super/login</code>, authenticate, complete MFA (use google2fa library), store verification in session, then access <code>/super/*</code> routes protected by <code>super_mfa</code> middleware.</div>
            <div><strong>3. Customer management (Admin):</strong> CRUD via <code>/admin/customers</code>; use FormRequest for validation (e.g., CustomerRequest), scope queries by <code>$user->biller_id</code>, log via AuditService.</div>
            <div><strong>4. Billing workflow (Admin/Worker):</strong> Create bills with <code>Bill::create([...])</code>, apply penalties via cron or manual, update status on payment, ensure transitions are atomic with DB transactions.</div>
            <div><strong>5. Payment processing:</strong> Handle Telebirr callbacks at <code>/api/payment-confirmation</code>, verify signature, check idempotency by txn_id, update models, generate receipt PDF with MPDF.</div>
            <div><strong>6. Receipts:</strong> Post-payment, create Receipt model with HTML/PDF path, store file in <code>storage/app/receipts/</code>, serve via authenticated route with tenant check.</div>
            <div><strong>7. Reporting:</strong> Query via Eloquent (e.g., <code>Bill::where('biller_id', $tenant)->get()</code>), export with PHPOffice for CSV/PDF, apply rate limiting on heavy queries.</div>
            <div><strong>8. Auditing:</strong> Use AuditService in controllers (e.g., <code>app(AuditService::class)->log('created', $bill, $user)</code>), encrypt sensitive metadata, redact for non-super users.</div>
        </div>

        <div class="fw-semibold mb-2">Input and output validation rules</div>
        <div class="mb-3">
            <div>- Validation is enforced using FormRequests for key workflows (Admin/Worker/API) and `$request->validate()` in controllers.</div>
            <div>- Example API request validation:</div>
            <div class="ms-3">- Bill inquiry: requires `reference_code` (string, max 100).</div>
            <div class="ms-3">- Payment confirmation: validates fields such as `merch_order_id`, `payment_order_id`, `trans_id`, `status`, `sign`, numeric `amount`, integer IDs.</div>
            <div>- Output: JSON responses use explicit HTTP status codes and consistent response structures for provider integrations.</div>
        </div>

        <div class="fw-semibold mb-2">API endpoints (request/response structures)</div>
        <div class="mb-3">
            <div>- <code>POST /api/bill-inquiry</code> (Route::post('bill-inquiry', [ApiController::class, 'billInquiry'])->middleware(['tenant', 'throttle']);</div>
            <div class="ms-3">Request body:</div>
            <pre class="language-json"><code>{ "reference_code": "ABC123" }</code></pre>
            <div class="ms-3">Response (200):</div>
            <pre class="language-json"><code>{ "biller_code": "BIRBIR_WATER", "customer": { "name": "John Doe", "meter_no": "12345" }, "bill": { "bill_id": 1, "amount": 100.00 } }</code></pre>
            <div class="ms-3">Errors: 403 (invalid merchant), 404 (not found), 409 (already paid).</div>
            <div>- <code>POST /api/payment-confirmation</code> (handles Telebirr callback)</div>
            <div class="ms-3">Request body (from provider):</div>
            <pre class="language-json"><code>{ "merch_order_id": "123", "trans_id": "TXN456", "status": "SUCCESS", "amount": 100, "sign": "signature" }</code></pre>
            <div class="ms-3">Response (200): <code>{ "ack": true }</code> (idempotent success); errors: <code>{ "ack": false, "reason": "invalid signature" }</code>.</div>
            <div class="ms-3">Security: Signature verification with public key, replay check, idempotency by txn_id, consistency with bill/customer/amount.</div>
            <div>- <code>GET /api/health</code> (simple health check)</div>
            <div class="ms-3">Response: <code>{ "ok": true }</code></div>
        </div>

        <div class="fw-semibold mb-2">Role-based access control definitions</div>
        <div class="mb-3">
            <div>- Super Admin routes: <code>Route::group(['prefix' => 'super', 'middleware' => ['auth', 'role:super-admin']], function () { ... });</code> Critical pages add <code>'middleware' => 'super_mfa'</code>.</div>
            <div>- Admin routes: <code>Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'role:admin', 'resolve_tenant', 'require_tenant', 'ensure_user_in_tenant']], function () { ... });</code></div>
            <div>- Worker routes: <code>Route::group(['prefix' => 'worker', 'middleware' => ['auth', 'role:worker', 'resolve_tenant', 'require_tenant', 'ensure_user_in_tenant']], function () { ... });</code></div>
            <div>- Gov routes: <code>Route::group(['prefix' => 'gov', 'middleware' => ['auth', 'role:gov', 'resolve_tenant', 'require_tenant', 'ensure_user_in_tenant']], function () { ... });</code></div>
            <div>Note: Middleware ensures tenant isolation; controllers must additionally filter by <code>$user->biller_id</code> for data access.</div>
        </div>

        <div class="fw-semibold mb-2">Logging and auditing functionalities</div>
        <div class="mb-3">
            <div>- Audit logs: Use <code>app(AuditService::class)->log('action', $model, $user, ['key' => 'value'])</code> in controllers to record events in <code>audit_logs</code> table with encrypted metadata.</div>
            <div>- Operational logging: <code>Log::info('Payment processed', ['txn_id' => $txn])</code> for business events; avoid logging secrets.</div>
            <div>- Provider callbacks: Logged in audit logs for traceability; sensitive fields (IP, user_agent) encrypted; redaction for non-super admins via <code>$audit->redactFor($user)</code>.</div>
            <div>Note: Ensure all security/business actions are audited; use encrypted casts for sensitive audit data.</div>
        </div>

        <div class="fw-semibold mb-2">Error handling and exception management</div>
        <div>
            <div>- Web validation failures return standard Laravel validation responses to the UI.</div>
            <div>- API validation failures return JSON with `ack=false`, `reason=validation_failed`, and an `errors` object (HTTP 400).</div>
            <div>- API endpoints return explicit HTTP status codes for business and security conditions (e.g., 403 merchant/IP, 404 not found, 409 conflict, 400 invalid signature/replay).</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="fw-bold">4.2.2 Features of the Web Application</div>
    <div class="mt-2">
        This section provides a detailed overview of the Palaba Water and Sewage Utility Management Software (PWUMS) web application, covering its development framework, integrated libraries and plugins, custom-developed modules and APIs, third-party service integrations, user roles, system dependencies, security standards, and existing security infrastructure.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Development Frameworks</div>
        <div class="mb-3">
            <div>- The application is built using Laravel, a PHP web framework (version ^12.0). Laravel provides a robust, scalable foundation for web development, including features such as routing, middleware, Eloquent ORM for database interactions, Blade templating for views, and built-in security mechanisms like CSRF protection and authentication. The framework enforces MVC architecture, with controllers handling business logic, models managing data entities, and views rendering UI components. Laravel's artisan command-line tool is used for migrations, seeding, and other development tasks.</div>
        </div>

        <div class="fw-semibold mb-2">Libraries or Plugins Integrated</div>
        <div class="mb-3">
            <div>- Spatie Laravel Permission (^6.11): Implements role-based access control (RBAC) with middleware aliases for enforcing permissions on routes and actions.</div>
            <div>- Laravel Sanctum (^4.0): Installed for potential API token authentication, though not utilized in current active routes.</div>
            <div>- Endroid QR Code (6.0): Generates QR codes for receipts or other user-facing documents.</div>
            <div>- MPDF (^8.2): Handles PDF generation for receipts and reports.</div>
            <div>- PHPOffice PHPWord (^1.4): Enables Word document export for reports.</div>
            <div>- Spatie Browsershot (^5.2): Allows screenshot capture and PDF rendering via headless browser (Chrome/Chromium).</div>
            <div>- Laravel Tinker (^2.10.1): Provides an interactive shell for testing code and debugging.</div>
        </div>

        <div class="fw-semibold mb-2">Custom-Developed Modules or APIs</div>
        <div class="mb-3">
            <div>- Customer Management Module: Handles creation, update, and deletion of customer records, scoped to tenants.</div>
            <div>- Billing Module: Manages bill issuance, updates, penalties, and status transitions (e.g., pending to paid).</div>
            <div>- Payment Processing Module: Integrates with payment providers, updates payment statuses, and generates receipts.</div>
            <div>- Receipts Module: Generates and stores HTML/PDF receipts server-side.</div>
            <div>- Ledger Module: Records financial transactions and entries for auditing.</div>
            <div>- Reports Module: Provides statistical views and CSV/PDF exports.</div>
            <div>- Audit Module: Logs security and business events with metadata.</div>
            <div>- API Endpoints: Custom RESTful APIs include:</div>
            <div class="ms-3">- POST /api/bill-inquiry: Accepts reference_code and returns bill/customer details.</div>
            <div class="ms-3">- POST /api/payment-confirmation: Handles payment callbacks with validation, signature verification, and idempotency.</div>
            <div class="ms-3">- GET /api/health: Basic health check returning { "ok": true }.</div>
        </div>

        <div class="fw-semibold mb-2">Third-Party Service Integrations</div>
        <div class="mb-3">
            <div>- Telebirr Payment Gateway: Primary payment provider for processing transactions. Handles payment initiation, status callbacks, and transaction IDs. Protected by IP allowlisting, rate limiting, and signature verification.</div>
            <div>- Email and SMS Services: Used for notifications (e.g., receipts or alerts), integrated via SMTP and third-party SMS APIs.</div>
            <div>- Cloudflare CDN: Fronts the application for edge caching, DDoS protection, and SSL termination.</div>
        </div>

        <div class="fw-semibold mb-2">Actor/User Types</div>
        <div class="mb-3">
            <div>- Super Admin: Global system access with MFA required; manages billers, users, settings, and audits.</div>
            <div>- Admin: Tenant-scoped access; handles customers, bills, payments, reports, and audits within their biller.</div>
            <div>- Worker: Tenant-scoped access; manages customer lookups, bill assignments, and penalties.</div>
            <div>- Gov (Government): Tenant-scoped access; views dashboards, reports, and audits.</div>
            <div>- Customer / Payer: External users for payment initiation, reference queries, and receipt requests.</div>
            <div>- Payment Channel Provider (Telebirr): External service for payment processing and callbacks.</div>
        </div>

        <div class="fw-semibold mb-2">System Dependencies or Minimum Hosting Requirements</div>
        <div class="mb-3">
            <div>- PHP Version: ^8.2 (minimum required for Laravel ^12.0).</div>
            <div>- Database: MySQL (InnoDB engine recommended for transactions and foreign keys).</div>
            <div>- Web Server: Apache or Nginx with mod_rewrite for URL rewriting.</div>
            <div>- Hosting Environment: Shared hosting via cPanel with at least 2GB RAM, 10GB storage, and support for cron jobs. Fronted by Cloudflare for edge protection.</div>
            <div>- Additional Requirements: Node.js and npm for frontend assets (Vite for bundling), Composer for dependency management, and access to mail/SMS providers. Minimum bandwidth: 10Mbps uplink/downlink for concurrent users (up to 50 estimated).</div>
        </div>

        <div class="fw-semibold mb-2">Implemented Security Standards or Policies</div>
        <div class="mb-3">
            <div>- The application adheres to OWASP Secure Coding Practices and OWASP Top 10 guidelines, with project-specific standards documented in SECURITY.md. Key policies include access control (RBAC with middleware), input validation (FormRequests), output encoding (Blade escaping), authentication/session management (secure cookies, MFA), logging/audit (encrypted fields), communications (HTTPS enforcement), and dependency patching (regular audits).</div>
        </div>

        <div class="fw-semibold mb-2">Existing Security Infrastructure</div>
        <div>
            <div>- Cloudflare Edge: Provides DNS resilience, DDoS mitigation, SSL/TLS termination, and rate limiting.</div>
            <div>- Web Application Firewall (WAF): ModSecurity is available via the hosting provider for blocking malicious requests.</div>
            <div>- Host Firewall: Server-level firewall restricting inbound/outbound traffic.</div>
            <div>- Intrusion Detection/Prevention System (IDS/IPS): Monitoring tools are available through the hosting provider; these are not managed by the application.</div>
            <div>- Application-Level Controls: Middleware for tenant resolution, rate limiting on callbacks, IP allowlisting for Telebirr, and MFA/session flags. Database sessions stored encrypted. Cloudflare serves as a reverse proxy in lieu of a dedicated load balancer.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="fw-bold">4.2.3 Define Specific Testing Scope (Mandatory)</div>
    <div class="mt-2">
        Provide a structured scope including assets, endpoints, and test credentials.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                <tr>
                    <th>Asset Name</th>
                    <th>URL/IP Address</th>
                    <th>Test Account</th>
                    <th>Credentials</th>
                </tr>
                </thead>
                  <tbody>
                  <tr>
                      <td>Public Web Portal</td>
                      <td>www.yourdomain.com</td>
                      <td>testuser</td>
                      <td>password123</td>
                  </tr>
                  <tr>
                      <td>Internal Web Portal</td>
                      <td></td>
                      <td>admin</td>
                      <td>admin@123</td>
                  </tr>
                  <tr>
                      <td>Local Applications</td>
                      <td></td>
                      <td>tester1</td>
                      <td>test@secure</td>
                  </tr>
                  <tr>
                      <td>Public Applications</td>
                      <td></td>
                      <td>test@user.com</td>
                      <td>securePass1</td>
                  </tr>
                  </tbody>
              </table>
          </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="fw-bold">4.2.4 Security Functionality Document</div>
    <div class="mt-2">
        This section provides technical descriptions of the security functionalities implemented in the PWUMS web application, detailing user roles, input validation, session management, error handling, secure communications, and other controls.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">User roles and access control (RBAC, ABAC)</div>
        <div class="mb-3">
            <div>- RBAC is implemented using Spatie Laravel Permission middleware aliases (role, permission, role_or_permission). Roles include super-admin, admin, worker, and gov, with route protection enforced via auth and role middleware.</div>
            <div>- ABAC-like tenant scoping isolates data by biller_id (multi-tenant architecture), resolved via middleware (resolve_tenant, require_tenant, ensure_user_in_tenant), and applied to model queries and database constraints (composite unique keys).</div>
            <div>- Access controls prevent cross-tenant data leakage through explicit scoping in controllers and model relationships.</div>
        </div>

        <div class="fw-semibold mb-2">Input validation and sanitization approaches</div>
        <div class="mb-3">
            <div>- Validation uses Laravel FormRequests and $request->validate() for state-changing operations, enforcing types, lengths, formats, and existence constraints.</div>
            <div>- Examples include required fields, numeric ranges, email formats, and strong password rules (min 8 chars, mixed case, numbers, symbols, uncompromised).</div>
            <div>- Blade templating escapes output by default to prevent XSS, with Content Security Policy (CSP) headers reducing injection risks.</div>
            <div>- Input sanitization focuses on server-side validation before processing, avoiding reliance on client-side filters.</div>
        </div>

        <div class="fw-semibold mb-2">Session management (cookie flags, timeouts)</div>
        <div class="mb-3">
            <div>- Sessions use the database driver for storage, with a lifetime of 120 minutes (configurable via SESSION_LIFETIME).</div>
            <div>- Cookie flags include Secure (enforced in production over HTTPS), HttpOnly (prevents JavaScript access), and SameSite (lax by default).</div>
            <div>- Timeouts are enforced server-side; sessions expire on browser close if SESSION_EXPIRE_ON_CLOSE is true.</div>
            <div>- Super Admin sessions require MFA verification for critical pages, stored in session flags.</div>
        </div>

        <div class="fw-semibold mb-2">Error handling and logging</div>
        <div class="mb-3">
            <div>- Operational logging uses Laravel's Log facade for security and business events.</div>
            <div>- Audit logging is implemented via an AuditService, recording actions, actors, tenants, IP, user agent, and metadata (encrypted for sensitive fields).</div>
            <div>- Non-super-admin users receive redacted audit logs; errors return standard Laravel responses or JSON with explicit HTTP codes.</div>
            <div>- Exceptions are handled to avoid information disclosure, with secure defaults in production.</div>
        </div>

        <div class="fw-semibold mb-2">Secure communications (TLS/SSL)</div>
        <div class="mb-3">
            <div>- HTTPS is enforced by ForceHttps middleware, redirecting non-secure requests to HTTPS in production (configurable via FORCE_HTTPS).</div>
            <div>- Proxy awareness configures trusted headers for correct HTTPS detection behind Cloudflare/reverse proxies.</div>
            <div>- Security headers include CSP, X-Frame-Options (deny), X-Content-Type-Options (nosniff), Referrer-Policy (strict-origin-when-cross-origin), Permissions-Policy, and HSTS (when secure).</div>
            <div>- TLS termination occurs at Cloudflare edge, with origin traffic secured.</div>
        </div>

        <div class="fw-semibold mb-2">Technical description of each function and control</div>
        <div>
            <div>- Tenant Resolution Middleware: Resolves tenant via header, input, session, or subdomain; enforces require_tenant for protected routes.</div>
            <div>- MFA Middleware: Requires setup, confirmation, and session verification for Super Admin access to critical routes.</div>
            <div>- Rate Limiting: Applied to login forms, API callbacks, and reports via middleware to prevent abuse.</div>
            <div>- Encryption: Sensitive fields (PII, payloads, MFA secrets) use encrypted casts in models; audit metadata is encrypted.</div>
            <div>- CSRF Protection: Laravel tokens on forms; SameSite cookies mitigate cross-site risks.</div>
            <div>- File Handling: Receipts stored server-side outside public root; access controlled by authenticated routes.</div>
            <div>- Dependency Management: Regular composer audit and patching; security advisories checked.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="fw-bold">4.2.6 Secure Coding Standard Documentation</div>
    <div class="mt-2">
        This section outlines the secure coding standards and practices followed during the development of PWUMS, ensuring compliance with industry guidelines and internal rules.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Secure coding guidelines (e.g., OWASP Secure Coding Practices)</div>
        <div class="mb-3">
            <div>- Baseline: OWASP Secure Coding Practices, focusing on input validation, authentication, access control, cryptography, logging, and dependency risks.</div>
            <div>- OWASP Top 10 awareness: Addresses injection, broken authentication, sensitive data exposure, XML external entities, broken access control, security misconfiguration, XSS, insecure deserialization, vulnerable components, and insufficient logging/monitoring.</div>
            <div>- Core principles: Least privilege, deny by default, validate all inputs and encode outputs, encrypt sensitive data, ensure tenant isolation, and log security events without leaking secrets.</div>
        </div>

        <div class="fw-semibold mb-2">Internal rules/checklists used during development</div>
        <div class="mb-3">
            <div>- Project secure coding standard: Documented in SECURITY.md, with guidelines for route protection, tenant scoping, input validation, and dependency management.</div>
            <div>- Review checklist: All new routes protected by auth + role + tenant middleware; tenant-scoped reads/writes include biller_id; no secrets in logs; encrypted storage for sensitive fields; security headers aligned with external assets; dependencies audited.</div>
            <div>- Development rules: Use FormRequests for validation; enforce strong passwords; avoid raw SQL; log security events via AuditService; patch dependencies regularly.</div>
        </div>

        <div class="fw-semibold mb-2">Practices preventing SQLi, XSS, CSRF</div>
        <div class="mb-3">
            <div>- SQLi prevention: Use Eloquent ORM/Query Builder with parameterized binding; avoid raw SQL strings from user input; validate types/ranges before queries.</div>
            <div>- XSS prevention: Blade templates escape output by default; avoid rendering untrusted HTML; enforce Content Security Policy (CSP) to reduce script injection impact.</div>
            <div>- CSRF prevention: Laravel CSRF protection on state-changing forms; include tokens; prefer POST/PUT/DELETE over GET for mutations; SameSite cookies mitigate risks.</div>
        </div>

        <div class="fw-semibold mb-2">Secure input handling; file upload/download controls</div>
        <div class="mb-3">
            <div>- Input handling: Validate inputs via FormRequests/$request->validate() for types, lengths, formats, existence checks, and strong passwords; sanitize server-side before processing.</div>
            <div>- File upload/download: Generated receipts stored server-side (storage/app/receipts/*.pdf) outside public web root; access enforced via authenticated routes with tenant scoping; validate file paths to prevent traversal.</div>
        </div>

        <div class="fw-semibold mb-2">Authentication & session management</div>
        <div class="mb-3">
            <div>- Authentication: Session-based for web portals with RBAC + tenant enforcement; Super Admin requires MFA (setup/confirmation/verification).</div>
            <div>- Session management: Database driver, 120-minute lifetime, Secure/HttpOnly/SameSite cookies in production; expire on browser close if configured; MFA session flags for elevated access.</div>
        </div>

        <div class="fw-semibold mb-2">Regular patching and library validation</div>
        <div>
            <div>- Patching: Keep PHP and Laravel on supported versions; apply security updates regularly through staging before production.</div>
            <div>- Library validation: Run composer audit and composer outdated --direct routinely; validate dependencies against security advisories (e.g., roave/security-advisories package); review updates via staging.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert">
    <div class="mt-2">
        This section documents non-functional behaviors affecting security and performance for the current deployment (shared hosting with cPanel, fronted by Cloudflare).
        Replace placeholders with agreed service targets where required.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Performance</div>
        <div class="mb-3">
            <div>- Expected response times (target):</div>
            <div class="ms-3">- Login page render: 1200 ms</div>
            <div class="ms-3">- Admin dashboard render: 2000 ms</div>
            <div class="ms-3">- API bill inquiry: 800 ms</div>
            <div class="ms-3">- API payment confirmation: 1200 ms</div>
            <div>- Concurrent users (assumption): 50</div>
            <div>- Throughput (assumption): 300 requests/minute</div>
            <div>- Performance notes: Cloudflare is used to reduce origin load for static assets; dynamic requests are served by the origin PHP runtime.</div>
        </div>

        <div class="fw-semibold mb-2">Availability</div>
        <div class="mb-3">
            <div>- Uptime requirement: 99.5% (monthly)</div>
            <div>- Maintenance windows: Sundays 02:00–04:00 EAT (planned maintenance; emergency maintenance as required)</div>
            <div>- Failover mechanisms:</div>
            <div class="ms-3">- Cloudflare provides DNS resilience and edge protection.</div>
            <div class="ms-3">- Shared hosting failover is provider-dependent; no application-level multi-region failover is assumed unless separately provisioned.</div>
        </div>

        <div class="fw-semibold mb-2">Scalability</div>
        <div class="mb-3">
            <div>- Current model: single origin (shared hosting) with Cloudflare edge.</div>
            <div>- Vertical scaling plan: upgrade hosting plan/resources (CPU/RAM), PHP worker limits, database capacity.</div>
            <div>- Horizontal scaling plan (future): migrate to multi-instance hosting (VPS/containers) with shared database and session store; ensure sticky sessions or centralized session storage.</div>
        </div>

        <div class="fw-semibold mb-2">Reliability (Backup and Disaster Recovery)</div>
        <div class="mb-3">
            <div>- Backup scope:</div>
            <div class="ms-3">- Database backups (MySQL)</div>
            <div class="ms-3">- Receipt artifacts and uploads stored under application storage</div>
            <div>- Backup cadence: daily (02:30 EAT) and retention: 30 days</div>
            <div>- Restore objectives:</div>
            <div class="ms-3">- RPO: 24 hours</div>
            <div class="ms-3">- RTO: 8 hours</div>
            <div>- Disaster recovery: restore to clean environment, rotate secrets if compromise is suspected, verify tenant isolation and payment callback controls before reopening access.</div>
        </div>

        <div class="fw-semibold mb-2">Maintainability</div>
        <div class="mb-3">
            <div>- Code modularity: MVC structure with controllers/services/models; routes separated by role domains.</div>
            <div>- Documentation: security testing doc page and repository documents (README operational runbook, SECURITY.md secure coding standard).</div>
            <div>- Update procedures:</div>
            <div class="ms-3">- Patch PHP/Laravel and dependencies regularly; test in staging before production.</div>
            <div class="ms-3">- Clear caches after deploy (config/routes/views) and verify key workflows (login, billing, payments, reports).</div>
        </div>

        <div class="fw-semibold mb-2">Security (non-functional)</div>
        <div>
            <div>- Encryption at rest: sensitive fields are encrypted via model casts (PII, payloads, audit metadata, MFA fields).</div>
            <div>- Authentication: session-based auth for portals; Super Admin protected by MFA enforcement middleware.</div>
            <div>- Authorization: role middleware (RBAC) and tenant scoping (ABAC-like) for all tenant data access.</div>
            <div>- Session management: Secure/HttpOnly/SameSite supported and must be enabled in production policy.</div>
            <div>- Audit logging: key security/business events recorded with encrypted metadata and role-based redaction.</div>
            <div>- Edge security: Cloudflare used for DNS/CDN/WAF; origin protected by hosting firewall and optional provider controls where enabled.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-5">
    <div class="fw-bold">5. Testing Scope and Rules of Engagement</div>
    <div class="mt-2">
        Define the exact assets, endpoints, and test identities approved for testing. Do not include real production passwords in this
        document. Share credentials only through an approved secure channel and rotate them after testing.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
         <div class="fw-semibold mb-2">Assets and test access</div>
         <div class="table-responsive">
             <table class="table table-bordered table-sm align-middle">
                 <thead class="table-light">
                 <tr>
                     <th>Asset Name</th>
                     <th>URL / IP Address</th>
                     <th>Primary Endpoints in Scope</th>
                     <th>Test Account</th>
                     <th>Credentials</th>
                 </tr>
                 </thead>
                  <tbody>
                  <tr>
                      <td>Public Web Portal</td>
                      <td>N/A (no separate public portal)</td>
                      <td>
                          N/A
                      </td>
                      <td>{{ env('INSA_TEST_PUBLIC_USER', 'N/A') }}</td>
                      <td>{{ env('INSA_TEST_PUBLIC_CREDENTIALS', 'N/A') }}</td>
                  </tr>
                  <tr>
                      <td>Admin Web Portal</td>
                      <td>https://{{ env('INSA_TEST_DOMAIN', 'palabapay.parklandcollegeam.com') }}/login?biller_code={{ env('INSA_TEST_BILLER_CODE', 'BIRBIR_WATER') }}</td>
                      <td>
                          /login
                          <br>/admin/*
                      </td>
                      <td>{{ env('INSA_TEST_ADMIN_EMAIL', 'abraham.admin@birbir.com') }}</td>
                      <td>{{ env('INSA_TEST_ADMIN_PASSWORD', '[PROVIDE_SECURELY]') }}</td>
                  </tr>
                  <tr>
                      <td>Super Admin Web Portal</td>
                      <td>https://{{ env('INSA_TEST_DOMAIN', 'palabapay.parklandcollegeam.com') }}/super/login</td>
                      <td>
                          /super/login
                          <br>/super/*
                      </td>
                      <td>{{ env('INSA_TEST_SUPER_ADMIN_EMAIL', 'superadmin@palabapay.com') }}</td>
                      <td>{{ env('INSA_TEST_SUPER_ADMIN_PASSWORD', '[PROVIDE_SECURELY]') }}</td>
                  </tr>
                  <tr>
                      <td>Payment Provider Integration API</td>
                      <td>https://{{ env('INSA_TEST_DOMAIN', 'palabapay.parklandcollegeam.com') }} (same domain)</td>
                      <td>
                          /api/bill-inquiry
                          <br>/api/payment-confirmation
                      </td>
                      <td>{{ env('INSA_PROVIDER_TEST_ACCOUNT_OR_IP', 'N/A') }}</td>
                      <td>{{ env('INSA_PROVIDER_TEST_AUTH_METHOD', 'N/A') }}</td>
                  </tr>
                  </tbody>
              </table>
          </div>

        <div class="fw-semibold mb-2 mt-3">Notes for scope definition</div>
        <div>
            <div>- Include tenant/biller identification method used in production (subdomain or X-Biller-Code).</div>
            <div>- Include non-production environments (staging/UAT) if used for testing.</div>
            <div>- Test accounts should be non-personal and limited to agreed roles/tenants.</div>
            <div>- Provide credentials through an agreed secure channel and rotate after testing.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-5-1">
    <div class="fw-bold">5.1 Security Assumptions, Limitations, and Out-of-Scope</div>
    <div class="mt-2">
        This section makes explicit the assumptions used during testing, known limitations of the current test context, and items that are not included in scope.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Assumptions</div>
        <div class="mb-3">
            <div>- Testing is performed only on approved environments (Staging unless otherwise agreed) using authorized test accounts.</div>
            <div>- Cloudflare is active for the target domain and provides edge TLS termination and baseline WAF protections as configured by the system owner.</div>
            <div>- Application secrets (e.g., `APP_KEY`, payment provider keys) are protected and not disclosed to testers unless explicitly required for verification.</div>
            <div>- Payment provider callbacks are expected to originate from the provider and follow the agreed signing/verification scheme.</div>
        </div>

        <div class="fw-semibold mb-2">Limitations</div>
        <div class="mb-3">
            <div>- Shared hosting/cPanel limits deep infrastructure testing; testing focuses on the application, configuration, and exposed endpoints.</div>
            <div>- Third-party services (Cloudflare, hosting provider, payment provider) are treated as external dependencies and are not audited internally beyond integration security controls.</div>
            <div>- Availability/DoS testing is limited to non-disruptive methods unless explicitly approved in writing.</div>
        </div>

        <div class="fw-semibold mb-2">Out-of-Scope</div>
        <div>
            <div>- Physical security of hosting facilities and endpoint devices.</div>
            <div>- Source code review of third-party/vendor services (Cloudflare, payment provider, SMS/email provider).</div>
            <div>- Social engineering, phishing, and employee security awareness testing unless explicitly authorized.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-6">
    <div class="fw-bold">6. Threat Modeling and Risk Assessment</div>
    <div class="mt-2">
        This section documents identified threats, risk assessment, mitigation strategies, attack surface analysis, and security control mapping.
        The model follows STRIDE-style categories and is tailored to the current deployment (Cloudflare edge + cPanel shared hosting).
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Threat model diagram (STRIDE-style overview)</div>
        <div class="text-center">
        <pre class="mermaid mb-0">flowchart LR
    U[User Browser] --> CF[Cloudflare Edge]
    CF --> WEB[Web Server]
    WEB --> APP[Laravel Application]
    APP --> DB[(MySQL Database)]
    APP --> FS[(File Storage)]
    APP --> PAY[Payment Provider API]

    U -->|Login and Portal Access| APP
    PAY -->|Callbacks| APP
        </pre>
        </div>
        <div class="small text-muted mt-2">
            STRIDE focus areas: spoofing and credential abuse on login; tampering of payment callbacks; repudiation via missing logs;
            information disclosure from mis-scoped tenant data; denial of service on login/API; elevation of privilege via RBAC bypass.
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Attack surface analysis (entry points)</div>
        <div class="mb-3">
            <div>- Web endpoints:</div>
            <div class="ms-3">- `/login` (tenant-based login)</div>
            <div class="ms-3">- `/super/login` (super admin login)</div>
            <div class="ms-3">- `/admin/*`, `/worker/*`, `/gov/*`, `/super/*` (authenticated portals)</div>
            <div>- API endpoints:</div>
            <div class="ms-3">- `POST /api/bill-inquiry`</div>
            <div class="ms-3">- `POST /api/payment-confirmation`</div>
            <div class="ms-3">- `GET /api/health`</div>
            <div>- Third-party integrations:</div>
            <div class="ms-3">- Payment provider API and callbacks</div>
            <div class="ms-3">- Cloudflare edge (DNS/CDN/WAF)</div>
        </div>

        <div class="fw-semibold mb-2">Security assumptions and dependencies</div>
        <div>
            <div>- Cloudflare is configured and active for the production domain (TLS and WAF rules as applicable).</div>
            <div>- Hosting provider correctly isolates tenants at infrastructure level; application enforces tenant isolation at data layer.</div>
            <div>- APP_KEY and provider keys are protected and never exposed publicly.</div>
            <div>- Telebirr public key is configured for signature verification; allowlist IPs are configured if required.</div>
            <div>- Database backups are performed and protected (encrypted off-host storage recommended).</div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Risk assessment matrix</div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                <tr>
                    <th>Threat</th>
                    <th>Category</th>
                    <th>Impact</th>
                    <th>Likelihood</th>
                    <th>Priority</th>
                    <th>Mitigation (implemented or planned)</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>SQL injection against portal forms and filters</td>
                    <td>Tampering</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>High</td>
                    <td>Eloquent/Query Builder binding; validation; avoid raw SQL; code review checklist</td>
                </tr>
                <tr>
                    <td>Stored or reflected XSS via user-supplied fields</td>
                    <td>Information disclosure</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>High</td>
                    <td>Blade escaping; CSP via SecurityHeaders; validation; avoid rendering raw HTML</td>
                </tr>
                <tr>
                    <td>CSRF on state-changing endpoints</td>
                    <td>Spoofing</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>High</td>
                    <td>Laravel CSRF protection; SameSite cookies; avoid mutations via GET</td>
                </tr>
                <tr>
                    <td>Privilege escalation by bypassing role checks</td>
                    <td>Elevation of privilege</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>High</td>
                    <td>Role middleware; restricted route groups; MFA for super admin; audits for admin actions</td>
                </tr>
                <tr>
                    <td>Tenant data leakage (IDOR or missing biller scoping)</td>
                    <td>Information disclosure</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>Critical</td>
                    <td>Tenant middleware; TenantScoped models; composite unique keys with biller_id; controller filtering</td>
                </tr>
                <tr>
                    <td>Payment callback tampering or forged confirmation</td>
                    <td>Tampering</td>
                    <td>High</td>
                    <td>Medium</td>
                    <td>Critical</td>
                    <td>Signature verification; merchant validation; replay check; idempotency by txn id; IP allowlist; throttling</td>
                </tr>
                <tr>
                    <td>Brute force login and credential stuffing</td>
                    <td>Denial of service</td>
                    <td>Medium</td>
                    <td>High</td>
                    <td>High</td>
                    <td>Throttle login; Cloudflare WAF/rate limits; strong passwords; MFA for super admin</td>
                </tr>
                <tr>
                    <td>Information disclosure from logs, exports, or receipts</td>
                    <td>Information disclosure</td>
                    <td>High</td>
                    <td>Low</td>
                    <td>Medium</td>
                    <td>Encrypted casts for PII/payloads; audit redaction; access-controlled receipt routes; least privilege exports</td>
                </tr>
                <tr>
                    <td>DoS via API endpoints (bill inquiry/callback flooding)</td>
                    <td>Denial of service</td>
                    <td>Medium</td>
                    <td>Medium</td>
                    <td>Medium</td>
                    <td>Throttle middleware; Cloudflare protection; allowlist where applicable</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Security control mapping to threats</div>
        <div>
            <div>- RBAC middleware (Spatie roles/permissions) mitigates privilege escalation and unauthorized access.</div>
            <div>- Tenant isolation middleware and `biller_id` scoping mitigate cross-tenant data leakage and IDOR.</div>
            <div>- FormRequest validation mitigates malformed input, injection attempts, and inconsistent API payloads.</div>
            <div>- Blade escaping + CSP (SecurityHeaders) mitigates XSS and reduces script injection impact.</div>
            <div>- CSRF protection + SameSite cookies mitigates cross-site request forgery in web portals.</div>
            <div>- Force HTTPS + trusted proxy configuration mitigates downgrade and mixed-content risks.</div>
            <div>- Encrypted casts mitigate data-at-rest disclosure for PII, payloads, MFA secrets, receipts, and audit metadata.</div>
            <div>- Login throttling, API throttling, Cloudflare WAF mitigates brute force and DoS attacks.</div>
            <div>- Telebirr callback signature verification, replay checks, idempotency, and IP allowlist mitigate tampering and fraud.</div>
            <div>- Audit logging mitigates repudiation and supports investigation of security events.</div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-7">
    <div class="fw-bold">7. API Security Audit Requirements</div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">7.1 Purpose</div>
        <div class="mb-3">
            Define the minimum requirements for initiating an API security audit, ensure sufficient information is available for assessment, and align API operations with security best practices and standards for this deployment.
        </div>

        <div class="fw-semibold mb-2">7.2 Scope</div>
        <div class="mb-3">
            Applies to all APIs exposed or integrated by the system (internal/partner/external). In this deployment, the externally exposed endpoints are /api/bill-inquiry and /api/payment-confirmation; /api/health is non-sensitive.
        </div>

        <div class="fw-semibold mb-2">7.3 Responsibilities</div>
        <div class="mb-3">
            <div>- Requesting Organization (Customer): provide required documents, API details, test accounts/IPs, keys, and callback expectations.</div>
            <div>- Audit Team: assess materials against best practices, compliance standards, and organizational policies.</div>
            <div>- Third-Party Service Providers: disclose integrations that impact API security (Telebirr payment gateway, Cloudflare, email/SMS providers).</div>
        </div>

        <div class="fw-semibold mb-2">7.4 Detailed Requirements (Mandatory)</div>

        <div class="fw-semibold mb-2 mt-3">7.4.1 Request/Response File</div>
        <div class="mb-3">
            Provide sample request and response files for critical API operations, including successful and failed transactions, tailored to current behavior.
        </div>

        <div class="fw-semibold mb-2">Sample: Bill Inquiry (Success)</div>
        <div class="small text-muted">Endpoint: <code>POST /api/bill-inquiry</code></div>
        <div class="small text-muted mb-2">Headers: <code>X-Biller-Code</code> (tenant), optional <code>X-Merchant-Id</code> (merchant validation)</div>
        <pre class="mb-3"><code class="language-json">{
  "reference_code": "..."
}
</code></pre>
        <pre class="mb-3"><code class="language-json">{
  "biller_code": "...",
  "customer": {
    "name": "...",
    "meter_no": "...",
    "reference_code": "..."
  },
  "bill": {
    "bill_id": 123,
    "billing_month": "...",
    "amount": "...",
    "penalty_amount": "...",
    "total_amount": "...",
    "status": "...",
    "due_date": "..."
  }
}
</code></pre>

        <div class="fw-semibold mb-2">Sample: Bill Inquiry (Failure)</div>
        <div class="small text-muted mb-2">Example failure responses (HTTP code varies by condition)</div>
        <pre class="mb-3"><code class="language-json">{
  "message": "..."
}
</code></pre>

        <div class="fw-semibold mb-2">Sample: Payment Confirmation (Success)</div>
        <div class="small text-muted">Endpoint: <code>POST /api/payment-confirmation</code></div>
        <div class="small text-muted mb-2">Headers: <code>X-Biller-Code</code> (tenant), optional <code>X-Merchant-Id</code> (merchant validation)</div>
        <pre class="mb-3"><code class="language-json">{
  "merch_order_id": "...",
  "trans_id": "...",
  "payment_order_id": "...",
  "status": "...",
  "timestamp": 1730000000,
  "amount": 100,
  "bill_id": 123,
  "customer_id": 45,
  "sign": "..."
}
</code></pre>
        <pre class="mb-3"><code class="language-json">{
  "ack": true
}
</code></pre>

        <div class="fw-semibold mb-2">Sample: Payment Confirmation (Failure)</div>
        <div class="small text-muted mb-2">Example failure response</div>
        <pre class="mb-3"><code class="language-json">{
  "ack": false,
  "reason": "..."
}
</code></pre>

        <div class="fw-semibold mb-2 mt-3">7.4.2 Updated API Documentation</div>
        <div class="mb-3">
            <div>- API documentation (provided to INSA) includes: request parameters; required headers (X-Biller-Code, optional X-Merchant-Id); authentication/verification flow (tenant, merchant, signature, replay checks); response codes; JSON error formats used by our endpoints.</div>
            <div>- Change log / version history: noted in this document and release notes (no separate changelog file in repo).</div>
            <div>- Current version label: API v1.0 (Palaba Water Utility)</div>
        </div>

        <div class="fw-semibold mb-2">7.4.3 API Types</div>
        <div class="mb-3">
            <div>- API type: REST</div>
            <div>- Data format: JSON</div>
        </div>

        <div class="fw-semibold mb-2">7.4.4 API Endpoints and Functionality</div>
        <div class="table-responsive mb-3">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                <tr>
                    <th>Endpoint</th>
                    <th>Method</th>
                    <th>Purpose</th>
                    <th>Classification</th>
                    <th>Primary Controls</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>/api/bill-inquiry</td>
                    <td>POST</td>
                    <td>Return latest bill summary for a customer reference code</td>
                    <td>Partner / Integration</td>
                    <td>Tenant resolution, require tenant, optional merchant validation, IP allowlist, throttling</td>
                </tr>
                <tr>
                    <td>/api/payment-confirmation</td>
                    <td>POST</td>
                    <td>Confirm payment completion and update payment, bill, ledger, audit logs</td>
                    <td>Partner / Integration</td>
                    <td>Tenant resolution, require tenant, optional merchant validation, signature verification, replay check, idempotency, IP allowlist, throttling</td>
                </tr>
                <tr>
                    <td>/api/health</td>
                    <td>GET</td>
                    <td>Health check</td>
                    <td>Public</td>
                    <td>Minimal response; monitoring only</td>
                </tr>
                </tbody>
            </table>
        </div>

        <div class="small text-muted mb-3">
            Sample health response (no environment secrets):
            <pre class="mb-2"><code class="language-json">{
  "status": "running"
}</code></pre>
        </div>

        <div class="fw-semibold mb-2">7.4.5 Authentication Mechanism</div>
        <div class="mb-3">
            <div>- No OAuth/JWT; APIs rely on tenant and merchant verification plus signed callbacks.</div>
            <div>- Checks include:</div>
            <div class="ms-3">- Tenant identification via `X-Biller-Code` header or `biller_code` input.</div>
            <div class="ms-3">- Optional merchant validation using `X-Merchant-Id` header or `merchant_id` input (matched to tenant merchant_id).</div>
            <div class="ms-3">- Signature verification on payment confirmation payloads (RSA public key from Telebirr; openssl_verify in codebase).</div>
            <div class="ms-3">- Replay window checks (reject stale callbacks).</div>
            <div class="ms-3">- IP allowlisting (Telebirr IP allowlist middleware) when configured.</div>
            <div class="ms-3">- Throttling/rate limits on provider endpoints.</div>
            <div>- Token lifecycle/renewal/revocation: N/A (stateless signed callbacks; no bearer tokens issued).</div>
            <div class="mt-2 fw-semibold">INSA-facing hardening notes</div>
            <div class="ms-3">- If infrastructure allows, enable mTLS for Telebirr callbacks; otherwise enforce strict IP allowlists and monitor signature/replay failures.</div>
            <div class="ms-3">- Rotate Telebirr public key and merchant secrets on a schedule; alert on signature failures or replay attempts.</div>
            <div class="ms-3">- Keep structured audit logs for each callback decision (accepted/rejected, reason, tenant, merchant check, signature status, replay window result).</div>
            <div class="ms-3">- Maintain rate-limit counters and alarms on provider endpoints to detect abuse.</div>
        </div>

        <div class="fw-semibold mb-2">7.4.6 Third-Party Integrations</div>
        <div class="mb-3">
            <div>- Telebirr payment gateway: bill inquiry and payment confirmation callbacks.</div>
            <div>- Cloudflare: DNS/CDN/WAF at the edge (trusted proxies configured).</div>
            <div>- Email/SMS provider: notifications if configured.</div>
            <div>- Security risks: dependency on provider security; mitigated via signature verification, IP allowlisting, rate limiting, and dependency audits.</div>
        </div>

        <div class="fw-semibold mb-2">7.4.7 Compliance and Regulatory Requirements</div>
        <div class="mb-3">
            <div>- PCI DSS: Not in scope (no cardholder data is stored/processed by the app).</div>
            <div>- GDPR: Not primary scope (service is not targeted to EU/EEA data subjects).</div>
            <div>- Local/Ethiopia: Subject to Ethiopian Data Protection Proclamation for PII; follow encryption and access control practices already implemented.</div>
            <div>- Industry obligations: Utility payment service expectations for audit logging, integrity of billing/payment flows, and secure handling of PII.</div>
        </div>

        <div class="fw-semibold mb-2">7.4.8 Authorization and Access Control</div>
        <div class="mb-3">
            <div>- Integration endpoints: authorization via tenant scope, optional merchant check, signature verification, IP allowlist.</div>
            <div>- Web portals: RBAC via Spatie roles/permissions; tenant isolation (biller_id) for all tenant data; Super Admin protected by MFA.</div>
            <div>- Least privilege: enforced via route middleware and tenant scoping in controllers/models.</div>
        </div>

        <div class="fw-semibold mb-2">7.4.9 Test Account</div>
        <div>
            <div>- API/provider: use provider sandbox credentials, IP allowlist, and signed request samples for success/failure/replay/invalid signature cases.</div>
            <div>- Web portals: test accounts listed in Section 5 (Testing Scope and Rules of Engagement) for Admin and Super Admin; no public portal account.</div>
        </div>
    </div>
</div>

<div class="alert alert-info mb-3" role="alert" id="section-8">
    <div class="fw-bold">8. Previous Security Testing Reports and Retesting Evidence</div>
    <div class="mt-2">
        Provide prior security testing artifacts, remediation evidence, and re-audit documents. If no prior security testing has been performed,
        state "Not Available" and include a plan/timeline for the first assessment.
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="fw-semibold mb-2">Reports and remediation artifacts</div>
        <div class="mb-3">
            <div>- First phase security audit report: [LINK_OR_ATTACHMENT_NAME]</div>
            <div>- Re-audit / remediation verification report: [LINK_OR_ATTACHMENT_NAME]</div>
            <div>- Vulnerability tracking (ticket list / spreadsheet): [LINK_OR_ATTACHMENT_NAME]</div>
        </div>

        <div class="fw-semibold mb-2">Evidence of fixes implemented</div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                <tr>
                    <th>Finding ID</th>
                    <th>Finding summary</th>
                    <th>Severity</th>
                    <th>Fix implemented</th>
                    <th>Evidence</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>[ID]</td>
                    <td>[DESCRIPTION]</td>
                    <td>[LOW/MED/HIGH/CRITICAL]</td>
                    <td>[WHAT_CHANGED]</td>
                    <td>[PR_LINK / COMMIT / SCREENSHOT / TEST_RESULT]</td>
                    <td>[OPEN/FIXED/VERIFIED]</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="alert alert-secondary" role="alert">
    <div class="fw-semibold">Note</div>
    <div class="mt-1">
        Secure coding standard documentation is defined in Section 4.1 above and in the repository file `SECURITY.md`.
    </div>
</div>

<div class="alert alert-primary mb-3" role="alert" id="section-9">
    <div class="fw-bold">9. Contact Information and Communication</div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Email Address</th>
                    <th>Phone Number</th>
                </tr>
                </thead>
                <tbody>
                 <tr>
                     <td>{{ env('INSA_PRIMARY_CONTACT_NAME', 'Abraham Tibebu') }}</td>
                     <td>{{ env('INSA_PRIMARY_CONTACT_ROLE', 'Lead Developer') }}</td>
                     <td>{{ env('INSA_PRIMARY_CONTACT_EMAIL', 'abst738@gmail.com') }}</td>
                     <td>{{ env('INSA_PRIMARY_CONTACT_PHONE', '0955886709') }}</td>
                 </tr>
                 <tr>
                     <td>{{ env('INSA_SECONDARY_CONTACT_NAME', 'Natinael Samuel') }}</td>
                     <td>{{ env('INSA_SECONDARY_CONTACT_ROLE', 'Cofounder and Marketer') }}</td>
                     <td>{{ env('INSA_SECONDARY_CONTACT_EMAIL', 'natiman1987@gmail.com') }}</td>
                     <td>{{ env('INSA_SECONDARY_CONTACT_PHONE', '0942588214') }}</td>
                 </tr>
                 </tbody>
             </table>
         </div>
     </div>
 </div>
