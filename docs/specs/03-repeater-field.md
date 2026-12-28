# Spec 3: Repeater field

Status: draft, waiting for the owner's review. Free plugin. Build after specs 1 and 2.

## Goal

A site owner can add a group of sub-fields that repeats within an entry, for example an event's schedule with a time, a title and a photo per row.

ACF has this in Pro; the owner decided it belongs in Free here.

## Behaviour

**Type builder.** New field type "Repeater" with its own list of sub-fields: label, key, type, options and required. Sub-fields can be any of the 8 basic types, File or Image. A repeater needs at least one sub-field. "Required" on the repeater means at least one row.

**Entry form.** One block per row, with buttons to add, remove, and move up or down. All of them work with a keyboard, and focus moves to a sensible place after each.

**Entry list.** Shows the number of rows, such as "3 rows". Not sortable or searchable. Never the column with the edit link and row actions; skip it as spec 1 does for File and Image.

## Data

- One column in the type's own table: `mediumtext NULL`, holding a JSON list of rows. No rows is stored as `NULL`.
- Each row has an `id`, a number that is unique within the field and stays with the row when it moves. The server gives new rows the next free number. `id` is already a reserved key, so no sub-field can use it.
- Sub-field definitions, including removed ones, are also kept in their own option, `agile_ct_repeaters`, by type slug and field key. It outlives removing the field or deleting the content type, and only uninstall deletes it.
- No other field type uses `mediumtext`, so the existing type change guard already refuses switching between Repeater and Text, Textarea or any other type, including a removed field that is added again.
- Raise `Registry::DB_VERSION`.
- Values follow the same rules as normal fields. Numbers are stored as strings, so they aren't rounded. Encode with `JSON_UNESCAPED_UNICODE`.

## Guards against losing data

- **Removing a saved sub-field** marks it as removed and hides it. Its values stay in the stored rows, also when an entry is saved again. Adding the same key again brings it back.
- **Changing a saved sub-field's type** is refused, except Text to Textarea and File to or from Image. This also covers a removed sub-field that is added again.
- **Removing the whole repeater or its content type, then adding it again** with the same key and slug, checks the new sub-fields against `agile_ct_repeaters`. Earlier sub-fields that weren't added again count as removed, so their values stay.
- **Stored JSON that can't be read** is never overwritten. The form shows a message in place of the rows, and saving keeps the stored value.

## Saving

- The form sends all rows of a repeater as one JSON value in a hidden input. With one input per value, PHP's `max_input_vars` limit (1,000 by default) would silently cut off long lists.
- The hidden input starts with the stored rows, so a form submitted without JavaScript changes nothing. Encode it with `JSON_HEX_AMP` as well: `esc_attr()` leaves existing entities alone, so without it a stored `&amp;` would come back as `&`.
- Match submitted rows to stored rows by `id`. A row with an unknown or repeated `id` is treated as new.
- The server checks each value with the same code as normal fields. Move that part of `Entries::sanitize()` into one shared method.
- A submitted value that isn't valid JSON stops the save with an error.
- Copy the values of removed sub-fields from the stored row, without checking them. Ignore anything the browser sends for them, and drop unknown keys.
- Errors name the repeater, the row number and the sub-field.
- File and Image rules from spec 1 apply, with "unchanged" compared against the stored row with the same `id`. Someone without `upload_files` can move, edit and remove rows, but can't set or change a file in one; new rows they add have no file.

## After a validation error

`Admin::handle_save_entry()` runs `sanitize_textarea_field()` on what it keeps, which would damage JSON. Keep the decoded rows and clean each value separately.

## Tests

- Save, reorder and remove rows; quotes, backslashes, emoji, line breaks, `&amp;` and `&quot;` come back unchanged.
- 300 rows with 5 sub-fields are saved in full.
- A large or precise number comes back exactly as typed.
- All four guards above, including removing and adding again both the repeater and the whole content type.
- A removed sub-field that was required, or a Select, doesn't block saving and keeps its values. A crafted request can't change them.
- Someone without `upload_files` can't change a row's file, also after moving the row.
- Uninstall with "delete data" on removes `agile_ct_repeaters`.
- Refused: an invalid email or a missing required value in row 2, with row 2 named in the error.
- Refused: Textarea to Repeater and back, also through remove and add again.
- Browser: add three rows, move one, save, reopen. Trigger a validation error and check that all rows are still there.

## Not included

A repeater inside a repeater, relationships inside a repeater, searching or sorting by row values, minimum and maximum rows, and collapsing rows.
