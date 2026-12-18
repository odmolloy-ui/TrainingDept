# Build checklist – Safe Pass Meta-ad page

Goal: a new page used **only** by Meta ads. It is hidden from Google. The existing `/safe-pass-training/` page stays exactly as it is for SEO. Both pages lead to the same location pages, products, basket and checkout.

Estimated time: 30–45 minutes for someone with WordPress admin access.

## 1. Create the page
1. WordPress admin → **Pages → Add New**.
2. Title: `Book Safe Pass`. Set the URL slug to **`safe-pass-book`**, so the page lives at `https://www.ehsinternational.com/safe-pass-book/`.
3. In Avada Builder, add a full-width container with one column and drop in a **Code Block** element.
4. Paste the whole contents of `ad-page-block.html` into it. Its styles are scoped to `.sp-ad`, so nothing else on the site changes.
   - If Avada strips the `<style>` tag, put the CSS in the page's **Avada Page Options → Custom CSS** field instead, without the `<style>` tags.

## 2. Remove the clutter above the buttons (Avada Page Options, on this page only)
- **Page Title Bar:** off.
- **Slider / Revolution Slider:** none. Don't add the hero banner.
- **Header:** keep the logo for trust. If your Avada version allows it per page, hide the search box and/or the main menu.
  - I haven't confirmed which header options your version offers per page. On Avada 7+ this may live under **Avada → Layouts** as a layout assigned to this page only.
- **Footer widgets:** off if the option exists. Keep the copyright bar (Terms / Privacy links).

## 3. Hide it from Google (Yoast SEO box below the editor)
- **Advanced → "Allow search engines to show this page in search results?" → No.** This adds `noindex` and also removes the page from the Yoast sitemap.
- Don't add this page to any menu, and don't link to it from the main site.

## 4. Publish and test (on a phone)
- [ ] All five location buttons appear without scrolling, or at most Waterford needs a short scroll.
- [ ] Each button opens the correct location page with its dates.
- [ ] Book a real test place end to end, then refund it, or use a test product if you have one.
- [ ] The two phone numbers open the dialler.
- [ ] Page source contains `<meta name="robots" content="noindex`.
- [ ] `/safe-pass-training/` is unchanged.

## 5. Point the Meta ads at it
- Ad website URL: `https://www.ehsinternational.com/safe-pass-book/?utm_source=meta&utm_medium=paid_social&utm_campaign=safe_pass`
- Leave the Facebook for WooCommerce plugin as it is. Purchase tracking keeps working because checkout hasn't changed.
- Optional: one ad set per area linking straight to that location page (Cork ads → Cork page, and so on). That skips this page entirely.

## Optional, needs a separate decision: cookie banner
The cookie popup covers most of the first screen on phones. In **CookieYes (cookie-law-info) → Cookie Banner → Layout**, switching to a slim bottom bar fixes this. **This setting applies to the whole site**, not only this page, so it's a separate decision.

## Not in this build
- Prices are typed into the block (€149 Dublin/Cork, €139 Galway/Limerick/Waterford). **If prices change, update the block.**
- No dates on this page (that was Option B). The microsite with dates, add-ons and the Manual Handling offer is a separate project, still to be decided.
