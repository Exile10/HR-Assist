# Architecture

## High-level

```
                ┌───────────────────────────────────────────────┐
                │                   Web / API                   │
                │  Blade dashboards     REST API (Sanctum)      │
                └─────────────────────┬─────────────────────────┘
                                      │
                ┌─────────────────────▼─────────────────────────┐
                │            HTTP layer (controllers)           │
                │   Form Requests · Policies · API Resources    │
                └─────────────────────┬─────────────────────────┘
                                      │
                ┌─────────────────────▼─────────────────────────┐
                │           Service layer (domain logic)        │
                │  CompanyService · HrService · ExperienceSvc   │
                │  IdentityClaimService · VerificationSvc       │
                │  FraudEngine · AuditService · NationalIdClient│
                └─────────────────────┬─────────────────────────┘
                                      │
            ┌─────────────┬───────────┼───────────┬─────────────┐
        ┌───▼───┐    ┌────▼────┐  ┌───▼───┐  ┌────▼────┐  ┌─────▼─────┐
        │ MySQL │    │  Redis  │  │ Queue │  │ Identity│  │ S3 / local│
        │ OLTP  │    │ + cache │  │workers│  │ provider│  │ storage   │
        └───────┘    └─────────┘  └───────┘  └─────────┘  └───────────┘
```

The audit log sits across every state-changing path: each service writes a
hash-chained row to `audit_logs` before returning, so every change is
attributable to the actor that caused it.

## Identity and authorization

- **National ID is the person identifier.** `employees` is keyed by
  `national_id`. `work_experiences` carry both an `employee_id` foreign key
  and a denormalised `national_id` so lookups are fast even when the NRB
  upstream is unreachable.
- **Users are claims on identities.** A `users` row has an optional
  `national_id`. Claiming verifies the link via `employee_profiles` and the
  identity-claim flow.
- **RBAC is hand-rolled** — see `roles`, `permissions`, `permission_role`,
  `role_user`. Roles can be company-scoped (Head HR / Standard HR carry
  `role_user.company_id`); System Admin and Employee live at
  `company_id = NULL`.
- **`Gate::before` short-circuits** all permission checks for `system_admin`.

## Hash-chain audit

Every service-layer state change calls `AuditService::record()`. Each row
stores

```
current_hash = sha256( previous_hash || canonical_json(payload) || secret )
```

The previous hash is read inside a `SELECT … FOR UPDATE`, so concurrent
writers can't fork the chain. `php artisan audit:verify-chain` (cron at
02:00 UTC) walks the entire chain and reports the first row whose hash
doesn't match.

In production, the runtime DB user has no `UPDATE` or `DELETE` on
`audit_logs`, `activity_logs`, `login_histories`, or `api_logs`. That's
the actual tamper barrier; the chain is the detection.

## ERD (Mermaid)

Render anywhere with Mermaid support (GitHub, VS Code, Obsidian):

```mermaid
erDiagram
    USERS ||--o{ ROLE_USER : has
    ROLES ||--o{ ROLE_USER : assigned_to
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : in
    USERS ||--o{ LOGIN_HISTORIES : produces
    USERS ||--o{ AUDIT_LOGS : actor
    USERS ||--o{ NOTIFICATIONS : receives

    COMPANIES ||--o{ DEPARTMENTS : owns
    COMPANIES ||--o{ HR_PROFILES : employs
    COMPANIES ||--o{ HEAD_HR_PROFILES : has
    COMPANIES ||--o{ WORK_EXPERIENCES : records

    USERS ||--o{ HR_PROFILES : is
    USERS ||--o{ HEAD_HR_PROFILES : is
    USERS ||--o| EMPLOYEE_PROFILES : claims

    EMPLOYEES ||--o{ WORK_EXPERIENCES : subject_of
    EMPLOYEES ||--o{ NATIONAL_ID_VERIFICATIONS : checked_via
    EMPLOYEES ||--o| EMPLOYEE_PROFILES : claimed_by

    WORK_EXPERIENCES ||--o| EMPLOYMENT_TERMINATIONS : ends_with
    WORK_EXPERIENCES ||--o{ EXPERIENCE_STATUSES : transitions
    WORK_EXPERIENCES ||--o{ ATTACHMENTS : has
    WORK_EXPERIENCES ||--o{ DISPUTES : challenged_by
    WORK_EXPERIENCES ||--o{ FRAUD_FLAGS : flagged_in
```

## Key invariants

| Invariant | Where it's enforced |
|---|---|
| HR cannot record their own experience | `ExperienceService::create` (NID compare) |
| Standard HR cannot record for other HR staff at their company | `ExperienceService::create/terminate` (active `hr_profiles` lookup) |
| Head HR's own employment is auto-recorded on appointment | `HrService::appointHeadHr` → `ExperienceService::createHeadHrDraft` |
| Predecessor's record auto-terminated on succession | `HrService::appointHeadHr` → `ExperienceService::autoTerminatePreviousHeadHr` |
| Finalised experiences are immutable | `WorkExperience::isFinalized()` + service-layer rejection |
| Termination is append-only | Separate `employment_terminations` table |
| Single active Head HR per company | `HrService::appointHeadHr` revokes prior |
| Audit log tamper-evident | sha256 chain + nightly verifier + DB grants |
| Verified National ID is locked on the user | `User::isNidLocked()` + form disable + service safety net |
| HR cannot terminate their own record | `ExperienceService::terminate` (NID self-check) |

## Modules

1. Authentication & Authorization
2. Company Management
3. HR Management (Head HR / Standard HR)
4. Experience Management (create, finalize, terminate)
5. National ID Verification (Smile ID / Korapay)
6. Search / Verification (multi-company history with score)
7. Notifications (mail + database channels)
8. Audit & Compliance (hash chain, evidence export)
9. Activity Logging (every controller action)
10. Reports & Analytics
11. Disputes (employee → admin)
12. Identity Claim (user → admin → photo shred)
13. System Administration (companies, fraud, audit)
