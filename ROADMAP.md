# Roadmap

Work left after the MVP. The split follows ACF: Free covers building and storing content in full, Pro adds a separate add-on that extends this plugin through actions and filters. Free never locks or limits anything.

## Before the first WordPress.org release

- Run Plugin Check and fix what it reports.
- Listing assets: screenshots for `readme.txt`, banner and icon. They go to the plugin's SVN repo after approval, not into the ZIP.

## Free

- **Database upgrades on plugin update.** Store a schema version and re-run table creation when it changes. WordPress does not run activation on update, so this is needed before the first release that changes a table.
- **Extension hooks for Pro.** Actions and filters for field types, list columns, entry save and the type builder, so the add-on never patches Free.
- **Relationships between types.**
- **File field.**
- **Repeater field.**

## Pro

- Licensing and updates through Paddle. Licence and update code lives only in Pro.
- REST API for entries.
- Shortcodes.
- CSV import and export.

## Undecided

- **Blocks, Free or Pro.**
- **Basic front-end display in Free.** Today Free shows entries only in wp-admin. A simple shortcode or block (a list or table) would avoid "can't show my data" reviews; Pro would keep the richer options.
