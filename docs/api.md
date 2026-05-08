# REST API

Base URL: `/api/v1`. All requests and responses are JSON. Authenticate with a
Bearer token issued by `POST /auth/login`. The login response includes the
user's roles and the abilities encoded into the token (`role:<slug>` and the
permission slugs the user holds).

Errors follow Laravel's standard validation format:

```json
{ "message": "…", "errors": { "field": ["…"] } }
```

Business-rule violations also include a stable `code`:

```json
{ "message": "Only the Head HR (or a system administrator) can record work experiences for HR staff at this company.",
  "code": "standard_hr_collusion_forbidden" }
```

## Auth

| Method | Path | Body | Notes |
|---|---|---|---|
| POST | `/auth/register` | first_name, last_name, email, password, national_id? | Creates an Employee user |
| POST | `/auth/login` | email, password, device_name? | Returns `access_token` (or 2FA challenge token) |
| POST | `/auth/forgot-password` | email | |
| POST | `/auth/reset-password` | token, email, password, password_confirmation | |
| POST | `/auth/2fa/challenge` | code OR recovery_code | Requires the 2FA challenge token from `/auth/login` |
| POST | `/auth/2fa/enable` | — | Returns secret + otpauth_url |
| POST | `/auth/2fa/confirm` | code | Confirms 2FA setup |
| POST | `/auth/2fa/disable` | — | |
| GET | `/auth/me` | — | Current user + roles |
| POST | `/auth/logout` | — | |

## Companies (system_admin)

| Method | Path | Notes |
|---|---|---|
| GET | `/companies?search=&status=&per_page=` | List & filter |
| POST | `/companies` | Create |
| GET | `/companies/{uuid}` | Show |
| PATCH | `/companies/{uuid}` | Update |
| POST | `/companies/{uuid}/suspend` | |
| POST | `/companies/{uuid}/activate` | |

## HR

| Method | Path | Required permission |
|---|---|---|
| GET | `/companies/{uuid}/hr` | `hr.manage` |
| POST | `/companies/{uuid}/hr` | `hr.manage` |
| POST | `/companies/{uuid}/hr/{hrProfile}/suspend` | `hr.manage` |
| POST | `/companies/{uuid}/hr/{hrProfile}/reinstate` | `hr.manage` |
| POST | `/companies/{uuid}/hr/{hrProfile}/promote` | `hr.manage` |
| POST | `/companies/{uuid}/head-hr` | `head_hr.appoint` |
| DELETE | `/companies/{uuid}/head-hr/{headHrProfile}` | `head_hr.revoke` |

## Experiences

| Method | Path | Required |
|---|---|---|
| GET | `/experiences?national_id=&company_id=&per_page=` | scoped by role |
| POST | `/companies/{uuid}/experiences` | `experience.create` |
| GET | `/experiences/{uuid}` | `experience.view` |
| POST | `/experiences/{uuid}/terminate` | `experience.terminate` |

`POST /companies/{uuid}/experiences` body:

```json
{
  "national_id": "12345678",
  "first_name": "Asha",
  "last_name": "Mwangi",
  "job_title": "Backend Engineer",
  "employment_type": "full_time",
  "start_date": "2023-03-01",
  "end_date": null,
  "responsibilities": "Built billing service…",
  "skills": ["php", "mysql"],
  "supervisor_name": "M. Kamau",
  "location": "Nairobi"
}
```

Server-enforced rules:

- HR's own `national_id` cannot match the payload (`self_experience_forbidden`).
- A Standard HR cannot record for another HR at the same company
  (`standard_hr_collusion_forbidden`). Only the company's Head HR or a
  system admin may.
- The record is created in `finalized` state and gets an `integrity_hash`.
- The fraud engine runs synchronously; flags appear in `/fraud/flags`.

`POST /experiences/{uuid}/terminate` body:

```json
{
  "termination_date": "2025-12-15",
  "termination_type": "resignation",
  "reason": "Voluntary resignation",
  "remarks": "Two-week notice served."
}
```

## Verification & Search

| Method | Path | Body |
|---|---|---|
| POST | `/verifications/search` | `national_id`, `purpose?` |
| GET | `/me/history` | — (uses the signed-in user's NID) |

Response (abridged):

```json
{
  "subject_national_id": "12345678",
  "identity_verified": true,
  "experience_count": 2,
  "verification_score": 90,
  "experiences": [{
    "company": "Acme Ltd",
    "job_title": "Engineer",
    "start_date": "2023-03-01",
    "end_date": "2025-12-15",
    "responsibilities": "Built billing service…",
    "termination": { "type": "resignation", "date": "2025-12-15", "reason": "…" }
  }]
}
```

## Disputes

| Method | Path | Required |
|---|---|---|
| GET | `/disputes` | scoped |
| POST | `/experiences/{uuid}/disputes` | `dispute.create` |
| POST | `/disputes/{uuid}/resolve` | `audit.view` |

## Audit & Fraud (system_admin / audit roles)

| Method | Path | Required |
|---|---|---|
| GET | `/audit/logs?action=&actor_id=&subject_type=` | `audit.view` |
| GET | `/audit/verify-chain` | `audit.view` |
| GET | `/audit/export?subject_type=&subject_id=` | `audit.export` |
| GET | `/fraud/flags?status=&severity=` | `fraud.investigate` |
| POST | `/fraud/flags/{flag}/assign` | `fraud.investigate` |
| POST | `/fraud/flags/{flag}/resolve` | `fraud.resolve` |

## Rate limits

- `/auth/register`, `/auth/login`: 10 requests / minute / IP
- `/auth/forgot-password`, `/auth/reset-password`: 5 / min / IP
- All others: Sanctum default (60 / min / user)
