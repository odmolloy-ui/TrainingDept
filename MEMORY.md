# MEMORY

## 2026-12-18 – Safe Pass Meta-ad landing page (/safe-pass-training/)

**Decided:** Option A: restructure the landing page so the location buttons are the first thing on screen. The page's only goal is moving Meta-ad visitors on to a booking.
- Remove the hero banner image. Headline, a 4-item fact line, then 5 large location buttons showing the price.
- Remove Course Details, Key Information and the FAQ from this page. Keep only the "You'll need" (PPS/NIN, age 16) line and the group-booking phone line.
- Recommend changing the cookie popup to a slim bottom bar (cookie-law-info plugin setting) so it stops covering the buttons.
- Mock-up: `safe-pass-landing/mockup-option-a.html` (+ screenshots).

**Why:** On a phone (iPhone 13 view), the first location button on the live page sits about 1020px down a 664px-tall screen, and the cookie box covers the rest of the first screen. Visitors see no call to action before scrolling.

**Rejected:**
- Option C (each Meta ad points straight at its location page): not chosen for now. It's an ad-setup change, still worth considering.
- Keeping SEO/FAQ content on this page: the user said funnelling is the only goal. Caveat: if this URL also gets organic search traffic, consider a separate ad-only URL instead.

**Option B (dates on the landing page) investigation:** looks feasible, not built.
- Dates are WooCommerce products (category `safe-pass`, id 30). Location is stored in a tag (e.g. "Drumcronda Dublin") plus a location/date field. Galway, Limerick and Waterford also have their own categories (safe-pass-galway 139, -limerick 128, -waterford 106). Cork and Dublin have no category of their own that the public API shows.
- The location pages render the dates with the **WooCommerce Product Table PRO** plugin (table id 2805 on the Cork page). Fast Cart is installed.
- Likely approach: embed the existing per-location tables (limited to the next ~5 dates) in Avada tabs on the landing page. Needs wp-admin access to confirm the shortcode options. Not verified.

**Spotted, not acted on:** the live page says Dublin Northside is "coming soon", but Drumcondra (Dublin 9) Safe Pass dates are already on sale.
