# ERS – Party Rental

A complete party & event rental store for WordPress. Upload rental products,
organise them into categories, and let customers book and pay online with
Stripe — with an add-to-cart flow, a live cart icon, a full checkout, and
first-class Elementor widgets.

Inspired by dedicated event-rental platforms like rental.software, but built
as a native WordPress plugin you fully control.

---

## Features

- **Rental products** – a dedicated *Rental Product* post type with price,
  sale price, rate unit (per day / hour / week / flat event), minimum
  duration, refundable deposit, SKU, inventory count and feature highlights.
- **Categories & tags** – hierarchical rental categories plus tags, each with
  its own auto-generated page.
- **Automatic pages / routing** – publishing a product automatically gives it
  a public product page; adding a category automatically gives it a category
  archive page. No manual page creation needed (this is standard WordPress
  custom-post-type + taxonomy routing).
- **Add to cart & Book Now** – every product page has both an *Add to Cart*
  and a **Book Now** button (Book Now sends the customer straight to
  checkout). Date pickers capture the rental period.
- **Live cart icon** – a header cart icon with a live item count, via
  shortcode or Elementor widget.
- **Cart & checkout pages** – a full cart page and a Stripe-powered checkout.
- **Stripe payments** – secure card payment using Stripe’s Payment Element.
  Amounts are always computed server-side from the cart, never trusted from
  the browser. No Composer dependencies — talks to the Stripe REST API
  directly.
- **Orders** – every paid booking is stored as an order (with a line-item
  snapshot, customer details and Stripe reference) and confirmation emails are
  sent to the customer and the store admin.
- **Elementor integration** – *Rental Products*, *Rental Categories*,
  *Add to Cart / Book Now* and *Cart Icon* widgets under a “Party Rental”
  category.
- **Theme-overridable templates** – copy any template from
  `templates/` into `your-theme/ers/` to customise it.

---

## Installation

1. Copy this plugin folder into `wp-content/plugins/` (or zip it and upload via
   **Plugins → Add New → Upload**).
2. Activate **ERS – Party Rental**. On activation it automatically creates the
   **Rentals**, **Cart**, **Checkout** and **Order Received** pages and flushes
   permalinks.
3. Go to **Party Rental → Settings** and add your Stripe API keys.

> After activation, if product/category links 404, visit
> **Settings → Permalinks** once and click *Save* to flush rewrite rules.

---

## Configuration

**Party Rental → Settings** lets you set:

- **Stripe** – test/live mode toggle and publishable/secret keys for each.
- **Store** – currency code & symbol, whether rental dates are required, and a
  tax rate.
- **Pages** – which pages are used for Shop, Cart, Checkout and Thank-you.

### Getting Stripe keys

Create a free account at <https://dashboard.stripe.com>. Copy the
*Publishable key* and *Secret key* from **Developers → API keys**. Use the
test keys (with test mode on) while you build, then switch to live keys and
turn test mode off to go live.

---

## Adding products & categories

- **Party Rental → Add New** creates a rental product. Set the price, rate
  unit and other details in the *Rental Details* box, add a featured image
  (and extra images for the gallery), then publish. A public product page is
  created automatically.
- **Party Rental → Categories** manages rental categories. Each category gets
  its own page automatically.

---

## Shortcodes

| Shortcode | Purpose |
| --- | --- |
| `[ers_products count="12" columns="3" category="tents"]` | Grid of products (filter by `category`, `tag`, `ids`, `orderby`, `order`). |
| `[ers_categories columns="3" hide_empty="yes"]` | Grid of categories. |
| `[ers_add_to_cart id="123" book_now="yes" show_qty="yes"]` | Add to Cart + Book Now form for a product. |
| `[ers_cart_icon show_total="no"]` | Cart icon with live count. |
| `[ers_cart]` | The cart page. |
| `[ers_checkout]` | The checkout page (also renders the thank-you screen). |

---

## Elementor widgets

With Elementor active you’ll find a **Party Rental** widget category with:

- **Rental Products** – product grid with category/column/order controls.
- **Rental Categories** – category grid.
- **Add to Cart / Book Now** – booking form for the current or a chosen product.
- **Cart Icon** – header cart icon with alignment controls.

These reuse the same render code as the shortcodes, so output is identical.

---

## Templates

Bundled templates live in `templates/`. To override any of them in your theme,
copy the file into an `ers/` folder inside your theme, e.g.:

```
your-theme/ers/single-product.php
your-theme/ers/archive-product.php
your-theme/ers/content-product-card.php
```

---

## How “a page per product / per category” works

WordPress routes a URL for every published custom-post-type entry and every
taxonomy term. This plugin registers the `ers_product` post type with a public
archive and the `ers_product_cat` taxonomy, so:

- Publishing a product → `/rental/<product-slug>/` renders automatically.
- Adding a category → `/rental-category/<category-slug>/` renders automatically.
- The shop archive lives at `/rentals/`.

This is the same mechanism WooCommerce and dedicated rental systems use, and it
means the pages always stay in sync with your catalogue.

---

## Developer notes

- Namespace-free, `ERS_`-prefixed classes autoloaded from `includes/`.
- Hooks: `ers_loaded`, `ers_cart_item_added`, `ers_cart_totals`,
  `ers_order_created`, `ers_formatted_price`, `ers_product_trust_badge`.
- No external PHP dependencies; Stripe is called over HTTPS via
  `wp_remote_*`.

## License

GPL-2.0-or-later.
