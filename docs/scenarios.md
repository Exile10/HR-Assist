# Test scenarios

`MasterSeeder` creates one curated account per real-world flow worth
exercising, plus enough bulk volume (roughly 15 companies, 80 employees,
150 work experiences, 45 fraud flags) to test pagination, search, and
filter UIs. Run after a fresh migration:

```bash
docker compose exec app php artisan migrate:fresh
docker compose exec app php artisan db:seed --class=Database\\Seeders\\MasterSeeder
```

All passwords: **`Demo!Pass2026`**.

## System

| Email | Notes |
|---|---|
| `admin@hrassist.local` | Full system override. |

## HR — operations

| Email | Notes |
|---|---|
| `head.acme@hrassist.local` | Head HR at Acme Ltd only. |
| `head.multi@hrassist.local` | Head HR at Globex **and** Standard HR at Initech. The sidebar shows the multi-company switcher. |
| `hr.acme@hrassist.local` | Standard HR at Acme. NID `70000012` — try recording for that NID to trigger the self-block. |
| `hr.multi@hrassist.local` | Standard HR at Acme + Initech simultaneously. |
| `hr.alsoemployee@hrassist.local` | HR at Stark, also has personal work history at Globex + Umbrella. |

## HR lifecycle

| Email | Notes |
|---|---|
| `revoked.headhr@hrassist.local` | Was Head HR at Umbrella; replaced by a successor. Sidebar now reads "Employee". Their tenure was auto-terminated. |
| `newhead.umbrella@hrassist.local` | The replacement Head HR at Umbrella. Has an unfinalized auto-draft sitting at `/hr/my-head-hr-record`. |
| `promoted.headhr@hrassist.local` | A Standard HR at Stark who was just promoted. Same auto-draft to finalize. |

## Employees

| Email | Notes |
|---|---|
| `emp.verified@hrassist.local` | NID `12345678` (locked). Two jobs across Globex → Acme. |
| `emp.unverified@hrassist.local` | NID `12345679` set, never verified. Has one active job. |
| `emp.pending@hrassist.local` | Submitted ID photo. Sign in as admin → Identity claims. |
| `emp.rejected@hrassist.local` | Last claim rejected; can resubmit. |
| `emp.noid@hrassist.local` | Account exists, no NID. `/me` prompts to link. |
| `emp.multi@hrassist.local` | NID `12345682`. Active at Acme + Initech simultaneously. |
| `emp.rehired@hrassist.local` | NID `12345683`. Acme → Globex → Acme. |
| `emp.terminated@hrassist.local` | NID `12345684`. One terminated record. |
| `emp.disputes@hrassist.local` | NID `12345686`. Disputes in every state. |
| `emp.2fa@hrassist.local` | 2FA already enabled. See secret + recovery codes below. |
| `emp.suspended@hrassist.local` | `status=suspended`. Login is blocked. |
| `emp.deleted@hrassist.local` | Account is soft-deleted; cannot log in. NID `12345688` still has work history searchable by HR. |

## 2FA test data

For `emp.2fa@hrassist.local`:

- **TOTP secret** (manual-entry into Google Authenticator / 1Password / Authy):
  `JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP`
- **Recovery codes** (each works once):
  `aaaaa-bbbbb`, `ccccc-ddddd`, `eeeee-fffff`,
  `ggggg-hhhhh`, `iiiii-jjjjj`, `kkkkk-lllll`,
  `mmmmm-nnnnn`, `ooooo-ppppp`

## Unlinked canonical employees

Searchable by HR via NID, no user account exists.

| NID | Person | History |
|---|---|---|
| `22000001` | Joy Cheruiyot | Single active job at Acme. |
| `22000002` | Kelvin Onyango | Globex (terminated) → Initech (active). |
| `22000003` | Linda Wachira | Long history — five jobs across all named companies. |
| `22000004` | Mohamed Hassan | Short stints. Likely fraud-flagged. |

## Suggested test paths

1. **Self-block**: as `hr.acme@hrassist.local`, try to record an experience
   with `national_id=70000012`. Red toast.
2. **Anti-collusion**: as `hr.acme@`, try `national_id=70000013` (which is
   `hr.multi@`, also Standard HR at Acme). Red toast. Sign in as
   `head.acme@` and the same record succeeds.
3. **Head HR draft**: as `promoted.headhr@hrassist.local`, sidebar →
   "My Head HR record" → fill in responsibilities. The previous Stark
   Head HR's tenure was auto-terminated when this user was promoted.
4. **2FA**: sign in as `emp.2fa@` with password → 2FA challenge → enter a
   six-digit code from your authenticator app, or any unused recovery code.
5. **Disputes triage**: as `admin@`, sidebar → Disputes → filter by status →
   open the disputes raised by `emp.disputes@`. Resolve the open one.
6. **Identity claim review**: as `admin@`, sidebar → Identity claims →
   review the pending claim from `emp.pending@`. Approve or reject. The
   photo is shredded immediately after review.
7. **Suspended login**: try `emp.suspended@` → friendly suspended-account
   error.
8. **Soft-deleted recall**: try `emp.deleted@` to log in (fails). Sign in
   as `hr.acme@` and search NID `12345688` — work history still appears.
9. **Multi-company switcher**: as `head.multi@`, sidebar dropdown switches
   between Globex (Head HR) and Initech (Standard HR).
10. **Audit chain tamper detection**:
    ```bash
    docker compose exec mysql mysql -uhr_assist -psecret hr_assist \
      -e "UPDATE audit_logs SET action='TAMPERED' ORDER BY id LIMIT 1;"
    docker compose exec app php artisan audit:verify-chain
    # → "Audit chain broken — first bad row id: 1"
    ```
