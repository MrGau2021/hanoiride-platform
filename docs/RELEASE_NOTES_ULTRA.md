# 0.2.0 staging candidate

Independent English public experience, 18 principal routes plus destination guides, original identity, two campaign assets, three development concepts, CMS design controls, four-step MySQL-backed quote request and session confirmation, redesigned secure trip pass and authenticated welcome sign. Existing dispatch/backend retained.

New modules: Airport.php, Experience.php, DesignCMS.php, WelcomeSign.php, Dispatch/HanoiRidePass.php. No migration files or checksums changed. Metadata uses the existing settings table; primary pending requests are visible in existing booking operations.

No instant vehicle inventory/pricing, online payment, automatic email or WhatsApp delivery is advertised. USD conversion is not implemented. Return journeys are quote requests; the operator must arrange and confirm each leg. Destination panels are editorial, not authentic destination photography. Admin content is Vietnamese.

## Rollback

Initial view/router backup: .runtime/hanoiride-before-ultra-20261210.zip. Before hosting update, download a complete backup of current app/assets/config/storage and a database export. The new update does not rewrite DB/config/storage. Restore previous application files if needed; do not import old SQL over live bookings. New pending request rows can remain intact. Do not remove keys or uploaded media during rollback.

## Release decision

Staging candidate only. Does not satisfy all requested definition-of-done items or 95/100 target. Fresh MySQL zero installation fails by architecture. Production ZIP name identifies the candidate artifact, not an approved launch. Existing staging domain and noindex remain. Hosting upload was not performed by the agent.
