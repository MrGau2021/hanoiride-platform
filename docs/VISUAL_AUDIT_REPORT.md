# Visual audit and refinement evidence

Baseline live site inspected in browser. Full-page baseline screenshots at 1920,1440,1280,768,430,390,375 widths; baseline booking at 375. Three concept desktop/mobile screenshots saved.

| Round | Observed issue | Direct correction | Evidence |
|---|---|---|---|
| 1 Creative direction | Abstract headline; desktop copy extends towards chauffeur; mobile action late | Explicit Hanoi/transfer message, bounded headline, separate mobile image, header quote action | refinement-round-1; final-desktop/final-mobile |
| 2 Visual rhythm | Large doubled gap between page heading and booking form | Reduced adjacent section padding; clearer legend/control sizing | booking-desktop-before/after |
| 3 Customer experience | Review removed T from names and exposed enum values | Date-only formatting, friendly vehicle/terminal labels; real saved request | review-before/after, confirmation |
| 4 Mobile | Menu lacked Escape recovery; request heading too tall | Escape closes and focuses menu; tighter request header; readable header action | home-before, menu-before/after |
| 5 Production polish | Domestic admin identity; trip pass not in English; cache mismatch risk | Admin branding, English secure pass, authenticated welcome sign, physical asset fingerprints | admin-before, cms-save, trip-pass desktop/mobile, welcome-sign |

Screenshots are not uniform full-page images: later CDP full-page capture failed, so final/refinement images use viewport captures. Some round-1 after-captures were unavailable; final screenshots show the resulting correction but are not mislabelled as a historical round-1 state. No claim that every security/admin test was repeated after each visual edit.

Final homepage geometry: no horizontal overflow at all seven requested widths (artifacts/tests/responsive.json). Mobile menu, quote form, review, confirmation, CMS and pass were exercised in browser. Visual quality still limited by missing authentic destination/fleet photography.

## Internal scorecard

Brand 8/10; art direction 7/10; photography 4/10; typography 8/10; layout 8/10; UX 7/10; booking 7/10; mobile 7/10; international experience 7/10; production 4/10. Total 67/100. Subjective staging review, not a certification. Below 95 target because zero-installation, real inventory/terms, full photo library, currency functionality and operational integrations remain incomplete. High scores are not used to hide these gaps.
