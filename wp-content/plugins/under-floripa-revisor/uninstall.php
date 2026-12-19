<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'uf_revisor_settings' );
delete_option( 'ufr_settings' ); // Option name before 1.2.
