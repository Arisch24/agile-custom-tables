<?php
/**
 * Tables catch up after a plugin update, without touching entries.
 */

use AgileCustomTables\Registry;

global $wpdb;

$agile_ct_saved_version = get_option( Registry::DB_VERSION_OPTION, null );

try {
	agile_ct_check( 'upgrade runs in wp-admin', false !== has_action( 'admin_init', array( Registry::class, 'maybe_upgrade' ) ) );

	agile_ct_test_type( 'zz_test_up', array( array( 'label' => 'Name' ) ) );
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

	delete_option( Registry::DB_VERSION_OPTION );
	Registry::maybe_upgrade();
	agile_ct_check( 'older version adds the missing column', $agile_ct_has_column() );
	agile_ct_check( 'upgrade keeps entries', 'Kept' === $wpdb->get_var( "SELECT name FROM `{$table}`" ) );
	agile_ct_check( 'upgrade records the version', Registry::DB_VERSION === (int) get_option( Registry::DB_VERSION_OPTION ) );
} finally {
	if ( null === $agile_ct_saved_version ) {
		delete_option( Registry::DB_VERSION_OPTION );
	} else {
		update_option( Registry::DB_VERSION_OPTION, $agile_ct_saved_version );
	}
}
