HSH Phase 1 — Booking conversion + technical SEO (v4.2.0)
Based on the user-provided hsh-massage-review-carousel-update(1).zip.

CHANGES
1. Removed blanket permanent redirect of all 404s to the homepage.
2. Hreflang tags are now emitted only for published WordPress pages; no changes to Rank Math.
3. Added a mobile-only sticky "Arrange your massage" link to the existing booking section.
4. Added optional dataLayer event hsh_booking_click for existing WhatsApp, Messenger, phone, Viber, Kakao and booking-section links. No analytics platform is installed or configured by this patch.

INSTALLATION / SAFETY
- Back up the active theme AND database first.
- This ZIP is based on an older supplied theme archive, NOT verified as the currently active production theme. Compare with current live theme before installing.
- Installing can overwrite newer theme-file edits; Site Editor and page content live in database and may override template files.
- Test in staging first: homepage, /ko/, /zh/, /ja/, hotel landing page, treatment links, mobile booking bar, and non-existent URL returning 404.
- Clear cache and test mobile widths. Check for duplicated floating CTAs.
- Confirm hreflang translations and any saved site-editor overrides; the code currently recognizes only en/ko/zh in hsh_lang() and header labels.
- No live website or SEO settings were changed.
