# Roadmap

Work planned after the MVP. Pro features ship in a separate add-on that extends this plugin through actions and filters; Free never locks or limits anything.

## Free

- **Database upgrades on plugin update.** Store a schema version and re-run table creation when it changes. WordPress does not run activation on update, so this is needed before the first release that changes a table.
- **Extension hooks for Pro.** Actions and filters for field types, list columns, entry save and the type builder, so the add-on never patches Free.

## Pro

- Licensing and updates through Paddle. Licence and update code lives only in Pro.
- REST API for entries.
- Shortcodes and a block with richer display options.
- CSV import and export.
- Relationships between types.
- File and repeater fields.

## Undecided

- **Basic front-end display in Free.** Today Free shows entries only in wp-admin. A simple shortcode or block (a list or table) would avoid "can't show my data" reviews; Pro would keep the richer options.
