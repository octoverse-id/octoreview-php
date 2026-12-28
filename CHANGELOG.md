# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.2.1] - 2026-12-28

### Security

- Requires `guzzlehttp/guzzle` `^7.19.1` (was `^7.8`). Before 7.19.1, an application server that
  runs PHP on the CLI (RoadRunner, Laravel Octane) let a visitor's `Proxy` request header choose
  the proxy of a client created during that request, so calls to an `http://` server or storage
  address, the service key and uploaded files included, went to the visitor
  ([GHSA-jxpx-53gf-mvvw](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw)).
  `https://` addresses are not affected. If you ran that setup, update and replace the service key.
- An id of `.` or `..` throws `InvalidArgumentException` and sends nothing. The HTTP client resolved
  it as a path step, so `media()->reject($reviewId, '..')` rejected the review.

### Added

- `make audit`, also run weekly: checks the newest and the lowest dependency versions
  `composer.json` allows against security advisories.
- The README says that uploaded photos keep their GPS position, and how to strip it.

## [0.2.0] - 2026-12-12

### Added

- `ratings()->aggregate(array $filters = [], ?CallOptions $options = null)`, the namespace rating
  aggregate (#31): one rating summary over every entity of a namespace, such as a store,
  optionally for one entity type (`entity_type`) or split by type (`'group_by' => 'entity_type'`).
  It returns `RatingAggregate`, with `RatingAggregateGroup` items in `groups`. **Needs server
  `1.3.0` or newer.** An older server's 404 says so in the exception message. It needs a
  namespace, on the client (`ClientOptions::withNamespace()`) or per call
  (`CallOptions::inNamespace()`); without one, or with `inGlobalScope()`, it throws
  `ConfigurationException` and sends nothing. It supports `ifNoneMatch()`, and the README shows a
  60-second cache keyed by every input.
- `ErrorCode::QUERY_TIMEOUT` (`query_timeout`, 503, retryable): the server stopped a slow
  aggregate.

### Changed

- The integration suite runs against the server's `1.3.0` image (`SERVER_IMAGE`), and the
  vendored contract and fixtures come from its release merge (`13a32f9`). Since `1.0.0-rc.4` the
  server sends an `ETag`, and a 304 on `If-None-Match`, on review list and detail and the rating
  summary; the suite makes a conditional rating read and expects the 304 (`NotModifiedException`).
  The contract gate also checks the transport's namespace lists against `requires_namespace` in
  the surface file and the namespace headers in the OpenAPI document.

### Fixed

- `entities()->lookup()` and `ratings()->get()` documented a missing entity as ApiException
  `entity_not_found`, a code the server never sends. They throw ApiException with status 404 and
  code `not_found` (`ErrorCode::NOT_FOUND`); the integration suite now checks it (#29).

## [0.1.0] - 2026-11-25

### Changed

- The integration suite runs against the server's `1.0.0-rc.3` image (`SERVER_IMAGE`), the
  release candidate `0.1.0` ships with, and the vendored contract and fixtures come from its
  release merge (`20aca25`).
- `media()->list()` pages like every other list: it takes `limit`/`offset` and returns a
  `Page<Media>` (`items` plus `pagination`) instead of `list<Media>`. The server's
  `listReviewMedia` answers the `{data, pagination}` envelope from
  `sha-c324de22fab81afd0770b283f1447d2eeb6376e9`, which `SERVER_IMAGE` now pins, and the vendored
  contract and fixtures come from that commit.

### Fixed

- `ApiException::$details` is redacted like the message: every string, recursively (a free-form
  `details.reason` could carry a signed URL into logs).
- `NotModifiedException` carries the 304 response's `requestId`.
- `media()->createUpload()` generates `client_upload_id` when the caller passes `null`, so a
  retried intent always has a stable key.

### Added

- `.github/workflows/publish.yml` publishes a `vX.Y.Z` or `vX.Y.Z-rc.N` tag: it refuses a commit
  that is not a green commit on `main`, stamps that disagree with the tag (`make version-check`)
  and a commit that is not the release merge (`scripts/check-release-merge.sh`), then waits until
  Packagist lists the version and creates the GitHub release from the CHANGELOG section. A
  `workflow_dispatch` from `main` rehearses it. `make check` proves the release scripts
  (`make release-tooling-check`).
- `make integration` (and CI's `integration` job) also runs the quickstart and the suite with
  media on the RustFS S3 emulator, as the server's compose `s3` profile does.
- The client core (PHP 8.2+, PSR-18 with Guzzle by default): `new Client()` and
  `Client::fromEnv()`, immutable `ClientOptions` (application, namespace, actor, HTTP client,
  retry bound) and `CallOptions` (per-call application, namespace or global scope,
  `includeGlobal`, actor, `ifNoneMatch`, request id).
- Every operation of the server's SDK surface as `$client-><resource>()-><method>()`, returning
  readonly models with their ETag and request id, plus `ratings()->get()` by entity key. Unknown,
  misplaced or missing parameters throw before anything is sent.
- Retries by retry class with a bounded `Retry-After`; `createUpload` fills in
  `client_upload_id`; `complete` retries its documented conflicts.
- Typed exceptions (`ApiException` with the 39 `ErrorCode` constants, `TransportException`,
  `NotModifiedException`, `MalformedResponseException`, `ConfigurationException`) whose messages
  never carry the key, a signature or a media token.
- Uploads: `media()->uploadFile()`, `uploadBytes()` and `uploadStream()` (intent, PUT,
  complete). The PUT uses a separate PSR-18 client with only the signed headers and an explicit
  `Content-Length`, follows no redirects, retries on the same URL until it expires, and frees the
  slot after a terminal failure unless another call completed the upload. `UploadException`
  reports the stage, ids, request ids and the provider's code with a fix, never the signed URL.
  Progress reporting through `UploadOptions`.
- Webhooks: `Webhook::verify()` / `$client->webhooks()->verify()` (constant time, 300 s
  tolerance) and typed payloads (`review()`, `media()`, `ratingChanged()`, `authorErased()`),
  checked against the vendored `events.md`.
- `examples/quickstart.php`, the integration suite (`make integration`) against the pinned server
  image, fixtures captured from it (`make fixtures`), the real `integration` CI job, and the
  weekly `contract-drift` workflow.
- The contract gate also checks each operation's response model against the schema the
  contract names for it, both directions, and that decoded fixtures hold non-default values.
  `health()->live()` and `health()->ready()` return `HealthLive` and `HealthReady`, which match
  their schemas (one `HealthStatus` model served both).
- `guzzlehttp/psr7` `^2.5.1` is a declared dependency (the SDK uses its classes directly; Guzzle 7.8
  alone still allows psr7 1.x, which lacks them). CI's `test (8.2)` job also runs the suite with
  the lowest allowed dependencies.
- The offline contract gate against the vendored server contract (`make contract`), real
  `static`, `test (8.2)`, `test (8.3)`, `test (8.4)` and `contract` CI jobs.
- Repository bootstrap: Apache-2.0 license, governance files (AGENTS.md, CONTRIBUTING,
  SECURITY, Code of Conduct), issue forms, PR template, Dependabot with auto-merge for minor and
  patch updates, `llms.txt` with a link check, rulesets mirror and export script, and a CI
  skeleton whose required job names are final (placeholder jobs are replaced as code lands).
