# Glossary Tooltip

Glossary Tooltip highlights glossary terms in content and shows their
description in a tooltip. Editors manage the terms in a taxonomy vocabulary;
every published term that appears in the text is highlighted automatically.

## Features

- Terms are managed in the **Glossary** vocabulary: the term name is the
  word to find in the text, and only the description is shown in the tooltip.
- Works with any content type through a text format filter.
- Multi-word terms; when one term is part of another ("Food" and
  "Wet food"), the longer one is used.
- Works with non-Latin languages.
- Existing links, buttons and code are left unchanged.
- The tooltip shows up to 100 characters of the description and a
  "Read more" link to the term page for longer descriptions.
- Changes to terms appear on pages without clearing the cache.
- Accessible: the tooltip opens on hover, keyboard focus and tap, and closes
  with Esc.

## Requirements

- Drupal 11.1 or later
- Core modules: Filter, Taxonomy, Text

## Installation

Install as you would normally install a custom Drupal module, for example:

```bash
drush en glossary_tooltip
```

On install the module creates the **Glossary** vocabulary and enables the
**Glossary tooltips** filter in the *Basic HTML* and *Full HTML* text formats.

## Configuration

- **Text formats:** enable the *Glossary tooltips* filter in other formats at
  *Configuration → Content authoring → Text formats and editors*.
- **Settings:** at *Configuration → Content authoring → Glossary Tooltip*
  (`/admin/config/content/glossary-tooltip`) choose whether to highlight
  every occurrence of a term or only the first one per text field. Requires
  the *Administer site configuration* permission.

## Usage

1. Go to *Structure → Taxonomy → Glossary* and add a term. The **Name** is the
   word or phrase to highlight, the **Description** is the tooltip text.
2. Publish the term. It is highlighted in all text that uses a format with the
   filter enabled.

## Theming

Override `templates/glossary-tooltip.html.twig` in your theme to change the
markup. The module loads the Roboto fonts; if your theme already loads them,
disable the library in the theme's `*.info.yml`:

```yaml
libraries-override:
  glossary_tooltip/fonts: false
```

## Development

Styles (SCSS) and scripts are in `assets/` and are built into `dist/`:

```bash
npm install
npm run build
```

Run the tests from the Drupal root:

```bash
vendor/bin/phpunit -c web/core web/modules/custom/glossary_tooltip
```
