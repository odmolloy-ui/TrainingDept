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

## 2026-12-18 – Update: split the search page from the ad page (supersedes the "remove content" part above)

**Decided:** Option 1, a separate page for each channel.
- `/safe-pass-training/` stays **unchanged**, all SEO content included. Google traffic keeps landing there.
- A new page, `/safe-pass-book/`, is used **only** by Meta ads: funnel-only content, hidden from Google via Yoast `noindex`, not in any menu or the sitemap.
- Build files: `safe-pass-landing/ad-page/ad-page-block.html` (paste into an Avada Code Block, styles scoped to `.sp-ad`), `preview.html` and its screenshots, and `BUILD-CHECKLIST.md`.
- `safe-pass-landing/mockup-option-a.html` is superseded by the ad page and kept for reference.

**Why:** the user confirmed Google SEO is vital for `/safe-pass-training/`. Removing its content (the earlier decision) would hurt its ranking.

**Rejected:**
- One page whose content changes by channel (reading the link's tracking tags or the referring site): Cloudflare or page caching can serve the wrong version, and it's harder to test and measure.
- Keeping everything on one page with the funnel on top: workable, but mixes the two goals. The separate ad page can later grow into the booking microsite.
- Microsite (location → date → photo/S.A.E. add-ons → Manual Handling offer → checkout): discussed, still undecided. Recommended approach: a custom plugin on the existing WordPress (fallback: CartFlows/FunnelKit). A separate WordPress install was ruled out because it splits stock. Open questions: staging site and WordPress owner, S.A.E. price, Manual Handling offer rules, where the PPS number is collected.

**Site facts found:** Yoast SEO v29, Avada child theme, CookieYes (cookie-law-info), Facebook for WooCommerce, WooPayments, Fast Cart, Product Table PRO. A "Passport Sized Photo" product exists (id 10558, €5). No S.A.E. product found. 53 Manual Handling products (category 38). WooCommerce Store API cart is publicly reachable.

## 2026-12-18 – Update: no prices on the ad page
**Decided:** remove all prices from the Meta-ad page (location buttons and fact line). **Why:** user instruction. Prices typed into the page go stale; WooCommerce shows the real price on the location pages and at checkout. **Rejected:** typed-in prices.

**Microsite status:** the user asked for the full microsite, then asked about using the funnel plugin (CartFlows/FunnelKit). Options put to the user: 1) custom plugin only (recommended), 2) hybrid (custom picker + funnel plugin), 3) funnel plugin only (not workable with one product per date). **Waiting on the user's choice.**
Product data found: location = product tag (Dublin, Cork, Drumcronda Dublin, Galway, Limerick, Waterford); date = "Course date: dd-mm-yyyy" in the short description; venue = "Location: …" text. Safe Pass categories: safe-pass (Dublin/Cork), safe-pass-galway, safe-pass-limerick, safe-pass-waterford. Manual Handling (category 38) exists for Dublin and Cork only. Data issues: 1 Limerick-category product is tagged Waterford; 12 Safe Pass products have no tag (some "On-Site" private courses).

## 2026-12-18 – Decision: build the booking microsite as a custom plugin (option 1)
**Decided:** custom WordPress plugin `ehs-safe-pass-booking/` (zip in `dist/`). Flow: Location → Date → People, add-ons (photo, S.A.E.) and Manual Handling offer → the existing WooCommerce checkout. Runs on page `/safe-pass-book/` with its own minimal template. The Meta ads point at it (`?location=` for area-targeted ads).
- Reads the existing products live: location from the product tag, date from "Course date:" in the short description. Adds items to the normal basket through admin-ajax, and every ID is checked against what the funnel offers.
- Hidden from Google (wp_robots + Yoast filters, removed from the Yoast sitemap). `/safe-pass-training/` stays unchanged for SEO.
- This supersedes the static ad-page block (`safe-pass-landing/ad-page/`) as the ad destination. That block stays as a fallback if the plugin is not installed.
**Why:** the user wants one integrated basket and minimal disruption. A custom plugin touches only Safe Pass products and keeps one stock count per course.
**Rejected:**
- CartFlows/FunnelKit only: can't do location → date picking with one product per date.
- Hybrid: paid licence, two systems to maintain, and it changes the checkout.
- Separate WordPress install: splits stock.
**Defaults chosen without confirmation (flag to the user):**
- Live prices shown inside the funnel.
- Manual Handling offer = the next 6 in-stock dates at the same location, same number of people.
- Maximum 10 people per booking.
- Same-day dates hidden.
- S.A.E. hidden until a product is created and its ID entered.
- No nonce on add-to-basket (pages may be cached; same as WooCommerce's ?add-to-cart=).
**Not tested:** Avada, Yoast, CookieYes, Fast Cart, Product Table PRO, WooPayments, Facebook for WooCommerce. Must test on staging.
