<?php
/**
 * Content type definitions and their tables.
 *
 * @package AgileCustomTables
 */

namespace AgileCustomTables;

use WP_Error;

/**
 * Stores content type definitions (in an option) and keeps the matching
 * database tables in sync.
 */
final class Registry {

	/**
	 * Option holding every type definition, keyed by slug.
	 */
	public const OPTION = 'agile_ct_types';

	/**
	 * Version of the table layout. Raise it whenever sync_table() or
	 * column_sql() changes, so existing sites update their tables.
	 */
	public const DB_VERSION = 1;

	/**
	 * Option holding the layout version this site's tables were last synced to.
	 */
	public const DB_VERSION_OPTION = 'agile_ct_db_version';

	/**
	 * Table name prefix, after the site's $wpdb->prefix.
	 */
	public const TABLE_PREFIX = 'agile_ct_';

	/**
	 * Column names the plugin manages itself, plus words dbDelta() reads as
	 * the start of an index definition (a column with one of those names
	 * makes it generate broken ALTER statements).
	 */
	public const RESERVED = array( 'id', 'created_by', 'created_at', 'updated_at', 'primary', 'index', 'key', 'unique', 'fulltext', 'spatial' );

	/**
	 * Field types and their labels.
	 *
	 * @return array<string,string>
	 */
	public static function field_types(): array {
		return array(
			'text'     => __( 'Text', 'agile-custom-tables' ),
			'textarea' => __( 'Textarea', 'agile-custom-tables' ),
			'number'   => __( 'Number', 'agile-custom-tables' ),
			'email'    => __( 'Email', 'agile-custom-tables' ),
			'url'      => __( 'URL', 'agile-custom-tables' ),
			'date'     => __( 'Date', 'agile-custom-tables' ),
			'checkbox' => __( 'Checkbox', 'agile-custom-tables' ),
			'select'   => __( 'Select', 'agile-custom-tables' ),
		);
	}

	/**
	 * All type definitions, keyed by slug.
	 *
	 * @return array<string,array>
	 */
	public static function all(): array {
		$types = get_option( self::OPTION, array() );
		return is_array( $types ) ? $types : array();
	}

	/**
	 * One type definition.
	 *
	 * @param string $slug Type slug.
	 * @return array|null
	 */
	public static function get( string $slug ): ?array {
		$types = self::all();
		return isset( $types[ $slug ] ) ? $types[ $slug ] : null;
	}

	/**
	 * Full table name for a type.
	 *
	 * @param string $slug Type slug.
	 * @return string
	 */
	public static function table( string $slug ): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_PREFIX . $slug;
	}

	/**
	 * Validate and normalise a submitted type definition.
	 *
	 * @param array $raw      Raw (unslashed) input.
	 * @param bool  $existing Whether the type already exists (slug is locked).
	 * @return array|WP_Error
	 */
	public static function sanitize_type( array $raw, bool $existing = false ) {
		$slug     = isset( $raw['slug'] ) ? strtolower( trim( (string) $raw['slug'] ) ) : '';
		$singular = isset( $raw['singular'] ) ? sanitize_text_field( $raw['singular'] ) : '';
		$plural   = isset( $raw['plural'] ) ? sanitize_text_field( $raw['plural'] ) : '';

		if ( '' === $singular || '' === $plural ) {
			return new WP_Error( 'agile_ct_names', __( 'Singular and plural names are required.', 'agile-custom-tables' ) );
		}
		if ( ! preg_match( '/^[a-z][a-z0-9_]{0,31}$/', $slug ) ) {
			return new WP_Error( 'agile_ct_slug', __( 'Slug must start with a letter and use only lowercase letters, numbers and underscores (max 32 characters).', 'agile-custom-tables' ) );
		}
		if ( ! $existing && self::get( $slug ) ) {
			return new WP_Error( 'agile_ct_slug_taken', __( 'A content type with that slug already exists.', 'agile-custom-tables' ) );
		}

		$types   = array_keys( self::field_types() );
		$fields  = array();
		$seen    = array();
		$rows    = isset( $raw['fields'] ) && is_array( $raw['fields'] ) ? $raw['fields'] : array();
		$columns = self::existing_columns( $slug );

		foreach ( $rows as $row ) {
			$label = isset( $row['label'] ) ? sanitize_text_field( $row['label'] ) : '';
			$key   = isset( $row['key'] ) ? strtolower( trim( (string) $row['key'] ) ) : '';
			if ( '' === $label && '' === $key ) {
				continue; // Empty row.
			}
			if ( '' === $key ) {
				$key = sanitize_title_with_dashes( $label );
			}
			$key = trim( preg_replace( '/[^a-z0-9_]+/', '_', strtolower( $key ) ), '_' );
			if ( '' === $label ) {
				$label = $key;
			}
			if ( ! preg_match( '/^[a-z][a-z0-9_]{0,39}$/', $key ) ) {
				/* translators: %s: field label */
				return new WP_Error( 'agile_ct_key', sprintf( __( 'The field "%s" needs a key that starts with a letter (letters, numbers, underscores only).', 'agile-custom-tables' ), $label ) );
			}
			if ( in_array( $key, self::RESERVED, true ) ) {
				/* translators: %s: field key */
				return new WP_Error( 'agile_ct_reserved', sprintf( __( 'The field key "%s" is reserved. Pick another one.', 'agile-custom-tables' ), $key ) );
			}
			if ( isset( $seen[ $key ] ) ) {
				/* translators: %s: field key */
				return new WP_Error( 'agile_ct_dupe', sprintf( __( 'Duplicate field key "%s".', 'agile-custom-tables' ), $key ) );
			}
			$seen[ $key ] = true;

			$type = isset( $row['type'] ) && in_array( $row['type'], $types, true ) ? $row['type'] : 'text';

			// dbDelta() would ALTER the column in place and silently convert
			// existing values (e.g. text to 0 when switching to Number). This
			// also covers a removed field re-added with the same key.
			if ( isset( $columns[ $key ] ) && ! self::column_change_is_safe( $columns[ $key ], self::column_base_type( $type ) ) ) {
				/* translators: %s: field label */
				return new WP_Error( 'agile_ct_type_change', sprintf( __( 'The field "%s" already has a column with a different data type, so changing its type could wipe existing values. Keep its current type, or add a new field with a different key.', 'agile-custom-tables' ), $label ) );
			}

			$options = array();
			if ( 'select' === $type && ! empty( $row['options'] ) ) {
				foreach ( preg_split( '/\r\n|\r|\n/', (string) $row['options'] ) as $opt ) {
					$opt = sanitize_text_field( $opt );
					if ( '' !== $opt ) {
						$options[] = $opt;
					}
				}
				$options = array_values( array_unique( $options ) );
			}
			if ( 'select' === $type && empty( $options ) ) {
				/* translators: %s: field label */
				return new WP_Error( 'agile_ct_options', sprintf( __( 'The select field "%s" needs at least one option.', 'agile-custom-tables' ), $label ) );
			}

			$fields[] = array(
				'key'      => $key,
				'label'    => $label,
				'type'     => $type,
				'options'  => $options,
				'required' => ! empty( $row['required'] ),
			);
		}

		if ( empty( $fields ) ) {
			return new WP_Error( 'agile_ct_nofields', __( 'Add at least one field.', 'agile-custom-tables' ) );
		}

		return array(
			'slug'     => $slug,
			'singular' => $singular,
			'plural'   => $plural,
			'fields'   => $fields,
		);
	}

	/**
	 * Save a sanitised type and create or extend its table.
	 *
	 * @param array $type Output of sanitize_type().
	 * @return void
	 */
	public static function save_type( array $type ): void {
		$types                  = self::all();
		$types[ $type['slug'] ] = $type;
		update_option( self::OPTION, $types, false );
		self::sync_table( $type );
	}

	/**
	 * Remove a type definition. The table stays unless asked otherwise.
	 *
	 * @param string $slug       Type slug.
	 * @param bool   $drop_table Also drop the table and its entries.
	 * @return void
	 */
	public static function delete_type( string $slug, bool $drop_table = false ): void {
		global $wpdb;
		$types = self::all();
		if ( ! isset( $types[ $slug ] ) ) {
			return;
		}
		unset( $types[ $slug ] );
		update_option( self::OPTION, $types, false );
		if ( $drop_table ) {
			$table = self::table( $slug );
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name built from a validated slug.
		}
	}

	/**
	 * Create or update every type's table (runs on activation).
	 *
	 * @return void
	 */
	public static function sync_all_tables(): void {
		$synced = true;
		foreach ( self::all() as $type ) {
			$synced = self::sync_table( $type ) && $synced;
		}
		// Only once every table is up to date, so maybe_upgrade() retries an
		// interrupted or failed run.
		if ( $synced ) {
			update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
		}
	}

	/**
	 * Update the tables after a plugin update that changed their layout.
	 * WordPress does not run activation hooks on updates.
	 *
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		if ( (int) get_option( self::DB_VERSION_OPTION, 0 ) < self::DB_VERSION && (int) get_transient( 'agile_ct_upgrade_tried' ) !== self::DB_VERSION ) {
			// Set first, so other requests do not queue behind a slow or failing run.
			// Holds the version, so a newer layout never waits for an older one.
			set_transient( 'agile_ct_upgrade_tried', self::DB_VERSION, 5 * MINUTE_IN_SECONDS );
			self::sync_all_tables();
		}
	}

	/**
	 * Create or alter the table. dbDelta only adds columns, it never drops
	 * them, so removing a field from a type is non-destructive.
	 *
	 * @param array $type Type definition.
	 * @return bool Whether the table now matches the definition.
	 */
	public static function sync_table( array $type ): bool {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table( $type['slug'] );
		$charset = $wpdb->get_charset_collate();

		// Lowercase types: older dbDelta() versions ALTER a column over case alone.
		$cols   = array();
		$cols[] = '`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT';
		foreach ( $type['fields'] as $field ) {
			$cols[] = '`' . $field['key'] . '` ' . self::column_sql( $field['type'] );
		}
		$cols[] = '`created_by` bigint(20) unsigned NULL';
		$cols[] = '`created_at` datetime NULL';
		$cols[] = '`updated_at` datetime NULL';
		$cols[] = 'PRIMARY KEY  (`id`)';
		$cols[] = 'KEY created_by (created_by)';

		$sql = "CREATE TABLE {$table} (\n" . implode( ",\n", $cols ) . "\n) {$charset};";
		dbDelta( $sql );

		// dbDelta() ignores failed queries; a dry run lists what is still missing.
		return array() === dbDelta( $sql, false );
	}

	/**
	 * Whether a type's table exists.
	 *
	 * @param string $slug Type slug.
	 * @return bool
	 */
	public static function table_exists( string $slug ): bool {
		global $wpdb;
		$table = self::table( $slug );
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Current columns of a type's table, as name => lowercase SQL type.
	 * Empty if the table does not exist yet.
	 *
	 * @param string $slug Type slug.
	 * @return array<string,string>
	 */
	private static function existing_columns( string $slug ): array {
		global $wpdb;
		if ( ! self::table_exists( $slug ) ) {
			return array();
		}
		$table   = self::table( $slug );
		$columns = array();
		foreach ( $wpdb->get_results( "SHOW COLUMNS FROM `{$table}`" ) as $col ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- table name built from a validated slug.
			$columns[ $col->Field ] = strtolower( $col->Type ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- MySQL column names.
		}
		return $columns;
	}

	/**
	 * SQL type of a field type's column, e.g. "varchar(255)".
	 *
	 * @param string $type Field type.
	 * @return string
	 */
	private static function column_base_type( string $type ): string {
		return strtolower( strtok( self::column_sql( $type ), ' ' ) );
	}

	/**
	 * Same type, or widening VARCHAR to LONGTEXT; anything else converts data.
	 *
	 * @param string $from Current SQL type.
	 * @param string $to   New SQL type.
	 * @return bool
	 */
	private static function column_change_is_safe( string $from, string $to ): bool {
		return $from === $to || ( 0 === strpos( $from, 'varchar' ) && 'longtext' === $to );
	}

	/**
	 * Column definition for a field type.
	 *
	 * @param string $type Field type.
	 * @return string
	 */
	private static function column_sql( string $type ): string {
		switch ( $type ) {
			case 'textarea':
				return 'longtext NULL';
			case 'number':
				return 'double NULL';
			case 'date':
				return 'date NULL';
			case 'checkbox':
				return 'tinyint(1) NOT NULL DEFAULT 0';
			case 'email':
			case 'url':
			case 'select':
			case 'text':
			default:
				return 'varchar(255) NULL';
		}
	}
}
