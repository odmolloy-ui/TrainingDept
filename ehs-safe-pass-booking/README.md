# EHS Safe Pass Booking Funnel (WordPress plugin)

A booking flow built for phones, for Meta-ad traffic:

**Location → Date → People, add-ons and Manual Handling offer → existing WooCommerce checkout**

It reads the **existing** Safe Pass and Manual Handling products live, so you never set up anything per course date. It adds items to the **normal WooCommerce basket**, so orders, payments, stock, emails and the Facebook for WooCommerce plugin all behave as they do today. Nothing else on the site changes. Switching the plugin off removes the funnel completely.

![Steps](docs/screenshots/1-location.png)

## What it does
- **Step 1, Location:** Dublin, Cork, Galway, Limerick, Waterford, with the number of open dates. A location with no dates shows "No dates – call us".
- **Step 2, Date:** future dates (after today) grouped by month, with venue and live price. Badges: "Only N left" (5 or fewer places) and "Full".
- **Step 3, Book:**
  - Number of people, capped at the places left and at 10.
  - Add-ons: Passport photo, S.A.E. (one per person).
  - Manual Handling: the next 6 dates at the same location (Dublin and Cork only, the only places with Manual Handling products). Can be skipped.
  - A running total, then **Continue to secure checkout**.
- **Direct links:** `/safe-pass-book/?location=cork` skips step 1. Use this for location-targeted ads.
- **Phone back button:** moves back through the steps.
- **Out of Google:** `noindex` and removed from the Yoast sitemap.
- **Analytics:** pushes a `safe_pass_funnel` event to `dataLayer` at each step (`funnel_step` = location / date / book / checkout), ready to pick up in Google Tag Manager.

## How it reads your products
Each live course is one WooCommerce product. The plugin uses:

| What | Where it comes from |
|---|---|
| Location | Product **tag**: `dublin` + `drumcronda-dublin` → Dublin, `cork`, `galway`, `limerick`, `waterford` |
| Date | `Course date: dd-mm-yyyy` (or `Date: dd-mm-yyyy`) in the **short description** |
| Venue | `Location: …` text in the short description |
| Safe Pass | Categories `safe-pass`, `safe-pass-galway`, `safe-pass-limerick`, `safe-pass-waterford` |
| Manual Handling | Category `manual-handling` |
| Places left | WooCommerce stock |

Skipped automatically: past dates and today, products priced at €0, "On-Site" private courses, and products with no location tag.

**Keep doing this when adding new courses:** give each course a location tag and the `Course date: dd-mm-yyyy` line, as you do now.

## Install (staging first)
1. Download `dist/ehs-safe-pass-booking.zip`.
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the zip → **Activate**.
3. **WooCommerce → Safe Pass Booking**:
   - **Passport photo product ID:** pre-filled with `10558`, the existing "Passport Sized Photo" product.
   - **S.A.E. product ID:** first create a simple product (e.g. "Stamped Addressed Envelope", with your price), then enter its ID. Leave it at 0 to hide the option.
   - **Manual Handling offer:** on or off.
   - **Logo URL:** paste the URL of the EHS logo from the Media Library.
4. **Pages → Add New**: title "Book Safe Pass", slug `safe-pass-book`, content `[ehs_safe_pass_booking]`, and under **Page Attributes → Template** choose **Safe Pass Funnel (minimal page)**. Publish.
   - The template shows only the logo, the funnel and legal links: no Avada menu, slider or footer widgets.
5. Test on a phone: book one real place and refund it.
6. Point the Meta ads at `https://www.ehsinternational.com/safe-pass-book/?utm_source=meta&utm_medium=paid_social&utm_campaign=safe_pass`. Use `&location=cork` etc. for area-targeted ads.

**To undo:** deactivate the plugin. The page then shows only the shortcode text, so also unpublish the page or point the ads elsewhere.

## Before going live: check these
- **Page caching:** the funnel loads dates and places left fresh each time (`admin-ajax.php`, never cached), so a cached page is fine. If Cloudflare has rules that cache `admin-ajax.php`, exclude it.
- **Checkout fields:** the funnel sends people to your existing checkout unchanged. PPS number and attendee details are collected wherever they're collected today.
- **Price display:** the date list, add-ons and total show the **live WooCommerce prices**. The no-prices instruction applied to the old static ad page, where prices were typed in. Hiding prices here is a small change if you want it.
- **Data issues on the live site:**
  - One product in the `safe-pass-limerick` category is tagged **Waterford**, so it appears under Waterford.
  - 12 Safe Pass products have no location tag (mostly On-Site private courses), so they're not shown.
- **Add-on wording:** product names and short descriptions are shown exactly as entered. Add a short description to the photo and S.A.E. products to explain them.

## Tested
In a local WordPress 6.7.1 + WooCommerce 9.5.1 site loaded with copies of all 268 live Safe Pass and Manual Handling products (real tags, descriptions, prices and in/out-of-stock status, with made-up stock numbers):
- [x] Correct dates per location, sorted, past dates removed, full dates disabled
- [x] 2 people + photo + Manual Handling → basket holds 2 × Safe Pass, 2 × photo, 2 × Manual Handling, total €468, then opens checkout
- [x] Phone back button moves back through the steps
- [x] `?location=galway` opens on the Galway dates
- [x] Server refuses: full dates, products that aren't courses, more people than places left
- [x] `noindex, follow` on the page
- [ ] **Not tested:** Avada theme, Yoast, CookieYes, Fast Cart, Product Table PRO, WooPayments, Facebook for WooCommerce. These are paid or blocked downloads in this environment. **Test on staging.**

## Files
```
ehs-safe-pass-booking.php           plugin header + loader
includes/class-ehs-spb-catalogue.php reads products → course dates
includes/class-ehs-spb.php           shortcode, data/basket endpoints, page template, noindex, settings
templates/funnel-page.php            minimal page (logo, funnel, legal links)
assets/funnel.js, funnel.css         the funnel UI (no jQuery, styles scoped to .ehs-spb)
```
