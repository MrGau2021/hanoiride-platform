# HanoiRide product audit — 10 December 2026

Release decision: FAIL — not ready for advertising or final production handover.

These are internal review scores for the LIVE BASELINE observed in a real browser, not independent certification or scores for the unverified source revision.

| Area | Score /100 | Evidence |
|---|---:|---|
| Brand identity | 10 | XE GHÉP 24H logo still displayed |
| Visual design | 30 | Domestic transfer template, repeated cards |
| Photography | 20 | Legacy concept images, not a HanoiRide campaign |
| Typography | 45 | Local font present, hierarchy needs new direction |
| User experience | 20 | Vietnamese customer journey |
| Booking conversion | 15 | No validated international checkout |
| International customer experience | 5 | Public text predominantly Vietnamese |
| Mobile experience | 35 | Layout adapts, but domestic floating actions dominate |
| Performance | 0 | NOT TESTED: no measured Lighthouse run; score withheld (0 is not a measurement) |
| Security and production readiness | 15 | MySQL configuration required; new clean installation not proven |

## Direct source changes

Implemented a distinct English public presentation for home, airport transfers, fleet, how it works, contact and enquiry. Added custom typographic HanoiRide wordmark, navy/teal editorial composition, responsive spacing, keyboard focus and reduced-motion support. Replaced speculative fleet claims with operator-confirmed availability language. No reviews, flight tracking, prices or WhatsApp account invented. Legacy top-level booking/fleet/contact routes redirect to English pages.

The enquiry form accepts international telephone text, flight number, terminal, separate arrival/pickup times and luggage details. It explicitly prepares an email for the customer to review; it DOES NOT persist a booking, send email automatically, reserve a vehicle or implement E.164 validation. It must not be presented as a finished booking engine.

## Status

- PASS: source PHP syntax validation when recorded in the current task output.
- PASS: live baseline inspected through browser and screenshot.
- FAIL: international database-backed booking, digital trip pass English redesign, full English route coverage, complete branding/image deliverables.
- FAIL: three screenshot-backed refinement rounds not completed.
- NOT TESTED: revised UI rendered in real database environment; desktop/mobile screenshots after changes; admin regression; DB migration; authorization; backup/restore; clean archive deployment; Lighthouse; live deployment of changes.
- NEEDS CONFIGURATION: separate MySQL database/user/import/config; SMTP; any future WhatsApp or payments.
- NEEDS BUSINESS VERIFICATION: contacts, services, fleet capacities, luggage, prices, cancellation policy, legal identity and airport meeting procedure.

## Clean deployment constraint

The current PHP application uses PDO MySQL. It cannot satisfy upload/extract/access on an empty hosting account without provisioning a database and credentials. No clean-install success is claimed. Existing SQL and archives require further integration testing; do not re-import over an existing database.

## Reference principles

Reviewed public pages of Blacklane (https://www.blacklane.com/en/), Welcome Pickups (https://www.welcomepickups.com/), SIXT ride (https://www.sixt.com/ride/) and Booking.com Airport Taxis (https://www.booking.com/taxi/index.html). Reference principles: clear journey inputs, simple service explanation, explicit vehicle capacity and pickup guidance. Competitor guarantees have not been adopted as HanoiRide promises.

No final staging/production release approved. Previously generated archives predate these frontend changes and must not be described as the final audited release.
