# Spec 1: File and Image fields

Status: draft, waiting for the owner's review. Free plugin.

## Goal

A site owner can add a File or Image field to a content type and pick one file per entry from the WordPress Media Library, as in ACF.

## Behaviour

**Type builder.** Two new field types: "File" (any file) and "Image" (images only). "Required" works as for other fields.

**Entry form.** Buttons to select, replace and remove a file, using the standard WordPress media window. An Image shows a thumbnail; a File shows its name, linked to the file. The buttons work with a keyboard and have labels that name the field.

**Entry list.** An Image shows a small thumbnail, a File its name. Neither can be sorted or searched.

**Missing files.** If the file was deleted from the Media Library, the form and list show "Missing file". The entry keeps the stored ID until someone removes or replaces it, and the entry can still be saved, even if the field is required.

**People who can't upload.** Someone who may edit entries but lacks `upload_files` sees the current file without buttons. Saving keeps it. "Required" is not enforced for them, since they couldn't fill the field in.

## Data

- One column in the type's own table: `bigint(20) unsigned NULL`, holding the attachment ID.
- Add both types to `Registry::field_types()` and `Registry::column_sql()`, and raise `Registry::DB_VERSION` as `coding_standards.md` asks.
- Switching a field between File and Image is allowed, since it keeps the stored IDs.
- Uninstall drops the tables as today and never deletes media files.

## Saving

- Empty means no file.
- An unchanged ID is always accepted, so an entry with a missing file can be saved.
- A new ID must be an existing attachment, and an image (`wp_attachment_is_image()`) for an Image field. Otherwise the save stops with an error naming the field.
- `Entries::sanitize()` needs the current entry to tell what is unchanged. Pass it as an optional argument.
- Enforce the `upload_files` rule on the server too, not only by hiding the buttons.

## Existing code that has to change

- **Type change guard.** `Registry::column_base_type()` keeps only the text before the first space, so it returns `bigint(20)` while the database reports `bigint(20) unsigned`. Every later save of a type with one of these fields would be refused. MySQL 8 also leaves out the width (`bigint unsigned`). Compare types without integer widths but with `unsigned`.
- **List columns.** The first field holds the edit link and row actions. Skip File and Image when choosing it, and use the ID column if nothing else is left. `column_default()` returns early for `id`, so add the edit link there too.
- **Sorting.** Leave both types out of `Entries::sortable_columns()` and the list's sortable headers.
- **Speed.** Load all attachments on a list page in one go (`_prime_post_caches()`), not one by one.

## Tests

- Save, replace and remove a file; saving other fields leaves it alone.
- Refused: an ID that doesn't exist, a normal post's ID, a PDF in an Image field.
- An entry whose file was deleted can still be saved and keeps its ID.
- A type with both fields can be saved twice, against `bigint(20) unsigned` and `bigint unsigned`.
- Number to File, and Text to Image, are refused.
- Someone without `upload_files` can't change the file by sending a crafted request, and can save a new entry whose File field is required.
- A type with only File and Image fields has a working edit link and row actions in the ID column.
- Browser: pick an image, save, see the thumbnail in the list, remove it. Trigger a validation error and check that the picked file is still selected.

## Not included

Several files per field (ACF's Gallery is Pro), limits on file type or size, and showing files on the public site.
