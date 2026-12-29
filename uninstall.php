<?php
/**
 * Plugin uninstaller logic.
 */

// If uninstall.php is not called by WordPress, bail.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// For a multisite, delete the option for all sites (however limited to 100 sites to avoid memory limit or timeout problems in large scale networks).
if ( is_multisite() ) {
	$eaai_site_ids = get_sites(
		array(
			'fields'                 => 'ids',
			'number'                 => 100,
			'update_site_cache'      => false,
			'update_site_meta_cache' => false,
		)
	);

	foreach ( $eaai_site_ids as $eaai_site_id ) {
		switch_to_blog( $eaai_site_id );
		eaai_delete_plugin_option();
		restore_current_blog();
	}
}

eaai_delete_plugin_option();

// User meta is shared by all sites on a network, so delete it once.
delete_metadata( 'user', 0, 'easy-author-avatar-profile-image', '', true );

/**
 * Delete the current site's options.
 */
function eaai_delete_plugin_option(): void {
	delete_option( 'easy_author_avatar_image_option' );
	delete_option( 'eaai_default_avatar' );
	delete_option( 'eaai_disable_gravatar' );

	// Without the plugin, WordPress would send this unknown value to Gravatar.
	if ( 'eaai_local' === get_option( 'avatar_default' ) ) {
		update_option( 'avatar_default', 'mystery' );
	}
}
