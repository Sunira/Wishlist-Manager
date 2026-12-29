# Personal Wishlist Manager

A focused WordPress plugin for running a clean, personal wishlist with fast frontend browsing and lightweight admin management.

## Highlights

- Clean admin workflow: list, add, edit, view, delete, and bulk delete items
- Frontend display via shortcode and Gutenberg block
- Responsive wishlist grid with mobile-focused filter behavior
- Filter by search, category, price range, and sort order
- Browser Quick Add bookmarklet with **editable review form** before save
- CSV and JSON import and export
- Custom CSS settings for frontend tweaks

## What You Can Store Per Item

- Title
- Product URL
- Image URL
- Price
- Category
- Description / reason

## Quick Start

1. Upload `personal-wishlist-manager` to `/wp-content/plugins/`
2. Activate the plugin in WordPress
3. Go to `Wishlist > Add New` and create an item
4. Add `[personal_wishlist]` to a page
5. Open `Wishlist > Settings` to tune layout, filters, and advanced options

## Frontend Usage

### Basic shortcode

```text
[personal_wishlist]
```

### Example with options

```text
[personal_wishlist columns="4" show_filters="true" sort="price_asc"]
```

### Common shortcode parameters

- `columns`: `1` to `4` (default `3`)
- `category`: single category filter
- `categories`: comma-separated categories
- `sort`: `alphabetical`, `price_asc`, `price_desc`, `date_desc` (default `date_desc`)
- `per_page` accepts 1 to 100 items per page. Omit it or use 0 for a continuous list.
- `limit`: max number of items
- `user_id`: target user list
- `show_filters`: `true` / `false`
- `show_search`: `true` / `false`
- `show_category`: `true` / `false`
- `show_price`: `true` / `false`
- `show_sort`: `true` / `false`

## Browser Quick Add (Bookmarklet)

Use the Quick Add section in the wishlist item form to copy the bookmarklet.

When clicked on a product page:

1. Page data is captured (title, URL, image, price when available)
2. A prefilled form opens
3. You can edit fields
4. Item is saved only after you submit

## Mobile UX Notes

- Filter panel is optimized for smaller screens
- Price range fields are mobile-sized and currency formatted
- Card typography scales up for better readability

## Data + Privacy

- Data is stored in your local WordPress database
- No external tracking or third-party data sharing by default

## Version 1.2.2

Wishlist filters stay on one line and scroll horizontally on small screens. Each product image links directly to the listing. The duplicate shopping bag icon has been removed.

## Version 1.2.1

Wishlist filters now wrap to fit tablet screens and narrow theme columns, keeping Sort By and Reset in view.

## Version 1.2.0

Enable pagination with Items per page in the block sidebar or shortcode generator. For example, `[personal_wishlist per_page="12" limit="50"]` displays up to 50 matches across five pages. Changing a filter returns to page one. Pagination needs JavaScript. The release also corrects the import form verification field, adds a configurable Quick Add upload limit and displays the last successful save. Clear cached wishlist pages after upgrading.

## Version 1.1.0

The block uses shared metadata and API v3 with a compatibility fallback for WordPress 6.0 through 6.2. Schema checks run on upgrades. Existing legacy columns are preserved. Public assets and custom CSS load with the wishlist.

## Version 1.0.10

Quick Add now requires a signed-in wishlist manager by default. Administrators can disable it, opt into guest access or revoke bookmarks in Settings > Advanced. Changing modes requires a new bookmarklet. Guest items belong to the administrator who enabled guest access. Remote images require upload permission and are limited to 5 MB or the site limit, 24 megapixels and 8192 pixels per side.

## Version 1.0.9

Open **Wishlist > Categories** and choose **Rename** beside a category. Review the item count, enter a unique name and choose **Rename Category**. The change applies to all matching items across all wishlist owners. Empty saved categories can also be renamed.

If a shortcode or block filters by the old category name, update its settings separately.

## Version 1.0.8

Search, sorting and reset now respect each list's owner, categories and item limit. Multiple lists can share a page. Clear any cached wishlist pages when upgrading so that the filter controls and script use the same version.

Use **Wishlist > Settings > Import/Export** to append up to 1,000 items from a plugin export of up to 2 MB. Imports create new records under the importing account with new IDs and timestamps. Repeated imports create duplicates. CSV contains plain text reasons. JSON preserves supported formatting. Both formats reference images by URL.

## Development

Main plugin entry:

- `personal-wishlist-manager.php`

Core areas:

- `includes/` (database, admin/frontend logic, AJAX, helpers)
- `templates/` (frontend rendering)
- `admin/` (WP admin views/styles/scripts)
- `public/` (frontend styles/scripts/images)
