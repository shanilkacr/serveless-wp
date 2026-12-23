<?php
if( ! defined('WP_UNINSTALL_PLUGIN') ) exit;

function wpmss_uninstall(){
	delete_option('wpmss_settings');

	// files created by versions before 7.2
	$uploads = wp_get_upload_dir();
	$dir = $uploads['basedir'] . '/wpmss';
	foreach( [ 'lenis-init.min.js', 'wpmssab.min.js', 'wpmss.min.js' ] as $file ){
		if( file_exists( $dir . '/' . $file ) ){
			wp_delete_file( $dir . '/' . $file );
		}
	}
	if( is_dir( $dir ) && count( scandir( $dir ) ) === 2 ){
		rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
	}
}

if( is_multisite() ){
	foreach( get_sites( [ 'fields' => 'ids', 'number' => 0 ] ) as $wpmss_site_id ){
		switch_to_blog( $wpmss_site_id );
		wpmss_uninstall();
		restore_current_blog();
	}
}else{
	wpmss_uninstall();
}
