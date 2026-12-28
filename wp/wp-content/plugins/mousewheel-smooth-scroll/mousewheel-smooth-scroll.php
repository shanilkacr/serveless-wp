<?php
/*
	Plugin Name: MouseWheel Smooth Scroll
	Plugin URI: https://kubiq.sk
	Description: MouseWheel smooth scrolling for your WordPress website
	Version: 7.2
	Requires at least: 4.6
	Requires PHP: 7.3
	Author: KubiQ
	Author URI: https://kubiq.sk
	License: GPLv2 or later
	License URI: http://www.gnu.org/licenses/gpl-2.0.html
	Text Domain: mousewheel-smooth-scroll
	Domain Path: /languages
*/

if( ! defined('ABSPATH') ) exit;

class wpmss{

	const VERSION = '7.2';
	const PAGE = 'mousewheel-smooth-scroll.php';
	const DEFAULT_EASING = 'Math.min(1,1.001-Math.pow(2,-10*x))';

	public $settings;

	function __construct(){
		add_action( 'init', [ $this, 'plugin_init' ] );
		add_action( 'admin_menu', [ $this, 'plugin_menu_link' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'plugin_scripts_load' ] );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ $this, 'filter_plugin_actions' ] );
	}

	function filter_plugin_actions( $links ){
		$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'mousewheel-smooth-scroll' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	function plugin_menu_link(){
		add_submenu_page(
			'options-general.php',
			__( 'Smooth Scroll', 'mousewheel-smooth-scroll' ),
			__( 'Smooth Scroll', 'mousewheel-smooth-scroll' ),
			'manage_options',
			self::PAGE,
			[ $this, 'admin_options_page' ]
		);
	}

	function plugin_init(){
		$settings = get_option( 'wpmss_settings', [] );
		if( ! is_array( $settings ) ){
			$settings = [];
		}
		// websites with settings from the time when there was only one library
		if( $settings && ! isset( $settings['js_library'] ) ){
			$settings['js_library'] = 'gblazex';
		}
		$this->settings = $this->sanitize_settings( $settings );
	}

	function sanitize_settings( $input ){
		$general = isset( $input['general'] ) && is_array( $input['general'] ) ? $input['general'] : [];
		$lenis = isset( $input['lenis'] ) && is_array( $input['lenis'] ) ? $input['lenis'] : [];

		$settings = [
			'js_library' => isset( $input['js_library'] ) && $input['js_library'] === 'gblazex' ? 'gblazex' : 'darkroomengineering',
			'general' => [],
			'lenis' => [],
		];

		$settings['lenis']['lerp'] = empty( $lenis['lerp'] ) ? 0.1 : min( 1, floatval( $lenis['lerp'] ) );
		// 0 = don't use duration and easing, but lerp
		$settings['lenis']['duration'] = isset( $lenis['duration'] ) && is_numeric( $lenis['duration'] ) ? max( 0, floatval( $lenis['duration'] ) ) : 1.2;
		$settings['lenis']['wheelMultiplier'] = empty( $lenis['wheelMultiplier'] ) ? 1 : floatval( $lenis['wheelMultiplier'] );
		$settings['lenis']['easing'] = $this->sanitize_easing( isset( $lenis['easing'] ) ? $lenis['easing'] : '' );

		$settings['lenis']['smoothKeyboard'] = intval( ! empty( $lenis['smoothKeyboard'] ) );

		$defaults = [
			'frameRate' => 150,
			'animationTime' => 1000,
			'stepSize' => 100,
			'pulseScale' => 4,
			'pulseNormalize' => 1,
			'accelerationDelta' => 50,
			'accelerationMax' => 3,
			'arrowScroll' => 50,
		];
		foreach( $defaults as $key => $default ){
			$settings['general'][ $key ] = empty( $general[ $key ] ) ? $default : intval( $general[ $key ] );
		}

		foreach( [ 'pulseAlgorithm', 'keyboardSupport' ] as $key ){
			$settings['general'][ $key ] = isset( $general[ $key ] ) ? intval( ! empty( $general[ $key ] ) ) : 1;
		}

		$allowed_browsers = isset( $general['allowedBrowsers'] ) && is_array( $general['allowedBrowsers'] ) ? array_filter( $general['allowedBrowsers'], 'is_string' ) : [];
		$allowed_browsers = array_values( array_intersect( [ 'Mobile', 'IEWin7', 'Edge', 'Chrome', 'Safari', 'Firefox', 'other' ], $allowed_browsers ) );
		$settings['general']['allowedBrowsers'] = $allowed_browsers ? $allowed_browsers : [ 'IEWin7', 'Chrome', 'Safari' ];

		return $settings;
	}

	function sanitize_easing( $easing ){
		if( ! is_string( $easing ) ){
			return self::DEFAULT_EASING;
		}
		// older versions saved < and > as HTML entities, so the function didn't work
		$easing = wp_specialchars_decode( wp_check_invalid_utf8( $easing ), ENT_QUOTES );
		$easing = trim( preg_replace( '/\s+/', ' ', $easing ), ' ;' );
		// it's printed inside of the <script> tag
		$easing = str_replace( [ '</', '<!--' ], [ '< /', '< !--' ], $easing );
		return $easing === '' ? self::DEFAULT_EASING : $easing;
	}

	// only numbers, x, operators and Math functions
	function is_simple_easing( $easing ){
		return (bool) preg_match( '/^(?:Math\.(?:abs|acos|asin|atan|atan2|cbrt|ceil|cos|cosh|exp|floor|hypot|log|log10|log2|max|min|pow|round|sign|sin|sinh|sqrt|tan|tanh|trunc|E|LN2|LN10|PI|SQRT2|SQRT1_2)\b|\bx\b|(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?|[<>=!]==?|[<>]|&&|\|\||[\s()+\-*\/%?:,])+$/', $easing );
	}

	function plugin_scripts_load(){
		if( ! empty( $_GET['ct_builder'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- skip for oxygen editor

		// settings are printed before the library and they are used by a separate file,
		// so it works also when other plugins defer or delay the scripts
		switch( $this->settings['js_library'] ){
			case 'darkroomengineering':
				wp_enqueue_script( 'lenis', plugins_url( 'js/lenis.min.js', __FILE__ ), [], '1.3.32', true );
				wp_enqueue_script( 'lenis-init', plugins_url( 'js/lenis-init.js', __FILE__ ), ['lenis'], self::VERSION, true );
				wp_add_inline_script( 'lenis-init', sprintf(
					'var wpmss_lenis={lerp:%s,duration:%s,wheelMultiplier:%s,smoothKeyboard:%s,easing:x=>%s};',
					wp_json_encode( $this->settings['lenis']['lerp'] ),
					wp_json_encode( $this->settings['lenis']['duration'] ),
					wp_json_encode( $this->settings['lenis']['wheelMultiplier'] ),
					wp_json_encode( (bool) $this->settings['lenis']['smoothKeyboard'] ),
					$this->settings['lenis']['easing']
				), 'before' );
				break;
			case 'gblazex':
				$options = $this->settings['general'];
				unset( $options['allowedBrowsers'] );
				wp_enqueue_script( 'SmoothScroll', plugins_url( 'js/SmoothScroll.min.js', __FILE__ ), [], '1.5.1', true );
				wp_add_inline_script( 'SmoothScroll', sprintf(
					'var allowedBrowsers=%s,wpmss_smoothscroll=%s;',
					wp_json_encode( $this->settings['general']['allowedBrowsers'] ),
					wp_json_encode( $options )
				), 'before' );
				wp_enqueue_script( 'wpmss', plugins_url( 'js/smoothscroll-init.js', __FILE__ ), ['SmoothScroll'], self::VERSION, true );
				break;
		}
	}

	function plugin_admin_tabs( $current = 'general' ){
		$tabs = [
			'general' => __( 'General', 'mousewheel-smooth-scroll' ),
			'info' => __( 'Help', 'mousewheel-smooth-scroll' ),
		]; ?>
		<h2 class="nav-tab-wrapper">
		<?php foreach( $tabs as $tab => $name ){ ?>
			<a class="nav-tab<?php echo $tab === $current ? ' nav-tab-active' : '' ?>" href="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::PAGE . '&tab=' . $tab ) ) ?>"><?php echo esc_html( $name ) ?></a>
		<?php } ?>
		</h2><br><?php
	}

	function save_settings(){
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- nonce is checked in admin_options_page() and values are sanitized in sanitize_settings()
		$settings = $this->sanitize_settings( [
			'js_library' => isset( $_POST['js_library'] ) ? wp_unslash( $_POST['js_library'] ) : '',
			'general' => isset( $_POST['general'] ) ? wp_unslash( $_POST['general'] ) : [],
			'lenis' => isset( $_POST['lenis'] ) ? wp_unslash( $_POST['lenis'] ) : [],
		] );
		// phpcs:enable

		// easing is JavaScript code, so not everybody can write there anything
		$is_easing_refused = $settings['lenis']['easing'] !== $this->settings['lenis']['easing'] && ! current_user_can('unfiltered_html') && ! $this->is_simple_easing( $settings['lenis']['easing'] );
		if( $is_easing_refused ){
			$settings['lenis']['easing'] = $this->settings['lenis']['easing'];
		}

		$this->settings = $settings;
		// without timestamp the older versions of this plugin would reset the settings
		$settings['general']['timestamp'] = time();
		update_option( 'wpmss_settings', $settings );

		return ! $is_easing_refused;
	}

	function admin_options_page(){
		$tab = isset( $_GET['tab'] ) && $_GET['tab'] === 'info' ? 'info' : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="wrap">
			<h1><?php esc_html_e( 'MouseWheel Smooth Scroll', 'mousewheel-smooth-scroll' ) ?></h1>
			<?php
			if( ! empty( $_POST['wpmss_nonce'] ) && current_user_can('manage_options') && check_admin_referer( 'wpmss_data', 'wpmss_nonce' ) ){
				if( ! $this->save_settings() ){
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Easing function was not changed. You can use only numbers, x, operators and Math functions.', 'mousewheel-smooth-scroll' ) . '</p></div>';
				}
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'mousewheel-smooth-scroll' ) . '</p></div>';
			}
			$this->plugin_admin_tabs( $tab );
			if( $tab === 'info' ){
				$this->plugin_info_options();
			}else{ ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) ?>" id="wpmss-form"><?php
					wp_nonce_field( 'wpmss_data', 'wpmss_nonce' );
					$this->plugin_general_options(); ?>
				</form><?php
			} ?>
		</div><?php
	}

	function plugin_general_options(){ ?>
		<style>.default{color:#a0a5aa}</style>
		<table class="form-table">
			<tr>
				<th colspan="2">
					<h3><?php esc_html_e( 'Scrolling JS library script', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr>
				<th>
					<label for="q_field_0"><?php esc_html_e( 'JS library', 'mousewheel-smooth-scroll' ) ?>:</label> 
				</th>
				<td>
					<select name="js_library" id="q_field_0">
						<option value="darkroomengineering" <?php selected( $this->settings['js_library'], 'darkroomengineering' ) ?>>LENIS from darkroomengineering</option>
						<option value="gblazex" <?php selected( $this->settings['js_library'], 'gblazex' ) ?>>SmoothScroll from gblazex</option>
					</select>
				</td>
			</tr>


			<tr class="library-visibility darkroomengineering">
				<th colspan="2">
					<?php /* translators: %1$s and %2$s are opening and closing link tags */ printf( esc_html__( '%1$sClick here%2$s to read more about these settings in the GitHub readme.', 'mousewheel-smooth-scroll' ), '<a href="https://github.com/darkroomengineering/lenis?tab=readme-ov-file#instance-settings" target="_blank" rel="noopener">', '</a>' ) ?><br>
					<?php esc_html_e( 'If you need more settings in here, just let me know ;)', 'mousewheel-smooth-scroll' ) ?>
				</th>
			</tr>
			<tr class="library-visibility darkroomengineering">
				<th>
					<label for="lenis_1">lerp:<br><small style="font-weight:400"><?php esc_html_e( 'Linear interpolation intensity', 'mousewheel-smooth-scroll' ) ?><br><?php esc_html_e( '(between 0 and 1)', 'mousewheel-smooth-scroll' ) ?><br><?php esc_html_e( 'It is used only when duration is 0.', 'mousewheel-smooth-scroll' ) ?></small></label> 
				</th>
				<td>
					<input type="number" name="lenis[lerp]" placeholder="0.1" min="0" max="1" step="any" value="<?php echo esc_attr( $this->settings['lenis']['lerp'] ) ?>" id="lenis_1">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 0.1</small>
				</td>
			</tr>
			<tr class="library-visibility darkroomengineering">
				<th>
					<label for="lenis_2">duration:<br><small style="font-weight:400"><?php esc_html_e( 'The duration of scroll animation', 'mousewheel-smooth-scroll' ) ?><br><?php esc_html_e( 'Set 0 to use lerp instead of duration and easing.', 'mousewheel-smooth-scroll' ) ?></small></label> 
				</th>
				<td>
					<input type="number" name="lenis[duration]" placeholder="1.2" min="0" step="any" value="<?php echo esc_attr( $this->settings['lenis']['duration'] ) ?>" id="lenis_2"> s
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 1.2</small>
				</td>
			</tr>
			<tr class="library-visibility darkroomengineering">
				<th>
					<label for="lenis_3">wheelMultiplier:<br><small style="font-weight:400"><?php esc_html_e( 'The multiplier to use for mouse wheel events', 'mousewheel-smooth-scroll' ) ?></small></label> 
				</th>
				<td>
					<input type="number" name="lenis[wheelMultiplier]" placeholder="1" step="any" value="<?php echo esc_attr( $this->settings['lenis']['wheelMultiplier'] ) ?>" id="lenis_3">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 1</small>
				</td>
			</tr>
			<tr class="library-visibility darkroomengineering">
				<th>
					<label for="lenis_4">easing:<br><small style="font-weight:400"><?php esc_html_e( 'The easing function to use for the scroll animation.', 'mousewheel-smooth-scroll' ) ?><br><?php /* translators: %1$s and %2$s are opening and closing link tags */ printf( esc_html__( 'You can pick one from %1$sEasings.net%2$s', 'mousewheel-smooth-scroll' ), '<a href="https://easings.net" target="_blank" rel="noopener">', '</a>' ) ?></small></label> 
				</th>
				<td>
					<input type="text" name="lenis[easing]" placeholder="Math.min(1,1.001-Math.pow(2,-10*x))" value="<?php echo esc_attr( $this->settings['lenis']['easing'] ) ?>" id="lenis_4" style="width:260px">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> Math.min(1,1.001-Math.pow(2,-10*x))</small>
				</td>
			</tr>
			<tr class="library-visibility darkroomengineering">
				<th>
					<label for="lenis_5">smoothKeyboard:<br><small style="font-weight:400"><?php esc_html_e( 'Smooth scrolling also with arrows, space, Page Up, Page Down, Home and End keys', 'mousewheel-smooth-scroll' ) ?></small></label> 
				</th>
				<td>
					<input type="hidden" name="lenis[smoothKeyboard]" value="0">
					<input type="checkbox" name="lenis[smoothKeyboard]" value="1" <?php checked( $this->settings['lenis']['smoothKeyboard'] ) ?> id="lenis_5">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> off</small>
				</td>
			</tr>


			<tr class="library-visibility gblazex">
				<th colspan="2">
					<h3><?php esc_html_e( 'Scrolling Core', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_1">frameRate:</label> 
				</th>
				<td>
					<input type="number" name="general[frameRate]" placeholder="150" value="<?php echo esc_attr( $this->settings['general']['frameRate'] ) ?>" id="q_field_1">
					[Hz]&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 150</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_2">animationTime:</label> 
				</th>
				<td>
					<input type="number" name="general[animationTime]" placeholder="1000" value="<?php echo esc_attr( $this->settings['general']['animationTime'] ) ?>" id="q_field_2">
					[ms]&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 1000</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_3">stepSize:</label> 
				</th>
				<td>
					<input type="number" name="general[stepSize]" placeholder="100" value="<?php echo esc_attr( $this->settings['general']['stepSize'] ) ?>" id="q_field_3">
					[px]&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 100</small>
				</td>
			</tr>

			<tr class="library-visibility gblazex">
				<th colspan="2">
					<h3><?php esc_html_e( 'Pulse (less tweakable)', 'mousewheel-smooth-scroll' ) ?><br><?php esc_html_e( 'ratio of "tail" to "acceleration"', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_35">pulseAlgorithm:</label> 
				</th>
				<td>
					<input type="hidden" name="general[pulseAlgorithm]" value="0">
					<input type="checkbox" name="general[pulseAlgorithm]" value="1" <?php checked( $this->settings['general']['pulseAlgorithm'] ) ?> id="q_field_35">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> on</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_4">pulseScale:</label> 
				</th>
				<td>
					<input type="number" name="general[pulseScale]" placeholder="4" value="<?php echo esc_attr( $this->settings['general']['pulseScale'] ) ?>" id="q_field_4">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 4</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_5">pulseNormalize:</label> 
				</th>
				<td>
					<input type="number" name="general[pulseNormalize]" placeholder="1" value="<?php echo esc_attr( $this->settings['general']['pulseNormalize'] ) ?>" id="q_field_5">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 1</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th colspan="2">
					<h3><?php esc_html_e( 'Acceleration', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_6">accelerationDelta:</label> 
				</th>
				<td>
					<input type="number" name="general[accelerationDelta]" placeholder="50" value="<?php echo esc_attr( $this->settings['general']['accelerationDelta'] ) ?>" id="q_field_6">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 50</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_7">accelerationMax:</label> 
				</th>
				<td>
					<input type="number" name="general[accelerationMax]" placeholder="3" value="<?php echo esc_attr( $this->settings['general']['accelerationMax'] ) ?>" id="q_field_7">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 3</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th colspan="2">
					<h3><?php esc_html_e( 'Keyboard Settings', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_75">keyboardSupport:</label> 
				</th>
				<td>
					<input type="hidden" name="general[keyboardSupport]" value="0">
					<input type="checkbox" name="general[keyboardSupport]" value="1" <?php checked( $this->settings['general']['keyboardSupport'] ) ?> id="q_field_75">
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> on</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_8">arrowScroll:</label> 
				</th>
				<td>
					<input type="number" name="general[arrowScroll]" placeholder="50" value="<?php echo esc_attr( $this->settings['general']['arrowScroll'] ) ?>" id="q_field_8">
					[px]&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> 50</small>
				</td>
			</tr>
			<tr class="library-visibility gblazex">
				<th colspan="2">
					<h3><?php esc_html_e( 'Other', 'mousewheel-smooth-scroll' ) ?></h3>
				</th>
			</tr>
			<tr class="library-visibility gblazex">
				<th>
					<label for="q_field_11">allowedBrowsers:</label> 
				</th>
				<td>
					<select name="general[allowedBrowsers][]" id="q_field_11" multiple="multiple" style="height:150px">
						<?php foreach([
							'Mobile' => 'mobile browsers',
							'IEWin7' => 'IEWin7',
							'Edge' => 'Edge (only old versions, new ones belong to Chrome)',
							'Chrome' => 'Chrome',
							'Safari' => 'Safari',
							'Firefox' => 'Firefox',
							'other' => 'all other browsers',
						] as $key => $value ){
							echo '<option value="' . esc_attr( $key ) . '"' . selected( in_array( $key, $this->settings['general']['allowedBrowsers'], true ), true, false ) . '>' . esc_html( $value ) . '</option>';
						} ?>
					</select>
					&emsp;<small class="default"><?php esc_html_e( 'default:', 'mousewheel-smooth-scroll' ) ?> IEWin7, Chrome, Safari</small>
				</td>
			</tr>
		</table>
		<p class="submit"><input type="submit" class="button button-primary button-large" value="<?php esc_attr_e( 'Save', 'mousewheel-smooth-scroll' ) ?>"></p>
		<style>.library-visibility{display:none}</style>
		<style id="library-visibility-css">.library-visibility.<?php echo esc_attr( $this->settings['js_library'] ) ?>{display:table-row}</style>
		<script>
		(function(){
			const library = document.querySelector('select[name=js_library]');
			const easing = document.querySelector('#lenis_4');
			const css = document.querySelector('#library-visibility-css');

			// wrong function would stop smooth scrolling on the website
			function isEasingValid(){
				try{
					const fn = new Function( 'return x=>' + easing.value.trim().replace( /;+$/, '' ) )();
					return [ 0, 0.5, 1 ].every( x => Number.isFinite( fn( x ) ) );
				}catch( e ){
					return e instanceof EvalError; // it can't be tested on this website
				}
			}

			function validate(){
				const isValid = library.value !== 'darkroomengineering' || ! easing.value.trim() || isEasingValid();
				easing.setCustomValidity( isValid ? '' : <?php echo wp_json_encode( __( 'This is not a valid easing function. Example: 1-Math.pow(1-x,3)', 'mousewheel-smooth-scroll' ) ) ?> );
			}

			library.addEventListener( 'change', () => {
				css.textContent = `.library-visibility.${ library.value }{display:table-row}`;
				validate();
			});
			easing.addEventListener( 'input', validate );
			validate();
		})();
		</script><?php
	}

	function plugin_info_options(){ ?>
		<div style="max-width:580px">
			<p><?php esc_html_e( 'This plugin is just a WordPress implementation of various JS smooth scroll library scripts.', 'mousewheel-smooth-scroll' ) ?></p>
			<ul>
				<li>1. <a href="https://github.com/gblazex/smoothscroll-for-websites" target="_blank" rel="noopener">SmoothScroll from gblazex</a></li>
				<li>2. <a href="https://github.com/darkroomengineering/lenis" target="_blank" rel="noopener">LENIS from darkroomengineering</a></li>
			</ul>
			<p><?php esc_html_e( 'You can find many answers or discussions in their GIT repositories.', 'mousewheel-smooth-scroll' ) ?></p>
		</div><?php
	}
}

$wpmss = new wpmss();