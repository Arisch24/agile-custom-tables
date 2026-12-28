# Spec 2: Relationship field

Status: draft, waiting for the owner's review. Free plugin. Build after spec 1.

## Goal

A site owner can link entries of one content type to entries of another, for example an event to its location.

## Behaviour

**Type builder.** New field type "Relationship" with two settings: the content type it links to (its own type is allowed) and "Allow several entries". "Required" means at least one link, with the exceptions under Saving.

**Entry form.** A search box that suggests matching entries as you type. Picked entries appear below it with a remove button; with several allowed, their order is kept and can be changed with up and down buttons. Use WordPress's bundled `jquery-ui-autocomplete`, which handles the keyboard and screen readers.

**Names.** An entry is shown by its first Text field that has a value, or `#ID` if there is none.

**Entry list.** Shows the linked names, linked to their edit screens when the person may edit them. Not sortable or searchable. Never the column with the edit link and row actions; skip it as spec 1 does for File and Image.

**Deleting an entry.** Never blocked. Links to and from that entry are removed; the entries on the other side stay, even if the field is required there. The next save of such an entry asks for a new link.

**Deleting a content type.** Its table stays today, so its links stay too. Fields pointing to it show "Content type no longer exists", and saving keeps the links. Creating the type again with the same slug brings them back.

**Permissions.** Searching needs `Capabilities::manage_entries()` for the linked type. Someone without it sees the current links but can't change them, and saving keeps them.

## Data

One table for all links, `{$wpdb->prefix}agile_ct__links`. Type slugs start with a letter, so the double underscore can't clash with a type's table. The existing uninstall code already matches it by prefix.

| Column | Type | Meaning |
|---|---|---|
| `from_type` | `varchar(32)` | Slug of the type that has the field |
| `from_id` | `bigint(20) unsigned` | Entry that has the field |
| `field_key` | `varchar(40)` | Field key |
| `to_type` | `varchar(32)` | Slug of the linked type |
| `to_id` | `bigint(20) unsigned` | Linked entry |
| `position` | `int(10) unsigned` | Order within the field |

Primary key: `from_type, from_id, field_key, to_id`. Second index: `to_type, to_id`.

- Create it in `Registry::sync_all_tables()` and raise `Registry::DB_VERSION`, so activation and plugin updates both add it.
- The field has no column in the type's own table. `sync_table()`, `Entries::sanitize()`, search and sorting must skip it.
- The field definition gains `target` (slug) and `multiple` (true or false).

## Guards against losing data

- A key that already has a column can't become a Relationship.
- Once links exist for a type and key, that field can't change its field type or target. This also covers a removed field that is added again.
- "Allow several" can't be turned off while an entry has more than one link in that field.
- Removing the field from the type leaves its links in place.

## Saving

- New links must point to existing entries of the target type. Otherwise the save stops with an error.
- Links that were already there are accepted unchanged.
- "Required" is not enforced when the person can't add a link: they lack the capability for the linked type, or that type no longer exists. Otherwise they couldn't save the entry at all.
- Save the entry and its links in one database transaction. If any part fails, roll back and show an error.
- `Entries::delete()` and `Entries::delete_many()` remove the links, in the same transaction.

## Search route

`GET agile-ct/v1/entries/{slug}?search=`, next to the settings route. Returns up to 20 results with only ID and name. Reuses `Entries::query()` and checks the capability in `permission_callback`.

## Speed

A list page loads its links in one query, then the names in one query per linked type.

## Tests

- Save one and several links, change their order, remove one; the other fields stay as they were.
- Deleting an entry, alone and in bulk, removes its links in both directions and no others.
- Refused: a missing entry, an entry of another type, two links in a single-link field.
- All four guards above.
- The search route refuses people without the capability and returns only ID and name.
- Without the capability for the linked type, a crafted request can't change links.
- A required field with no links doesn't block saving for someone without the capability, or when the linked type is gone. It does block everyone else.
- A type whose first field is a Relationship still has a working edit link in the list.
- Updating from the previous `DB_VERSION` creates the table; uninstall with "delete data" on removes it.
- Browser: search, pick two, reorder, save, reopen. Trigger a validation error and check the picks are still there.

## Not included

Showing "linked from" on the other entry, linking to WordPress posts, pages or users, and creating a linked entry from within the form.
