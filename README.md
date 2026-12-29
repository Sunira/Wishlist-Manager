# Personal Wishlist Manager

Keep gift ideas from different shops on one WordPress page. Save a photo, a price and a link, then add a note about the size, color or style you’d like. When someone asks what you want for your birthday, send them one link.

With [**Quick Add**](#set-up-quick-add), you can save an idea while you shop. Click the bookmark on a product page, review the photo, price and link it finds, then save the item to your wishlist.

![A wishlist with a watercolor set and two rings, with search, category, price and sorting controls above the photos](.github/screenshots/desktop.jpg)

## Make your first wishlist

You’ll need a WordPress site where you can install plugins. Version 1.2.2 works with WordPress 6.0 or newer and PHP 7.4 or newer.

1. **Install the plugin.** If you’re starting here on GitHub, choose **Code → Download ZIP**. In your WordPress dashboard, go to **Plugins → Add Plugin → Upload Plugin**. Choose the ZIP, select **Install Now**, then **Activate Plugin**.
2. **Add something you like.** Open **Wishlist → Add New**. Enter the item title, price and product link. Pick a category or choose **+ Add New Category**. Use **Choose Image** for a photo from WordPress, or paste an image link.
3. **Add a personal note.** This part is optional. Try “The small one fits in my travel bag” or “I’d love the blue one in a medium.” Select **Add to Wishlist**.
4. **Put the list on a page.** Go to **Pages → Add Page** and name it *My Wishlist*. Click **+**, search for **Personal Wishlist** and select the block. Preview the page, then publish it when you’re ready to share.

If you already have the plugin installed, use your usual plugin ZIP to update it. Installing a GitHub download alongside an existing copy can give you two copies of the plugin.

**Before you share**, check your notes. Visitors can read them along with the rest of each item. The default list shows items from all wishlist contributors on your site.

## Browse the list

<img align="right" width="204" src=".github/screenshots/mobile.jpg" alt="Phone view with one filter selected and a single pair of headphones showing">

Click a photo to open the shop’s product page in a new tab. The price on your list is the one you saved, so check the shop for the latest price.

Looking for a gift under $50? Enter **50** in **Max price**. Choose a category to narrow the results, or use **Sort By** to see the least expensive ideas first. **Reset** brings back the full list.

On a phone, tap **Filters** and swipe sideways through the controls. Tap **Done** to return to the photos. The number next to **Filters** tells you how many filters are active.

<br clear="right">

## Set up Quick Add

In **Wishlist → Add New**, find **Browser Quick Add**. Drag **Quick Add to Wishlist** to your browser’s bookmarks bar. You only need to do this once.

While signed in to WordPress, visit a product page and click the bookmark. Check the photo, price and title it found, fill in anything missing and save. You get to review the details before anything goes on your list.

## Keep things organized

- **Rename a category.** Go to **Wishlist → Categories**, choose **Rename** and check how many items will move. Changing *Art* to *Art supplies* updates every item in that category, including other contributors’ items. If you picked the old name in a page’s wishlist block, update that block too.
- **Update an item.** Open **Wishlist → All Items** and choose **Edit** to change a price, replace a photo or add a note.
- **Save a copy.** Open **Wishlist → Settings → Import/Export**. Choose **Export to CSV** for a spreadsheet or **Export to JSON** to keep the formatting in your notes. Both save links to photos, so keep the original images too. Importing the same file twice creates duplicates.

## Using the classic editor?

Paste `[personal_wishlist]` on its own line where you want the list to appear. For a page that shows only your books, use `[personal_wishlist category="Books"]`.

<details>
<summary>More ways to customize your list with shortcodes</summary>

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

</details>

<details>
<summary>What changed in recent versions</summary>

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

</details>

[Testing guide](tests/README.md) · GPLv2 or later
