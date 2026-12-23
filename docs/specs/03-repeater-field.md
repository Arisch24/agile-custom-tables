# Spec 3: Repeater field

Status: draft, waiting for the owner's review. Free plugin. Build after specs 1 and 2.

## Goal

A site owner can add a group of sub-fields that repeats within an entry, for example an event's schedule with a time, a title and a photo per row.

ACF has this in Pro; the owner decided it belongs in Free here.

## Behaviour

**Type builder.** New field type "Repeater" with its own list of sub-fields: label, key, type, options and required. Sub-fields can be any of the 8 basic types, File or Image. A repeater needs at least one sub-field. "Required" on the repeater means at least one row.

**Entry form.** One block per row, with buttons to add, remove, and move up or down. All of them work with a keyboard, and focus moves to a sensible place after each.

**Entry list.** Shows the number of rows, such as "3 rows". Not sortable or searchable.

## Data

- One column in the type's own table: `mediumtext NULL`, holding a JSON list of rows. No rows is stored as `NULL`.
- No other field type uses `mediumtext`, so the existing type change guard already refuses switching between Repeater and Text, Textarea or any other type, including a removed field that is added again.
- Raise `Registry::DB_VERSION`.
- Values follow the same rules as normal fields. Numbers are stored as strings, so they aren't rounded. Encode with `JSON_UNESCAPED_UNICODE`.

## Guards against losing data

- **Removing a saved sub-field** marks it as removed in the type definition and hides it. Its values stay in the stored rows, also when an entry is saved again. Adding the same key again brings it back.
- **Changing a saved sub-field's type** is refused, except Text to Textarea and File to or from Image.
- **Stored JSON that can't be read** is never overwritten. The form shows a message in place of the rows, and saving keeps the stored value.

## Saving

- The form sends all rows of a repeater as one JSON value in a hidden input. With one input per value, PHP's `max_input_vars` limit (1,000 by default) would silently cut off long lists.
- The hidden input starts with the stored rows, so a form submitted without JavaScript changes nothing.
- The server checks each value with the same code as normal fields. Move that part of `Entries::sanitize()` into one shared method.
- A submitted value that isn't valid JSON stops the save with an error.
- Unknown keys are dropped; removed sub-fields count as known.
- Errors name the repeater, the row number and the sub-field.
- File and Image rules from spec 1 apply. An ID counts as unchanged if it is already used by that sub-field in any stored row, since rows can move.

## After a validation error

`Admin::handle_save_entry()` runs `sanitize_textarea_field()` on what it keeps, which would damage JSON. Keep the decoded rows and clean each value separately.

## Tests

- Save, reorder and remove rows; quotes, backslashes, emoji and line breaks come back unchanged.
- 300 rows with 5 sub-fields are saved in full.
- A large or precise number comes back exactly as typed.
- All three guards above.
- Refused: an invalid email or a missing required value in row 2, with row 2 named in the error.
- Refused: Textarea to Repeater and back, also through remove and add again.
- Browser: add three rows, move one, save, reopen. Trigger a validation error and check that all rows are still there.

## Not included

A repeater inside a repeater, relationships inside a repeater, searching or sorting by row values, minimum and maximum rows, and collapsing rows.
