<?php
/**
 * Tables catch up after a plugin update, without touching entries.
 */

use AgileCustomTables\Registry;

global $wpdb;

$agile_ct_saved_version = get_option( Registry::DB_VERSION_OPTION, null );

try {
	agile_ct_check( 'upgrade runs in wp-admin', false !== has_action( 'admin_init', array( Registry::class, 'maybe_upgrade' ) ) );

	// Every field type: one that never looks up to date would re-run the upgrade forever.
	$agile_ct_fields = array( array( 'label' => 'Name' ) );
	foreach ( array_keys( Registry::field_types() ) as $agile_ct_field_type ) {
		$agile_ct_fields[] = array(
			'label'   => 'F ' . $agile_ct_field_type,
			'type'    => $agile_ct_field_type,
			'options' => 'A',
		);
	}
	agile_ct_test_type( 'zz_test_up', $agile_ct_fields );
	$table = Registry::table( 'zz_test_up' );
	$wpdb->insert( $table, array( 'name' => 'Kept' ) );
	$agile_ct_has_column = static function () use ( $wpdb, $table ): bool {
		return null !== $wpdb->get_row( "SHOW COLUMNS FROM `{$table}` LIKE 'updated_at'" );
	};

	// Stand in for a table made by an older version of the plugin.
	$wpdb->query( "ALTER TABLE `{$table}` DROP COLUMN updated_at" );

	update_option( Registry::DB_VERSION_OPTION, Registry::DB_VERSION );
	Registry::maybe_upgrade();
	agile_ct_check( 'current version leaves tables alone', ! $agile_ct_has_column() );

	// A failed ALTER: dbDelta() reports nothing, the column stays missing.
	$agile_ct_block_alter = static function ( $query ) {
		return 0 === strpos( $query, 'ALTER TABLE' ) ? 'SELECT 1' : $query;
	};
	delete_option( Registry::DB_VERSION_OPTION );
	delete_transient( 'agile_ct_upgrade_tried' );
	add_filter( 'query', $agile_ct_block_alter );
	try {
		Registry::maybe_upgrade();
	} finally {
		remove_filter( 'query', $agile_ct_block_alter );
	}
	agile_ct_check( 'failed upgrade is not recorded as done', false === get_option( Registry::DB_VERSION_OPTION ) );

	Registry::maybe_upgrade();
	agile_ct_check( 'failed upgrade is not retried right away', ! $agile_ct_has_column() );

	// A marker left by an older layout version must not hold this one back.
	set_transient( 'agile_ct_upgrade_tried', Registry::DB_VERSION - 1, 60 );
	Registry::maybe_upgrade();
	agile_ct_check( 'older version adds the missing column', $agile_ct_has_column() );
	agile_ct_check( 'upgrade keeps entries', 'Kept' === $wpdb->get_var( "SELECT name FROM `{$table}`" ) );
	agile_ct_check( 'upgrade records the version', Registry::DB_VERSION === (int) get_option( Registry::DB_VERSION_OPTION ) );
} finally {
	delete_transient( 'agile_ct_upgrade_tried' );
	if ( null === $agile_ct_saved_version ) {
		delete_option( Registry::DB_VERSION_OPTION );
	} else {
		update_option( Registry::DB_VERSION_OPTION, $agile_ct_saved_version );
	}
}
