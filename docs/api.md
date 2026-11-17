# ASR mobile API v1

Minimal JSON API for the future mobile app (Phase 9 contract §6.3, §8.3; ADR P9-G, P9-H). Base URL:
`{APP_URL}/api/v1`. Every request sends `Accept: application/json`; errors are JSON (`{"message": …}`, plus
`errors` for validation). Messages follow the request locale (Arabic by default).

## Authentication

Sanctum personal access tokens, sent as `Authorization: Bearer <token>`.

- A token is issued per device (`device_name`), carries the ability `mobile` and expires after
  `asr.api.token_ttl_days` (90 days). An expired or revoked token answers `401`.
- Sign-in follows the web rules: the same `auth.failed` message for an unknown e-mail address and a wrong password;
  accounts that may not use the panels (pending, suspended, rejected, deleted, unverified e-mail) answer `403`
  (`api.inactive`), also later with a valid token.
- Accounts with confirmed two-factor authentication must send a TOTP `code` or a `recovery_code` (used once).
- Resetting the password revokes every token of the account and the devices they registered.
- Limits: `POST /tokens` 5 per minute per e-mail and IP, 20 per minute per IP; other endpoints
  `asr.api.per_minute` (60) per minute per member. Over the limit: `429` with `Retry-After`.

## Endpoints

| Method and path | Body / query | Success |
|---|---|---|
| `POST /tokens` | `email`, `password`, `device_name` (≤ 100), `code`?, `recovery_code`? | `201` `{token, token_type: "Bearer", expires_at, user}` |
| `DELETE /tokens/current` | — | `204`; the token and the devices it registered are deleted |
| `GET /me` | — | `200` `{data: User}` |
| `POST /devices` | `token` (FCM, ≤ 512), `platform` (`android`, `ios`, `web`), `name`? (≤ 100) | `201` new, `200` existing token (re-bound to the caller) `{data: Device}` |
| `DELETE /devices/{uuid}` | — | `204`; another member's device `404` |
| `GET /notifications` | `unread=1`?, `per_page` (1-50, default 20), `page` | `200` paginated `{data: Notification[], links, meta}` with `meta.unread_count` |
| `POST /notifications/{id}/read` | — | `200` `{data: Notification}`; another member's `404` |

Errors: `401` missing/invalid/expired token, `403` inactive account, `404` unknown or foreign item, `422` validation
(`email` for wrong credentials, `code` / `recovery_code` for the second factor), `429` throttled.

## Resources

**User** — `uuid`, `name`, `name_ar`, `email`, `locale`, `role` `{value, label}` | null, `institution`
`{uuid, name}` | null, `avatar_url` | null, `unread_notifications`. No phone number and no internal ids.

**Device** — `uuid`, `platform`, `name`, `last_seen_at`, `created_at`. The FCM token is never returned. A member keeps
at most `asr.api.devices_max` (10) devices; the least recently seen are dropped.

**Notification** — `id` (UUID), `category` | null, `title`, `body` | null (plain text), `url` | null (first action
link, only when it points to this platform), `read_at` | null, `created_at`. Dates are ISO 8601.

## Example

```http
POST /api/v1/tokens
Accept: application/json
Content-Type: application/json

{"email": "member@example.dz", "password": "…", "device_name": "Pixel 8", "code": "123456"}
```

```json
{
  "token": "12|Qm…",
  "token_type": "Bearer",
  "expires_at": "2027-02-15T10:00:00+01:00",
  "user": {"uuid": "…", "name": "…", "name_ar": "…", "email": "member@example.dz", "locale": "ar",
           "role": {"value": "student", "label": "طالب"}, "institution": {"uuid": "…", "name": "…"},
           "avatar_url": null, "unread_notifications": 3}
}
```

## Not in v1

Push sending (devices are only stored), content endpoints (feed, events, messages), token listing and refresh.
