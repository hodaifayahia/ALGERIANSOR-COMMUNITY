# QA accounts

> **QA and demo environments only.** These accounts are created by the demo seeders and `QaAccountsSeeder`, which run
> only in the `local`, `testing`, `demo` and `qa` environments (`DemoUserSeeder::ENVIRONMENTS`). They never exist in
> production. Every password is **`password`**.

Reset them at any time with `bash scripts/qa/setup.sh` (fresh migration + full demo data).

## Université de Ghardaïa (primary institution)

| Role | E-mail | Panel | Notes |
|---|---|---|---|
| National admin | `admin@univ-ghardaia.dz` | `/admin` | No 2FA yet: the panel makes them enrol on first sign-in |
| National admin, 2FA enrolled | `qa.admin@univ-ghardaia.dz` | `/admin` | TOTP secret below; for automated 2FA tests |
| Institution admin | `institution.admin@univ-ghardaia.dz` | `/admin` (own institution only) | |
| Media & communication cell | `media@univ-ghardaia.dz` | `/student` + media resources in `/admin` | Student with the `media_cell` role |
| Teacher (approved) | `teacher@univ-ghardaia.dz` | `/teacher` | |
| Teacher (pending) | `pending.teacher@univ-ghardaia.dz` | none | Must be refused until approved |
| Student L3 (main journeys) | `student@univ-ghardaia.dz` | `/student` | Onboarded, has demo activity |
| Student L1 | `qa.student.l1@univ-ghardaia.dz` | `/student` | |
| Student M2 | `qa.student.m2@univ-ghardaia.dz` | `/student` | |
| New student (not onboarded) | `newstudent@univ-ghardaia.dz` | onboarding wizard | L1 |
| Alumni | `alumni@univ-ghardaia.dz` | `/student` | Graduated 2025 |
| Staff | `staff@univ-ghardaia.dz` | `/student` | |

## Partners

| Role | E-mail | Panel | Notes |
|---|---|---|---|
| Partner (approved) | `partner@example.com` | `/partner` | Owner of the first demo organisation |
| Partner (pending) | `qa.pending.partner@example.com` | none | A pending **application** only: partner accounts are created when an admin approves (ADR-044). Also `demo.applicant1–3@example.com` |

## Demo University (second institution, code `DEMO`, for isolation tests)

| Role | E-mail | Panel |
|---|---|---|
| Institution admin | `admin@demo-university.test` | `/admin` (Demo University only) |
| Teacher | `teacher@demo-university.test` | `/teacher` |
| Student | `student01@demo-university.test` (to `student20@`) | `/student` |

## Two-factor authentication of `qa.admin@univ-ghardaia.dz`

- TOTP secret (Base32): `JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP` (add it to an authenticator app, or compute codes in tests)
- Recovery codes: `qa-recovery-code-01` … `qa-recovery-code-08`

These values are public in the repository (`database/seeders/QaAccountsSeeder.php`): never reuse them anywhere else.
