<?php
/*
Plugin Name: FDP Debug
Description: It helps in the debugging of Freesoul Deactivate Plugins. It works only with Freesoul Deactivate Plugins v >= 1.8.8.7.
Text Domain: fdp-debug
Domain Path: /languages/
Author: Jose Mortellaro
Author URI: https://josemortellaro.com
Version: 0.0.6
Requires Plugins: freesoul-deactivate-plugins
*/
/*  This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
    GNU General Public License for more details.
*/
defined( 'ABSPATH' ) || exit; // Exit if accessed directly

define( 'EOS_DP_DEBUG_PLUGIN',true );

if( !defined( 'EOS_DP_MU_VERSION' ) ) return; //We don't need this plugin without Freesoul Deactivate Plugins

add_action( 'wp_footer','eos_dp_debug_print_disabled_plugins',999999999999 );
//Add information to the console to debug Freesoul Deactivate Plugins
function eos_dp_debug_print_disabled_plugins(){
	if( !isset( $_GET['show_disabled_plugins'] ) ) return;
	unset( $_REQUEST['show_disabled_plugins'] );
	$popup = 'popup' === $_GET['show_disabled_plugins'];
	$mu_plugins = wp_get_mu_plugins();
	$active_plugins = (array) get_option( 'active_plugins', array() );
	$console = array();
	$mu_plugins_rows = array();
	$n = 1;
	foreach( $mu_plugins as $mu_plugin ){
		$mu_plugins_rows[$n] = basename( $mu_plugin );
		++$n;
	}
	$dropin_plugins = array();
	require_once ABSPATH.'/wp-admin/includes/plugin.php';
	$n = 1;
	if( function_exists( 'get_dropins' ) ){
		$drop_ins = get_dropins();
		foreach( $drop_ins as $dropin => $arr ){
			$dropin_plugins[$n] = $dropin;
			++$n;
		}
	}
	$plugins_rows = array();
	foreach( $active_plugins as $plugin ){
		$plugins_rows[ucwords( str_replace( '-',' ',dirname( $plugin ) ) )] = array(
			'Wordpress Plugin Page' => esc_url( 'https://wordpress.org/plugin/'.esc_attr( dirname( $plugin ) ) ),
			'Smoke Tests URL' => esc_url( 'https://plugintests.com/plugins/wporg/'.esc_attr( dirname( $plugin ) ).'/latest' )
		);
	}
	$mu_version = defined( 'EOS_DP_MU_VERSION' ) ? EOS_DP_MU_VERSION : 'Unknown';
	$plugin_version = defined( 'EOS_DP_VERSION' ) ? EOS_DP_VERSION : 'Unknown';
	$console = array();
	if( function_exists( 'phpversion' ) ){
		$console['PHP version'] = phpversion();
	}
	$console['FDP MU PLUGIN VERSION:'] = esc_attr( $mu_version );
	$console['FDP VERSION'] = esc_attr( $plugin_version );
	$console['REQUEST ACTION'] = isset( $_REQUEST['action'] ) ? esc_attr( $_REQUEST['action'] ) : 'false';
	$console['REQUEST EMPTY'] = empty( $_REQUEST ) ? 'true' : 'false';
	if( !empty( $_REQUEST ) ){
			$console['REQUEST KEYS'] = implode( ', ',array_keys( $_REQUEST ) );
			$console['REQUEST VALUES'] = implode( ', ',$_REQUEST );
	}
	$console['FDP_REMOVE_FILTERS_BEFORE_FIRST_PLUGIN'] = FDP_REMOVE_FILTERS_BEFORE_FIRST_PLUGIN ? 'true' : 'false';
	$console['WP_CLI'] = defined( 'WP_CLI' ) ? 'true' : 'false';
	$console['WP_SANDBOX_SCRAPING'] = defined( 'WP_SANDBOX_SCRAPING' ) ? 'true' : 'false';
	$console['DOING_AJAX'] = defined( 'DOING_AJAX' ) ? 'true' : 'false';
	$console['EOS_DP_URL_APPLY_ON_SEARCH'] = defined( 'EOS_DP_URL_APPLY_ON_SEARCH' ) ? EOS_DP_URL_APPLY_ON_SEARCH : 'false';
	$console['SERVER'] = isset( $_SERVER['HTTP_HOST'] ) && isset( $_SERVER['REQUEST_URI'] ) ? 'true' : 'false';
	$console['WORDPRESS VERSION'] = esc_attr( get_bloginfo( 'version' ) );
	$console['MULTISITE'] = is_multisite() ? 'true' : 'false';
	if( isset( $_SERVER['SERVER_SOFTWARE'] ) ){
		$console['SERVER SOFTWARE'] = esc_attr( $_SERVER['SERVER_SOFTWARE'] );
	}
	$console['MAXIMUM EXECUTION TIME'] = @ini_get( 'max_execution_time' );
	$console['MAXIMUM INPUT VARS'] = @ini_get( 'max_input_vars' );
	$console['PERMALINK STRUCTURE'] = esc_html( get_site_option( 'permalink_structure' ) );
	$console['PAGE FOR POSTS ID'] = absint( get_site_option( 'page_for_posts' ) );
	$console['PAGE FOR POSTS URL'] = esc_url( get_permalink( $console['PAGE FOR POSTS ID'] ) );
	$console['FRONT PAGE'] = absint( get_site_option( 'page_on_front' ) );
	$console['FRONT PAGE URL'] = esc_url( get_permalink( $console['FRONT PAGE'] ) );
	$opts = eos_dp_get_option( 'eos_dp_opts' );
	if( isset( $opts['filesystem_last_status'] ) ){
		$console['FILESYSTEM LAST STATUS'] = esc_attr( $opts['filesystem_last_status'] );
	}
	$stylesheet = get_stylesheet();
	$theme_root = get_raw_theme_root( $stylesheet );
	$options = array(
		'eos_post_types_plugins',
		'eos_dp_search',
		'eos_dp_mobile',
		'eos_dp_integration_actions',
		'eos_dp_integretion_actions_theme'
	);
	foreach( array(
		'eos_dp_new_plugin_activated',
		'eos_dp_activation_info',
		'eos_dp_general_setts',
		'eos_dp_archives',
		'eos_dp_admin_theme',
		'eos_dp_admin_url_theme',
		'eos_dp_user_options',
		'eos_dp_admin_menu',
		'eos_dp_admin_setts',
		'eos_dp_by_admin_url'
	) as $additional_option){
		if( in_array( $additional_option,$_REQUEST ) && 'true' === $_REQUEST[$additional_option] ){
			$options[] = $additional_option;
		}
	}
	require_once ABSPATH.'/wp-admin/includes/class-wp-site-health.php';
	$site_health = get_transient( 'health-check-site-status-result' );
	$debug_constants = array(
		'WP_DEBUG' => defined( 'WP_DEBUG' ) && WP_DEBUG ? 'true' : 'false',
		'WP_DEBUG_LOG' => defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ? 'true' : 'false',
		'WP_DEBUG_DISPLAY' => defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY ? 'true' : 'false'
	);
	global $post;
	?>
	<script>
	console.log("GENERAL INFORMATION");
	console.table(<?php echo wp_json_encode( $console ); ?>);
	console.table(<?php echo wp_json_encode( array( 'Theme' => $stylesheet,'Theme Root' => $theme_root ) ); ?>);
	console.log("MU-PLUGINS");
	console.table(<?php echo wp_json_encode( $mu_plugins_rows ); ?>);
	console.log("DROP-IN PLUGINS");
	console.table(<?php echo wp_json_encode( $dropin_plugins ); ?>);
	console.log("GLOBALLY ACTIVE PLUGINS");
	console.table(<?php echo wp_json_encode( $plugins_rows ); ?>);
	<?php if( $site_health ){ ?>
	console.log("SITE HEALTH");
	console.table(<?php echo wp_json_encode( json_decode( $site_health ) ); ?>);
	console.log("DEBUGGING CONSTANTS");
	console.table(<?php echo wp_json_encode( $debug_constants ); ?>);
	<?php
	}
	if( is_object( $post ) && is_singular() ){
		$parent_page_table = array(
			'Parent Page ID' => absint( $post->post_parent ),
			'Parent Page URL' => esc_url( get_permalink( $post->post_parent ) )
		);
		?>
		console.log("IS IT A CHILD PAGE?");
		console.table(<?php echo wp_json_encode( $parent_page_table ); ?>);
		<?php
		$post_meta = get_post_meta( $post->ID,'_eos_deactive_plugins_key' );
		if( $post_meta ){
		?>
		console.log("FDP POST META SETTINGS (ID <?php echo $post->ID; ?>)");
		console.table(<?php echo wp_json_encode( $post_meta ); ?>);
		<?php
		}
	}
	$eos_dp_by_url = get_site_option( 'eos_dp_by_url' );
	if( is_array( $eos_dp_by_url ) && !empty( $eos_dp_by_url ) ){
	?>
	console.log("eos_dp_by_url");
	console.table(<?php echo wp_json_encode( array_values( $eos_dp_by_url ) ); ?>);
	<?php
	}

	if( isset( $GLOBALS['eos_dp_paths'] ) && is_array( $GLOBALS['eos_dp_paths'] ) ){
		$disabled_plugins = array();
		foreach( $GLOBALS['eos_dp_paths'] as $path ){
			$disabled_plugins[esc_attr( esc_js( ucwords( str_replace( '-',' ',dirname( $path ) ) ) ) )] = esc_url( 'https://wordpress.org/plugins/'.esc_attr( dirname( $path ) ) );
		}
	?>
	console.log("Disabled Plugins");
	console.table(<?php echo wp_json_encode( $disabled_plugins ); ?>);
	<?php
	}

	foreach( $options as $option ){ ?>
	console.log("<?php echo $option; ?>");
	console.table(<?php echo wp_json_encode( get_site_option( $option ) ); ?>);
	<?php }
	global $eos_dp_debug;
	if( isset( $GLOBALS['eos_dp_debug'] ) ){
		foreach( $GLOBALS['eos_dp_debug'] as $msg_type => $messages ){
			if( !empty( $messages ) ){
				foreach( $messages as $message ){
				$msg_type = in_array( $msg_type,array( 'info','log','error' ) ) ? $msg_type : 'log';
				?>
				console.<?php echo $msg_type; ?>("<?php echo esc_js( $message ); ?>");
				<?php
				}
			}
		}
	}
	?>
	</script>
	<?php
	if( $popup ){
	?>
	<div id="fdp-debug-popup">
		<div style="background:#fff !important;padding:10px !important">
		<?php if( isset( $_SERVER['HTTP_HOST'] ) && isset( $_SERVER['REQUEST_URI'] ) ){ ?>
		<h2>URL</h2>
		<p><?php echo esc_url( $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'] ); ?></p>
		<?php } ?>
		<h2>GENERAL INFO</h2>
		<?php echo eos_dp_debug_tablelize( $console );
		echo eos_dp_debug_tablelize( array( 'Theme' => $stylesheet,'Theme Root' => $theme_root ) );
		?><h2>MU-PLUGINS</h2><?php
		echo eos_dp_debug_tablelize( $mu_plugins_rows );
		?><h2>DROP-IN PLUGINS</h2><?php
		echo eos_dp_debug_tablelize( $dropin_plugins );
		?><h2>GLOBALLY ACTIVE PLUGINS</h2><?php
		echo eos_dp_debug_tablelize( $plugins_rows );
		if( $site_health ){
		?><h2>SITE HEALTH</h2><?php
		echo eos_dp_debug_tablelize( json_decode( $site_health,true ) );
		}
		?><h2>DEBUGGING CONSTANTS</h2><?php
		echo eos_dp_debug_tablelize( $debug_constants );
		if( is_object( $post ) && is_singular() ){
			$parent_page_table = array(
				'Parent Page ID' => $post->post_parent,
				'Parent Page URL' => get_permalink( $post->post_parent )
			);
			?>
			<h2>IS IT A CHILD PAGE?</h2>
			<?php
			echo eos_dp_debug_tablelize( $parent_page_table );
			$post_meta = get_post_meta( $post->ID,'_eos_deactive_plugins_key' );
			if( $post_meta ){
			?>
			<h2>FDP POST META SETTINGS (ID <?php echo absint( $post->ID ); ?>)</h2>
			<?php
			echo eos_dp_debug_tablelize( array( $post_meta ) );
			}
		}
		$eos_dp_by_url = get_site_option( 'eos_dp_by_url' );
		if( is_array( $eos_dp_by_url ) && !empty( $eos_dp_by_url ) ){
		?>
		<h2>eos_dp_by_url</h2>
		<?php echo eos_dp_debug_tablelize( array_values( $eos_dp_by_url ) );
		}

		if( isset( $GLOBALS['eos_dp_paths'] ) && is_array( $GLOBALS['eos_dp_paths'] ) ){
			$disabled_plugins = array();
			foreach( $GLOBALS['eos_dp_paths'] as $path ){
				$disabled_plugins[esc_attr( esc_js( ucwords( str_replace( '-',' ',dirname( $path ) ) ) ) )] = esc_url( 'https://wordpress.org/plugins/'.esc_attr( dirname( $path ) ) );
			}
		?>
		<h2>Disabled Plugins</h2>
		<?php echo eos_dp_debug_tablelize( $disabled_plugins );
		}
		foreach( $options as $option ){ ?>
		<h2><?php echo $option; ?></h2>
		<?php
			if( 'eos_post_types_plugins' === $option ){
				$pts = get_site_option( $option );
				echo '<table>';
				echo '<tbody>';
				echo '<tr>';
				echo '<th>'.__( 'Post type','fdp-debug' ).'</th>';
				echo '<th>'.__( 'Array','fdp-debug' ).'</th>';
				echo '</tr>';
				foreach( $pts as $ptk => $ptA ){
					echo '<tr>';
					echo '<td>'.$ptk.'</td>';
					echo '<td><div style="margin-bottom:16px">'.esc_html( print_r( $ptA,true ) ).'</div></td>';
					echo '</tr>';
				}
				echo '</tbody>';
				echo '</table>';
			}
			else{
				echo eos_dp_debug_tablelize( get_site_option( $option ) );
			}
		}
		global $eos_dp_debug;
		if( isset( $GLOBALS['eos_dp_debug'] ) ){
			foreach( $GLOBALS['eos_dp_debug'] as $msg_type => $messages ){
				if( !empty( $messages ) ){
					foreach( $messages as $message ){
						echo eos_dp_debug_tablelize( $message );
					}
				}
			}
		}
		?>
		</div>
		<div style="position:fixed;bottom:40px;margin:0 20px"><a id="fdp-download-html" class="button" href="<?php echo esc_url( $_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'] ); ?>" download="FDP-debug.html"><?php _e( 'Download','fdp-debug' ); ?></a></div>
	</div>
	<script>
	document.body.innerHTML = document.getElementById('fdp-debug-popup').innerHTML;document.getElementsByTagName('html')[0] = "0px";
	</script>
	<?php
	}
}

//It transform the input to a table
function eos_dp_debug_tablelize( $arr ){
		if( !is_array( $arr ) ) return;
		$output = '<div style="padding:10px !important">';
		$output .= '<table>';
		$output .= '<tbody>';
		foreach( $arr as $key => $value ){
			$output .= '<tr><th style="padding:10px !important;color:#000 !important;font-family:Arial !important;font-size:12px !important">'.esc_html( $key ).'</th>';
			$output .= '<td style="padding:10px !important;color:#000 !important;font-family:Arial !important;font-size:12px !important">';

			if( in_array( gettype( $value ),array( 'string','integer' ) ) ){
				$output .= esc_html( $value );
			}
			elseif( 'array' === gettype( $value ) ){
				foreach( $value as $k => $v ){
					if( 'string' !== gettype( $k ) || 'string' !== gettype( $v ) ) continue;
					if( esc_url( $v ) !== $v ){
						$output .= '<strong style="color:#000 !important">'.esc_html( $k ).': </strong>'.esc_html( $v ).'<br />';
					}
					else{
						$output .= '<a href="'.esc_url( $v ).'" target="_blank"  style="color:#000 !important">'.esc_html( $v ).'</a><br />';
					}
				}
			}
			$output .= '</td>';
			$output .= '</tr>';
		}
		$output .= '</tbody>';
		$output .= '</table>';
		$output .= '</div>';
		return $output;
}

add_action( 'eos_dp_action_buttons','eos_dp_debug_action_link' );
//Add action link for debugging
function eos_dp_debug_action_link(){
	global $fdp_action_post_id,$fdp_action_archive_url;
	if( $fdp_action_post_id ){
		$url = add_query_arg( 'show_disabled_plugins','popup',get_permalink( $fdp_action_post_id ) );
	}
	elseif( $fdp_action_archive_url ){
		$url = add_query_arg( 'show_disabled_plugins','popup',$fdp_action_archive_url );
	}
	else{
		return;
	}
	?>
	<a data-page_speed_insights="false" title="<?php esc_html_e( 'Display debugging information on this page.','fdp-debug' ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank">
		<span class="button">
			<span class="eos-dp-debug" style="color:#253042"><?php esc_html_e( 'Debug','fdp-debug' ); ?></span>
		</span>
	</a>
	<?php
}
