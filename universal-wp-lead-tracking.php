<?php
/*
	Plugin Name: Universal WP Lead Tracking
	Description: Adds tracking info to outgoing emails from contact forms by using the [tracking-info] shortcode. The tracking info includes the Form Page URL, Original Referrer, Landing Page, User IP, Browser. Compatible with Contact Form 7, Gravity Forms, Ninja Forms, and Elementor PRO forms! 
	Version: 1.0.2
	Author: Inbound Horizons
	Author URI: https://www.inboundhorizons.com/
	Requires at least: 3.3
	Requires PHP: 5.4
*/

	if (!defined('ABSPATH')) {
		exit; // Exit if accessed directly. No script kiddy attacks!
	}

	$UWPLT_COOKIE = 'uwplt_cookie';
	$UWPLT_SHORTCODE = 'tracking-info';




	
	
	
	
	class UWPLT {	// Universal WP Lead Tracking
		
		private static $_instance = null;
		

		public static function Instantiate() {
			if (is_null(self::$_instance)) {
				self::$_instance = new self();
			}
			return self::$_instance;
		}
		
		public function __construct() {
			
			// Backend menu
				add_action('admin_menu', function() {
					$this->BackendMenu();
				});	// Add a side-bar menu item
			
			
			// AJAX save
				add_action('wp_ajax_UWPLT_SAVE', function() {
					$this->SaveAJAX();
				});
		}
		
		private function BackendMenu() {
			
			add_options_page('Universal WP Lead Tracking', 'Universal WP Lead Tracking', 'manage_options', 'uwplt', function() {
				$this->BackendHTML();
			});
			
			
			add_filter( 'plugin_action_links_' . plugin_basename(__FILE__), function($links) {
				return $this->SettingsLink($links);
			});
		}
		
		private function SettingsLink($links) {
			$url = get_admin_url() . "options-general.php?page=uwplt";
			$settings_link = '<a href="' . $url . '">' . __('Settings', 'Universal WP Lead Tracking') . '</a>';
			array_unshift($links, $settings_link);
			return $links;
		}
		
		private function BackendHTML() {
			
			$uwplt_ga = get_option('uwplt_ga', false);
			$uwplt_gtag = get_option('uwplt_gtag', false);
			
			$uwplt_ga_checked = ($uwplt_ga) ? 'checked' : '';
			$uwplt_gtag_checked = ($uwplt_gtag) ? 'checked' : '';
			
			
			// ga("send", "event", "Contact Form", "submit");
			// gtag("event", "submit", {"event_category": "Contact Form"});
			
			echo '
				
				<div class="wrap">			
					<h1>
						Universal WP Lead Tracking
					</h1>
					
					<div id="container">
					
						
						<div>
							Compatible with 
							<a href="https://contactform7.com/" target="_blank">Contact Form 7</a>, 
							<a href="https://www.gravityforms.com/" target="_blank">Gravity Forms</a>, 
							<a href="https://ninjaforms.com/" target="_blank">Ninja Forms</a>, 
							and <a href="https://elementor.com/" target="_blank">Elementor PRO forms</a>!
							
							<i>
								Don\'t see your form listed? Contact <a href="https://www.inboundhorizons.com/" target="_blank">Inbound Horizons</a>
								to add compatibility with your form.
							</i>
						</div>
						
						
						
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row">
										About
									</th>
									<td>
										<p class="description">
											Insert a shortcode into your contact form\'s notification email
											to include the following information:
											
											<span style="display:block;">
												<b>Form Page URL</b>, 
												<b>Original Referrer URL</b>, 
												<b>Landing Page URL</b>, 
												<b>User IP</b>, 
												<b>User Browser</b>
											</span>
										</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										Tracking Info Shortcode
									</th>
									<td>		
										<span class="shortcode"><input type="text" onfocus="this.select();" readonly="readonly" value="[tracking-info]" class="regular-text code"></span>
										<p class="description">Shortcode for plaintext emails.</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
									</th>
									<td>	
										<span class="shortcode"><input type="text" onfocus="this.select();" readonly="readonly" value="[tracking-info html=&quot;true&quot;]" class="regular-text code"></span>
										<p class="description">Shortcode for HTML formatted emails.</p>
										
									</td>
								</tr>
								
								<tr>
									<th scope="row">
										Form Submission Event
									</th>
									<td>
										<label>
											<input id="uwplt_ga" type="checkbox" value="1" '.esc_attr($uwplt_ga_checked).' />
											Trigger a GA form submission event when your form is submitted.
											<p class="description">ga("send", "event", "Contact Form", "submit");</p>
										</label>										
									</td>
								</tr>
								
								<tr>
									<th scope="row">
									</th>
									<td>
										<label>
											<input id="uwplt_gtag" type="checkbox" value="1" '.esc_attr($uwplt_gtag_checked).' />
											Trigger a GTAG form submission event when your form is submitted.				
											<p class="description">gtag("event", "submit", {"event_category": "Contact Form"});</p>							
										</label>										
									</td>
								</tr>
								<tr>
									<th scope="row">
										
									</th>
									<td>	
										<button type="button" class="button button-primary" id="save_uwplt_settings_btn">
											Save Changes
										</button>
										
										<span id="save_uwplt_settings_btn_spinner" class="spinner" style="float:none;"></span>
									</td>
								</tr>
								<tr>
									<th scope="row"></th>
									<td>
										<p id="uwplt_notices"></p>
									</td>
								</tr>
							</tbody>
						</table>
						
						
						
						<div>
							
							<hr>
							Do you have questions about or feedback on making our plug-ins even better? 
							We want to hear from you. 
							Please contact us on our site here: 
							<a href="https://www.inboundhorizons.com/wordpress-plugin-feedback/" target="_blank">
								Plug-in Feedback Form
							</a>
							
						</div>
						
						
					</div>
					
					<script>
					
						var uwplt_success = "";
						uwplt_success += "<div class=\'notice notice-success is-dismissible\'>";
						uwplt_success += "<button onclick=\'jQuery(this).parent().remove();\' type=\'button\' class=\'notice-dismiss\'>";
						uwplt_success += "<span class=\'screen-reader-text\'>Dismiss this notice.</span>";
						uwplt_success += "</button>";
						uwplt_success += "<p><b>Success!</b> Saved changes.</p>";
						uwplt_success += "</div>";
					
						var uwplt_error = "";
						uwplt_error += "<div class=\'notice notice-error is-dismissible\'>";
						uwplt_error += "<button onclick=\'jQuery(this).parent().remove();\' type=\'button\' class=\'notice-dismiss\'>";
						uwplt_error += "<span class=\'screen-reader-text\'>Dismiss this notice.</span>";
						uwplt_error += "</button>";
						uwplt_error += "<p><b>Error.</b> Unable to save changes.</p>";
						uwplt_error += "</div>";
						
						jQuery(document).ready(function() {
							jQuery(document).on("click", "#save_uwplt_settings_btn", UWPLT_SaveJS);
						});
					
						function UWPLT_SaveJS() {
							
							jQuery("#uwplt_notices").html("");
							
							jQuery("#save_uwplt_settings_btn").addClass("hidden");
							jQuery("#save_uwplt_settings_btn_spinner").addClass("is-active");
							
							jQuery.post(
								"'.admin_url('admin-ajax.php').'", 
								{
									"action": "UWPLT_SAVE",
									"uwplt_ga": (jQuery("#uwplt_ga").is(":checked") ? 1 : 0),
									"uwplt_gtag": (jQuery("#uwplt_gtag").is(":checked") ? 1 : 0),
								}, 
								function(response) {
									if (response && response.ok) {
										jQuery("#uwplt_notices").html(uwplt_success);
									}
									else {
										jQuery("#uwplt_notices").html(uwplt_error);
									}
							
									jQuery("#save_uwplt_settings_btn").removeClass("hidden");
									jQuery("#save_uwplt_settings_btn_spinner").removeClass("is-active");
								}
							);
						}
					</script>
					
				</div>
			';
		}
		
		private function SaveAJAX() {
			
			$uwplt_ga = isset($_POST['uwplt_ga']) ? boolval($_POST['uwplt_ga']) : false;
			$uwplt_gtag = isset($_POST['uwplt_gtag']) ? boolval($_POST['uwplt_gtag']) : false;
			
			update_option('uwplt_ga', $uwplt_ga);
			update_option('uwplt_gtag', $uwplt_gtag);
			
			header('Content-Type: application/json');
			echo json_encode(array(
				'ok' => true,
			));
			wp_die(); // This is required to terminate immediately and return a proper response
		}


	}


	UWPLT::Instantiate();	// Instantiate an instance of the class
	








// -----------------------------------------------------------------------------
//	Google Analytics
// -----------------------------------------------------------------------------


	// Ninja Forms
		// /wp-content/plugins/ninja-forms/includes/Actions/Email.php
		
		add_filter('ninja_forms_action_email_message', 'UWPLT_AddTrackingToNinjaFormsEmail', 10, 3);
		function UWPLT_AddTrackingToNinjaFormsEmail($message, $data, $action_settings) {
			$message = do_shortcode($message);
			return ($message);
		}
		

	// Gravity Forms
		// https://docs.gravityforms.com/gform_pre_send_email/
		
		add_filter('gform_pre_send_email', 'UWPLT_AddTrackingToGravityFormsEmail', 10, 4);
		function UWPLT_AddTrackingToGravityFormsEmail($email, $message_format, $notification, $entry) {
			$email['message'] = do_shortcode($email['message']);
			return ($email);
		}


	// Elementor Forms (Elementor PRO)
		// /wp-content/plugins/elementor-pro/modules/forms/actions/email.php
		// Uses the shortcode


	// Contact Form 7
		// https://orbisius.com/blog/hook-contact-form-7-wordpress-plugin-sending-email-p2200
		
		add_filter('wpcf7_mail_components', 'UWPLT_AddTrackingToCF7Email');
		function UWPLT_AddTrackingToCF7Email($email) {
			$email['body'] = do_shortcode($email['body']);
			return ($email);
		}





	// Google Analytics tracking
		add_action('wp_head', 'UWPLT_Script');
		function UWPLT_Script() {
			
			$js = '';
			
			$js_code = '';
			
			
			$uwplt_ga = get_option('uwplt_ga', false);		// ga("send", "event", "Contact Form", "submit");
			$uwplt_gtag = get_option('uwplt_gtag', false);	// gtag("event", "submit", {"event_category": "Contact Form"});
			
			if ($uwplt_ga) {
				$js_code .= '
					if (typeof ga === "function") {	// Prevent errors if ga() not loaded...
						ga("send", "event", "Contact Form", "submit");
					}
				';
			}
			
			if ($uwplt_gtag) {
				$js_code .= '
					if (typeof gtag === "function") {	// Prevent errors if gtag() not loaded...
						gtag("event", "submit", {"event_category": "Contact Form"});
					}
				';
			}
			
			
			
			
			
			// Global function
				$js .= '
					function uwplt_form_submit() {
						'.$js_code.'
					}
				';
				
			
			// Contact Form 7 
			// 	(https://contactform7.com/tracking-form-submissions-with-google-analytics/)
				$js .= '
					document.addEventListener("wpcf7mailsent", uwplt_form_submit, false);
				';
				
			
			// Elementor PRO form
			//	https://elementor.com/help/form-widget-faq/
			//	https://trackingchef.com/google-tag-manager/bulletproof-elementor-form-tracking-with-gtm/
			// 	NOTE: This MUST use a jQuery listener and NOT a vanilla JS listener because the event is triggered with jQuery. 
			//	https://stackoverflow.com/questions/25256173/can-i-use-jquery-trigger-with-event-listeners-added-with-addeventlistener
				$js .= '
					jQuery(document).on("submit_success", uwplt_form_submit);
				';
				
			
			// Gravity Forms (this assumes the form is AJAX submitted and not redirected)
			// 	https://docs.gravityforms.com/gform_confirmation_loaded/
			//	https://stackoverflow.com/questions/31565566/gravity-forms-fire-js-event-on-successfull-form-submission
			// 	NOTE: This MUST use a jQuery listener and NOT a vanilla JS listener because the event is triggered with jQuery. 
			//	https://stackoverflow.com/questions/25256173/can-i-use-jquery-trigger-with-event-listeners-added-with-addeventlistener
				$js .= '
					jQuery(document).on("gform_confirmation_loaded", uwplt_form_submit);
				';
				
				
			// Ninja Forms
			//	https://ninjaforms.com/blog/event-tracking-for-ninja-forms-no-plugin/
			// 	https://www.chrisains.com/seo/tracking-ninja-form-submissions-with-google-analytics-jquery/
			// 	NOTE: This MUST use a jQuery listener and NOT a vanilla JS listener because the event is triggered with jQuery. 
			//	https://stackoverflow.com/questions/25256173/can-i-use-jquery-trigger-with-event-listeners-added-with-addeventlistener
				$js .= '
					jQuery(document).on("nfFormReady", function() {
						nfRadio.channel("forms").on("submit:response", function(form) {
							uwplt_form_submit();
						});
					});
				';
		
			
			if ($js_code != '') {
				$script = '<script>'.$js.'</script>';
				
				wp_register_script('universal-wp-lead-tracking-script', '', [], '', true);
				wp_enqueue_script('universal-wp-lead-tracking-script');
				wp_add_inline_script('universal-wp-lead-tracking-script', $script);
			}
		}
		
		
	// Gravity Forms (on hard reload)
		add_filter('gform_confirmation', 'UWPLT_GravityFormsScript', 10, 4);
		function UWPLT_GravityFormsScript($confirmation, $form, $entry, $ajax) {
			$confirmation .= '<script>if(typeof uwplt_form_submit === "function"){uwplt_form_submit();}</script>';
		 
			return ($confirmation);
		}










// Global hooks

add_action('init', 'UWPLT_SetLandingInfo');
function UWPLT_SetLandingInfo() {
	global $UWPLT_COOKIE;
	global $UWPLT_SHORTCODE;

	if (!isset($_COOKIE[$UWPLT_COOKIE])) {
		
		// Get the values to save
			$original_ref = isset($_SERVER['HTTP_REFERER']) ? sanitize_text_field($_SERVER['HTTP_REFERER']) : ''; 
			$landing_page = "http://" . sanitize_text_field($_SERVER["SERVER_NAME"]) . sanitize_text_field($_SERVER["REQUEST_URI"]); 
		
		
		// Package the values into an array
			$session = array();
			$session['OriginalRef'] = $original_ref;
			$session['LandingPage'] = $landing_page;
		
		
		// Save the values
			$session_key = UWPLT_InsertSession($session);
		
		
		// Set the session cookie with the DB session key
			setcookie($UWPLT_COOKIE, $session_key, time() + (21600), "/"); // 21600 = 6 hours
			$_COOKIE[$UWPLT_COOKIE] = $session_key;
		
	}
	
	
	// Elementor form
	
	add_shortcode($UWPLT_SHORTCODE, 'UWPLT_Shortcode');
}

register_activation_hook(__FILE__, 'UWPLT_CreateSessionTable');
function UWPLT_CreateSessionTable() {
	// https://codex.wordpress.org/Creating_Tables_with_Plugins
	global $wpdb;

	$table = 'track_sessions';
	$table_name = $wpdb->prefix . $table;
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "
		CREATE TABLE ".$table_name." (
			session_key char(32) NOT NULL,
			session_value LONGTEXT NOT NULL,
			session_expiry BIGINT(20) UNSIGNED NOT NULL,
			PRIMARY KEY (session_key)
		) $charset_collate;
	";
	

	require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
	dbDelta($sql);
}




function UWPLT_Shortcode($atts) {
	global $UWPLT_COOKIE;

	$args = shortcode_atts(array(
		'html' => false,
	), $atts);

	$lineBreak = PHP_EOL;	// Default PHP line break for plaintext emails. 
	
	if ($args['html']) {
		$lineBreak = '<br>';	// HTML line break
	}
	
	$trackingInfo = $lineBreak . $lineBreak . "-- Tracking Info --" . $lineBreak;
	$trackingInfo .= "The user filled the form on: " . sanitize_text_field($_SERVER['HTTP_REFERER']) . $lineBreak;


	
	if (isset($_COOKIE[$UWPLT_COOKIE])) {	// If the session cookie is set...
	
	
		$session_key = sanitize_text_field($_COOKIE[$UWPLT_COOKIE]);	// Sanitize the cookie before using it
		$session_record = UWPLT_GetSessionRecord($session_key);
		
		if (is_array($session_record) && (isset($session_record['session_value']))) {	// If the record was actually set...
			
			$session = unserialize($session_record['session_value']);
			

		
			if (isset($session['OriginalRef'])) {
				$trackingInfo .= "The user came to your website from: " . sanitize_text_field($session['OriginalRef']) . $lineBreak;
			}
			
			if (isset($session['LandingPage'])) {
				$trackingInfo .= "The user's landing page on your website: " . sanitize_text_field($session['LandingPage']) . $lineBreak;
			}
		}
		
	
	}
	
	

	if (isset($_SERVER["REMOTE_ADDR"])) {
		$trackingInfo .= "User's IP: " . sanitize_text_field($_SERVER["REMOTE_ADDR"]) . $lineBreak;
	}
	
	if (isset($_SERVER["HTTP_X_FORWARDED_FOR"])) {
		$trackingInfo .= "User's Proxy Server IP: " . sanitize_text_field($_SERVER["HTTP_X_FORWARDED_FOR"]) . $lineBreak;
	}

	if (isset($_SERVER["HTTP_USER_AGENT"])) {
		$trackingInfo .= "User's browser is: " . sanitize_text_field($_SERVER["HTTP_USER_AGENT"]) . $lineBreak;
	}
	
	return ($trackingInfo);
}


function UWPLT_InsertSession($value = array(), $expires = 86400) {	// (86400 = 1 day)
	global $wpdb;
	
	
	UWPLT_CleanupSessionTable();	// Clean up the table by removing old records
	
	// Get a unique session key that is not in the DB
	$key = '';
	$duplicate_key = true;
	while ($duplicate_key) {
		$key = UWPLT_GenerateSessionKey();
		$record = UWPLT_GetSessionRecord($key);
		
		if (!is_array($record) || empty($record)) {
			$duplicate_key = false;
		}
	}
	
	
	
	
	$table = 'track_sessions';
	$table_name = $wpdb->prefix . $table;
	
	$wpdb->insert($table_name, 
		array(
			'session_key' => $key,
			'session_value' => serialize($value),		// Serialize the data
			'session_expiry' => (time() + $expires),	// Set the expiration time as right NOW + expiration seconds
		),
		array(
			'%s',
			'%s',
			'%d',
		)
	);
	
	return ($key);
}

function UWPLT_GetSessionRecord($key) {
	global $wpdb;
	
	$table = 'track_sessions';
	$table_name = $wpdb->prefix . $table;
	
	$record = $wpdb->get_row(
		$wpdb->prepare("SELECT * FROM ".$table_name." WHERE session_key = %s", $key),
		ARRAY_A
	);
	
	return ($record);
}

function UWPLT_GenerateSessionKey($count = 32) {
	$chars = array_merge(range('A', 'Z'), range('a', 'z'), range(0, 9));	// Get an array of all letters and numbers
	
	$key = '';
	for ($i = 0; $i < $count; $i++) {
		$key .= $chars[array_rand($chars)];
	}
	
	return ($key);
}

function UWPLT_CleanupSessionTable() {
	global $wpdb;
	
	$table = 'track_sessions';
	$table_name = $wpdb->prefix . $table;
	
	// Delete all records that have expired
	$current_time = time();
	$sql = $wpdb->prepare("DELETE FROM ".$table_name." WHERE session_expiry < %d", $current_time);
	$wpdb->query($sql);
	
}








