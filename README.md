# Notification Fanout Microservice (MVP) — Laravel

A backend microservice that receives notification events from multiple
(mock) source systems, fans each event out into per-recipient/per-channel
delivery jobs, sends them through pluggable providers, and tracks delivery
status with automatic retries.

Built for the "Notification Fanout Microservice" internship brief. All
data in this project is fake — no real systems, credentials, or user data
are used anywhere.

## Stack

- **Laravel 11** (PHP 8.3) — chosen for fast API development, a built-in
  queue abstraction (jobs, retries, backoff) that maps directly onto R-7/R-9,
  and Eloquent for a clear, testable data model.
- **PostgreSQL** — relational, strong support for unique constraints (our
  idempotency guard) and JSON columns (event payloads).
- **Database-backed queue** (`QUEUE_CONNECTION=database`) — no extra
  infrastructure (like Redis) needed for an MVP; the `jobs`/`failed_jobs`
  tables give us a durable, inspectable queue out of the box. Swapping to
  Redis/SQS later is a one-line config change, not a code change.
- **Docker Compose** — `postgres`, `app` (API), `worker` (queue consumer).

## Quick start

```bash
cp .env.example .env      # already fake/local values, safe to use as-is
docker compose up --build
```

This will: start Postgres → run migrations → seed 2 mock source systems +
notification templates → start the API on `http://localhost:8000` → start
a queue worker processing deliveries in the background.

Health check: `curl http://localhost:8000/api/health`

### Run the mock source systems

Two mock source systems are seeded (Section 6): a mock PM tool and a mock
CRM, each with its own fake API key (see `.env` → `PM_SYSTEM_API_KEY`,
`CRM_SYSTEM_API_KEY`). Trigger them from inside the `app` container:

```bash
docker compose exec app php artisan mock:pm-system --recipient=alice@example.com
docker compose exec app php artisan mock:crm-system --recipient=sales.bob@example.com
```

Each prints the payload it sent and the API's response. Run the **same**
command with `--event-id=demo-1` twice to see idempotency in action (second
call returns `"duplicate": true` and creates zero extra deliveries).

Trigger a fake provider outage + watch the retry/backoff behaviour:

```bash
docker compose exec app php artisan mock:pm-system --simulate-failure --channels=email
docker compose exec worker php artisan queue:failed   # after retries exhaust
```

### Run the tests

```bash
docker compose exec app php artisan test
# or, without docker (needs php + sqlite):
composer install && php artisan test
```

Tests use SQLite in-memory + the `sync` queue driver so they run fast and
don't touch Postgres.

## API

All endpoints are versioned under `/api/v1`. Ingestion requires the
`X-API-Key` header of a registered, active source system; read endpoints
are open in this MVP (a real deployment would put them behind separate
internal auth — out of scope per Section 4).

| Method | Path | Auth | Purpose |
|---|---|---|---|
| POST | `/api/v1/events` | source system API key | Ingest a notification event (R-2) |
| GET | `/api/v1/events/{id}` | – | View an event + its deliveries (R-8) |
| GET | `/api/v1/deliveries/{id}` | – | View one delivery's status/history (R-8) |
| GET | `/api/v1/users/{recipient}/notifications` | – | List a user's in-app notifications (R-5.1) |
| PATCH | `/api/v1/notifications/{id}/read` | – | Mark an in-app notification read |
| GET | `/api/health` | – | Liveness check |

**POST /api/v1/events** body:

```json
{
  "event_id": "task-42-assigned",
  "event_type": "task_assigned",
  "recipients": ["alice@example.com", "bob@example.com"],
  "channels": ["in_app", "email"],
  "data": { "task_title": "Design the retry policy", "project_name": "Notif Service" }
}
```

Optional fields for demoing failure handling: `"simulate_failure": true`
and `"simulate_failure_recipients": ["alice@example.com"]` (defaults to all
recipients on the channel if omitted) — read by the fake email provider
only, never sent to a real system.

Response (`201`, or `200` if this `event_id` was already seen from this
source system):

```json
{
  "duplicate": false,
  "event": { "id": 1, "event_id": "task-42-assigned", "status": "fanned_out", "...": "..." },
  "deliveries": [
    { "id": 1, "recipient": "alice@example.com", "channel": "in_app", "status": "sent", "attempts": 0, "last_error": null },
    { "id": 2, "recipient": "alice@example.com", "channel": "email", "status": "sent", "attempts": 0, "last_error": null },
    { "id": 3, "recipient": "bob@example.com", "channel": "in_app", "status": "sent", "attempts": 0, "last_error": null },
    { "id": 4, "recipient": "bob@example.com", "channel": "email", "status": "sent", "attempts": 0, "last_error": null }
  ]
}
```

## Architecture

```
Mock source system (PM / CRM)
        │  X-API-Key + POST /api/v1/events
        ▼
AuthenticateSourceSystem middleware  (R-1)
        ▼
EventController::store               (R-2, R-3)
   1. validate payload
   2. look up (source_system_id, event_id) → duplicate? return existing
   3. otherwise: store NotificationEvent, fan out N recipients × M channels
      into Delivery rows (all pending), inside one DB transaction
   4. dispatch one SendDeliveryJob per Delivery onto the queue
        ▼
queue worker (separate process) → SendDeliveryJob::handle            (R-7)
   1. render template for (event_type, channel) with event payload   (R-6)
   2. resolve provider for channel, call provider->send()
   3. success → delivery.status = sent
      failure → delivery.status = failed, attempts++, last_error set,
                re-throw → Laravel retries per $tries/backoff()       (R-9)
   4. final failure → failed() → delivery.status = dead_letter
```

### Data model

- `source_systems` — registered clients; only an `api_key_hash` is stored,
  never the plaintext key.
- `notification_events` — one row per received event; **unique
  (source_system_id, event_id)** is the DB-level idempotency guard.
- `deliveries` — one row per (event × recipient × channel); has its own
  `status`, `attempts`, `last_error` so each fan-out branch is tracked and
  retried independently.
- `notification_templates` — `(event_type, channel)` → body/subject with
  `{{placeholder}}` tokens.
- `in_app_notifications` — created by `InAppProvider` on successful send;
  what `GET /users/{recipient}/notifications` reads from.

### Provider abstraction (extensibility, R-5/R-11.6)

`ProviderInterface::send(Delivery, renderedContent): void`. `config/notifications.php`
maps a channel string to a provider class. Adding SMS later means: write
`SmsProvider implements ProviderInterface`, add one line to the config —
`SendDeliveryJob`, the fanout logic, and the retry mechanism are
untouched.

### Email delivery

The `email` channel (`FakeEmailProvider`) sends through
[Mailtrap](https://mailtrap.io)'s SMTP sandbox — messages land in a
Mailtrap test inbox, never a real recipient, so it's safe to leave wired
up for local dev. Credentials go in `.env` (`MAIL_MAILER`, `MAIL_HOST`,
`MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`,
`MAIL_FROM_NAME`) — see `.env.example` for placeholder values and replace
`MAIL_USERNAME`/`MAIL_PASSWORD` with your own Mailtrap sandbox inbox's SMTP
credentials. The `simulate_failure` / `simulate_failure_recipients` demo
mechanism (see Retry policy below) is unaffected — it still throws before
any mail is sent. Automated tests call `Mail::fake()` and assert against
`App\Mail\DeliveryNotificationMail`, so `php artisan test` never makes a
real network call to Mailtrap.

### Idempotency (R-3)

Detection is DB-level: `UNIQUE(source_system_id, event_id)`. The
controller does a pre-check (fast path, good error message) *and*
catches a `QueryException` from the constraint itself (safety net for a
race where two identical requests arrive concurrently). A duplicate
returns the *original* event/deliveries with `"duplicate": true` and
HTTP 200 — no new deliveries are created.

### Retry policy (R-9)

`SendDeliveryJob` sets `$tries` and `backoff()` from
`config('notifications.retry')` — **5 attempts**, backoff `10s → 30s → 60s
→ 120s → 300s`. Rationale: fast enough to recover from a brief blip, slow
enough (5 minutes by the last attempt) not to hammer a genuinely down
provider; 5 attempts is a reasonable ceiling for an MVP without a
dead-letter alerting story yet. On final failure, `failed()` sets the
delivery to `dead_letter` and preserves `last_error` for inspection —
nothing is silently dropped.

## Answering the Section 11 review questions

**Why a worker instead of sending inline?** Provider calls (even fake
ones) are the least predictable part of the request — if we called
`send()` inside the HTTP request, a slow/down provider would make the
*ingestion* API slow or fail, even though ingestion itself succeeded. R-7
separates "did we durably accept this event" (fast, always yes/no in the
request) from "did we deliver it" (can take time, can fail, can retry).

**How exactly are duplicates prevented?** A unique constraint on
`(source_system_id, event_id)`, checked once for a friendly early
response and enforced again by the database for concurrent requests. Each
source system owns its own `event_id` namespace, so two systems can reuse
the same ID without colliding.

**What happens if the email provider is down?** `FakeEmailProvider::send()`
throws; `SendDeliveryJob` catches it, records `attempts`/`last_error`, and
re-throws so Laravel's queue retries with backoff. Other channels/recipients
for the *same* event are unaffected — they're separate jobs. After 5
failed attempts the delivery becomes `dead_letter` and is visible via
`GET /deliveries/{id}`.

**What happens if one recipient fails but others succeed?** Nothing
special — deliveries are independent rows/jobs. `alice@example.com`'s
email can fail and retry while `bob@example.com`'s in-app notification
succeeds immediately; the event's own deliveries list shows each status
separately.

**How would a new channel be added?** Implement `ProviderInterface`, map
the channel name to it in `config/notifications.php`, allow the channel
in `StoreNotificationEventRequest`, and add templates for it. No changes
to `EventController`, `SendDeliveryJob`, or the retry logic.

**How do you test failure cases?** `tests/Feature/DeliveryChannelsTest.php`
covers a missing-template failure end-to-end; `tests/Feature/RetryPolicyTest.php`
exercises `SendDeliveryJob::handle()`/`failed()` directly to assert attempt
counting and the final `dead_letter` transition without waiting on real
backoff delays. The fake email provider's `simulate_failure` flag makes
the same failure path triggerable from the mock CLI clients for a live
demo.

## Project structure

```
app/Console/Commands/       Mock source system CLIs (mock:pm-system, mock:crm-system)
app/Http/Middleware/        Source-system API key auth
app/Http/Requests/          Event payload validation
app/Http/Controllers/Api/   EventController, DeliveryController, NotificationController
app/Jobs/SendDeliveryJob.php  One delivery attempt + retry/backoff/dead-letter
app/Models/                 SourceSystem, NotificationEvent, Delivery, NotificationTemplate, InAppNotification
app/Services/TemplateRenderer.php     {{placeholder}} rendering
app/Services/Providers/     ProviderInterface, ProviderManager, InAppProvider, FakeEmailProvider
database/migrations/        Schema (with idempotency + retry columns)
database/seeders/           Mock source systems + templates
tests/Feature/              API + end-to-end behaviour tests
tests/Unit/                 TemplateRenderer unit tests
```

## What's intentionally out of scope (per Section 4)

Real source systems/credentials/data, real email/SMS gateways, a
frontend/admin panel, complex permissions, and large-scale distributed
design. This is a small, well-tested backend service, not a production
platform.
