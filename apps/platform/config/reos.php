<?php

declare(strict_types=1);

return [

    // Where browsers open the realtime socket (Reverb), for the content security policy (A19.2a).
    'realtime_origin' => env('REVERB_HOST') ? (env('REVERB_SCHEME', 'https') === 'https' ? 'wss://' : 'ws://').env('REVERB_HOST').':'.env('REVERB_PORT', 443) : null,

    /*
    | Proxies in front of the app (S23.4): Caddy and Cloudflare on the preview,
    | a load balancer on AWS. Their X-Forwarded-* headers are believed only
    | from these addresses: "*" (any, for a server reachable only through
    | its proxy), a comma-separated list of IPs or CIDR ranges, or empty
    | (none). Without it the app thinks every request is http.
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // Load tests (A19.1): staging may mint load-test tokens only with this on.
    'load_testing' => (bool) env('REOS_LOAD_TESTING', false),

    // Fair queues (A19.1): heavy jobs each tenant may start a minute before waiting its turn.
    'queues' => [
        'tenant_jobs_per_minute' => (int) env('REOS_TENANT_JOBS_PER_MINUTE', 120),
    ],

    /*
    | App Store and Google Play review accounts (A20.1, ADR 0101):
    | review.<role>@<domain>, on an address RealPod's team reads.
    */
    'review' => [
        'email_domain' => env('REOS_REVIEW_EMAIL_DOMAIN', 'realpod.app'),
    ],

    /*
    | Backups (B19.3, ADR 0099). Where backups run (staging and production),
    | the "backup" alert opens when no good database backup was recorded in
    | `max_age_hours`. Off on developer machines and previews.
    */
    'backups' => [
        'expected' => (bool) env('REOS_BACKUPS_EXPECTED', false),
        'max_age_hours' => (int) env('REOS_BACKUPS_MAX_AGE_HOURS', 26),
    ],

    /*
    | Deployed RealPod version, shown by /api/v1/health and in the admin footer.
    | Set by the release pipeline.
    */
    'version' => env('REOS_VERSION', '0.1.0-dev'),

    /*
    | Password for every seeded demo persona (local and staging only; the demo
    | seeder refuses to run in production).
    */
    'demo_password' => env('REOS_DEMO_PASSWORD', 'password'),

    /*
    | The private preview for usability checks (P7.0, docs/preview.md): a
    | banner on every screen, every integration on its simulator, and one
    | known code for every code RealPod asks for. Never on in production.
    */
    'preview' => (bool) env('REOS_PREVIEW', false) && env('APP_ENV') !== 'production',
    'preview_code' => '123456',

    /*
    | Search engines (ADR 0113): the live site (production, not a preview) is
    | indexed; everything else answers noindex. false keeps a production
    | install out of search too. App\Support\SearchIndexing.
    */
    'search_indexing' => env('REOS_SEARCH_INDEXING') === null ? null : (bool) env('REOS_SEARCH_INDEXING'),

    /*
    | Integration Hub (Sprint 2.4, ADR 0009). The catalogue is generated from
    | docs/integrations/register.yaml. Integration keys are encrypted with their
    | own key, never APP_KEY; previous keys stay readable during rotation.
    */
    'integrations' => [
        'catalogue' => resource_path('integrations/catalogue.json'),
        'credentials_key' => env('REOS_CREDENTIALS_KEY'),
        'previous_credentials_keys' => array_values(array_filter(explode(',', (string) env('REOS_CREDENTIALS_PREVIOUS_KEYS', '')))),
    ],

    /*
    | The phone app's identifiers (Apple sign-in tokens are issued to the
    | bundle id). Must match apps/mobile/app.json.
    */
    /*
    | The state RealPod launches in (the top bar's state chip). A5.1 replaces this
    | with the person's own states and a state switcher.
    */
    // Where this deployment runs (screen 58's cells; one cell until the AWS build).
    'aws_region' => env('AWS_DEFAULT_REGION', 'us-east-2'),

    'region' => [
        'code' => env('REOS_REGION_CODE', 'TX'),
        'name' => env('REOS_REGION_NAME', 'Texas'),
    ],

    /*
    | Tenancy (A4.1, ADR 0015): each tenant is reachable at <slug>.<base domain>
    | until it verifies its own domain (A4.2).
    */
    'tenancy' => [
        'base_domain' => env('REOS_TENANT_BASE_DOMAIN', 'realpod.app'),
    ],

    'mobile' => [
        'bundle_id' => env('REOS_MOBILE_BUNDLE_ID', 'app.realpod'),
        // Where browser sign-in returns to the app (scheme in apps/mobile/app.json).
        'redirect' => env('REOS_MOBILE_REDIRECT', 'realpod://auth'),
        // Universal links and App Links for invites (C21.6, App\Mobile\AppLinks). Public values
        // from the store accounts: the Apple team id, and the SHA-256 fingerprints (comma-separated)
        // of the certificates that sign the Android app (upload key and Play app signing).
        'apple_team_id' => env('REOS_APPLE_TEAM_ID', ''),
        'android_package' => env('REOS_ANDROID_PACKAGE', 'app.realpod'),
        'android_sha256' => env('REOS_ANDROID_SHA256', ''),
    ],

    'ai' => [
        // AI credits each person may use a month (B4.3 stub; seat pools arrive in Sprint 6).
        'monthly_credits' => (int) env('REOS_AI_MONTHLY_CREDITS', 500),
    ],

    'privacy' => [
        // When docs/privacy/data-map.md was last checked against the database (screen 71).
        'data_map_reviewed' => '2026-11-22',
    ],

    /*
    | Content and the knowledge base (A5.3, ADR 0020). Lesson files upload
    | straight from the browser to this disk with short-lived signed links
    | (S3 in staging and production, SeaweedFS or the local disk elsewhere),
    | under platform/ (RealPod content) or tenants/<id>/ (school content, Sprint 7).
    | Every file is virus-scanned by ClamAV before anyone can open it; with no
    | scanner set, uploads are refused in production.
    */
    'content' => [
        'disk' => env('REOS_CONTENT_DISK', env('FILESYSTEM_DISK', 'local')),
        'upload_minutes' => 30,
        'clamav' => [
            'host' => env('CLAMAV_HOST'),
            'port' => (int) env('CLAMAV_PORT', 3310),
            'timeout' => 120,
        ],
    ],

    // Studio videos (B12.2, ADR 0051): ffmpeg in the queue worker renders
    // them; "simulator" (CI) copies a placeholder so the rest can be tested.
    'studio' => [
        'video' => [
            'renderer' => env('REOS_VIDEO_RENDERER', 'ffmpeg'),
            'ffmpeg' => env('FFMPEG_BINARY', 'ffmpeg'),
            'ffprobe' => env('FFPROBE_BINARY', 'ffprobe'),
            'timeout' => (int) env('REOS_VIDEO_TIMEOUT', 600),
        ],
    ],

    // Payments (B5.1, B5.2; screen 66). Fees and the refund window are
    // Sprint 5 decisions; change them here, not in code.
    'billing' => [
        // REOS's share of school, instructor and mentor sales (Stripe Connect).
        'platform_fee_percent' => (int) env('REOS_PLATFORM_FEE_PERCENT', 10),
        // Full refund within this many days, if less than a quarter of a course is done.
        'refund_days' => (int) env('REOS_REFUND_DAYS', 7),
        'refund_max_progress_percent' => 25,
    ],

];
