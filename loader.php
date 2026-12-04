<?php

/**
 * Plugin Name: All in One Invite Codes BuddyForms
 * Plugin URI:  https://themekraft.com/products/all-in-one-invite-codes-buddyforms/
 * Description: Create Invite only Forms
 * Version: 1.0.1-beta.1
 * Requires PHP: 7.4
 * Requires Plugins: all-in-one-invite-codes, buddyforms
 * Author: ThemeKraft
 * Author URI: https://themekraft.com/
 * Licence: GPLv3
 * Network: false
 * Text Domain: all-in-one-invite-codes-buddyforms
 * Domain Path: /languages
 *
 * ****************************************************************************
 *
 * This script is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.    See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA    02111-1307    USA
 *
 ****************************************************************************
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The other copy of this add-on is already loaded: stop here, so only one copy runs.
// The check uses a function only this add-on declares, because bfe_fs() is a generic name.
if ( function_exists( 'aioic_buddyforms_parent_is_active' ) ) {
	// With the SDK loaded (for example while this copy is being activated), let Freemius
	// deactivate the other copy when this one is activated. This add-on has no free build,
	// so both copies run the same code and the folder name tells Freemius which one this is.
	if ( function_exists( 'all_in_one_invite_codes_core_fs' ) && function_exists( 'bfe_fs' ) ) {
		bfe_fs()->set_basename( false !== strpos( plugin_basename( __FILE__ ), '-premium/' ), __FILE__ );
	}

	return;
}

if ( ! function_exists( 'all_in_one_invite_codes_addon_plugin_dependencies_slug' ) ) {
	/**
	 * Let the running All in One Invite Codes copy (free or premium) satisfy
	 * "Requires Plugins: all-in-one-invite-codes".
	 *
	 * @param string $slug Dependency slug.
	 *
	 * @return string
	 */
	function all_in_one_invite_codes_addon_plugin_dependencies_slug( $slug ) {
		if ( 'all-in-one-invite-codes' === $slug && defined( 'TK_ALL_IN_ONE_INVITE_CODES_INSTALL_PATH' ) ) {
			return basename( TK_ALL_IN_ONE_INVITE_CODES_INSTALL_PATH );
		}

		return $slug;
	}

	add_filter( 'wp_plugin_dependencies_slug', 'all_in_one_invite_codes_addon_plugin_dependencies_slug' );
}

if ( ! function_exists( 'buddyforms_addon_plugin_dependencies_slug' ) ) {
	/**
	 * Let the running BuddyForms copy (free or premium) satisfy "Requires Plugins: buddyforms".
	 *
	 * @param string $slug Dependency slug.
	 *
	 * @return string
	 */
	function buddyforms_addon_plugin_dependencies_slug( $slug ) {
		if ( 'buddyforms' === $slug && defined( 'BUDDYFORMS_INSTALL_PATH' ) ) {
			return basename( BUDDYFORMS_INSTALL_PATH );
		}

		return $slug;
	}

	add_filter( 'wp_plugin_dependencies_slug', 'buddyforms_addon_plugin_dependencies_slug' );
}

// PHP declares the unconditional top-level functions of a file before it runs any of it,
// so the early returns above only avoid the "Cannot redeclare" fatal error because the
// functions below are declared inside this block.
if ( ! function_exists( 'aioic_buddyforms_parent_is_active' ) ) {
	/**
	 * Whether All in One Invite Codes (free or premium) is active and in place.
	 *
	 * Read from the active plugin lists because this add-on loads before its parent,
	 * so the parent's functions do not exist yet when this file runs.
	 *
	 * @return bool
	 */
	function aioic_buddyforms_parent_is_active() {
		$active_plugins = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active_plugins = array_merge( $active_plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		foreach ( array( 'all-in-one-invite-codes', 'all-in-one-invite-codes-premium' ) as $folder ) {
			$basename = $folder . '/all-in-one-invite-codes.php';
			if ( in_array( $basename, $active_plugins, true ) && file_exists( WP_PLUGIN_DIR . '/' . $basename ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Admin notice shown while All in One Invite Codes is missing.
	 */
	function aioic_buddyforms_parent_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'All in One Invite Codes BuddyForms is not running because All in One Invite Codes is not active.', 'all-in-one-invite-codes-buddyforms' )
		);
	}

	// Without the parent, every hook below would call functions that do not exist.
	if ( ! aioic_buddyforms_parent_is_active() ) {
		add_action( 'admin_notices', 'aioic_buddyforms_parent_missing_notice' );

		return;
	}


	function aioic_buddyforms_load_plugin_textdomain() {
		load_plugin_textdomain( 'all_in_one_invite_codes-buddyforms', false, basename( dirname( __FILE__ ) ) . '/languages' );
	}

	add_action( 'init', 'aioic_buddyforms_load_plugin_textdomain' );

	if ( ! function_exists( 'bfe_fs' ) ) {
		// Create a helper function for easy SDK access.
		function bfe_fs() {
			global $bfe_fs;

			if ( ! isset( $bfe_fs ) ) {
				// The Freemius SDK comes with All in One Invite Codes, which loads it before this add-on initializes.
				if ( ! function_exists( 'fs_dynamic_init' ) ) {
					return false;
				}

				$bfe_fs = fs_dynamic_init( array(
					'id'               => '3325',
					'slug'             => 'all-in-one-invite-codes-buddyforms',
					'premium_slug'     => 'buddyforms-form-element-premium',
					'type'             => 'plugin',
					'public_key'       => 'pk_2e932fa681295bbf58137fa222313',
					'is_premium'       => true,
					'is_premium_only'  => true,
					'has_paid_plans'   => true,
					'is_org_compliant' => false,
					'trial'            => array(
						'days'               => 7,
						'is_require_payment' => true,
					),
					'parent'           => array(
						'id'         => '3322',
						'slug'       => 'all-in-one-invite-codes',
						'public_key' => 'pk_955be38b0c4d2a2914a9f4bc98355',
						'name'       => 'All in One Invite Codes',
					),
					'menu'             => array(
						'support' => false,
					)
				) );
			}

			return $bfe_fs;
		}
	}

	function bfe_fs_is_parent_active_and_loaded() {
		// Check if the parent's init SDK method exists.
		return function_exists( 'all_in_one_invite_codes_core_fs' );
	}

	function bfe_fs_is_parent_active() {
		$active_plugins = get_option( 'active_plugins', array() );

		if ( is_multisite() ) {
			$network_active_plugins = get_site_option( 'active_sitewide_plugins', array() );
			$active_plugins         = array_merge( $active_plugins, array_keys( $network_active_plugins ) );
		}

		foreach ( $active_plugins as $basename ) {
			if ( 0 === strpos( $basename, 'all-in-one-invite-codes/' ) ||
			     0 === strpos( $basename, 'all-in-one-invite-codes-premium/' )
			) {
				return true;
			}
		}

		return false;
	}

	function bfe_fs_init() {
		if ( bfe_fs_is_parent_active_and_loaded() ) {
			// Init Freemius.
			bfe_fs();

			// Parent is active, add your init code here.
		} else {
			// Parent is inactive, add your error handling here.
		}
	}

	if ( bfe_fs_is_parent_active_and_loaded() ) {
		// If parent already included, init add-on.
		bfe_fs_init();
	} elseif ( bfe_fs_is_parent_active() ) {
		// Init add-on only after the parent is loaded.
		add_action( 'all_in_one_invite_codes_core_fs_loaded', 'bfe_fs_init' );
	} else {
		// Even though the parent is not activated, execute add-on for activation / uninstall hooks.
		bfe_fs_init();
	}


	/*
	 * Create the new Form Builder Form Element
	 */
	add_filter( 'buddyforms_form_element_add_field', 'all_in_one_invite_codes_buddyforms_create_new_form_builder_form_element', 1, 5 );
	function all_in_one_invite_codes_buddyforms_create_new_form_builder_form_element( $form_fields, $form_slug, $field_type, $field_id ) {
		global $buddyforms;

		switch ( $field_type ) {

			case 'invite_codes':

				unset( $form_fields );

				$name                           = isset( $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['name'] ) ? $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['name'] : __( 'Invite Codes', 'all-in-one-invite-codes-buddyforms' );
				$form_fields['general']['name'] = new Element_Textbox( '<b>' . __( 'Name', 'all-in-one-invite-codes-buddyforms' ) . '</b>', "buddyforms_options[form_fields][" . $field_id . "][name]", array( 'value' => $name ) );

				$form_fields['general']['slug'] = new Element_Hidden( "buddyforms_options[form_fields][" . $field_id . "][slug]", 'tk_invite_code' );
				$form_fields['general']['type'] = new Element_Hidden( "buddyforms_options[form_fields][" . $field_id . "][type]", $field_type );
	            $required                              = isset( $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['required'] ) ? $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['required'] : 'false';
	            $form_fields['validation']['required'] = new Element_Checkbox( '<b>' . __( 'Required', 'buddyforms' ) . '</b>', "buddyforms_options[form_fields][" . $field_id . "][required]", array( 'required' => '<b>' . __( 'Make this field a required field', 'buddyforms' ) . '</b>' ), array(
	                'value' => $required,
	                'id'    => "buddyforms_options[form_fields][" . $field_id . "][required]"
	            ) );
				if(affiliate_wp_is_active()){
					$activate_affiliate_integration                             = isset( $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['activate'] ) ? $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['activate'] : 'false';
					$form_fields['affiliate']['activate'] = new Element_Checkbox( '<b>' . __( 'Affiliate Wp', 'buddyforms' ) . '</b>', "buddyforms_options[form_fields][" . $field_id . "][activate]", array( 'activate' => '<b>' . __( 'This Form will include the information of the Affiliate ID', 'buddyforms' ) . '</b>' ), array(
						'value' => $activate_affiliate_integration,
						'id'    => "buddyforms_options[form_fields][" . $field_id . "][activate]",
						'hidden'=>true
					) );
				}

				break;

		}

		return $form_fields;
	}

	function affiliate_wp_is_active() {
		$active_plugins_basenames = get_option( 'active_plugins' );
		foreach ( $active_plugins_basenames as $plugin_basename ) {
			if ( 0 === strpos( $plugin_basename, 'affiliate-wp/' )) {
				return true;
			}
		}

		return false;
	}


	/*
	 * Display the new Form Element in the Frontend Form
	 *
	 */
	add_filter( 'buddyforms_create_edit_form_display_element', 'all_in_one_invite_codes_buddyforms_create_frontend_form_element', 1, 2 );
	function all_in_one_invite_codes_buddyforms_create_frontend_form_element( $form, $form_args ) {
		global $buddyforms, $field;

		extract( $form_args );

		$post_type = $buddyforms[ $form_slug ]['post_type'];

		if ( ! $post_type ) {
			return $form;
		}

		if ( ! isset( $customfield['type'] ) ) {
			return $form;
		}

		switch ( $customfield['type'] ) {
			case 'invite_codes':
				//$form->addElement( new Element_Hidden( $customfield['slug'], $customfield['invite_codes'] ) );
	            $tk_invite_code = ( ! empty( $_GET['invite_code'] ) ) ? sanitize_key( trim( $_GET['invite_code'] ) ) : '';
	            $params = array('value'=>$tk_invite_code);
	            if (isset($customfield['required'])  ){
	                $params['required']  = $customfield['required'];
	            }
				$form->addElement( new Element_Textbox( $customfield['name'], $customfield['slug'], $params) );

				if(affiliate_wp_is_active()){


				$checkbox_affiliate =	new Element_Checkbox( '<b>' . __( '', 'buddyforms' ) . '</b>', "buddyforms_options[form_fields][" . $field_id . "][activate]", array( 'activate' => '<b>' . __( '', 'buddyforms' ) . '</b>' ), array(
						'value' => 'activate',
						'id'    => "buddyforms_options[form_fields][" . $field_id . "][activate]",
						'style'=>"display:none"
					) );

					$form->addElement($checkbox_affiliate);
				}
				break;
		}

		return $form;
	}

	/*
	 * Add the xprofile Form ELement to the Form Element Select
	 */
	add_filter( 'buddyforms_add_form_element_select_option', 'all_in_one_invite_codes_buddyforms_members_add_form_element_to_select', 1, 2 );
	function all_in_one_invite_codes_buddyforms_members_add_form_element_to_select( $elements_select_options ) {
		global $post;

		if ( $post->post_type != 'buddyforms' ) {
			return $elements_select_options;
		}

		$elements_select_options['buddyforms']['label']                  = 'Invite Codes';
		$elements_select_options['buddyforms']['class']                  = 'bf_show_if_f_type_all';
		$elements_select_options['buddyforms']['fields']['invite_codes'] = array(
			'label'  => __( 'Invite codes', 'buddyforms' ),
			'unique' => 'unique'
		);

		return $elements_select_options;
	}


	add_filter( 'buddyforms_form_custom_validation', 'all_in_one_invite_codes_buddyforms_server_validation', 2, 2 );
	add_filter( 'buddyforms_after_save_post_redirect','all_in_one_invite_codes_buddyforms_affiliate_redirect',999,1 );

	function all_in_one_invite_codes_buddyforms_affiliate_redirect($permalink){

		if(affiliate_wp_is_active()){
		$tk_invite_code = sanitize_key( trim( $_POST['tk_invite_code'] ) );
		$args = array(

			'posts_per_page' => - 1,
			'post_type'      => 'tk_invite_codes', //you can use also 'any'
			'orderby' => 'post_author',
			'order' => 'ASC'
		);
		$the_query = new WP_Query( $args );
		if ( $the_query->have_posts() ) {

			while ( $the_query->have_posts() ) : $the_query->the_post();
				$all_in_one_invite_code = get_post_meta( get_the_ID(), 'tk_all_in_one_invite_code', true );



				if ( $tk_invite_code == $all_in_one_invite_code ) {
					$author_id =  (int)$the_query->post->post_author;
					break;		
				}




			endwhile;
		}

		$buddypress_active = false;
	        if(function_exists('bp_is_active')){
	            $buddypress_active = true;
	        }
		$affiliate_id = affwp_get_affiliate_id($author_id);
		if ($buddypress_active || !all_in_one_invite_codes_is_default_registration() ){
			$invite_link = wp_registration_url() . '?ref='.$affiliate_id.'&invite_code=' . $tk_invite_code . '';
		}
		else{
			$invite_link = wp_registration_url() . '&invite_code=' . $tk_invite_code . '';
		}

		return $invite_link;

		}

		return $permalink;

	}

	function all_in_one_invite_codes_buddyforms_server_validation( $valid, $form_slug ) {
		global $buddyforms;

		$form_field = buddyforms_get_form_field_by_slug( $form_slug, 'tk_invite_code' );
		if ( $form_field ) {

			$result = all_in_one_invite_codes_validate_code( $_POST[ $form_field['slug'] ], $_POST[ 'user_email' ], 'register' );

			if ( isset( $result['error'] ) ) {

				//Form::setError( 'buddyforms_form_' . $form_slug, $result['error'], $form_field['name'] );
				$global_error = ErrorHandler::get_instance();
				$global_error->add_error( new BuddyForms_Error( 'buddyforms_form_' . $form_slug, $result['error'], 'invite_codes', $form_slug ) );

				return false;
			}


		}

		return true;
	}
}
