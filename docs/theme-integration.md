# Subtle Titles for theme developers

Subtle Titles stores editorial fields (kicker, subtitle, summary, epilogue, or fields the site owner adds) as post meta
and prints them automatically in positions the site owner chooses. A theme can leave the printing to the plugin, draw
some fields itself, or both. This page covers what a theme can rely on.

## Without any code

With no declaration from the theme, the plugin prints each field in the positions set on its settings page
(Settings › Editorial fields):

| Position | Classic theme | Block theme |
|---|---|---|
| `title_before`, `title_inside`, `title_after` | inside the title of the single post (`the_title`, in the main loop), as a `<span>` | around or inside the Post Title block of the single post |
| `content_before`, `content_after` | `the_content` of the single post, once | same |
| `list_title_before`, `list_title_inside`, `list_title_after` | inside the titles in the loop of archives, home and search | around or inside the Post Title block in Query Loops |
| `list_excerpt_before`, `list_excerpt_after` | around `the_excerpt` | around the Post Excerpt block |

Titles used outside the loop (menus, widgets, the document title, attributes) are never changed. In a classic theme
the default for lists is "None", because some themes also print the title inside attributes.

## Declaring what the theme draws

When the theme draws a field itself, it declares it, and the plugin stops printing that field there:

```php
add_action( 'after_setup_theme', function () {
	add_theme_support( 'subtle-titles', array(
		// By editorial role: true for every position, or a list of positions.
		'roles'     => array(
			'subtitle' => true,
			'kicker'   => array( 'title_before', 'list_title_before' ),
		),
		// By field name, for fields the theme knows by name.
		'fields'    => array( 'epilogue' => array( 'content_after' ) ),
		// Positions the theme handles entirely, whatever the field.
		'positions' => array( 'list_excerpt_after' ),
		// false: the theme styles the fields; the plugin stylesheet is not loaded.
		'styles'    => false,
	) );
} );
```

Roles are `kicker`, `subtitle`, `summary`, `epilogue` and `none`. Declaring by role is better than declaring by name:
the site owner can rename a field, but its role tells the theme what it is.

The settings page shows the site owner what the active theme declares, and marks the positions the theme draws.

The decision can also be changed per field, position and post:

```php
add_filter( 'subtle_titles_theme_renders', function ( $renders, $field, $position, $post ) {
	return $renders;
}, 10, 4 );
```

## Template tags

```php
// Every field of the current post that has a value (optionally by role, name or position).
foreach ( subtle_titles_get_fields( array( 'role' => 'subtitle' ) ) as $f ) {
	// $f: name, role, label, type, meta_key, value (HTML), text (plain, not escaped), html (template applied), classes.
	echo $f['html'];
}

// One field. Format: 'html' (template applied), 'value' (HTML of the value), 'text' (plain, not escaped).
echo subtle_titles_get_field( 'subtitle', null, 'html' );

// Prints it, with an optional template, before and after.
subtle_titles_the_field( 'kicker', array( 'before' => '<div class="kicker-wrap">', 'after' => '</div>' ) );

if ( subtle_titles_has_field( 'summary' ) ) { /* ... */ }
```

These functions return `''` (or an empty list) when the field does not exist, is disabled, does not apply to the post
type or has no value, so a theme can call them even when the plugin is configured differently. To keep the theme
working without the plugin, wrap the calls in `function_exists( 'subtle_titles_get_field' )`.

The `text` format is not escaped: escape it for its context (`esc_html()`, `esc_attr()`).

## Markup and styles

Each printed field has these classes:

```
subtle-titles-field subtle-titles-field--{name} subtle-titles-role--{role}
subtle-titles-pos--{position} subtle-titles-style--{style}
```

plus the extra classes set on the field. The default markup is a `<p>`, or a `<span>` inside the title of a classic
theme. The site owner can set a template per field, with the placeholders `{value}`, `{text}`, `{label}`, `{name}`,
`{role}`, `{class}` and `{post_id}`.

The plugin stylesheet only uses custom properties that a theme can set without overriding rules:

```css
.subtle-titles-field {
	--subtle-titles-accent: var(--wp--preset--color--primary);
	--subtle-titles-kicker-size: 0.75em;
	--subtle-titles-subtitle-size: 1.2em;
	--subtle-titles-rule: currentColor;
}
```

The stylesheet is loaded only when a field with a style is printed by the plugin, and never when the theme declares
`'styles' => false`. The final markup of a field can be changed with
`subtle_titles_field_html( $html, $field, $post, $position )`.

## Block themes

Besides the Post Title and Post Excerpt positions, block themes can place fields in templates with:

- the **Editorial Field** block (`subtle-titles/field`, attributes `field` and `format`), which uses the `postId`
  context and so works in Query Loops;
- **block bindings**: the source `subtle-titles/field` with `args.key` set to the field name, editable in the editor
  for users who can edit the post:

```html
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"subtle-titles/field","args":{"key":"summary"}}}}} -->
<p></p>
<!-- /wp:paragraph -->
```

## Themes made for Subtitles

Sites moving from the Subtitles plugin keep their data: the "Subtitles" preset reads and writes its meta key
(`_subtitle`). For themes written for Subtitles:

- `get_the_subtitle( $post )` and `the_subtitle( $before, $after, $echo )` are defined, with the filter
  `the_subtitle`, when the field with that preset is enabled, the option is on and no other plugin defines them;
- `add_filter( 'subtitle_view_supported', '__return_false' )` still means "the theme draws the subtitle itself": the
  plugin does not print that field in the title positions;
- the default template keeps the `entry-subtitle` class, and the `subtitle_markup` filter is applied to it.

## Fields defined by the theme

A theme can define its own fields, shown read-only on the settings page:

```php
add_filter( 'subtle_titles_fields', function ( $fields ) {
	$fields[] = array(
		'name'     => 'book',
		'label'    => __( 'Book', 'my-theme' ),
		'role'     => 'none',
		'meta_key' => 'my_theme_book',
		'type'     => 'line',          // line, paragraph or rich
		'display'  => array( 'single' => 'content_after', 'style' => 'none' ),
	);
	return $fields;
} );
```

A field with the name or meta key of an existing one is ignored. Keys that belong to WordPress or other plugins cannot
be used (filter `subtle_titles_reserved_meta_keys`).

## REST API

The block editor always reads and writes the fields through `meta`, for users who can edit the post. Fields marked
public also appear in public reads, and in the computed `extra_fields` property (`value` as plain text, `rendered` as
HTML), for headless themes.
