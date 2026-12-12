# HanoiRide design system

Tokens in assets/ultra.css: midnight #101C2C, ivory #F8F6F0, jade #79D8C5, dark jade #176B5D, border #E4E2DC. One action colour. No glass layers, neon or urgency cues.

Local Be Vietnam Pro under SIL OFL for UI/body. Georgia is an OS-provided serif fallback for editorial accents, not a bundled font. UI body 16px; supporting copy 12–15px; hero clamp 52–78px desktop and 40px mobile. No decorative serif form fields.

Container 1600px, gutters 7vw desktop /24px mobile. Section spacing clamp 64–112px. Form controls minimum 49px, primary actions 52–54px. Radius 2–3px. Breakpoints 1100, 1000, 800, 700px. Shadows limited to search panel. Motion 180ms cubic-bezier(.2,.6,.3,1); reduced-motion disables transitions.

Components: editorial hero, floating route search, row-based routes, asymmetric showroom, typographic destination guide, stepper with native labelled controls, sticky desktop summary, accordions, secure pass and authenticated welcome sign. Mobile menu exposes expanded state and closes on Escape. Fieldset legends receive focus on step changes.

CMS constrains headlines, descriptions, CTA text and media sources. Public contact/WhatsApp require explicit verification flags. No arbitrary CSS/HTML from content settings.
