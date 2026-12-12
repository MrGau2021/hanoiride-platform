# Architecture

index.php loads the PHP bootstrap and routes requests through modules under app/. config/ contains schema definitions, connection/deployment configuration and release metadata. Database writes use PDO/MySQL, existing transactions, validation and permission helpers.

The parent workspace contains an older Next.js/React/Supabase application in src/, public/ and supabase/. hosting-php is an earlier PHP/SQLite variant. hosting-mysql and production-src are separate copied PHP trees. They are not the active HanoiRide source.

Google Maps: server-side Places/Routes calls and browser location tools. Private server credentials stay in encrypted settings. Pricing and fleet matching are server validated. Booking creates requests, then dispatch assigns and confirms. Private trip access uses scoped unpredictable tokens.

WhatsApp: app/WhatsAppCloud.php, WhatsAppAdmin.php, WhatsAppWebhook.php and CLI whatsapp-cron.php. Signature validation, consent and duplicate protection exist. Staging and bundled test sender are blocked from automatic sending. An owner-authorized one-use test path exists. Zalo driver integration is separate.

Hana AI architecture is proposed, not implemented. Use a fixed provider endpoint, backend encrypted credentials, approved public knowledge retrieval, allowlisted tools, no arbitrary SQL/filesystem/network access, strict schemas, CSRF/session limits and usage budget enforcement. Never expose private bookings through a public reference lookup. Booking drafts must be confirmed and validated by the existing booking engine.

SQLite is a legacy/test artifact here. Do not represent the active MySQL deployment as a self-initializing SQLite installation.
