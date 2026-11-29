=== Subtle Titles ===
Contributors: neilgaiman
Tags: subtitle, kicker, custom fields, post meta, editorial
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Subtitles & extra fields for your posts: kicker, subtitle, summary, epilogue or your own, shown without code. Reads data of other subtitle plugins.

== Description ==

Subtle Titles adds editorial fields to your posts and shows them where you want, with no code. It is not a generic custom fields plugin: each field comes ready, with a position, an HTML template and a style.

**Fields**

* Presets for a kicker, a subtitle, a summary and an epilogue, or empty fields of your own.
* Three types: a line of text, a paragraph, and formatted text with bold, italic, links and code.
* Any post type, any meta key, a maximum length, a placeholder and a help text.
* In the classic editor under the title, in the block editor in the document sidebar. Values are saved in the revisions.

**Display**

* Automatic positions on the single post (above, inside or below the title, before or after the content) and in cards and lists (around the title or the excerpt), in classic and block themes.
* An HTML template per field, with placeholders, extra classes and four preset styles that inherit from your theme.
* A template tag, a shortcode, an Editorial Field block and a block bindings source, editable from the bound block.

**For themes**

A theme can declare which fields or positions it draws by itself with `add_theme_support( 'subtle-titles', ... )`: the plugin then prints nothing there, and the theme reads the values with `subtle_titles_get_fields()`.

**Compatibility**

Use the data of Subtitles (`_subtitle`), WP Subtitle (`wps_subtitle`), Secondary Title (`_secondary_title`) or KIA Subtitle (`kia_subtitle`): pick the preset and the field reads and writes the same key. Nothing is moved or copied, so you can go back. Themes made for Subtitles keep working: `the_subtitle()`, `get_the_subtitle()` and the `subtitle_view_supported` filter are supported.

**Integrations**

* REST API, with an option to make a field public.
* Feeds: before or after the content, or appended to the title.
* Yoast SEO: a replacement variable per field, such as `%%subtitle%%`.
* Polylang and WPML: translate, copy or synchronize each field across translations.
* WP-CLI: `wp subtle-titles list` and `wp subtle-titles migrate`.

== Installation ==

1. Install and activate Subtle Titles.
2. Go to **Settings > Editorial fields**.
3. Add a field from a preset. If your posts already have subtitles from another plugin, the page proposes the right preset.

== Frequently Asked Questions ==

= I used Subtitles (or WP Subtitle, Secondary Title, KIA Subtitle). Do I lose my subtitles? =

No. Pick the preset of that plugin: the field uses the same meta key, so the subtitles show up at once. Then deactivate the old plugin, or the field appears twice in the editor.

= Why does the subtitle appear inside the title in my theme? =

Classic themes have no hook above or below the title, so the plugin adds the field inside the title, as Subtitles did. Block themes get a real element before or after the Post Title block. For full control, a theme can declare support and draw the field itself.

= How does a theme draw a field itself? =

`add_theme_support( 'subtle-titles', array( 'roles' => array( 'subtitle' => true ) ) );`

Then, in the templates: `subtle_titles_the_field( 'subtitle' );` or `subtle_titles_get_fields( array( 'role' => 'subtitle' ) );`.

The full guide for theme developers (positions, declaration, template tags, markup, block themes, themes made for Subtitles) is on [GitHub](https://github.com/Ryadel/subtle-titles/blob/main/docs/theme-integration.md).

= Can I move values from one meta key to another? =

Yes, with WP-CLI: `wp subtle-titles migrate --from=wps_subtitle --to=subtitle --dry-run`, then without `--dry-run`. Values already in the field are never overwritten.

= What happens to my data if I delete the plugin? =

The values stay in the database: they are your content. Only the settings are deleted. To remove the values too, turn on the option in **Settings > Editorial fields** before deleting the plugin.

== Changelog ==

= 0.1.0 =
* Development version: fields, editors, positions, templates and styles, template tags, shortcode, block and block bindings, theme support, compatibility with Subtitles, WP Subtitle, Secondary Title and KIA Subtitle, REST API, feeds, Yoast SEO, Polylang, WPML, WP-CLI.
