# Changelog

All notable changes to this package. Versions follow [Semantic Versioning](https://semver.org).

## 1.6.0 — 2026-12-26

### Added
- `purchases->report()`, `list()`, `get()` and `refund()`: tell Quolle about orders and see which campaign earned each (its coupon code, else the last campaign clicked within 7 days).
- `offers->create()`, `list()`, `get()`, `update()`, `uploadCodes()`, `listCodes()`, `checkCode()` and `redeemCode()`: coupon offers that give every recipient their own code.
- `offerId` on campaigns and drafts; `offer` and `revenue` on `campaigns->get()`.

## 1.5.0 — 2026-12-24

### Added
- Sending: `cc`, `bcc`, several `replyTo` addresses (up to 10), your own `headers` (up to 12), and `topicId` on `emails->send()`.
- `emails->reschedule($id, $scheduledAt)`, `emails->attachments($id)` and `emails->share($id, ['expiresInHours' => …])`.
- Campaign drafts: `campaigns->createDraft()`, `updateDraft()`, `duplicate()`, `deleteDraft()` and `sendDraft()`. A draft's content is on `get($id)['draft']`. `campaigns->list(['limit', 'after', 'before'])` and `campaigns->listPage()` with `has_more`.
- Account-wide contacts: `contacts->listAll()`, `retrieve()`, `add()`, `update()`, `delete()`, `addToList()`, `removeFromList()` and `segments()`, by id or email address. `contacts->properties` (typed fields) and `contacts->imports` (CSV import history). `contacts->list()` takes `after` / `before`.
- `requestLogs->list()` and `requestLogs->get($id)`: every request made with your keys in the last 30 days.
- `apiKeys->rename()`, `templates->publish()`, `templates->duplicate()`, `suppressions->createMany()` and `suppressions->removeMany()`.
- `domains->records($id, ['check' => true])`: each record's DNS status and the value found.

### Fixed
- A request body with nothing in it now goes out as `{}`, not `[]`.

## 1.4.0 — 2026-12-24

### Added
- `campaigns->resume($id)`: send the rest of a campaign your account stopped part-way (an unpaid or lapsed plan, a plan limit, a sending domain that stopped verifying). The API re-checks those first.
- `hold` on `campaigns->list()` and `campaigns->get()` (documented): why a campaign is held, or a due scheduled one is waiting, and whether you can resume it.
- `campaigns->links($id)`: which links readers clicked. `campaigns->report($id, ['format' => ..., 'tz' => ...])`: the PDF or Excel report as a byte string. `campaigns->fromTemplate($templateId)`, and `templateId` on `create()`.
- `call(..., ['response' => 'bytes'])` for any binary response.

### Changed
- `campaigns->cancel()` also cancels a held campaign.

## 1.3.1 — 2026-12-22

### Fixed
- `contacts->create` is documented as the API behaves: an address already on that list comes back as `['duplicate' => true, 'contact' => [...]]` and nothing changes; otherwise the contact itself. A likely mistyped address carries a `warning` array. No code changes.

## 1.3.0 — 2026-12-22

The SDK now covers the whole public API, not just sending. Nothing that worked in 1.2 changes.

### Added
- `$quolle->contacts`: `list`, `create`, `remove`, `resendConfirmation`, and `import` for CSV files (`file` path or `csv` contents, sent as a multipart upload, with the required `consent` and optional `typos`). `$quolle->contacts->lists`: `list`, `create`, `update` (incl. double opt-in), `remove`, `signupForm`, `setSignupForm`.
- `$quolle->segments`: `list`, `create`, `update`, `remove`, `fields`, `preview`, `contacts`.
- `$quolle->topics`: `list`, `create`, `update`, `remove`, `optOuts`.
- `$quolle->suppressions`: `list`, `create`, `remove`. `$quolle->blocklist`: `list`, `create`, `remove`.
- `$quolle->campaigns` (the API's `/v1/broadcasts`): `list`, `create` (with `idempotency_key`), `get`, `cancel`, `preflight`, `preview`, `test`, `recipients`, `recipient`, `exportRecipients` (CSV text), `sendTimeInsights`, `planUsage`.
- `$quolle->automations`: `list`, `create`, `get`, `update`, `enable`, `disable`, `archive`, `duplicate`, `runs`, `stats`, `test`, `cancelRun`.
- `$quolle->templates`: `list`, `create`, `get`, `update`, `remove`, `versions`, `version`, `stats`, `timeseries`. Needs the Quolle API to accept API keys on `/v1/templates` (live from 22 Dec 2026).
- `$quolle->domains`: `status`, `setTracking`, `setTrackingDomain`, `verifyTrackingDomain`, `removeTrackingDomain`, `shareRecords`.
- `$quolle->call($method, $path, ['json' => …, 'form' => …, 'query' => …, 'headers' => …, 'response' => 'text'])` for any route, with the same retries and errors. `request()` still works.

### Changed
- An empty `rule`, `config`, `payload` or `layout` array is sent as a JSON object (`{}`), as `metadata` and `variables` already were, at any depth: an automation step with no config is no longer refused.

All of these need a full-access API key; a sending-only key gets `restricted_api_key`.

## 1.2.0 — 2026-10-29

### Added
- `$quolle->domains`: `list`, `create`, `get`, `records`, `verify`, `remove`. Add a sending domain, get its DNS records, check DNS on demand, and see verification and warm-up state.
- `$quolle->apiKeys`: `list`, `create`, `remove`. Create keys (full access or sending-only, optionally limited to some domains, optionally expiring) and revoke them.
- `$quolle->webhooks` manages endpoints as well as verifying deliveries: `list`, `create`, `get`, `update`, `remove`, `test`, `deliveries`, `redeliver`, `rotateSecret`, `events`.

These need a full-access API key; a sending-only key gets `restricted_api_key`. Requires Quolle API support for API-key access to `/v1/keys` and `/v1/webhooks` (live from 29 Oct 2026).

## 1.1.0 — 2026-10-29

### Added
- `QuolleException::$errorCode`: the API's machine-readable error code.
- `type: marketing` documented.

### Changed
- Quota limits are no longer retried. `daily_quota_exceeded` and `warmup_limit_exceeded` (and any 429 whose `Retry-After` is over 60 seconds) are thrown at once with their code, instead of the client waiting, possibly for hours, before failing. Ordinary rate limits are still retried.
- **Requires PHP 8.1+** (was 7.4). 7.4 and 8.0 no longer get security fixes; Composer keeps projects on older PHP at 1.0.x.
- A 2xx response that isn't JSON now throws instead of returning `[]`.

### Fixed
- Request bodies with invalid UTF-8 used to be sent as `false`; they now throw (`JSON_THROW_ON_ERROR`).
- Empty `variables` / `metadata` are sent as `{}` instead of `[]`, which the API rejected.

## 1.0.0

First release, with attachments.
