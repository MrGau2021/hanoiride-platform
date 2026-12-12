# HanoiRide independent public design

New bespoke PHP presentation in app/premium.php and assets/premium.css / premium.js. English homepage, airport transfer information, vehicle enquiry concepts, contact, how it works, three-step enquiry. No domestic brand assets referenced by these six templates.

Visual direction: warm ivory, midnight navy, restrained teal, local Be Vietnam Pro font with Georgia editorial accents, original H mobility mark, original campaign illustration, prominent journey search and simple mobile navigation.

## Verification performed

- PHP syntax and JavaScript syntax pass.
- Real browser preview at 1440 and 390 pixels.
- Synthetic UK traveller completes Journey → Travellers → Review, including +44 phone and flight VN56; review retains values.
- Browser captured no console errors during that flow.
- No email sent, no booking created, no database data modified.

Preview uses scripts/hanoiride-design-preview.php, an isolated renderer with public brand defaults. It does not exercise real bootstrap, MySQL, admin or private trip pages. Those are NOT TESTED for this revision. This is a design update, not the final audited full-stack product. Existing legacy deep routes/admin/private pass may still contain domestic copy; English public coverage is limited to the six new routes.

## Image provenance

Built-in image generation tool, ads-marketing prompt: photorealistic wide editorial campaign for HanoiRide, dark navy MPV and Vietnamese chauffeur at a generic modern Vietnamese airport, warm morning light, quiet left half for headline, no text or logos. Illustrative, not actual fleet/staff. Stored locally as assets/images/hanoiride-arrival.webp, optimized with Sharp. No legacy transport photo reused.

## Deployment

dist/hanoiride/hanoiride-design-update.zip contains only entry router, premium view, CSS, JavaScript and hero image. No credentials, SQL, runtime secrets or uploaded data. Upload and extract into the existing HanoiRide root after preserving current files. No database reimport required. Hosting deployment has not been performed by the agent.
