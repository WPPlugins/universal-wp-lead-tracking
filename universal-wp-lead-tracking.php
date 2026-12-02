<?php
/*
	Plugin Name: Universal WP Lead Tracking
	Description: Adds tracking info to outgoing emails from contact forms by using the [tracking-info] shortcode. The tracking info includes the Form Page URL, Original Referrer, Landing Page, User IP, Browser. Compatible with Contact Form 7, Gravity Forms, Ninja Forms, WPForms, and Elementor PRO forms!
	Version: 1.0.17
	Author: Inbound Horizons
	Author URI: https://www.inboundhorizons.com/
	Requires at least: 4.5
	Requires PHP: 7.4
	License: MIT
*/

	if (!defined('ABSPATH')) {
		exit; // Exit if accessed directly. No script kiddy attacks!
	}

	$UWPLT_COOKIE = 'uwplt_cookie';			// Legacy session cookie (read only, kept as a fallback)
	$UWPLT_ATTR_COOKIE = 'uwplt_attr';		// Attribution cookie set by js/uwplt-attribution.js
	$UWPLT_SHORTCODE = 'tracking-info';

	define('UWPLT_VERSION', '1.0.17');		// Used as the script version for cache busting. Keep in sync with the "Version:" header above.


	
	class UWPLT {	// Universal WP Lead Tracking
		
		private static $_instance = null;
		
		private $NONCE_ADMIN = 'uwplt-nonce-admin';
		private $ATTRIBUTION_HANDLE = 'uwplt-attribution';
	

		public static function Instantiate() {
			if (is_null(self::$_instance)) {
				self::$_instance = new self();
			}
			return self::$_instance;
		}
		
		public function __construct() {
			
			// Backend menu
			add_action('admin_menu', array($this, 'BackendMenu'));	// Add a side-bar menu item
			
			// AJAX save
			add_action('wp_ajax_UWPLT_SAVE', array($this, 'SaveAJAX'));
			
			
			
			


			// Browser-side attribution capture (loads in <head>, no jQuery)
			add_action('wp_enqueue_scripts', array($this, 'EnqueueAttributionScript'));

			// Keep optimization plugins from deferring, delaying, combining or minifying it
			add_filter('script_loader_tag', array($this, 'ExemptAttributionScript'), 10, 2);
			add_filter('rocket_delay_js_exclusions', array($this, 'ExcludeFromRocketDelay'));

		}

		public function EnqueueAttributionScript() {
			wp_enqueue_script(
				$this->ATTRIBUTION_HANDLE,
				plugin_dir_url(__FILE__).'js/uwplt-attribution.js',
				array(),		// No dependencies (no jQuery)
				UWPLT_VERSION,
				false			// Load in <head> so it runs before the visitor can navigate away
			);
		}

		public function ExemptAttributionScript($tag, $handle) {
			if ($handle === $this->ATTRIBUTION_HANDLE) {
				// data-cfasync: Cloudflare Rocket Loader. data-no-optimize: LiteSpeed, SG Optimizer, Autoptimize.
				// data-no-defer: Perfmatters and similar.
				$tag = str_replace('<script ', '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" ', $tag);
			}
			return $tag;
		}

		public function ExcludeFromRocketDelay($exclusions) {
			if (!is_array($exclusions)) {
				$exclusions = array();
			}
			$exclusions[] = 'universal-wp-lead-tracking/js/uwplt-attribution.js';
			return $exclusions;
		}
		
		public function BackendMenu() {
			
			// Page link (side-bar menu)
			add_options_page('Universal WP Lead Tracking', 'Universal WP Lead Tracking', 'manage_options', 'uwplt', array($this, 'BackendHTML'));
			
			// Settings link on plugin page
			add_filter('plugin_action_links_' . plugin_basename(__FILE__), array($this, 'SettingsLink'));
		}
		
		public function SettingsLink($links) {
			$url = get_admin_url() . "options-general.php?page=uwplt";
			$settings_link = '<a href="' . $url . '">' . __('Settings', 'universal-wp-lead-tracking') . '</a>';
			array_unshift($links, $settings_link);
			return $links;
		}
		
		public function BackendHTML() {
		
		
		
			$nonce = wp_create_nonce($this->NONCE_ADMIN);
			
			$uwplt_ga = get_option('uwplt_ga', false);
			$uwplt_gtag = get_option('uwplt_gtag', false);
			$uwplt_uet = get_option('uwplt_uet', false);
			$uwplt_custom_event_name = get_option('uwplt_custom_event_name', '');
			$uwplt_uet_event_name = get_option('uwplt_uet_event_name', '');

			$uwplt_ga_checked = ($uwplt_ga) ? 'checked' : '';
			$uwplt_gtag_checked = ($uwplt_gtag) ? 'checked' : '';
			$uwplt_uet_checked = ($uwplt_uet) ? 'checked' : '';
			
			
			// ga("send", "event", "Contact Form", "submit");
			// gtag("event", "submit", {"event_category": "Contact Form"});
			
			
			$img_src = plugin_dir_url(__FILE__).'assets/UWPLT-Plugin-Internal-Header.jpg';
			$plugin_data = get_plugin_data(__FILE__);
			
			$plugin_version = $plugin_data['Version'];
			
			
			
			
			// For the demo HTML
			
				$contact_form_page_url = '';
				$user_IP = '';
				$user_country = '';
				$proxy_server_IP = '';
				$proxy_country = '';
				$browser = '';
			
				$summary = uwplt_attribution_summary(uwplt_get_attribution());
		
				if (isset($_SERVER["HTTP_REFERER"]) && ($_SERVER['HTTP_REFERER'] !== '')) {
					$contact_form_page_url = sanitize_text_field(wp_unslash($_SERVER["HTTP_REFERER"]));
				}
				
				if (isset($_SERVER["REMOTE_ADDR"]) && ($_SERVER['REMOTE_ADDR'] !== '')) {
					$user_IP = sanitize_text_field(wp_unslash($_SERVER["REMOTE_ADDR"]));
				}
		
				if (isset($_SERVER["HTTP_X_FORWARDED_FOR"]) && ($_SERVER['HTTP_X_FORWARDED_FOR'] !== '')) {
					$proxy_server_IP = sanitize_text_field(wp_unslash($_SERVER["HTTP_X_FORWARDED_FOR"]));
				}

				if (isset($_SERVER["HTTP_USER_AGENT"]) && ($_SERVER['HTTP_USER_AGENT'] !== '')) {
					$browser = sanitize_text_field(wp_unslash($_SERVER["HTTP_USER_AGENT"]));
				}
		
				$user_ip_data = $this->GetIPData($user_IP);
				$user_country = $user_ip_data['country_name'];
				
				if ($user_IP === $proxy_server_IP) {
					$proxy_country = $user_country;
				}
				else {
					$proxy_ip_data = $this->GetIPData($proxy_server_IP);
					$proxy_country = $proxy_ip_data['country_name'];
				}
			
		
			//<li>
			//	<b>User Country/City:</b> Includes general country and city location for the user.
			//</li>

			echo '
				<div style="text-align:center;">
					<div class="panel" style="margin:0px;">
						<img alt="Universal WP Lead Tracking" src="'.esc_url($img_src).'" />
					</div>
					<div class="wrap panel panel-margin">
						<div class="panel-body">
							<span style="float:left;">
								<b>Version:</b> '.esc_html($plugin_version).'
							</span>
							
							<span>
								<b>Developed By: </b>
								<a href="https://www.inboundhorizons.com/" target="_blank">
									Inbound Horizons
								</a>
							</span>
							
							<span style="float:right;">
								<a href="https://www.inboundhorizons.com/wordpress-plugin-feedback/" target="_blank">
									Get Support
								</a>
							</span>
							
						</div>
					</div>
				</div>
				
				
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
							<a href="https://wpforms.com/" target="_blank">WPForms</a>,
							and <a href="https://elementor.com/" target="_blank">Elementor PRO forms</a>!
							
							<i>
								Don\'t see your form listed? Contact <a href="https://www.inboundhorizons.com/" target="_blank">Inbound Horizons</a>
								to add compatibility with your form.
							</i>
						</div>
						
						
						<input type="hidden" id="uwplt_nonce" value="'.esc_attr($nonce).'" />
						
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row">
										How To Use This Plugin
									</th>
									<td>
										<p class="description">		
											Insert the <b>[tracking-info]</b> shortcode into your contact form\'s notification 
											email to include the following information every time a user submits a form:
										</p>

										<ul> 
											<li>
												<b>Original Referrer:</b> This is where the user came to your website from such as Google, Facebook, or another website.
											</li>
											<li>
												<b>Landing Page:</b> This is the page on your website that the user first came to from an outside source.
											</li>
											<li>
												<b>Lead Source:</b> This is how the user first found your website, such as google_ads, organic, social, email, referral, or direct.
											</li>
											<li>
												<b>Campaign:</b> This is the campaign name (utm_campaign) from the link the user first clicked, when there is one.
											</li>
											<li>
												<b>Ad Click ID:</b> This is the ad click ID (such as a Google Ads gclid) from the first visit, when there is one.
											</li>
											<li>
												<b>Most Recent Visit:</b> Only included when the user came back through a different source or page before sending the form.
											</li>
											<li>
												<b>Most Recent Ad Click ID:</b> Only included when the most recent visit was an ad click with a different ad click ID than the first visit. Use this to credit the ad that led to the form.
											</li>
											<li>
												<b>Contact Form Page URL:</b> This is the page on your website where the user filled out your form.
											</li>
											<li>
												<b>User IP:</b> This is the IP address of the user that sent a form submission.
											</li>
											<li>
												<b>User Country:</b> Includes country for the user.
											</li>
											<li>
												<b>Browser:</b> This tells you what browser a user was on when they sent a form submission.
											</li>
										</ul>

										<p class="description">
											To connect your form submissions with Google Analytics (Universal or GA4) 
											simply check the ‘events’ box for whichever GA service you are using. Every 
											time a user submits a form, the event will send from your website to your 
											Google Analytics account where you can then set it up as a trackable 
											conversion action.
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
										Google Analytics Form Submission Event
									</th>
									<td>
										<label>
											<input id="uwplt_gtag" type="checkbox" value="1" '.esc_attr($uwplt_gtag_checked).' />
											Trigger a GTAG form submission event when your form is submitted. (GA4)
											<p class="description">gtag("event", "submit", {"event_category": "Contact Form"});</p>							
										</label>										
									</td>
								</tr>
								
								<tr>
									<th scope="row">
									</th>
									<td>
										<label>
											<input id="uwplt_ga" type="checkbox" value="1" '.esc_attr($uwplt_ga_checked).' />
											Trigger a GA form submission event when your form is submitted. (Universal)
											<p class="description">ga("send", "event", "Contact Form", "submit");</p>
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row">
										Microsoft Ads Form Submission Event
									</th>
									<td>
										<label>
											<input id="uwplt_uet" type="checkbox" value="1" '.esc_attr($uwplt_uet_checked).' />
											Trigger a Microsoft Ads (UET) form submission event when your form is submitted.
											<p class="description">uetq.push("event", "your_event_name", {}); &mdash; matches a Microsoft Ads conversion goal using that event action. Uses the Custom Event Name below unless you enter a Microsoft Ads Event Name.</p>
										</label>
									</td>
								</tr>
								<tr>
									<th scope="row">
										Microsoft Ads Event Name
									</th>
									<td>
										<input type="text" id="uwplt_uet_event_name" value="'.esc_attr($uwplt_uet_event_name).'" onkeypress="return event.key != \' \'" class="regular-text" />
										<p class="description">Optional. Leave blank to use the Custom Event Name below (shared with Google). Example: submit_lead_form</p>
									</td>
								</tr>
								<tr>
									<th scope="row">
										Custom Event Name
									</th>
									<td>
										<input type="text" id="uwplt_custom_event_name" value="'.esc_attr($uwplt_custom_event_name).'" onkeypress="return event.key != \' \'" class="regular-text" />
										<p class="description">Optional Custom Google Analytics Event Name. (Defaults to "submit")</p>							
										<p class="description"><b>Must not contain spaces.</b></p>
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
						
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th colspan="2" scope="row">
										<h1>Example Tracking Info</h1>
									</th>
								</tr>
								<tr>
									<th scope="row">
										Original Referrer:
									</th>
									<td>
										'.esc_html($summary['came_from']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Landing Page:
									</th>
									<td>
										'.esc_html($summary['landing']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Lead Source:
									</th>
									<td>
										'.esc_html($summary['lead_source']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Campaign:
									</th>
									<td>
										'.esc_html($summary['campaign']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Ad Click ID:
									</th>
									<td>
										'.esc_html($summary['click_id']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Most Recent Visit:
									</th>
									<td>
										'.esc_html($summary['most_recent']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Most Recent Ad Click ID:
									</th>
									<td>
										'.esc_html($summary['most_recent_click_id']).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Contact Form Page URL:
									</th>
									<td>
										'.esc_html($contact_form_page_url).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										User IP:
									</th>
									<td>
										'.esc_html($user_IP).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										User Country:
									</th>
									<td>
										'.esc_html($user_country).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Proxy IP:
									</th>
									<td>
										'.esc_html($proxy_server_IP).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Proxy Country:
									</th>
									<td>
										'.esc_html($proxy_country).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										Browser:
									</th>
									<td>
										'.esc_html($browser).'
									</td>
								</tr>
								<tr>
									<th scope="row">
										<i>Credits:</i>
									</th>
									<td>
										<i>This site or product includes IP2Location LITE data available from http://www.ip2location.com.</i>
									</td>
								</tr>
								
							</tbody>
						</table>
						
						
						<div>
							
							<hr>
							Do you have questions about or feedback on making our plugins even better? 
							We want to hear from you. 
							Please contact us on our site here: 
							<a href="https://www.inboundhorizons.com/wordpress-plugin-feedback/" target="_blank">
								Plugin Feedback Form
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
								"'.esc_js(admin_url('admin-ajax.php')).'", 
								{
									"action": "UWPLT_SAVE",
									"nonce": jQuery("#uwplt_nonce").val(),
									"uwplt_ga": (jQuery("#uwplt_ga").is(":checked") ? 1 : 0),
									"uwplt_gtag": (jQuery("#uwplt_gtag").is(":checked") ? 1 : 0),
									"uwplt_uet": (jQuery("#uwplt_uet").is(":checked") ? 1 : 0),
									"uwplt_custom_event_name": jQuery("#uwplt_custom_event_name").val(),
									"uwplt_uet_event_name": jQuery("#uwplt_uet_event_name").val(),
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
					
					<style>
					
						#wpcontent {
							padding-left: 0;
						}
					
						#wpcontent img {
							max-width:100%; 
							vertical-align: middle; 
							box-shadow: 0px 0px 10px #003165;
						}
						
						.wrap {
							margin: auto;
							max-width: 60rem;
						}
						
						.panel {
							background-color: #fff;
							box-sizing: border-box;
							white-space: normal;
						}
						
						.panel-margin {
							margin-bottom: 20px;
						}
						
						.panel-body {
							padding: 10px;
						}
					</style>
					
				</div>
			';
		}
		
		public function SaveAJAX() {
			
			$nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
			$nonce_verified = wp_verify_nonce($nonce, $this->NONCE_ADMIN);
		
			$ok = $nonce_verified;
			
			if ($nonce_verified) {
				$uwplt_ga = isset($_POST['uwplt_ga']) ? boolval(wp_unslash($_POST['uwplt_ga'])) : false;
				$uwplt_gtag = isset($_POST['uwplt_gtag']) ? boolval(wp_unslash($_POST['uwplt_gtag'])) : false;
				$uwplt_uet = isset($_POST['uwplt_uet']) ? boolval(wp_unslash($_POST['uwplt_uet'])) : false;
				$uwplt_custom_event_name = isset($_POST['uwplt_custom_event_name']) ? sanitize_text_field(wp_unslash($_POST['uwplt_custom_event_name'])) : '';
				$uwplt_uet_event_name = isset($_POST['uwplt_uet_event_name']) ? sanitize_text_field(wp_unslash($_POST['uwplt_uet_event_name'])) : '';
				
				update_option('uwplt_ga', $uwplt_ga);
				update_option('uwplt_gtag', $uwplt_gtag);
				update_option('uwplt_uet', $uwplt_uet);
				update_option('uwplt_custom_event_name', $uwplt_custom_event_name);
				update_option('uwplt_uet_event_name', $uwplt_uet_event_name);
				
			}
			
			header('Content-Type: application/json');
			echo json_encode(array(
				'ok' => $ok,
			));
			wp_die(); // This is required to terminate immediately and return a proper response
		}


		public static function IPv4AddressToNumber($ipv4_address) {
			if ($ipv4_address == "") {
				return 0;
			} 
			else {
				$ips = explode(".", $ipv4_address);
				$ip_number = ($ips[0] * 16777216) + ($ips[1] * 65536) + ($ips[2] * 256) + $ips[3];
				return ($ip_number);
			}
		}
		
		public static function IPv6AddressToNumber($ipv6_address) {
			if (function_exists('gmp_import')) {
				return (string) gmp_import(inet_pton($ipv6_address));
			}
			else {
				return (0);
			}
		}
		
		public static function NumberToIPv6Address($integer) {
			return inet_ntop(str_pad(gmp_export($integer), 16, "\0", STR_PAD_LEFT));
		}
		
		public static function GetVersionOfIP($ip_address) {
			$version = false;
			
			if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {    
				$version = 'IPv4';
			}
			else if (filter_var($ip_address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {    
				$version = 'IPv6';
			}
			
			return ($version);
		}
		
		public static function GetIPData($ip_address) {
			$ip_data = array(
				'country_code' => '',
				'country_name' => '',
			);
		
			$ip_version = UWPLT::GetVersionOfIP($ip_address);
			if ($ip_version === 'IPv4') {
				$raw_data = UWPLT::GetIPv4Data($ip_address);
				
				$ip_data = array(
					'country_code' => $raw_data[2],
					'country_name' => $raw_data[3],
				);
			}
			else if ($ip_version === 'IPv6') {
				$raw_data = UWPLT::GetIPv6Data($ip_address);
				
				$ip_data = array(
					'country_code' => $raw_data[2],
					'country_name' => $raw_data[3],
				);
			}
			
			return ($ip_data);
		}
		
		public static function GetIPv4Data($ip_address) {
			$return_data = array();
			
			$ip_number = UWPLT::IPv4AddressToNumber($ip_address);
			$csv = plugin_dir_path(__FILE__).'ip-lookup/IP2LOCATION-LITE-DB1.CSV';
			$return_data = UWPLT::GetRawIPData($ip_number, $csv);
			
			return ($return_data);
		}
		
		public static function GetIPv6Data($ip_address) {
			
			$ip_number = UWPLT::IPv6AddressToNumber($ip_address);
			$csv = plugin_dir_path(__FILE__).'ip-lookup/IP2LOCATION-LITE-DB1.IPV6.CSV';
			$return_data = UWPLT::GetRawIPData($ip_number, $csv);
			
			return ($return_data);
		}
		
		public static function GetRawIPData($ip_number, $csv) {
			// Safe "unknown" result (same shape as a CSV row), returned if the database file is missing or unreadable
			$return_data = array('', '', '', '');
			
			// IP Number Start
			// IP Number End
			// Nation Code
			// Nation
			
			$ip_data = array();
			// This only READS a CSV that ships with the plugin, one line at a time. WP_Filesystem has no streaming read
			// and would load the whole 14-60 MB file into memory on every lookup.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- read-only stream of a bundled file
			$file = is_readable($csv) ? fopen($csv, 'r') : false;

			// Without this, fgetcsv(false) is a fatal TypeError on PHP 8 and would break the whole form email
			if ($file === false) {
				return ($return_data);
			}

			while (($line = fgetcsv($file, 0, ",", '"', "\\")) !== FALSE) {
				$return_data = $line;
				
				if (($ip_number >= $line[0]) && ($ip_number <= $line[1])) {
					break;
				}
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closes the read-only stream opened above
			fclose($file);

			return ($return_data);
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
		$uwplt_uet = get_option('uwplt_uet', false);	// uetq.push("event", "<event name>", {});  (Microsoft Ads)
		$uwplt_custom_event_name = get_option('uwplt_custom_event_name', 'submit');

		if ($uwplt_ga) {
			$js_code .= '
				if (typeof ga === "function") {	// Prevent errors if ga() not loaded...
					ga("send", "event", "Contact Form", "'.esc_js($uwplt_custom_event_name).'");
				}
			';
		}
		
		if ($uwplt_gtag) {
			$js_code .= '
				if (typeof gtag === "function") {	// Prevent errors if gtag() not loaded...
					gtag("event", "'.esc_js($uwplt_custom_event_name).'", {"event_category": "Contact Form"});
				}
			';
		}
		
		
		
		
		
		if ($uwplt_uet) {
			// Event name: the Microsoft-specific name if set, otherwise the shared Custom Event Name, otherwise "submit".
			$uwplt_uet_event_name = trim(get_option('uwplt_uet_event_name', ''));
			if ($uwplt_uet_event_name === '') $uwplt_uet_event_name = trim($uwplt_custom_event_name);
			if ($uwplt_uet_event_name === '') $uwplt_uet_event_name = 'submit';
			// Queue the event even if the UET tag has not loaded yet; the UET tag processes the queue when it loads.
			$js_code .= '
				window.uetq = window.uetq || [];
				window.uetq.push("event", "'.esc_js($uwplt_uet_event_name).'", {});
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
			
		
		// The Elementor PRO, Gravity Forms, WPForms and Ninja Forms listeners below all need jQuery. This script does not depend on it,
		// so on a page without jQuery skip them quietly instead of throwing an error that would stop the rest of this script.
			$js .= '
				if (typeof jQuery === "function") {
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
			
			
		// WPForms (AJAX submit; triggers a jQuery event on the form that bubbles to document)
		//	https://wpforms.com/developers/wpformsajaxsubmitsuccess/
		// 	NOTE: This MUST use a jQuery listener and NOT a vanilla JS listener because the event is triggered with jQuery.
			$js .= '
				jQuery(document).on("wpformsAjaxSubmitSuccess", uwplt_form_submit);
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

			// End of the jQuery-only listeners
			$js .= '
				}
			';

		
		if ($js_code != '') {
			$script = $js;
			
			wp_register_script('universal-wp-lead-tracking-script', '', [], UWPLT_VERSION, true);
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


add_action('init', 'UWPLT_SetShortcode');
function UWPLT_SetShortcode() {
	global $UWPLT_SHORTCODE;

	
	// Email Shortcode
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




function UWPLT_Shortcode($atts = array()) {
	
	$user_IP = '';
	$user_country = '';
	$proxy_server_IP = '';
	$proxy_country = '';

	$args = shortcode_atts(array(
		'html' => false,
	), $atts);

	$lineBreak = PHP_EOL;	// Default PHP line break for plaintext emails. 
	
	if ($args['html']) {
		$lineBreak = '<br>';	// HTML line break
	}
	
	$referrer = isset($_SERVER['HTTP_REFERER']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_REFERER'])) : '';
	$trackingInfo = $lineBreak . $lineBreak . "-- Tracking Info --" . $lineBreak;
	$trackingInfo .= "The user filled the form on: " . $referrer . $lineBreak;


	
	$summary = uwplt_attribution_summary(uwplt_get_attribution());
	$isHTML = (bool) $args['html'];
	
	$labels = array(
		'came_from' => "The user came to your website from: ",
		'landing' => "The user's landing page on your website: ",
		'lead_source' => "Lead source: ",
		'campaign' => "Campaign: ",
		'click_id' => "Ad click ID: ",
		'most_recent' => "Most recent visit: ",
		'most_recent_click_id' => "Most recent ad click ID: ",
	);
	
	foreach ($labels as $key => $label) {
		if ($summary[$key] !== '') {
			$trackingInfo .= $label . uwplt_email_value($summary[$key], $isHTML) . $lineBreak;
		}
	}
	
	

	if (isset($_SERVER["REMOTE_ADDR"]) && ($_SERVER['REMOTE_ADDR'] !== '')) {
		$user_IP = sanitize_text_field(wp_unslash($_SERVER["REMOTE_ADDR"]));
		
		$user_ip_data = UWPLT::GetIPData($user_IP);
		$user_country = $user_ip_data['country_name'];
		
		$trackingInfo .= "User's IP: " . sanitize_text_field($user_IP) . $lineBreak;
		$trackingInfo .= "User's Country: " . sanitize_text_field($user_country) . $lineBreak;
	}
	
	if (isset($_SERVER["HTTP_X_FORWARDED_FOR"]) && ($_SERVER['HTTP_X_FORWARDED_FOR'] !== '')) {
		$proxy_server_IP = sanitize_text_field(wp_unslash($_SERVER["HTTP_X_FORWARDED_FOR"]));
		
		if ($proxy_server_IP === $user_IP) {
			$proxy_country = $user_country;
		}
		else {
			$proxy_ip_data = UWPLT::GetIPData($proxy_server_IP);
			$proxy_country = $proxy_ip_data['country_name'];
		}
			
		$trackingInfo .= "User's Proxy Server IP: " . sanitize_text_field($proxy_server_IP) . $lineBreak;
		$trackingInfo .= "User's Proxy Server Country: " . sanitize_text_field($proxy_country) . $lineBreak;
	}

	if (isset($_SERVER["HTTP_USER_AGENT"]) && ($_SERVER['HTTP_USER_AGENT'] !== '')) {
		$trackingInfo .= "User's browser is: " . sanitize_text_field(wp_unslash($_SERVER["HTTP_USER_AGENT"])) . $lineBreak;
	}
	
	return ($trackingInfo);
}


// Escape a value for the HTML version of the email. Plaintext emails are left as is.
function uwplt_email_value($value, $html) {
	return $html ? esc_html($value) : $value;
}

// "organic (google)", "google_ads", "direct"...
function uwplt_describe_source($touch) {
	$channel = $touch['channel'];
	$source = $touch['source'];
	
	if ($channel === '') {
		return $source;
	}
	if (($source === '') || ($source === $channel)) {
		return $channel;
	}
	return $channel . ' (' . $source . ')';
}

function uwplt_touches_differ($a, $b) {
	foreach (array('channel', 'source', 'landing', 'referrer', 'campaign', 'click_id') as $field) {
		if ($a[$field] !== $b[$field]) {
			return true;
		}
	}
	return false;
}

// The attribution lines shared by the email shortcode and the admin page example.
// Every key is always set; an empty string means "nothing to show".
function uwplt_attribution_summary($attribution) {
	$summary = array(
		'came_from' => '',
		'landing' => '',
		'lead_source' => '',
		'campaign' => '',
		'click_id' => '',
		'most_recent' => '',
		'most_recent_click_id' => '',
	);
	
	if (!is_array($attribution)) {
		return $summary;
	}
	
	$first = $attribution['first'];
	$last = $attribution['last'];
	
	// Where the user came from. Falls back to the source name (e.g. newsletter, google_ads) when there is no referrer URL.
	$summary['came_from'] = ($first['referrer'] !== '') ? $first['referrer'] : $first['source'];
	$summary['landing'] = $first['landing'];
	$summary['lead_source'] = uwplt_describe_source($first);
	$summary['campaign'] = $first['campaign'];
	$summary['click_id'] = $first['click_id'];
	
	// Only when the visitor came back through a different source or page
	if (uwplt_touches_differ($first, $last)) {
		$recent = uwplt_describe_source($last);
		if ($last['landing'] !== '') {
			$recent .= (($recent !== '') ? ' - ' : '') . $last['landing'];
		}
		$summary['most_recent'] = $recent;
	}

	// The click ID of the visit that converted, when it is not the click ID already shown for the first visit.
	// Kept as its own field so it survives even if the landing URL was truncated.
	if (($last['click_id'] !== '') && ($last['click_id'] !== $first['click_id'])) {
		$summary['most_recent_click_id'] = $last['click_id'];
	}
	
	return $summary;
}


function UWPLT_GetSessionRecord($key) {
	global $wpdb;
	
	$table_name = $wpdb->prefix . 'track_sessions';
	
	$record = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM ".esc_sql($table_name)." WHERE session_key = %s", 
			$key
		),
		ARRAY_A
	);
	
	return ($record);
}


/**
 * Get the visitor's attribution.
 *
 * Reads the uwplt_attr cookie set by js/uwplt-attribution.js. If that cookie is not
 * present, falls back to the legacy uwplt_cookie session so leads right after the
 * upgrade still carry data.
 *
 * @return array|null array('first' => touch, 'last' => touch), or null if nothing is known.
 * 	A touch is array('time', 'landing', 'referrer', 'channel', 'source', 'campaign', 'term', 'content', 'click_id').
 */
function uwplt_get_attribution() {
	global $UWPLT_ATTR_COOKIE, $UWPLT_COOKIE;

	// New cookie
	if (isset($_COOKIE[$UWPLT_ATTR_COOKIE]) && is_string($_COOKIE[$UWPLT_ATTR_COOKIE])) {

		// The cookie is JSON, so it cannot be run through sanitize_text_field() as a whole (that would break the JSON and
		// strip the %-encoding from the URLs inside). It is decoded first, then EVERY field is sanitized in uwplt_sanitize_touch().
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized field by field in uwplt_sanitize_touch()
		$data = json_decode(wp_unslash($_COOKIE[$UWPLT_ATTR_COOKIE]), true);	// WordPress slashes $_COOKIE

		if (is_array($data)) {
			$first = uwplt_sanitize_touch(isset($data['first']) ? $data['first'] : array());
			$last = uwplt_sanitize_touch(isset($data['last']) ? $data['last'] : array());

			if (empty($first)) {
				$first = $last;
			}
			if (empty($last)) {
				$last = $first;
			}

			if (!empty($first)) {
				return array('first' => $first, 'last' => $last);
			}
		}
	}

	// Legacy session cookie
	if (isset($_COOKIE[$UWPLT_COOKIE]) && is_string($_COOKIE[$UWPLT_COOKIE])) {

		$session_key = sanitize_text_field(wp_unslash($_COOKIE[$UWPLT_COOKIE]));
		$session_record = UWPLT_GetSessionRecord($session_key);

		if (is_array($session_record) && isset($session_record['session_value'])) {
			$session = unserialize($session_record['session_value']);

			if (is_array($session)) {
				$touch = uwplt_sanitize_touch(array(
					'referrer' => isset($session['OriginalRef']) ? $session['OriginalRef'] : '',
					'landing' => isset($session['LandingPage']) ? $session['LandingPage'] : '',
				));

				if (!empty($touch)) {
					return array('first' => $touch, 'last' => $touch);
				}
			}
		}
	}

	return null;
}

/**
 * Sanitize one touch from the cookie. The cookie is user-controlled, so nothing in it is trusted.
 *
 * @return array The sanitized touch, or an empty array if it has no usable data.
 */
function uwplt_sanitize_touch($touch) {

	if (!is_array($touch)) {
		return array();
	}

	// Must match the channel names used by the IBH Hub
	$channels = array('google_ads', 'microsoft_ads', 'facebook', 'social', 'paid', 'organic', 'email', 'referral', 'campaign', 'direct');

	$fields = array('landing', 'referrer', 'source', 'campaign', 'term', 'content', 'click_id');
	$clean = array();

	foreach ($fields as $field) {
		$value = (isset($touch[$field]) && is_string($touch[$field])) ? $touch[$field] : '';

		if (($field === 'landing') || ($field === 'referrer')) {
			$clean[$field] = esc_url_raw($value);				// sanitize_text_field would strip %-encoding from URLs
		}
		else {
			$clean[$field] = sanitize_text_field($value);
		}
	}

	$channel = (isset($touch['channel']) && is_string($touch['channel'])) ? $touch['channel'] : '';
	$clean['channel'] = in_array($channel, $channels, true) ? $channel : '';

	$clean['time'] = (isset($touch['t']) && is_numeric($touch['t'])) ? (int) floor($touch['t'] / 1000) : 0;	// JS sends milliseconds

	// Nothing usable
	if (($clean['landing'] === '') && ($clean['referrer'] === '') && ($clean['channel'] === '') && ($clean['source'] === '')) {
		return array();
	}

	return $clean;
}



