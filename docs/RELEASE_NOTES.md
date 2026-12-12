# HanoiRide staging — initial foundation

- Created as an independent copy of the hardened `hosting-mysql` runtime.
- Domain configuration: `https://quocte.noibainow.com`.
- Brand defaults changed to HanoiRide / Your Journey Starts Here.
- Database, sessions, uploads and application secret remain independent at deployment time.
- No real WhatsApp, email, payment or flight-tracking credentials are enabled.

The Vietnamese public templates are intentionally retained during this foundation step so that no booking or admin capability is lost. The next implementation pass replaces public copy and route navigation with the approved English information architecture, then adds the international booking fields without changing the domestic project.
