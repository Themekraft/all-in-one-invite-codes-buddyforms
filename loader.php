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
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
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
		// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- Kept on purpose: premium copies and builds not hosted on wordpress.org load their own translations from /languages.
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
				if ( aioic_buddyforms_affiliate_wp_is_active() ) {
					$activate_affiliate_integration       = isset( $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['activate'] ) ? $buddyforms[ $form_slug ]['form_fields'][ $field_id ]['activate'] : 'false';
					$form_fields['affiliate']['activate'] = new Element_Checkbox(
						'<b>' . __( 'AffiliateWP', 'all-in-one-invite-codes-buddyforms' ) . '</b>',
						'buddyforms_options[form_fields][' . $field_id . '][activate]',
						array( 'activate' => '<b>' . __( 'Redirect to the registration page with the affiliate referral', 'all-in-one-invite-codes-buddyforms' ) . '</b>' ),
						array(
							'value'     => $activate_affiliate_integration,
							'id'        => 'buddyforms_options[form_fields][' . $field_id . '][activate]',
							'shortDesc' => __( 'After the form is submitted, a visitor whose invite code was created by an affiliate goes to the registration page with that affiliate\'s referral and the invite code, instead of the redirect set in the form.', 'all-in-one-invite-codes-buddyforms' ),
						)
					);
				}

				break;

		}

		return $form_fields;
	}

	/**
	 * Whether AffiliateWP is running. Checks the function this add-on calls, so it also works
	 * when AffiliateWP is network activated or installed in another folder.
	 *
	 * @return bool
	 */
	function aioic_buddyforms_affiliate_wp_is_active() {
		return function_exists( 'affwp_get_affiliate_id' );
	}

	/**
	 * The invite code field of a form, found by its type: forms built with version 1.0 use the
	 * slug "invite_codes", later ones "tk_invite_code".
	 *
	 * @param string $form_slug Form slug.
	 *
	 * @return array|false The field, or false when the form has none.
	 */
	function aioic_buddyforms_get_invite_code_field( $form_slug ) {
		global $buddyforms;

		if ( empty( $form_slug ) || empty( $buddyforms[ $form_slug ]['form_fields'] ) || ! is_array( $buddyforms[ $form_slug ]['form_fields'] ) ) {
			return false;
		}

		foreach ( $buddyforms[ $form_slug ]['form_fields'] as $field ) {
			if ( isset( $field['type'], $field['slug'] ) && 'invite_codes' === $field['type'] && '' !== $field['slug'] ) {
				return $field;
			}
		}

		return false;
	}

	/**
	 * The invite code submitted in the invite code field of a form.
	 *
	 * @param array $form_field Invite code field.
	 *
	 * @return string Empty when no code was submitted.
	 */
	function aioic_buddyforms_get_submitted_code( $form_field ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- BuddyForms verifies the form nonce before it validates or redirects.
		return isset( $_POST[ $form_field['slug'] ] ) && is_string( $_POST[ $form_field['slug'] ] ) ? sanitize_key( wp_unslash( $_POST[ $form_field['slug'] ] ) ) : '';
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

	/**
	 * With AffiliateWP, send the visitor to the registration page with the invite code and the
	 * affiliate referral of the member who created the code.
	 *
	 * Only when the invite code field has the AffiliateWP option checked in the form builder and
	 * the code belongs to an affiliate: every other form keeps its own redirect.
	 *
	 * @param string $permalink Redirect URL set in the form.
	 *
	 * @return string
	 */
	function all_in_one_invite_codes_buddyforms_affiliate_redirect( $permalink ) {
		if ( ! aioic_buddyforms_affiliate_wp_is_active() ) {
			return $permalink;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- BuddyForms verifies the form nonce before it redirects.
		$form_slug  = isset( $_POST['form_slug'] ) && is_string( $_POST['form_slug'] ) ? sanitize_title( wp_unslash( $_POST['form_slug'] ) ) : '';
		$form_field = aioic_buddyforms_get_invite_code_field( $form_slug );
		if ( ! $form_field || empty( $form_field['activate'] ) || ! in_array( 'activate', (array) $form_field['activate'], true ) ) {
			return $permalink;
		}

		$tk_invite_code = aioic_buddyforms_get_submitted_code( $form_field );
		if ( '' === $tk_invite_code ) {
			return $permalink;
		}

		// Only the id: the query must not change the global post, which register_url filters can read.
		$code_ids = get_posts(
			array(
				'post_type'      => 'tk_invite_codes',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- The code is stored only as post meta; one post at most.
				'meta_query'     => array(
					array(
						'key'   => 'tk_all_in_one_invite_code',
						'value' => $tk_invite_code,
					),
				),
			)
		);
		$author_id = $code_ids ? (int) get_post_field( 'post_author', $code_ids[0] ) : 0;
		if ( ! $author_id ) {
			return $permalink;
		}

		$affiliate_id = affwp_get_affiliate_id( $author_id );
		if ( empty( $affiliate_id ) ) {
			return $permalink;
		}

		return add_query_arg(
			array(
				'ref'         => (int) $affiliate_id,
				'invite_code' => $tk_invite_code,
			),
			wp_registration_url()
		);
	}

	function all_in_one_invite_codes_buddyforms_server_validation( $valid, $form_slug ) {
		global $buddyforms;

		$form_field = aioic_buddyforms_get_invite_code_field( $form_slug );
		if ( $form_field ) {
			$tk_invite_code = aioic_buddyforms_get_submitted_code( $form_field );
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- BuddyForms verifies the form nonce before it validates.
			$user_email = isset( $_POST['user_email'] ) && is_string( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : '';

			$result = all_in_one_invite_codes_validate_code( $tk_invite_code, $user_email, 'register' );

			if ( isset( $result['error'] ) ) {
				$global_error = ErrorHandler::get_instance();
				$global_error->add_error( new BuddyForms_Error( 'buddyforms_form_' . $form_slug, $result['error'], isset( $form_field['name'] ) ? $form_field['name'] : $form_field['slug'], $form_slug ) );

				return false;
			}

			// All in One Invite Codes marks the code as used from tk_invite_code when the user
			// registers. Forms built with version 1.0 send it as invite_codes.
			if ( 'tk_invite_code' !== $form_field['slug'] ) {
				$_POST['tk_invite_code'] = $tk_invite_code;
			}
		}

		return $valid;
	}
}
