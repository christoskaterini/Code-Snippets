<?php
/**
 * Seasonal Effects Manager (FluentSnippets / Standalone Single-File Plugin)
 *
 * Description: Luxury, lightweight seasonal canvas & SVG effects (Christmas,
 *              New Year, Easter, Halloween/Autumn, Valentine's, Spring/Sakura,
 *              Summer, Minimal Rain) with realistic flying Santa sleigh arc,
 *              snow-dusted spruce trees & scalloped garland, crystalline
 *              snowflakes with color picker, per-effect animated accents,
 *              animated greeting banners, EU (DD/MM) yearly schedules,
 *              cache-safe client-side timezone checks, visual page/post
 *              selector with counts, admin preview, and JSON import/export.
 * Version:     2.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WSE_Seasonal_Effects' ) ) {

	final class WSE_Seasonal_Effects {

		const OPTION_KEY = 'wse_seasonal_effects_settings';
		const PAGE_SLUG  = 'wse-seasonal-effects';
		const NONCE_SAVE = 'wse_save_settings';
		const NONCE_ACT  = 'wse_action_settings';

		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
			add_action( 'admin_init', array( __CLASS__, 'handle_admin_actions' ) );
			add_action( 'wp_footer', array( __CLASS__, 'render_frontend' ), 99 );
		}

		/**
		 * Effect catalog metadata.
		 */
		public static function get_catalog() {
			return array(
				'christmas'  => array(
					'label'        => 'Christmas (Snow & Luxury Décor)',
					'emoji'        => '❄️',
					'description'  => 'Crystalline snowflakes, custom snow color, string lights, snow-dusted spruce trees, scalloped garland, and flying Santa sleigh arc.',
					'start'        => '12-01',
					'end'          => '12-27',
					'extra_label'  => 'Show twinkling top string lights',
					'extra_type'   => 'checkbox',
					'extra_def'    => 1,
					'accent_label' => '🎄 Snow-dusted Trees & Scalloped Garland',
					'flyby_label'  => '🎅 Flying Santa & Sleigh (curved center arc + stardust)',
					'banner_text'  => '❄️ Merry Christmas & Happy Holidays!',
					'banner_bg'    => '#0f3d26',
					'banner_color' => '#f8f0d8',
				),
				'newyear'    => array(
					'label'        => 'New Year (Confetti / Fireworks)',
					'emoji'        => '🎆',
					'description'  => 'Luxury champagne-gold confetti, fireworks bursts, golden comet arc, and shimmering corner sparkles.',
					'start'        => '12-28',
					'end'          => '01-06',
					'extra_label'  => 'Style',
					'extra_type'   => 'select',
					'extra_def'    => 'both',
					'extra_opts'   => array(
						'confetti'  => 'Confetti only',
						'fireworks' => 'Fireworks only',
						'both'      => 'Confetti + Fireworks',
					),
					'accent_label' => '✨ Champagne-gold corner sparkle bursts',
					'flyby_label'  => '☄️ Gliding golden shooting star (curved arc)',
					'banner_text'  => '🎆 Happy New Year! Wishing you joy & success.',
					'banner_bg'    => '#17153b',
					'banner_color' => '#f5d78e',
				),
				'valentines' => array(
					'label'        => "Valentine's Day (Hearts)",
					'emoji'        => '❤️',
					'description'  => 'Delicate rose-gold floating hearts with gliding winged heart accent and floral corners.',
					'start'        => '02-07',
					'end'          => '02-15',
					'extra_label'  => '',
					'extra_type'   => 'none',
					'extra_def'    => 0,
					'accent_label' => '🌹 Rose-gold corner flourish',
					'flyby_label'  => '💘 Gliding winged heart (curved center arc)',
					'banner_text'  => "❤️ Happy Valentine's Day!",
					'banner_bg'    => '#7f1d32',
					'banner_color' => '#fff1f2',
				),
				'spring'     => array(
					'label'        => 'Spring / Sakura (Blossoms)',
					'emoji'        => '🌸',
					'description'  => 'Drifting cherry blossom petals with graceful corner sakura branches and gliding butterfly.',
					'start'        => '03-20',
					'end'          => '04-10',
					'extra_label'  => '',
					'extra_type'   => 'none',
					'extra_def'    => 0,
					'accent_label' => '🌿 Corner sakura blossom branches',
					'flyby_label'  => '🦋 Gliding pastel butterfly (curved arc)',
					'banner_text'  => '🌸 Welcome Spring!',
					'banner_bg'    => '#701a45',
					'banner_color' => '#fce7f3',
				),
				'easter'     => array(
					'label'        => 'Easter (Petals & Pastel Eggs)',
					'emoji'        => '🥚',
					'description'  => 'Spring petals mixed with painted pastel Easter eggs, bottom floral garland, and gliding butterfly.',
					'start'        => '04-11',
					'end'          => '04-28',
					'extra_label'  => 'Include painted pastel eggs',
					'extra_type'   => 'checkbox',
					'extra_def'    => 1,
					'accent_label' => '🌷 Corner Easter floral & painted egg accents',
					'flyby_label'  => '🦋 Gliding golden-wing butterfly (curved arc)',
					'banner_text'  => '🥚 Happy Easter!',
					'banner_bg'    => '#312e81',
					'banner_color' => '#fef9c3',
				),
				'summer'     => array(
					'label'        => 'Summer (Fireflies & Glow)',
					'emoji'        => '✨',
					'description'  => 'Warm glowing fireflies, golden corner sun-shimmer, and graceful shooting star arc.',
					'start'        => '06-21',
					'end'          => '07-15',
					'extra_label'  => '',
					'extra_type'   => 'none',
					'extra_def'    => 0,
					'accent_label' => '🌟 Soft golden twilight corner glow',
					'flyby_label'  => '💫 Gliding golden meteor / star trail',
					'banner_text'  => '✨ Hello Summer!',
					'banner_bg'    => '#0c4a6e',
					'banner_color' => '#fef3c7',
				),
				'halloween'  => array(
					'label'        => 'Autumn / Halloween (Leaves & Moon)',
					'emoji'        => '🍂',
					'description'  => 'Realistic autumn maple leaves, subtle harvest moon corner glow, and swooping bats arc.',
					'start'        => '10-15',
					'end'          => '11-02',
					'extra_label'  => 'Include ambient background bats',
					'extra_type'   => 'checkbox',
					'extra_def'    => 1,
					'accent_label' => '🌕 Glowing crescent moon & autumn foliage corner',
					'flyby_label'  => '🦇 Swooping flock of silhouettes (curved arc)',
					'banner_text'  => '🎃 Happy Halloween & Cozy Autumn!',
					'banner_bg'    => '#3b1206',
					'banner_color' => '#fed7aa',
				),
				'rain'       => array(
					'label'        => 'Minimal Rain',
					'emoji'        => '🌧️',
					'description'  => 'Refined diagonal rain streaks with subtle ripple rings along the bottom edge.',
					'start'        => '11-03',
					'end'          => '11-15',
					'extra_label'  => '',
					'extra_type'   => 'none',
					'extra_def'    => 0,
					'accent_label' => '💧 Subtle bottom mist & ripple shimmer',
					'flyby_label'  => '☁️ Soft drifting mist cloud',
					'banner_text'  => '🌧️ Cozy days ahead.',
					'banner_bg'    => '#1e293b',
					'banner_color' => '#e2e8f0',
				),
			);
		}

		/**
		 * Default settings structure.
		 */
		public static function get_defaults() {
			$effects = array();
			foreach ( self::get_catalog() as $slug => $meta ) {
				$effects[ $slug ] = array(
					'enabled'         => in_array( $slug, array( 'christmas', 'newyear', 'easter' ), true ) ? 1 : 0,
					'start'           => $meta['start'],
					'end'             => $meta['end'],
					'intensity'       => 'medium',
					'particle_size'   => 1.0, // 0.5x – 2.0x canvas particle size
					'speed'           => 1.0,
					'opacity'         => 0.9,
					'mobile_enabled'        => 1,   // per-effect mobile toggle
					'mobile_scale'          => 0.7, // 0.3 – 1.2 scale on mobile (<768px)
					'mobile_density'        => 0.5, // 0.2 – 1.0 particle count on mobile
					'accent_mobile_enabled' => 1,   // show corner accents/garland on mobile
					'flyby_mobile_enabled'  => 1,   // show fly-by animation on mobile
					'extra'           => $meta['extra_def'],
					'snow_shape'      => 'mixed',   // circles | flakes | mixed (christmas)
					'snow_color'      => '#ffffff', // customizable snow color (christmas)
					'flying_santa'    => ( 'christmas' === $slug ) ? 1 : 0,
					'holiday_trees'   => ( 'christmas' === $slug ) ? 1 : 0,
					'enable_flyby'    => 1,
					'enable_accent'   => 1,
					'flyby_media'     => '', // Custom Lottie (.json) / GIF / WebP / PNG / SVG URL
					'flyby_size'      => ( 'christmas' === $slug ) ? 280 : 160, // px width
					'accent_media'    => '', // Custom Lottie (.json) / GIF / WebP / PNG / SVG URL
					'accent_size'     => 180, // px width
					'accent_position' => 'both_bottom', // both_bottom | left_bottom | right_bottom | top_corners | top_bar
					'banner_enabled'        => 0,
					'banner_mobile_enabled' => 1,
					'banner_side_margin'    => 16,
					'banner_text'           => $meta['banner_text'],
					'banner_link'     => '',
					'banner_position' => 'bottom',
					'banner_anim'     => 'slide_stay',
					'banner_duration' => 8,
					'banner_bg'       => $meta['banner_bg'],
					'banner_color'    => $meta['banner_color'],
				);
			}

			return array(
				'master_enabled'      => 0,
				'admin_only'          => 0,
				'hide_mobile'         => 0,
				'reduce_mobile'       => 1,
				'reduced_motion'      => 1,
				'dismiss_button'      => 1,
				'visibility_mode'     => 'all', // all | front | include
				'front_page_only'     => 0,
				'selected_ids'        => array(),
				'exclude_wc_checkout' => 1,
				'exclude_ids'         => '',
				'exclude_paths'       => "/checkout\n/cart\n/my-account",
				'z_index'             => 999990,
				'effects'             => $effects,
			);
		}

		/**
		 * Fetch merged settings (backward compatible with v1).
		 */
		public static function get_settings() {
			$defaults = self::get_defaults();
			$saved    = get_option( self::OPTION_KEY, array() );
			if ( ! is_array( $saved ) ) {
				return $defaults;
			}

			$merged = array_merge( $defaults, $saved );
			if ( ! isset( $saved['visibility_mode'] ) && ! empty( $saved['front_page_only'] ) ) {
				$merged['visibility_mode'] = 'front';
			}
			if ( ! is_array( $merged['selected_ids'] ) ) {
				$merged['selected_ids'] = array();
			}

			$merged['effects'] = array();
			foreach ( $defaults['effects'] as $slug => $def_effect ) {
				if ( isset( $saved['effects'][ $slug ] ) && is_array( $saved['effects'][ $slug ] ) ) {
					$merged['effects'][ $slug ] = array_merge( $def_effect, $saved['effects'][ $slug ] );
				} else {
					$merged['effects'][ $slug ] = $def_effect;
				}
			}

			return $merged;
		}

		/**
		 * Validate date input (accepts EU DD/MM, DD.MM, DD-MM, plus legacy MM-DD).
		 */
		private static function sanitize_date_eu_to_mmdd( $value, $fallback ) {
			$value = trim( (string) $value );
			if ( preg_match( '/^(0[1-9]|[12][0-9]|3[01])[\/\.](0[1-9]|1[0-2])$/', $value, $m ) ) {
				return $m[2] . '-' . $m[1];
			}
			if ( preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', $value ) ) {
				return $value;
			}
			if ( preg_match( '/^(0[1-9]|[12][0-9]|3[01])-(0[1-9]|1[0-2])$/', $value, $m ) ) {
				return $m[2] . '-' . $m[1];
			}
			return $fallback;
		}

		private static function mmdd_to_eu( $mmdd ) {
			if ( preg_match( '/^(\d{2})-(\d{2})$/', (string) $mmdd, $m ) ) {
				return $m[2] . '/' . $m[1];
			}
			return (string) $mmdd;
		}

		private static function sanitize_settings( $input ) {
			$defaults = self::get_defaults();
			$catalog  = self::get_catalog();

			$vis_mode = isset( $input['visibility_mode'] ) ? sanitize_key( $input['visibility_mode'] ) : 'all';
			if ( ! in_array( $vis_mode, array( 'all', 'front', 'include' ), true ) ) {
				$vis_mode = 'all';
			}

			$selected_ids = array();
			if ( isset( $input['selected_ids'] ) && is_array( $input['selected_ids'] ) ) {
				$selected_ids = array_values( array_unique( array_filter( array_map( 'intval', $input['selected_ids'] ) ) ) );
			}

			$clean = array(
				'master_enabled'      => ! empty( $input['master_enabled'] ) ? 1 : 0,
				'admin_only'          => ! empty( $input['admin_only'] ) ? 1 : 0,
				'hide_mobile'         => ! empty( $input['hide_mobile'] ) ? 1 : 0,
				'reduce_mobile'       => ! empty( $input['reduce_mobile'] ) ? 1 : 0,
				'reduced_motion'      => ! empty( $input['reduced_motion'] ) ? 1 : 0,
				'dismiss_button'      => ! empty( $input['dismiss_button'] ) ? 1 : 0,
				'visibility_mode'     => $vis_mode,
				'front_page_only'     => ( 'front' === $vis_mode ) ? 1 : 0,
				'selected_ids'        => $selected_ids,
				'exclude_wc_checkout' => ! empty( $input['exclude_wc_checkout'] ) ? 1 : 0,
				'exclude_ids'         => isset( $input['exclude_ids'] ) ? sanitize_text_field( wp_unslash( $input['exclude_ids'] ) ) : '',
				'exclude_paths'       => isset( $input['exclude_paths'] ) ? sanitize_textarea_field( wp_unslash( $input['exclude_paths'] ) ) : '',
				'z_index'             => isset( $input['z_index'] ) ? max( 1, min( 2147483647, intval( $input['z_index'] ) ) ) : 999990,
				'effects'             => array(),
			);

			$allowed_intensity = array( 'light', 'medium', 'festive' );
			$allowed_snow      = array( 'circles', 'flakes', 'mixed' );

			foreach ( $catalog as $slug => $meta ) {
				$def = $defaults['effects'][ $slug ];
				$raw = isset( $input['effects'][ $slug ] ) && is_array( $input['effects'][ $slug ] )
					? $input['effects'][ $slug ]
					: array();

				$intensity = isset( $raw['intensity'] ) ? sanitize_key( $raw['intensity'] ) : $def['intensity'];
				if ( ! in_array( $intensity, $allowed_intensity, true ) ) {
					$intensity = 'medium';
				}

				$particle_size  = isset( $raw['particle_size'] ) ? max( 0.5, min( 2.0, round( floatval( $raw['particle_size'] ), 2 ) ) ) : $def['particle_size'];
				$speed          = isset( $raw['speed'] ) ? max( 0.4, min( 2.0, round( floatval( $raw['speed'] ), 2 ) ) ) : $def['speed'];
				$opacity        = isset( $raw['opacity'] ) ? max( 0.2, min( 1.0, round( floatval( $raw['opacity'] ), 2 ) ) ) : $def['opacity'];
				$mobile_enabled        = ! empty( $raw['mobile_enabled'] ) ? 1 : 0;
				$mobile_scale          = isset( $raw['mobile_scale'] ) ? max( 0.3, min( 1.2, round( floatval( $raw['mobile_scale'] ), 2 ) ) ) : $def['mobile_scale'];
				$mobile_density        = isset( $raw['mobile_density'] ) ? max( 0.2, min( 1.0, round( floatval( $raw['mobile_density'] ), 2 ) ) ) : $def['mobile_density'];
				$accent_mobile_enabled = ! empty( $raw['accent_mobile_enabled'] ) ? 1 : 0;
				$flyby_mobile_enabled  = ! empty( $raw['flyby_mobile_enabled'] ) ? 1 : 0;

				$extra = $meta['extra_def'];
				if ( 'checkbox' === $meta['extra_type'] ) {
					$extra = ! empty( $raw['extra'] ) ? 1 : 0;
				} elseif ( 'select' === $meta['extra_type'] ) {
					$val   = isset( $raw['extra'] ) ? sanitize_key( $raw['extra'] ) : $meta['extra_def'];
					$extra = isset( $meta['extra_opts'][ $val ] ) ? $val : $meta['extra_def'];
				}

				$snow_shape = isset( $raw['snow_shape'] ) ? sanitize_key( $raw['snow_shape'] ) : 'mixed';
				if ( ! in_array( $snow_shape, $allowed_snow, true ) ) {
					$snow_shape = 'mixed';
				}
				$snow_color = isset( $raw['snow_color'] ) ? sanitize_hex_color( wp_unslash( $raw['snow_color'] ) ) : '#ffffff';

				$banner_pos = isset( $raw['banner_position'] ) ? sanitize_key( $raw['banner_position'] ) : 'bottom';
				if ( ! in_array( $banner_pos, array( 'top', 'bottom' ), true ) ) {
					$banner_pos = 'bottom';
				}
				$banner_anim = isset( $raw['banner_anim'] ) ? sanitize_key( $raw['banner_anim'] ) : 'slide_stay';
				if ( ! in_array( $banner_anim, array( 'slide_stay', 'slide_auto', 'static' ), true ) ) {
					$banner_anim = 'slide_stay';
				}
				$banner_duration = isset( $raw['banner_duration'] ) ? max( 3, min( 60, intval( $raw['banner_duration'] ) ) ) : 8;
				$banner_bg       = isset( $raw['banner_bg'] ) ? sanitize_hex_color( wp_unslash( $raw['banner_bg'] ) ) : '';
				$banner_color    = isset( $raw['banner_color'] ) ? sanitize_hex_color( wp_unslash( $raw['banner_color'] ) ) : '';

				$flyby_val  = ! empty( $raw['enable_flyby'] ) ? 1 : 0;
				$accent_val = ! empty( $raw['enable_accent'] ) ? 1 : 0;
				$accent_pos = isset( $raw['accent_position'] ) ? sanitize_key( $raw['accent_position'] ) : 'both_bottom';
				if ( ! in_array( $accent_pos, array( 'both_bottom', 'left_bottom', 'right_bottom', 'top_corners', 'top_bar' ), true ) ) {
					$accent_pos = 'both_bottom';
				}

				$clean['effects'][ $slug ] = array(
					'enabled'         => ! empty( $raw['enabled'] ) ? 1 : 0,
					'start'           => self::sanitize_date_eu_to_mmdd( isset( $raw['start'] ) ? wp_unslash( $raw['start'] ) : '', $def['start'] ),
					'end'             => self::sanitize_date_eu_to_mmdd( isset( $raw['end'] ) ? wp_unslash( $raw['end'] ) : '', $def['end'] ),
					'intensity'       => $intensity,
					'particle_size'   => $particle_size,
					'speed'           => $speed,
					'opacity'         => $opacity,
					'mobile_enabled'        => $mobile_enabled,
					'mobile_scale'          => $mobile_scale,
					'mobile_density'        => $mobile_density,
					'accent_mobile_enabled' => $accent_mobile_enabled,
					'flyby_mobile_enabled'  => $flyby_mobile_enabled,
					'extra'           => $extra,
					'snow_shape'      => $snow_shape,
					'snow_color'      => $snow_color ? $snow_color : '#ffffff',
					'flying_santa'    => ( 'christmas' === $slug ) ? $flyby_val : 0,
					'holiday_trees'   => ( 'christmas' === $slug ) ? $accent_val : 0,
					'enable_flyby'    => $flyby_val,
					'enable_accent'   => $accent_val,
					'flyby_media'     => isset( $raw['flyby_media'] ) ? esc_url_raw( wp_unslash( $raw['flyby_media'] ) ) : '',
					'flyby_size'      => isset( $raw['flyby_size'] ) ? max( 60, min( 700, intval( $raw['flyby_size'] ) ) ) : $def['flyby_size'],
					'accent_media'    => isset( $raw['accent_media'] ) ? esc_url_raw( wp_unslash( $raw['accent_media'] ) ) : '',
					'accent_size'     => isset( $raw['accent_size'] ) ? max( 60, min( 600, intval( $raw['accent_size'] ) ) ) : $def['accent_size'],
					'accent_position' => $accent_pos,
					'banner_enabled'        => ! empty( $raw['banner_enabled'] ) ? 1 : 0,
					'banner_mobile_enabled' => ! empty( $raw['banner_mobile_enabled'] ) ? 1 : 0,
					'banner_side_margin'    => isset( $raw['banner_side_margin'] ) ? max( 0, min( 64, intval( $raw['banner_side_margin'] ) ) ) : 16,
					'banner_text'           => isset( $raw['banner_text'] ) ? sanitize_text_field( wp_unslash( $raw['banner_text'] ) ) : $def['banner_text'],
					'banner_link'     => isset( $raw['banner_link'] ) ? esc_url_raw( wp_unslash( $raw['banner_link'] ) ) : '',
					'banner_position' => $banner_pos,
					'banner_anim'     => $banner_anim,
					'banner_duration' => $banner_duration,
					'banner_bg'       => $banner_bg ? $banner_bg : $def['banner_bg'],
					'banner_color'    => $banner_color ? $banner_color : $def['banner_color'],
				);
			}

			return $clean;
		}

		public static function register_admin_menu() {
			$hook = add_options_page(
				'Seasonal Effects',
				'Seasonal Effects',
				'manage_options',
				self::PAGE_SLUG,
				array( __CLASS__, 'render_admin_page' )
			);
			add_action( 'admin_enqueue_scripts', function( $current ) use ( $hook ) {
				if ( $current === $hook ) {
					wp_enqueue_media();
				}
			} );
		}

		public static function handle_admin_actions() {
			if ( ! is_admin() || ! isset( $_POST['wse_action'] ) ) {
				return;
			}
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$action = sanitize_key( wp_unslash( $_POST['wse_action'] ) );

			if ( 'save' === $action ) {
				check_admin_referer( self::NONCE_SAVE );
				$raw   = isset( $_POST['wse'] ) && is_array( $_POST['wse'] ) ? $_POST['wse'] : array();
				$clean = self::sanitize_settings( $raw );
				update_option( self::OPTION_KEY, $clean, true );
				self::redirect_with_notice( 'saved' );
			}

			if ( 'import' === $action ) {
				check_admin_referer( self::NONCE_ACT );
				$json = isset( $_POST['wse_import_json'] ) ? trim( wp_unslash( $_POST['wse_import_json'] ) ) : '';
				$data = json_decode( $json, true );
				if ( ! is_array( $data ) || ! isset( $data['effects'] ) ) {
					self::redirect_with_notice( 'import_error' );
				}
				update_option( self::OPTION_KEY, self::sanitize_settings( $data ), true );
				self::redirect_with_notice( 'imported' );
			}

			if ( 'reset' === $action ) {
				check_admin_referer( self::NONCE_ACT );
				update_option( self::OPTION_KEY, self::get_defaults(), true );
				self::redirect_with_notice( 'reset' );
			}

			if ( 'reset_effect' === $action ) {
				check_admin_referer( self::NONCE_ACT );
				$slug     = isset( $_POST['wse_effect_slug'] ) ? sanitize_key( wp_unslash( $_POST['wse_effect_slug'] ) ) : '';
				$defaults = self::get_defaults();
				if ( $slug && isset( $defaults['effects'][ $slug ] ) ) {
					$current                     = self::get_settings();
					$current['effects'][ $slug ] = $defaults['effects'][ $slug ];
					update_option( self::OPTION_KEY, $current, true );
					self::redirect_with_notice( 'effect_reset' );
				}
			}
		}

		private static function redirect_with_notice( $notice ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'       => self::PAGE_SLUG,
						'wse_notice' => $notice,
					),
					admin_url( 'options-general.php' )
				)
			);
			exit;
		}

		private static function get_site_timezone() {
			$tz = wp_timezone_string();
			if ( ! $tz || preg_match( '/^[+-]\d{2}:\d{2}$/', $tz ) ) {
				return 'UTC';
			}
			return $tz;
		}

		/**
		 * Render Settings → Seasonal Effects UI.
		 */
		public static function render_admin_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$settings = self::get_settings();
			$catalog  = self::get_catalog();
			$notice   = isset( $_GET['wse_notice'] ) ? sanitize_key( wp_unslash( $_GET['wse_notice'] ) ) : '';
			$export   = wp_json_encode( $settings, JSON_PRETTY_PRINT );
			$home_url = home_url( '/' );
			$tz_str   = wp_timezone_string();
			$today_eu = wp_date( 'd/m' );

			$pages = get_posts(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);
			$posts = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);
			$total_pages_count = wp_count_posts( 'page' )->publish;
			$total_posts_count = wp_count_posts( 'post' )->publish;
			$selected_ids      = array_map( 'intval', (array) $settings['selected_ids'] );
			$selected_count    = count( $selected_ids );
			$front_id          = (int) get_option( 'page_on_front' );
			?>
			<div class="wrap wse-wrap">
				<style>
					.wse-wrap { max-width: 1160px; }
					.wse-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 16px 0 18px; }
					.wse-header h1 { margin: 0; font-size: 24px; line-height: 1.2; }
					.wse-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; background: #e5e7eb; color: #374151; }
					.wse-badge.is-on { background: #dcfce7; color: #166534; }
					.wse-card { background: #fff; border: 1px solid #dcdcde; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
					.wse-card h2 { margin: 0 0 12px; font-size: 16px; border-bottom: 1px solid #f0f0f1; padding-bottom: 10px; }
					.wse-grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px 24px; }
					.wse-toggle { display: flex; align-items: flex-start; gap: 8px; font-weight: 500; cursor: pointer; }
					.wse-toggle input { margin-top: 2px; }
					.wse-help { display: block; color: #646970; font-size: 12px; font-weight: 400; margin-top: 2px; }
					.wse-effects-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(335px, 1fr)); gap: 14px; }
					.wse-effect { border: 1px solid #dcdcde; border-radius: 10px; padding: 14px 16px; background: #fff; transition: border-color .15s ease, box-shadow .15s ease; }
					.wse-effect.is-enabled { border-color: #2271b1; background: #fbfdff; box-shadow: 0 2px 8px rgba(34,113,177,.07); }
					.wse-effect-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
					.wse-effect-title { font-weight: 600; font-size: 14px; display: flex; align-items: center; gap: 6px; }
					.wse-effect-desc { color: #646970; font-size: 12px; margin: 0 0 12px; }
					.wse-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
					.wse-field label { display: block; font-size: 11px; font-weight: 600; color: #3c434a; margin-bottom: 3px; text-transform: uppercase; letter-spacing: .02em; }
					.wse-field input[type="text"],
					.wse-field input[type="number"],
					.wse-field select { width: 100%; }
					.wse-field input[type="range"] { width: 100%; vertical-align: middle; }
					.wse-val { float: right; font-weight: 400; color: #646970; text-transform: none; }
					.wse-accent-box { margin: 8px 0; display: flex; flex-direction: column; gap: 6px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 8px 10px; }
					.wse-effect-foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; border-top: 1px solid #f0f0f1; padding-top: 10px; margin-top: 8px; font-size: 12px; }
					.wse-save-bar { position: sticky; bottom: 0; background: #fff; border: 1px solid #dcdcde; border-radius: 10px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: 0 -2px 12px rgba(0,0,0,.06); z-index: 20; margin-top: 12px; }
					.wse-textarea { width: 100%; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
					.wse-inline-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 12px; }
					.wse-vis-box { margin-top: 14px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #f8fafc; }
					.wse-vis-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
					.wse-vis-pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; font-size: 12px; font-weight: 600; cursor: pointer; }
					.wse-vis-pill input { margin: 0; }
					.wse-picker-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 10px; }
					.wse-picker-list { max-height: 210px; overflow-y: auto; background: #fff; border: 1px solid #dcdcde; border-radius: 6px; padding: 6px 8px; }
					.wse-picker-item { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding: 4px 2px; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
					.wse-picker-item:last-child { border-bottom: 0; }
					.wse-id-tag { color: #64748b; font-size: 11px; font-family: monospace; white-space: nowrap; }
					.wse-timeline { margin: 4px 0 16px; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; background: #f8fafc; }
					.wse-tl-months { display: grid; grid-template-columns: 140px repeat(12, 1fr); font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; margin-bottom: 6px; padding-bottom: 4px; border-bottom: 1px solid #e2e8f0; }
					.wse-tl-months span { text-align: center; }
					.wse-tl-months span:first-child { text-align: left; }
					.wse-tl-row { display: grid; grid-template-columns: 140px 1fr; align-items: center; gap: 8px; padding: 3px 4px; border-radius: 5px; cursor: pointer; font-size: 12px; }
					.wse-tl-row:hover { background: #e2e8f0; }
					.wse-tl-row.is-active { background: #e0f2fe; font-weight: 600; }
					.wse-tl-row.is-off { opacity: .48; }
					.wse-tl-track { position: relative; height: 10px; background: #e2e8f0; border-radius: 999px; overflow: hidden; }
					.wse-tl-bar { position: absolute; top: 0; bottom: 0; background: #2271b1; border-radius: 999px; }
					.wse-tl-row.is-today .wse-tl-bar { background: #16a34a; }
					.wse-tl-today { position: absolute; top: -1px; bottom: -1px; width: 2px; background: #dc2626; z-index: 2; }
					.wse-tabs { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; margin-bottom: 14px; }
					.wse-tab { border: 1px solid #dcdcde; background: #fff; border-radius: 8px; padding: 9px 11px; text-align: left; cursor: pointer; transition: all .14s ease; display: flex; flex-direction: column; gap: 3px; }
					.wse-tab:hover { border-color: #2271b1; background: #f8fbff; }
					.wse-tab.is-active { border-color: #2271b1; background: #eff6ff; box-shadow: 0 0 0 1px #2271b1 inset; }
					.wse-tab-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; font-weight: 600; font-size: 12.5px; color: #1d2327; }
					.wse-tab-dot { width: 8px; height: 8px; border-radius: 50%; background: #cbd5e1; flex-shrink: 0; }
					.wse-tab.is-on .wse-tab-dot { background: #16a34a; }
					.wse-tab-dates { font-size: 11px; color: #64748b; }
					.wse-tab-today { font-size: 10px; font-weight: 700; color: #166534; background: #dcfce7; padding: 1px 6px; border-radius: 999px; align-self: flex-start; }
					.wse-editor { display: none; border: 1px solid #dcdcde; border-radius: 10px; padding: 16px 18px; background: #fff; }
					.wse-editor.is-active { display: block; }
					.wse-editor.is-enabled { border-color: #2271b1; background: #fbfdff; }
					.wse-sec { border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; background: #fff; margin-bottom: 12px; }
					.wse-sec-title { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #475569; margin: 0 0 10px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
					.wse-grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
					.wse-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
					.wse-pill-note { font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 999px; background: #f1f5f9; color: #475569; text-transform: none; letter-spacing: 0; }
					.wse-pill-note.is-wrap { background: #fef3c7; color: #92400e; }
					.wse-pill-note.is-live { background: #dcfce7; color: #166534; }
					.wse-preset-btn { font-size: 11px !important; padding: 0 8px !important; min-height: 24px !important; line-height: 22px !important; }
					@media (max-width: 900px) { .wse-grid-4 { grid-template-columns: 1fr 1fr; } .wse-grid-3 { grid-template-columns: 1fr; } }
					@media (max-width: 780px) { .wse-inline-fields, .wse-picker-cols, .wse-grid-4 { grid-template-columns: 1fr; } .wse-timeline { display: none; } }
				</style>

				<div class="wse-header">
					<div>
						<h1>Seasonal Effects <span style="font-size:13px;font-weight:500;color:#646970;">v2.0</span></h1>
						<span class="wse-help">Site timezone: <strong><?php echo esc_html( $tz_str ); ?></strong> &bull; Today: <strong><?php echo esc_html( $today_eu ); ?></strong> (DD/MM) &bull; Cache-safe client-side scheduling</span>
					</div>
					<div>
						<?php if ( ! empty( $settings['master_enabled'] ) ) : ?>
							<span class="wse-badge is-on">● Active (<?php echo ! empty( $settings['admin_only'] ) ? 'Admin Preview Only' : 'Scheduled'; ?>)</span>
						<?php else : ?>
							<span class="wse-badge">○ Disabled (0 bytes on frontend)</span>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( 'saved' === $notice ) : ?>
					<div class="notice notice-success is-dismissible"><p>Seasonal effects settings saved.</p></div>
				<?php elseif ( 'imported' === $notice ) : ?>
					<div class="notice notice-success is-dismissible"><p>Settings imported successfully.</p></div>
				<?php elseif ( 'import_error' === $notice ) : ?>
					<div class="notice notice-error is-dismissible"><p>Invalid JSON. Please paste a valid export from Seasonal Effects.</p></div>
				<?php elseif ( 'reset' === $notice ) : ?>
					<div class="notice notice-warning is-dismissible"><p>Settings have been reset to defaults.</p></div>
				<?php elseif ( 'effect_reset' === $notice ) : ?>
					<div class="notice notice-success is-dismissible"><p>Selected effect was reset to its default settings.</p></div>
				<?php endif; ?>

				<form method="post" action="">
					<?php wp_nonce_field( self::NONCE_SAVE ); ?>
					<input type="hidden" name="wse_action" value="save" />

					<div class="wse-card">
						<h2>General &amp; Display Controls</h2>
						<div class="wse-grid-2">
							<label class="wse-toggle">
								<input type="checkbox" name="wse[master_enabled]" value="1" <?php checked( $settings['master_enabled'], 1 ); ?> />
								<span>Enable Seasonal Effects (Master Switch)
									<span class="wse-help">When off, nothing is loaded on the frontend (0 bytes).</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[admin_only]" value="1" <?php checked( $settings['admin_only'], 1 ); ?> />
								<span>Admin-only Test Mode
									<span class="wse-help">Only logged-in administrators see effects (ignores dates).</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[hide_mobile]" value="1" <?php checked( $settings['hide_mobile'], 1 ); ?> />
								<span>Hide on mobile devices (&lt; 768px)
									<span class="wse-help">Completely disables effects on phones.</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[reduce_mobile]" value="1" <?php checked( $settings['reduce_mobile'], 1 ); ?> />
								<span>Reduce particles by 50% on mobile
									<span class="wse-help">Saves battery when mobile is enabled.</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[reduced_motion]" value="1" <?php checked( $settings['reduced_motion'], 1 ); ?> />
								<span>Respect prefers-reduced-motion
									<span class="wse-help">Automatically pauses animations for accessibility.</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[dismiss_button]" value="1" <?php checked( $settings['dismiss_button'], 1 ); ?> />
								<span>Show discreet visitor dismiss button
									<span class="wse-help">Tiny pill in bottom-right corner (saved for 24h).</span>
								</span>
							</label>

							<label class="wse-toggle">
								<input type="checkbox" name="wse[exclude_wc_checkout]" value="1" <?php checked( $settings['exclude_wc_checkout'], 1 ); ?> />
								<span>Exclude WooCommerce Cart &amp; Checkout
									<span class="wse-help">Keeps purchase flow distraction-free.</span>
								</span>
							</label>
						</div>

						<div class="wse-vis-box">
							<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
								<strong style="font-size:13px;">Page &amp; Post Visibility</strong>
								<span class="wse-badge" style="background:#e0f2fe;color:#0369a1;">
									Pages: <?php echo intval( $total_pages_count ); ?> &bull; Posts: <?php echo intval( $total_posts_count ); ?> &bull; Selected: <span id="wse-sel-count"><?php echo intval( $selected_count ); ?></span>
								</span>
							</div>
							<div class="wse-vis-tabs">
								<label class="wse-vis-pill">
									<input type="radio" name="wse[visibility_mode]" value="all" <?php checked( $settings['visibility_mode'], 'all' ); ?> onchange="document.getElementById('wse-include-picker').style.display='none'" />
									Entire Site (<?php echo intval( $total_pages_count + $total_posts_count ); ?> published)
								</label>
								<label class="wse-vis-pill">
									<input type="radio" name="wse[visibility_mode]" value="front" <?php checked( $settings['visibility_mode'], 'front' ); ?> onchange="document.getElementById('wse-include-picker').style.display='none'" />
									Front Page Only <?php echo $front_id ? '(#' . intval( $front_id ) . ')' : ''; ?>
								</label>
								<label class="wse-vis-pill">
									<input type="radio" name="wse[visibility_mode]" value="include" <?php checked( $settings['visibility_mode'], 'include' ); ?> onchange="document.getElementById('wse-include-picker').style.display='block'" />
									Selected Pages / Posts Only
								</label>
							</div>

							<div id="wse-include-picker" style="display:<?php echo ( 'include' === $settings['visibility_mode'] ) ? 'block' : 'none'; ?>;">
								<input type="text" id="wse-picker-search" placeholder="Filter pages/posts by title or ID..." style="width:100%;max-width:360px;" oninput="wseFilterPicker(this.value)" />
								<div class="wse-picker-cols">
									<div>
										<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;margin-bottom:4px;">Pages (<?php echo intval( count( $pages ) ); ?>)</div>
										<div class="wse-picker-list">
											<?php foreach ( $pages as $p ) : ?>
												<label class="wse-picker-item" data-wse-title="<?php echo esc_attr( strtolower( $p->post_title . ' ' . $p->ID ) ); ?>">
													<span style="display:flex;align-items:center;gap:6px;">
														<input type="checkbox" class="wse-sel-cb" name="wse[selected_ids][]" value="<?php echo intval( $p->ID ); ?>" <?php checked( in_array( (int) $p->ID, $selected_ids, true ) ); ?> onchange="wseUpdateSelCount()" />
														<span><?php echo esc_html( $p->post_title ? $p->post_title : '(Untitled)' ); ?><?php echo ( (int) $p->ID === $front_id ) ? ' <em>(Front)</em>' : ''; ?></span>
													</span>
													<span class="wse-id-tag">#<?php echo intval( $p->ID ); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
									<div>
										<div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#475569;margin-bottom:4px;">Posts (<?php echo intval( count( $posts ) ); ?>)</div>
										<div class="wse-picker-list">
											<?php foreach ( $posts as $p ) : ?>
												<label class="wse-picker-item" data-wse-title="<?php echo esc_attr( strtolower( $p->post_title . ' ' . $p->ID ) ); ?>">
													<span style="display:flex;align-items:center;gap:6px;">
														<input type="checkbox" class="wse-sel-cb" name="wse[selected_ids][]" value="<?php echo intval( $p->ID ); ?>" <?php checked( in_array( (int) $p->ID, $selected_ids, true ) ); ?> onchange="wseUpdateSelCount()" />
														<span><?php echo esc_html( $p->post_title ? $p->post_title : '(Untitled)' ); ?></span>
													</span>
													<span class="wse-id-tag">#<?php echo intval( $p->ID ); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
								</div>
							</div>

							<div class="wse-inline-fields">
								<div class="wse-field">
									<label for="wse_exclude_ids">Exclude Post / Page IDs (comma-separated)</label>
									<input id="wse_exclude_ids" type="text" name="wse[exclude_ids]" value="<?php echo esc_attr( $settings['exclude_ids'] ); ?>" placeholder="e.g. 12, 45, 108" />
								</div>
								<div class="wse-field">
									<label for="wse_z_index">Overlay z-index</label>
									<input id="wse_z_index" type="number" name="wse[z_index]" value="<?php echo esc_attr( $settings['z_index'] ); ?>" min="1" max="2147483647" />
								</div>
							</div>
							<div class="wse-field" style="margin-top: 10px;">
								<label for="wse_exclude_paths">Exclude URL Paths (one per line, prefix match)</label>
								<textarea id="wse_exclude_paths" class="wse-textarea" rows="2" name="wse[exclude_paths]" placeholder="/checkout&#10;/landing-page"><?php echo esc_textarea( $settings['exclude_paths'] ); ?></textarea>
							</div>
						</div>
					</div>

					<div class="wse-card">
						<h2>Effects &amp; Yearly Schedules <span style="font-weight:400;font-size:12px;color:#646970;">(Greek/EU dates DD/MM &bull; wraps cleanly across New Year, e.g. 28/12 → 06/01)</span></h2>
						<?php
						$day_pct = function ( $mmdd ) {
							if ( ! preg_match( '/^(\d{2})-(\d{2})$/', (string) $mmdd, $m ) ) {
								return 0;
							}
							$month_days = array( 0, 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
							$mo = (int) $m[1];
							$dy = (int) $m[2];
							$doy = $dy;
							for ( $i = 1; $i < $mo; $i++ ) {
								$doy += $month_days[ $i ];
							}
							return max( 0, min( 100, round( ( ( $doy - 1 ) / 365 ) * 100, 2 ) ) );
						};
						$today_mmdd = wp_date( 'm-d' );
						$today_pct  = $day_pct( $today_mmdd );
						$first_slug = array_key_first( $catalog );
						foreach ( $catalog as $s_key => $_meta ) {
							$e_tmp = $settings['effects'][ $s_key ];
							if ( ! empty( $e_tmp['enabled'] ) ) {
								$in_now = ( $e_tmp['start'] <= $e_tmp['end'] )
									? ( $today_mmdd >= $e_tmp['start'] && $today_mmdd <= $e_tmp['end'] )
									: ( $today_mmdd >= $e_tmp['start'] || $today_mmdd <= $e_tmp['end'] );
								if ( $in_now ) {
									$first_slug = $s_key;
									break;
								}
							}
						}
						?>

						<div class="wse-timeline" aria-label="Yearly schedule overview">
							<div class="wse-tl-months">
								<span>Schedule</span>
								<?php foreach ( array( 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec' ) as $mn ) : ?>
									<span><?php echo esc_html( $mn ); ?></span>
								<?php endforeach; ?>
							</div>
							<?php foreach ( $catalog as $slug => $meta ) :
								$eff    = $settings['effects'][ $slug ];
								$s_pct  = $day_pct( $eff['start'] );
								$e_pct  = $day_pct( $eff['end'] );
								$wraps  = ( $eff['start'] > $eff['end'] );
								$is_now = ! empty( $eff['enabled'] ) && ( $wraps ? ( $today_mmdd >= $eff['start'] || $today_mmdd <= $eff['end'] ) : ( $today_mmdd >= $eff['start'] && $today_mmdd <= $eff['end'] ) );
								$short  = trim( preg_replace( '/\s*\(.*?\)\s*/', '', $meta['label'] ) );
							?>
								<div class="wse-tl-row <?php echo empty( $eff['enabled'] ) ? 'is-off' : ''; ?> <?php echo $is_now ? 'is-today' : ''; ?> <?php echo ( $slug === $first_slug ) ? 'is-active' : ''; ?>" data-wse-select="<?php echo esc_attr( $slug ); ?>" onclick="wseSelectEffect('<?php echo esc_js( $slug ); ?>')">
									<span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html( $meta['emoji'] . ' ' . $short ); ?></span>
									<div class="wse-tl-track">
										<?php if ( $wraps ) : ?>
											<span class="wse-tl-bar" style="left:<?php echo esc_attr( $s_pct ); ?>%;right:0;"></span>
											<span class="wse-tl-bar" style="left:0;width:<?php echo esc_attr( max( 2, $e_pct ) ); ?>%;"></span>
										<?php else : ?>
											<span class="wse-tl-bar" style="left:<?php echo esc_attr( $s_pct ); ?>%;width:<?php echo esc_attr( max( 2, $e_pct - $s_pct ) ); ?>%;"></span>
										<?php endif; ?>
										<span class="wse-tl-today" style="left:<?php echo esc_attr( $today_pct ); ?>%;" title="Today: <?php echo esc_attr( $today_eu ); ?>"></span>
									</div>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="wse-tabs" role="tablist">
							<?php foreach ( $catalog as $slug => $meta ) :
								$eff    = $settings['effects'][ $slug ];
								$wraps  = ( $eff['start'] > $eff['end'] );
								$is_now = ! empty( $eff['enabled'] ) && ( $wraps ? ( $today_mmdd >= $eff['start'] || $today_mmdd <= $eff['end'] ) : ( $today_mmdd >= $eff['start'] && $today_mmdd <= $eff['end'] ) );
								$short  = trim( preg_replace( '/\s*\(.*?\)\s*/', '', $meta['label'] ) );
							?>
								<button type="button" role="tab" class="wse-tab <?php echo ! empty( $eff['enabled'] ) ? 'is-on' : ''; ?> <?php echo ( $slug === $first_slug ) ? 'is-active' : ''; ?>" data-wse-tab="<?php echo esc_attr( $slug ); ?>" onclick="wseSelectEffect('<?php echo esc_js( $slug ); ?>')">
									<span class="wse-tab-top">
										<span><?php echo esc_html( $meta['emoji'] . ' ' . $short ); ?></span>
										<span class="wse-tab-dot" title="<?php echo ! empty( $eff['enabled'] ) ? 'Enabled' : 'Disabled'; ?>"></span>
									</span>
									<span class="wse-tab-dates"><?php echo esc_html( self::mmdd_to_eu( $eff['start'] ) . ' → ' . self::mmdd_to_eu( $eff['end'] ) ); ?></span>
									<?php if ( $is_now ) : ?>
										<span class="wse-tab-today">Active today</span>
									<?php endif; ?>
								</button>
							<?php endforeach; ?>
						</div>

						<div id="wse-editors">
							<?php foreach ( $catalog as $slug => $meta ) :
								$eff         = $settings['effects'][ $slug ];
								$preview_url = add_query_arg( 'wse_preview', $slug, $home_url );
								$wraps       = ( $eff['start'] > $eff['end'] );
								$is_now      = ! empty( $eff['enabled'] ) && ( $wraps ? ( $today_mmdd >= $eff['start'] || $today_mmdd <= $eff['end'] ) : ( $today_mmdd >= $eff['start'] && $today_mmdd <= $eff['end'] ) );
								$p_size      = isset( $eff['particle_size'] ) ? (float) $eff['particle_size'] : 1.0;
								$m_enabled   = ! isset( $eff['mobile_enabled'] ) || ! empty( $eff['mobile_enabled'] );
								$m_scale     = isset( $eff['mobile_scale'] ) ? (float) $eff['mobile_scale'] : 0.7;
								$m_density   = isset( $eff['mobile_density'] ) ? (float) $eff['mobile_density'] : 0.5;
								$m_accent    = ! isset( $eff['accent_mobile_enabled'] ) || ! empty( $eff['accent_mobile_enabled'] );
								$m_flyby     = ! isset( $eff['flyby_mobile_enabled'] ) || ! empty( $eff['flyby_mobile_enabled'] );
								?>
								<div class="wse-editor <?php echo ! empty( $eff['enabled'] ) ? 'is-enabled' : ''; ?> <?php echo ( $slug === $first_slug ) ? 'is-active' : ''; ?>" data-wse-card="<?php echo esc_attr( $slug ); ?>">
									<div class="wse-effect-head" style="margin-bottom:4px;">
										<div class="wse-effect-title" style="font-size:16px;">
											<span><?php echo esc_html( $meta['emoji'] ); ?></span>
											<span><?php echo esc_html( $meta['label'] ); ?></span>
											<?php if ( $is_now ) : ?>
												<span class="wse-pill-note is-live">Active today</span>
											<?php endif; ?>
										</div>
										<label style="white-space:nowrap;font-size:13px;font-weight:600;display:flex;align-items:center;gap:6px;">
											<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][enabled]" value="1" <?php checked( $eff['enabled'], 1 ); ?> onchange="wseToggleCardOn('<?php echo esc_js( $slug ); ?>', this.checked)" />
											Enabled
										</label>
									</div>
									<p class="wse-effect-desc"><?php echo esc_html( $meta['description'] ); ?></p>

									<!-- 1. Schedule -->
									<div class="wse-sec">
										<div class="wse-sec-title">
											<span>1. Yearly Schedule (DD/MM)</span>
											<span style="display:flex;gap:6px;align-items:center;">
												<?php if ( $wraps ) : ?>
													<span class="wse-pill-note is-wrap">Wraps across New Year</span>
												<?php endif; ?>
												<button type="button" class="button wse-preset-btn" onclick="wseSetPresetDates('<?php echo esc_js( $slug ); ?>','01/01','31/12')">All year</button>
												<button type="button" class="button wse-preset-btn" onclick="wseSetDefaultDates('<?php echo esc_js( $slug ); ?>','<?php echo esc_js( self::mmdd_to_eu( $meta['start'] ) ); ?>','<?php echo esc_js( self::mmdd_to_eu( $meta['end'] ) ); ?>')">Default</button>
											</span>
										</div>
										<div class="wse-grid-3" style="align-items:end;">
											<div class="wse-field">
												<label>Start Date (DD/MM)</label>
												<input type="text" id="wse_start_<?php echo esc_attr( $slug ); ?>" name="wse[effects][<?php echo esc_attr( $slug ); ?>][start]" value="<?php echo esc_attr( self::mmdd_to_eu( $eff['start'] ) ); ?>" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])" placeholder="01/12" />
											</div>
											<div class="wse-field">
												<label>End Date (DD/MM)</label>
												<input type="text" id="wse_end_<?php echo esc_attr( $slug ); ?>" name="wse[effects][<?php echo esc_attr( $slug ); ?>][end]" value="<?php echo esc_attr( self::mmdd_to_eu( $eff['end'] ) ); ?>" pattern="(0[1-9]|[12][0-9]|3[01])/(0[1-9]|1[0-2])" placeholder="27/12" />
											</div>
											<div class="wse-field">
												<span class="wse-help" style="margin:0;padding-bottom:6px;">Example: <code>28/12</code> → <code>06/01</code> automatically spans New Year.</span>
											</div>
										</div>
									</div>

									<!-- 2. Look & Particles -->
									<div class="wse-sec">
										<div class="wse-sec-title"><span>2. Look &amp; Particles</span></div>
										<div class="wse-grid-4">
											<div class="wse-field">
												<label>Intensity</label>
												<select name="wse[effects][<?php echo esc_attr( $slug ); ?>][intensity]">
													<option value="light" <?php selected( $eff['intensity'], 'light' ); ?>>Light (Subtle)</option>
													<option value="medium" <?php selected( $eff['intensity'], 'medium' ); ?>>Medium (Balanced)</option>
													<option value="festive" <?php selected( $eff['intensity'], 'festive' ); ?>>Festive (Lively)</option>
												</select>
											</div>
											<div class="wse-field">
												<label>Particle Size <span class="wse-val" id="wse_ps_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( number_format( $p_size, 1 ) ); ?>x</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][particle_size]" min="0.5" max="2.0" step="0.1" value="<?php echo esc_attr( $p_size ); ?>" oninput="document.getElementById('wse_ps_<?php echo esc_attr( $slug ); ?>').textContent = parseFloat(this.value).toFixed(1) + 'x'" />
											</div>
											<div class="wse-field">
												<label>Speed <span class="wse-val" id="wse_spd_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( number_format( (float) $eff['speed'], 1 ) ); ?>x</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][speed]" min="0.4" max="2.0" step="0.1" value="<?php echo esc_attr( $eff['speed'] ); ?>" oninput="document.getElementById('wse_spd_<?php echo esc_attr( $slug ); ?>').textContent = parseFloat(this.value).toFixed(1) + 'x'" />
											</div>
											<div class="wse-field">
												<label>Opacity <span class="wse-val" id="wse_op_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( round( (float) $eff['opacity'] * 100 ) ); ?>%</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][opacity]" min="0.2" max="1.0" step="0.05" value="<?php echo esc_attr( $eff['opacity'] ); ?>" oninput="document.getElementById('wse_op_<?php echo esc_attr( $slug ); ?>').textContent = Math.round(parseFloat(this.value)*100) + '%'" />
											</div>
										</div>
										<div class="wse-grid-3" style="margin-top:10px;align-items:end;">
											<div class="wse-field">
												<?php if ( 'checkbox' === $meta['extra_type'] ) : ?>
													<label class="wse-toggle" style="text-transform:none;font-size:12px;font-weight:500;margin-top:6px;">
														<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][extra]" value="1" <?php checked( $eff['extra'], 1 ); ?> />
														<span><?php echo esc_html( $meta['extra_label'] ); ?></span>
													</label>
												<?php elseif ( 'select' === $meta['extra_type'] ) : ?>
													<label><?php echo esc_html( $meta['extra_label'] ); ?></label>
													<select name="wse[effects][<?php echo esc_attr( $slug ); ?>][extra]">
														<?php foreach ( $meta['extra_opts'] as $opt_val => $opt_label ) : ?>
															<option value="<?php echo esc_attr( $opt_val ); ?>" <?php selected( $eff['extra'], $opt_val ); ?>><?php echo esc_html( $opt_label ); ?></option>
														<?php endforeach; ?>
													</select>
												<?php endif; ?>
											</div>
											<?php if ( 'christmas' === $slug ) : ?>
												<div class="wse-field">
													<label>Snow Style</label>
													<select name="wse[effects][christmas][snow_shape]">
														<option value="mixed" <?php selected( $eff['snow_shape'], 'mixed' ); ?>>Mixed (Flakes + Soft Dots)</option>
														<option value="flakes" <?php selected( $eff['snow_shape'], 'flakes' ); ?>>Detailed Snowflakes (6-point)</option>
														<option value="circles" <?php selected( $eff['snow_shape'], 'circles' ); ?>>Classic Soft Snow</option>
													</select>
												</div>
												<div class="wse-field">
													<label>Snow Color</label>
													<input type="color" name="wse[effects][christmas][snow_color]" value="<?php echo esc_attr( $eff['snow_color'] ); ?>" style="width:100%;height:30px;padding:1px;" />
												</div>
											<?php endif; ?>
										</div>
									</div>

									<!-- 3. Mobile & Size Control -->
									<div class="wse-sec">
										<div class="wse-sec-title">
											<span>3. Mobile &amp; Size Control</span>
											<label style="font-size:12px;font-weight:600;text-transform:none;letter-spacing:0;display:flex;align-items:center;gap:6px;color:#1d2327;">
												<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][mobile_enabled]" value="1" <?php checked( $m_enabled, true ); ?> />
												Show on mobile (&lt; 768px)
											</label>
										</div>
										<div class="wse-grid-4">
											<div class="wse-field">
												<label>Mobile Scale <span class="wse-val" id="wse_ms_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( round( $m_scale * 100 ) ); ?>%</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][mobile_scale]" min="0.3" max="1.2" step="0.05" value="<?php echo esc_attr( $m_scale ); ?>" oninput="document.getElementById('wse_ms_<?php echo esc_attr( $slug ); ?>').textContent = Math.round(parseFloat(this.value)*100) + '%'" />
											</div>
											<div class="wse-field">
												<label>Mobile Density <span class="wse-val" id="wse_md_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( round( $m_density * 100 ) ); ?>%</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][mobile_density]" min="0.2" max="1.0" step="0.1" value="<?php echo esc_attr( $m_density ); ?>" oninput="document.getElementById('wse_md_<?php echo esc_attr( $slug ); ?>').textContent = Math.round(parseFloat(this.value)*100) + '%'" />
											</div>
											<div class="wse-field">
												<label>Fly-By Width <span class="wse-val" id="wse_fw_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( intval( $eff['flyby_size'] ) ); ?>px</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][flyby_size]" min="60" max="700" step="10" value="<?php echo esc_attr( $eff['flyby_size'] ); ?>" oninput="document.getElementById('wse_fw_<?php echo esc_attr( $slug ); ?>').textContent = this.value + 'px'" />
											</div>
											<div class="wse-field">
												<label>Accent Width <span class="wse-val" id="wse_aw_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( intval( $eff['accent_size'] ) ); ?>px</span></label>
												<input type="range" name="wse[effects][<?php echo esc_attr( $slug ); ?>][accent_size]" min="60" max="600" step="10" value="<?php echo esc_attr( $eff['accent_size'] ); ?>" oninput="document.getElementById('wse_aw_<?php echo esc_attr( $slug ); ?>').textContent = this.value + 'px'" />
											</div>
										</div>
										<div style="display:flex;flex-wrap:wrap;gap:8px 20px;margin-top:10px;padding-top:8px;border-top:1px solid #f1f5f9;">
											<label class="wse-toggle" style="font-size:12px;">
												<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][accent_mobile_enabled]" value="1" <?php checked( $m_accent, true ); ?> />
												<span>Show corner accents &amp; garland on mobile</span>
											</label>
											<label class="wse-toggle" style="font-size:12px;">
												<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][flyby_mobile_enabled]" value="1" <?php checked( $m_flyby, true ); ?> />
												<span>Show fly-by animation on mobile</span>
											</label>
										</div>
										<span class="wse-help" style="margin-top:6px;">Mobile Scale resizes particles, trees, garlands, corner accents, fly-by, and custom artwork on phones.</span>
									</div>

									<!-- 4. Decorations & Custom Artwork -->
									<details style="margin:8px 0 6px;border:1px solid #e2e8f0;border-radius:8px;padding:8px 12px;background:#f8fafc;">
										<summary style="cursor:pointer;font-size:12px;font-weight:600;color:#1d2327;list-style-position:inside;">
											Decorations &amp; Custom Artwork
											<?php if ( ! empty( $eff['flyby_media'] ) || ! empty( $eff['accent_media'] ) ) : ?>
												<span class="wse-pill-note is-live" style="margin-left:6px;">Custom media</span>
											<?php endif; ?>
										</summary>
										<div style="margin-top:10px;display:flex;flex-direction:column;gap:8px;">
											<div class="wse-grid-2">
												<label class="wse-toggle" style="font-size:12px;">
													<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][enable_flyby]" value="1" <?php checked( ! empty( $eff['enable_flyby'] ), true ); ?> />
													<span><?php echo esc_html( $meta['flyby_label'] ); ?></span>
												</label>
												<label class="wse-toggle" style="font-size:12px;">
													<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][enable_accent]" value="1" <?php checked( ! empty( $eff['enable_accent'] ), true ); ?> />
													<span><?php echo esc_html( $meta['accent_label'] ); ?></span>
												</label>
											</div>
											<div class="wse-field">
												<label>Custom Fly-By URL (.json Lottie, .gif, .webp, .png)</label>
												<div style="display:flex;gap:4px;">
													<input type="text" id="wse_flyby_<?php echo esc_attr( $slug ); ?>" name="wse[effects][<?php echo esc_attr( $slug ); ?>][flyby_media]" value="<?php echo esc_attr( $eff['flyby_media'] ); ?>" placeholder="https://.../santa-sleigh.json or .gif" style="flex:1;" />
													<button type="button" class="button button-small" onclick="wsePickMedia('wse_flyby_<?php echo esc_js( $slug ); ?>')">Library</button>
													<button type="button" class="button button-small" onclick="document.getElementById('wse_flyby_<?php echo esc_js( $slug ); ?>').value=''">×</button>
												</div>
											</div>
											<div class="wse-grid-2">
												<div class="wse-field">
													<label>Custom Corner Accent / Garland URL</label>
													<div style="display:flex;gap:4px;">
														<input type="text" id="wse_accent_<?php echo esc_attr( $slug ); ?>" name="wse[effects][<?php echo esc_attr( $slug ); ?>][accent_media]" value="<?php echo esc_attr( $eff['accent_media'] ); ?>" placeholder="https://.../tree-or-garland.json or .webp" style="flex:1;" />
														<button type="button" class="button button-small" onclick="wsePickMedia('wse_accent_<?php echo esc_js( $slug ); ?>')">Library</button>
														<button type="button" class="button button-small" onclick="document.getElementById('wse_accent_<?php echo esc_js( $slug ); ?>').value=''">×</button>
													</div>
												</div>
												<div class="wse-field">
													<label>Custom Accent Placement</label>
													<select name="wse[effects][<?php echo esc_attr( $slug ); ?>][accent_position]">
														<option value="both_bottom" <?php selected( $eff['accent_position'], 'both_bottom' ); ?>>Both bottom corners (mirrored)</option>
														<option value="left_bottom" <?php selected( $eff['accent_position'], 'left_bottom' ); ?>>Bottom-left only</option>
														<option value="right_bottom" <?php selected( $eff['accent_position'], 'right_bottom' ); ?>>Bottom-right only</option>
														<option value="top_corners" <?php selected( $eff['accent_position'], 'top_corners' ); ?>>Top corners (mirrored)</option>
														<option value="top_bar" <?php selected( $eff['accent_position'], 'top_bar' ); ?>>Full-width top garland</option>
													</select>
												</div>
											</div>
											<span class="wse-help" style="margin:0;">Tip: Free <strong>.json Lottie</strong> or transparent <strong>.gif/.webp</strong> files from <a href="https://lottiefiles.com/free-animations/christmas" target="_blank" rel="noopener">LottieFiles.com</a> work directly here.</span>
										</div>
									</details>

									<!-- 5. Greeting Banner -->
									<details style="margin:8px 0 6px;border:1px solid #e5e7eb;border-radius:8px;padding:8px 12px;background:#f9fafb;">
										<summary style="cursor:pointer;font-size:12px;font-weight:600;color:#1d2327;list-style-position:inside;">
											Greeting Banner <?php echo ! empty( $eff['banner_enabled'] ) ? '<span class="wse-pill-note is-live" style="margin-left:6px;">On</span>' : '<span class="wse-pill-note" style="margin-left:6px;">Off — shown in Preview</span>'; ?>
										</summary>
										<div style="margin-top:8px;">
											<div style="display:flex;flex-wrap:wrap;gap:8px 20px;align-items:center;margin-bottom:8px;">
												<label class="wse-toggle" style="font-size:12px;">
													<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_enabled]" value="1" <?php checked( $eff['banner_enabled'], 1 ); ?> />
													<span>Show greeting banner with this effect</span>
												</label>
												<label class="wse-toggle" style="font-size:12px;">
													<input type="checkbox" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_mobile_enabled]" value="1" <?php checked( ! isset( $eff['banner_mobile_enabled'] ) || ! empty( $eff['banner_mobile_enabled'] ), true ); ?> />
													<span>Show on mobile (&lt; 768px)</span>
												</label>
												<label style="font-size:12px;display:inline-flex;align-items:center;gap:6px;">
													<span>Side margin (px)</span>
													<input type="number" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_side_margin]" value="<?php echo esc_attr( isset( $eff['banner_side_margin'] ) ? intval( $eff['banner_side_margin'] ) : 16 ); ?>" min="0" max="64" style="width:68px;" />
												</label>
											</div>
											<div class="wse-grid-2">
												<div class="wse-field">
													<label>Banner Text</label>
													<input type="text" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_text]" value="<?php echo esc_attr( $eff['banner_text'] ); ?>" />
												</div>
												<div class="wse-field">
													<label>Optional Link URL</label>
													<input type="text" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_link]" value="<?php echo esc_attr( $eff['banner_link'] ); ?>" placeholder="https://..." />
												</div>
											</div>
											<div class="wse-grid-4" style="margin-top:8px;">
												<div class="wse-field">
													<label>Animation</label>
													<select name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_anim]">
														<option value="slide_stay" <?php selected( $eff['banner_anim'], 'slide_stay' ); ?>>Slide in &amp; stay</option>
														<option value="slide_auto" <?php selected( $eff['banner_anim'], 'slide_auto' ); ?>>Slide in, then out</option>
														<option value="static" <?php selected( $eff['banner_anim'], 'static' ); ?>>Always visible (static)</option>
													</select>
												</div>
												<div class="wse-field">
													<label>Auto-hide (sec)</label>
													<input type="number" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_duration]" value="<?php echo esc_attr( $eff['banner_duration'] ); ?>" min="3" max="60" />
												</div>
												<div class="wse-field">
													<label>Position</label>
													<select name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_position]">
														<option value="bottom" <?php selected( $eff['banner_position'], 'bottom' ); ?>>Bottom floating pill</option>
														<option value="top" <?php selected( $eff['banner_position'], 'top' ); ?>>Top bar</option>
													</select>
												</div>
												<div class="wse-field" style="display:flex;gap:10px;align-items:end;">
													<div style="flex:1;">
														<label>Bg</label>
														<input type="color" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_bg]" value="<?php echo esc_attr( $eff['banner_bg'] ); ?>" style="width:100%;height:30px;padding:1px;" />
													</div>
													<div style="flex:1;">
														<label>Text</label>
														<input type="color" name="wse[effects][<?php echo esc_attr( $slug ); ?>][banner_color]" value="<?php echo esc_attr( $eff['banner_color'] ); ?>" style="width:100%;height:30px;padding:1px;" />
													</div>
												</div>
											</div>
										</div>
									</details>

									<div class="wse-effect-foot">
										<span style="color:#646970;">Dates: <strong><?php echo esc_html( self::mmdd_to_eu( $eff['start'] ) . ' → ' . self::mmdd_to_eu( $eff['end'] ) ); ?></strong></span>
										<div style="display:flex;gap:6px;align-items:center;">
											<button type="button" class="button button-small" onclick="wseResetSingleEffect('<?php echo esc_js( $slug ); ?>','<?php echo esc_js( $meta['label'] ); ?>')">Reset this effect</button>
											<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener" class="button button-small">Preview ↗</a>
										</div>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
					<script>
					function wseSelectEffect(slug) {
						document.querySelectorAll('[data-wse-tab]').forEach(function(el){
							el.classList.toggle('is-active', el.getAttribute('data-wse-tab') === slug);
						});
						document.querySelectorAll('[data-wse-select]').forEach(function(el){
							el.classList.toggle('is-active', el.getAttribute('data-wse-select') === slug);
						});
						document.querySelectorAll('[data-wse-card]').forEach(function(el){
							el.classList.toggle('is-active', el.getAttribute('data-wse-card') === slug);
						});
						try { sessionStorage.setItem('wse_active_tab', slug); } catch(e) {}
					}
					function wseToggleCardOn(slug, on) {
						var card = document.querySelector('[data-wse-card="' + slug + '"]');
						var tab = document.querySelector('[data-wse-tab="' + slug + '"]');
						var row = document.querySelector('[data-wse-select="' + slug + '"]');
						if (card) card.classList.toggle('is-enabled', on);
						if (tab) tab.classList.toggle('is-on', on);
						if (row) row.classList.toggle('is-off', !on);
					}
					function wseSetPresetDates(slug, start, end) {
						var s = document.getElementById('wse_start_' + slug);
						var e = document.getElementById('wse_end_' + slug);
						if (s) s.value = start;
						if (e) e.value = end;
					}
					function wseSetDefaultDates(slug, start, end) {
						wseSetPresetDates(slug, start, end);
					}
					(function(){
						try {
							var last = sessionStorage.getItem('wse_active_tab');
							if (last && document.querySelector('[data-wse-tab="' + last + '"]')) {
								wseSelectEffect(last);
							}
						} catch(e) {}
					})();
					</script>

					<div class="wse-save-bar">
						<span class="wse-help" style="margin:0;">Tip: Click <strong>Preview ↗</strong> on any card to see the live canvas, luxury décor, fly-by animation, and greeting banner immediately.</span>
						<button type="submit" class="button button-primary button-large">Save Settings</button>
					</div>
				</form>

				<div class="wse-card" style="margin-top: 22px;">
					<h2>Multi-Site Tools (Export / Import / Reset)</h2>
					<p class="wse-help" style="margin-bottom:12px;">Copy settings between your WordPress installations in seconds.</p>
					<div class="wse-inline-fields">
						<div>
							<label style="display:block;font-weight:600;margin-bottom:4px;">Export JSON</label>
							<textarea class="wse-textarea" rows="6" readonly onclick="this.select()"><?php echo esc_textarea( $export ); ?></textarea>
						</div>
						<form method="post" action="">
							<?php wp_nonce_field( self::NONCE_ACT ); ?>
							<input type="hidden" name="wse_action" value="import" />
							<label style="display:block;font-weight:600;margin-bottom:4px;">Import JSON</label>
							<textarea class="wse-textarea" rows="6" name="wse_import_json" placeholder="Paste exported JSON here..."></textarea>
							<p style="margin:8px 0 0;">
								<button type="submit" class="button">Import Settings</button>
							</p>
						</form>
					</div>
					<form method="post" action="" style="margin-top:14px;border-top:1px solid #f0f0f1;padding-top:12px;" onsubmit="return confirm('Reset all Seasonal Effects settings to defaults?');">
						<?php wp_nonce_field( self::NONCE_ACT ); ?>
						<input type="hidden" name="wse_action" value="reset" />
						<button type="submit" class="button button-link-delete">Reset to Defaults</button>
					</form>
				</div>
				<form id="wse-reset-effect-form" method="post" action="" style="display:none;">
					<?php wp_nonce_field( self::NONCE_ACT ); ?>
					<input type="hidden" name="wse_action" value="reset_effect" />
					<input type="hidden" name="wse_effect_slug" id="wse-reset-effect-slug" value="" />
				</form>
			</div>
			<script>
			function wsePickMedia(targetId){
				if (typeof wp === 'undefined' || !wp.media) {
					alert('Media Library is not loaded. You can paste a direct URL instead.');
					return;
				}
				var frame = wp.media({
					title: 'Seasonal Effects',
					button: { text: 'Use this asset' },
					multiple: false
				});
				frame.on('select', function(){
					var att = frame.state().get('selection').first().toJSON();
					var input = document.getElementById(targetId);
					if (input && att && att.url) { input.value = att.url; }
				});
				frame.open();
			}
			function wseResetSingleEffect(slug, label){
				if (!confirm('Reset "' + label + '" to its default settings?')) return;
				var input = document.getElementById('wse-reset-effect-slug');
				var form = document.getElementById('wse-reset-effect-form');
				if (input && form) {
					input.value = slug;
					form.submit();
				}
			}
			function wseUpdateSelCount(){
				var n = document.querySelectorAll('.wse-sel-cb:checked').length;
				var el = document.getElementById('wse-sel-count');
				if (el) el.textContent = String(n);
			}
			function wseFilterPicker(q){
				q = (q || '').toLowerCase().trim();
				document.querySelectorAll('.wse-picker-item').forEach(function(row){
					var hay = row.getAttribute('data-wse-title') || '';
					row.style.display = (!q || hay.indexOf(q) !== -1) ? 'flex' : 'none';
				});
			}
			</script>
			<?php
		}

		private static function should_render( $settings, $preview_slug ) {
			if ( is_admin() || wp_doing_ajax() || is_feed() || is_robots() ) {
				return false;
			}
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				return false;
			}

			if ( $preview_slug ) {
				return true;
			}

			if ( empty( $settings['master_enabled'] ) ) {
				return false;
			}

			if ( ! empty( $settings['admin_only'] ) && ! current_user_can( 'manage_options' ) ) {
				return false;
			}

			$vis_mode = isset( $settings['visibility_mode'] ) ? $settings['visibility_mode'] : 'all';
			if ( 'front' === $vis_mode && ! is_front_page() ) {
				return false;
			}
			if ( 'include' === $vis_mode ) {
				$allowed = array_map( 'intval', (array) $settings['selected_ids'] );
				$qid     = (int) get_queried_object_id();
				if ( empty( $allowed ) || ! in_array( $qid, $allowed, true ) ) {
					return false;
				}
			}

			if ( ! empty( $settings['exclude_wc_checkout'] ) ) {
				if ( function_exists( 'is_cart' ) && is_cart() ) {
					return false;
				}
				if ( function_exists( 'is_checkout' ) && is_checkout() ) {
					return false;
				}
				if ( function_exists( 'is_account_page' ) && is_account_page() ) {
					return false;
				}
			}

			if ( ! empty( $settings['exclude_ids'] ) && is_singular() ) {
				$ids = array_filter( array_map( 'intval', explode( ',', $settings['exclude_ids'] ) ) );
				if ( ! empty( $ids ) && in_array( get_queried_object_id(), $ids, true ) ) {
					return false;
				}
			}

			if ( ! empty( $settings['exclude_paths'] ) && isset( $_SERVER['REQUEST_URI'] ) ) {
				$uri   = (string) wp_unslash( $_SERVER['REQUEST_URI'] );
				$path  = wp_parse_url( $uri, PHP_URL_PATH );
				$lines = preg_split( '/\r\n|\r|\n/', $settings['exclude_paths'] );
				foreach ( $lines as $line ) {
					$prefix = trim( $line );
					if ( '' !== $prefix && is_string( $path ) && 0 === strpos( $path, $prefix ) ) {
						return false;
					}
				}
			}

			foreach ( $settings['effects'] as $eff ) {
				if ( ! empty( $eff['enabled'] ) ) {
					return true;
				}
			}
			return false;
		}

		public static function render_frontend() {
			$settings = self::get_settings();
			$catalog  = self::get_catalog();

			$preview_slug = '';
			if ( isset( $_GET['wse_preview'] ) && current_user_can( 'manage_options' ) ) {
				$req = sanitize_key( wp_unslash( $_GET['wse_preview'] ) );
				if ( isset( $catalog[ $req ] ) ) {
					$preview_slug = $req;
				}
			}

			if ( ! self::should_render( $settings, $preview_slug ) ) {
				return;
			}

			$config = array(
				'tz'            => self::get_site_timezone(),
				'serverDate'    => wp_date( 'm-d' ),
				'preview'       => $preview_slug,
				'adminOnly'     => ! empty( $settings['admin_only'] ),
				'hideMobile'    => ! empty( $settings['hide_mobile'] ),
				'reduceMobile'  => ! empty( $settings['reduce_mobile'] ),
				'reducedMotion' => ! empty( $settings['reduced_motion'] ),
				'dismissButton' => ! empty( $settings['dismiss_button'] ),
				'zIndex'        => intval( $settings['z_index'] ),
				'effects'       => $settings['effects'],
			);
			?>
			<script id="wse-seasonal-effects-js">
			(function(){
				var cfg = <?php echo wp_json_encode( $config ); ?>;
				if (!cfg || !cfg.effects) return;

				if (cfg.reducedMotion && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
					return;
				}

				var isMobile = window.innerWidth < 768;
				if (cfg.hideMobile && isMobile && !cfg.preview) return;

				var dismissKey = 'wse_dismissed_until';
				if (!cfg.preview) {
					try {
						var until = parseInt(localStorage.getItem(dismissKey) || '0', 10);
						if (until && Date.now() < until) return;
					} catch(e) {}
				}

				function getSiteMMDD() {
					try {
						var parts = new Intl.DateTimeFormat('en-US', {
							timeZone: cfg.tz || 'UTC',
							month: '2-digit',
							day: '2-digit'
						}).formatToParts(new Date());
						var m = '01', d = '01';
						for (var i = 0; i < parts.length; i++) {
							if (parts[i].type === 'month') m = parts[i].value;
							if (parts[i].type === 'day') d = parts[i].value;
						}
						return m + '-' + d;
					} catch(e) { return cfg.serverDate || '01-01'; }
				}

				function inRange(today, start, end) {
					if (!start || !end) return false;
					return (start <= end) ? (today >= start && today <= end) : (today >= start || today <= end);
				}

				var activeSlug = '';
				if (cfg.preview && cfg.effects[cfg.preview]) {
					activeSlug = cfg.preview;
				} else {
					var today = getSiteMMDD();
					for (var slug in cfg.effects) {
						if (!Object.prototype.hasOwnProperty.call(cfg.effects, slug)) continue;
						var eff = cfg.effects[slug];
						if (eff && eff.enabled && (cfg.adminOnly || inRange(today, eff.start, eff.end))) {
							activeSlug = slug;
							break;
						}
					}
				}
				if (!activeSlug) return;

				var opt = cfg.effects[activeSlug];
				if (isMobile && !cfg.preview && opt.mobile_enabled !== undefined && !opt.mobile_enabled) {
					return;
				}
				var speed = Math.max(0.4, Math.min(2.0, parseFloat(opt.speed) || 1));
				var opacity = Math.max(0.2, Math.min(1.0, parseFloat(opt.opacity) || 0.9));
				var pSize = Math.max(0.5, Math.min(2.0, parseFloat(opt.particle_size) || 1.0));
				var mScale = Math.max(0.3, Math.min(1.2, parseFloat(opt.mobile_scale) || 0.7));
				var mDensity = Math.max(0.2, Math.min(1.0, parseFloat(opt.mobile_density) || 0.5));
				var sizeMult = pSize * (isMobile ? mScale : 1.0);
				var mult = ({ light: 0.55, medium: 1.0, festive: 1.65 })[opt.intensity] || 1.0;
				if (isMobile) {
					mult *= (opt.mobile_density !== undefined) ? mDensity : (cfg.reduceMobile ? 0.5 : 1.0);
				}
				var adminBarOffset = (document.body.classList.contains('admin-bar') && window.innerWidth > 782) ? 32 : (document.body.classList.contains('admin-bar') ? 46 : 0);

				var cleanupFns = [];
				var styleTag = document.createElement('style');
				styleTag.textContent = ''
					+ '@keyframes wseTwinkle{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.38;transform:scale(.82)}}'
					+ '@keyframes wsePulseGlow{0%,100%{opacity:.92}50%{opacity:.5}}'
					+ '@keyframes wseArcFly{0%{transform:translate3d(-340px,18vh,0) scale(.78) rotate(-8deg);opacity:0}8%{opacity:1}35%{transform:translate3d(28vw,34vh,0) scale(1.02) rotate(-2deg)}55%{transform:translate3d(46vw,38vh,0) scale(1.12) rotate(0deg)}78%{transform:translate3d(74vw,24vh,0) scale(.98) rotate(5deg)}94%{opacity:1}100%{transform:translate3d(118vw,8vh,0) scale(.8) rotate(10deg);opacity:0}}'
					+ '@keyframes wseSlowSway{0%,100%{transform:rotate(-1.2deg)}50%{transform:rotate(1.2deg)}}';
				document.head.appendChild(styleTag);
				cleanupFns.push(function(){ styleTag.remove(); });

				// Canvas for particles & stardust trail.
				var canvas = document.createElement('canvas');
				canvas.setAttribute('aria-hidden', 'true');
				canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:' + cfg.zIndex + ';';
				document.body.appendChild(canvas);

				var ctx = canvas.getContext('2d');
				var W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2);
				function resize() {
					W = window.innerWidth; H = window.innerHeight;
					canvas.width = Math.floor(W * dpr); canvas.height = Math.floor(H * dpr);
					ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
				}
				resize();
				window.addEventListener('resize', resize, { passive: true });
				cleanupFns.push(function(){ window.removeEventListener('resize', resize); canvas.remove(); });

				// Christmas luxury top string lights.
				if (activeSlug === 'christmas' && opt.extra) {
					var wire = document.createElement('div');
					wire.setAttribute('aria-hidden', 'true');
					wire.style.cssText = 'position:fixed;top:' + adminBarOffset + 'px;left:0;right:0;height:28px;pointer-events:none;z-index:' + (cfg.zIndex + 1) + ';display:flex;justify-content:space-around;align-items:flex-start;overflow:hidden;';
					var bulbColors = ['#fde68a', '#ef4444', '#22c55e', '#f59e0b', '#fef9c3'];
					var bulbCount = Math.max(12, Math.floor(window.innerWidth / 60));
					var wireLine = document.createElement('div');
					wireLine.style.cssText = 'position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,#14532d,#166534,#14532d);box-shadow:0 1px 4px rgba(0,0,0,.35);';
					wire.appendChild(wireLine);
					for (var b = 0; b < bulbCount; b++) {
						var col = bulbColors[b % bulbColors.length];
						var drop = 4 + (b % 3) * 4;
						var holder = document.createElement('span');
						holder.style.cssText = 'display:flex;flex-direction:column;align-items:center;margin-top:1px;';
						var cord = document.createElement('span');
						cord.style.cssText = 'width:1px;height:' + drop + 'px;background:#1f2937;';
						var bulb = document.createElement('span');
						bulb.style.cssText = 'width:8px;height:12px;border-radius:50% 50% 60% 60%;background:radial-gradient(circle at 35% 30%,#fff,' + col + ' 60%);box-shadow:0 0 10px 2px ' + col + ';opacity:' + opacity + ';animation:wseTwinkle ' + (1.6 + (b % 4) * 0.35).toFixed(2) + 's ease-in-out ' + ((b % 5) * 0.3).toFixed(2) + 's infinite;';
						holder.appendChild(cord);
						holder.appendChild(bulb);
						wire.appendChild(holder);
					}
					document.body.appendChild(wire);
					cleanupFns.push(function(){ wire.remove(); });
				}

				// Helper: render custom Lottie (.json) or image (.gif/.webp/.png/.svg) into a container.
				var lottiePromise = null;
				function loadLottie() {
					if (window.lottie) return Promise.resolve(window.lottie);
					if (lottiePromise) return lottiePromise;
					lottiePromise = new Promise(function(resolve, reject){
						var s = document.createElement('script');
						s.src = 'https://cdnjs.cloudflare.com/ajax/libs/lottie-web/5.12.2/lottie.min.js';
						s.async = true;
						s.onload = function(){ resolve(window.lottie); };
						s.onerror = reject;
						document.head.appendChild(s);
					});
					return lottiePromise;
				}
				function mountMediaAsset(container, url, mirror) {
					if (!url) return false;
					var clean = url.split('?')[0].toLowerCase();
					if (clean.slice(-5) === '.json') {
						var slot = document.createElement('div');
						slot.style.cssText = 'width:100%;height:auto;' + (mirror ? 'transform:scaleX(-1);' : '');
						container.appendChild(slot);
						loadLottie().then(function(lib){
							lib.loadAnimation({ container: slot, renderer: 'svg', loop: true, autoplay: true, path: url, rendererSettings: { preserveAspectRatio: 'xMidYMid meet' } });
						}).catch(function(){});
						return true;
					}
					var img = document.createElement('img');
					img.src = url;
					img.alt = '';
					img.loading = 'eager';
					img.decoding = 'async';
					img.style.cssText = 'display:block;width:100%;height:auto;pointer-events:none;' + (mirror ? 'transform:scaleX(-1);' : '');
					container.appendChild(img);
					return true;
				}

				// Luxury Corner Accents & Garlands (Custom Lottie/GIF/WebP overrides built-in SVG).
				var showAccent = (opt.enable_accent !== undefined) ? !!opt.enable_accent : !!opt.holiday_trees;
				if (isMobile && opt.accent_mobile_enabled !== undefined && !opt.accent_mobile_enabled) {
					showAccent = false;
				}
				if (showAccent) {
					var accentWrap = document.createElement('div');
					accentWrap.setAttribute('aria-hidden', 'true');
					accentWrap.style.cssText = 'position:fixed;inset:0;pointer-events:none;z-index:' + (cfg.zIndex + 1) + ';overflow:hidden;';

					var accentBasePx = Math.max(60, Math.min(600, parseInt(opt.accent_size || 180, 10)));
					var accentPx = isMobile ? Math.max(40, Math.round(accentBasePx * mScale)) : accentBasePx;
					var accentFactor = (accentBasePx / 180) * (isMobile ? mScale : 1.0);

					if (opt.accent_media && /^https?:\/\//i.test(opt.accent_media)) {
						var aSize = accentPx;
						var aPos = opt.accent_position || 'both_bottom';
						if (aPos === 'top_bar') {
							var barBox = document.createElement('div');
							var barMaxH = Math.max(24, Math.round((isMobile ? 48 : 110) * accentFactor));
							barBox.style.cssText = 'position:fixed;left:0;right:0;top:' + adminBarOffset + 'px;max-height:' + barMaxH + 'px;overflow:hidden;opacity:' + opacity + ';pointer-events:none;';
							mountMediaAsset(barBox, opt.accent_media, false);
							accentWrap.appendChild(barBox);
						} else {
							var slots = [];
							if (aPos === 'both_bottom') slots = [['left:6px;bottom:2px;', false], ['right:6px;bottom:2px;', true]];
							else if (aPos === 'left_bottom') slots = [['left:6px;bottom:2px;', false]];
							else if (aPos === 'right_bottom') slots = [['right:6px;bottom:2px;', false]];
							else if (aPos === 'top_corners') slots = [['left:0;top:' + adminBarOffset + 'px;', false], ['right:0;top:' + adminBarOffset + 'px;', true]];
							for (var si = 0; si < slots.length; si++) {
								var box = document.createElement('div');
								box.style.cssText = 'position:fixed;' + slots[si][0] + 'width:' + aSize + 'px;opacity:' + opacity + ';pointer-events:none;filter:drop-shadow(0 6px 16px rgba(0,0,0,.22));';
								mountMediaAsset(box, opt.accent_media, slots[si][1]);
								accentWrap.appendChild(box);
							}
						}
					} else if (activeSlug === 'christmas') {
						var luxTree = function(flip){
							return '<svg width="132" height="168" viewBox="0 0 132 168" xmlns="http://www.w3.org/2000/svg" style="transform:' + (flip ? 'scaleX(-1)' : 'none') + '">'
								+ '<defs>'
								+ '<linearGradient id="wseG1" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#1e6f43"/><stop offset="100%" stop-color="#0b311d"/></linearGradient>'
								+ '<linearGradient id="wseG2" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#fef08a"/><stop offset="100%" stop-color="#d97706"/></linearGradient>'
								+ '<radialGradient id="wseStar" cx="50%" cy="50%" r="50%"><stop offset="0%" stop-color="#fffbeb"/><stop offset="55%" stop-color="#fde047"/><stop offset="100%" stop-color="rgba(250,204,21,0)"/></radialGradient>'
								+ '</defs>'
								+ '<circle cx="66" cy="18" r="18" fill="url(#wseStar)" style="animation:wsePulseGlow 2.4s ease-in-out infinite"/>'
								+ '<rect x="55" y="138" width="22" height="26" rx="3" fill="#451a03"/>'
								+ '<ellipse cx="66" cy="162" rx="38" ry="6" fill="rgba(255,255,255,.55)"/>'
								+ '<path d="M66,76 L10,142 Q66,154 122,142 Z" fill="url(#wseG1)"/>'
								+ '<path d="M66,48 L18,110 Q66,120 114,110 Z" fill="url(#wseG1)"/>'
								+ '<path d="M66,24 L28,76 Q66,86 104,76 Z" fill="url(#wseG1)"/>'
								+ '<path d="M28,76 Q46,70 66,77 Q86,70 104,76" stroke="rgba(255,255,255,.6)" stroke-width="2.6" fill="none" stroke-linecap="round"/>'
								+ '<path d="M18,110 Q42,102 66,112 Q90,102 114,110" stroke="rgba(255,255,255,.52)" stroke-width="2.8" fill="none" stroke-linecap="round"/>'
								+ '<path d="M10,142 Q38,134 66,144 Q94,134 122,142" stroke="rgba(255,255,255,.46)" stroke-width="3" fill="none" stroke-linecap="round"/>'
								+ '<path d="M36,64 Q66,80 96,64 M26,96 Q66,118 106,96 M18,128 Q66,152 114,128" fill="none" stroke="#f5d78e" stroke-width="1.8" stroke-dasharray="3,4" opacity=".9"/>'
								+ '<circle cx="52" cy="60" r="4.2" fill="#b91c1c"/><circle cx="50.5" cy="58.5" r="1.3" fill="#fca5a5"/>'
								+ '<circle cx="80" cy="66" r="3.8" fill="url(#wseG2)"/>'
								+ '<circle cx="44" cy="96" r="4.5" fill="url(#wseG2)"/>'
								+ '<circle cx="72" cy="92" r="4.2" fill="#b91c1c"/><circle cx="70.5" cy="90.5" r="1.3" fill="#fca5a5"/>'
								+ '<circle cx="92" cy="100" r="3.6" fill="#e5e7eb"/>'
								+ '<circle cx="34" cy="128" r="5" fill="#b91c1c"/><circle cx="32.2" cy="126.2" r="1.5" fill="#fca5a5"/>'
								+ '<circle cx="62" cy="124" r="4.5" fill="url(#wseG2)"/>'
								+ '<circle cx="88" cy="130" r="4.8" fill="#b91c1c"/><circle cx="86.2" cy="128.2" r="1.5" fill="#fca5a5"/>'
								+ '<circle cx="50" cy="70" r="2" fill="#fef9c3" style="animation:wseTwinkle 1.9s infinite"/>'
								+ '<circle cx="78" cy="52" r="1.8" fill="#fef9c3" style="animation:wseTwinkle 2.4s .5s infinite"/>'
								+ '<circle cx="58" cy="102" r="2.2" fill="#fef9c3" style="animation:wseTwinkle 1.7s .8s infinite"/>'
								+ '<circle cx="84" cy="116" r="2" fill="#fef9c3" style="animation:wseTwinkle 2.2s .2s infinite"/>'
								+ '<polygon points="66,4 69.5,14 80,14 71.5,20.5 74.5,31 66,24.5 57.5,31 60.5,20.5 52,14 62.5,14" fill="url(#wseG2)"/>'
								+ '</svg>';
						};
						var treeScaleBase = Math.max(0.35, Math.min(3.0, (parseInt(opt.accent_size || 180, 10) / 180) * 0.88));
						var treeScale = (isMobile ? treeScaleBase * mScale : treeScaleBase).toFixed(2);
						var tl = document.createElement('div');
						tl.innerHTML = luxTree(false);
						tl.style.cssText = 'position:fixed;left:6px;bottom:2px;opacity:' + Math.min(1, opacity + 0.08) + ';transform:scale(' + treeScale + ');transform-origin:bottom left;filter:drop-shadow(0 8px 18px rgba(0,0,0,.3));animation:wseSlowSway 8s ease-in-out infinite;';
						var tr = document.createElement('div');
						tr.innerHTML = luxTree(true);
						tr.style.cssText = 'position:fixed;right:6px;bottom:2px;opacity:' + Math.min(1, opacity + 0.08) + ';transform:scale(' + treeScale + ');transform-origin:bottom right;filter:drop-shadow(0 8px 18px rgba(0,0,0,.3));animation:wseSlowSway 8.5s ease-in-out reverse infinite;';
						accentWrap.appendChild(tl);
						accentWrap.appendChild(tr);

						// Scalloped luxury evergreen footer garland (scales with Accent Width & Mobile Scale).
						var gar = document.createElement('div');
						var garH = Math.max(10, Math.round(20 * accentFactor));
						gar.style.cssText = 'position:fixed;left:0;right:0;bottom:0;height:' + garH + 'px;opacity:' + opacity + ';overflow:hidden;';
						var swagW = Math.max(60, Math.round(120 * accentFactor));
						var swags = Math.ceil(window.innerWidth / swagW) + 1;
						var sSvg = '<svg width="' + (swags * swagW) + '" height="' + garH + '" viewBox="0 0 ' + (swags * 120) + ' 20" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">';
						for (var sg = 0; sg < swags; sg++) {
							var ox = sg * 120;
							sSvg += '<path d="M' + ox + ',18 Q' + (ox + 60) + ',2 ' + (ox + 120) + ',18" stroke="#0f3d26" stroke-width="9" fill="none" stroke-linecap="round"/>';
							sSvg += '<path d="M' + ox + ',18 Q' + (ox + 60) + ',2 ' + (ox + 120) + ',18" stroke="#166534" stroke-width="5" fill="none" stroke-dasharray="6,3"/>';
							sSvg += '<circle cx="' + (ox + 30) + '" cy="10" r="2.6" fill="#f5d78e"/>';
							sSvg += '<circle cx="' + (ox + 60) + '" cy="7" r="3" fill="#dc2626"/>';
							sSvg += '<circle cx="' + (ox + 90) + '" cy="10" r="2.6" fill="#f5d78e"/>';
						}
						sSvg += '</svg>';
						gar.innerHTML = sSvg;
						accentWrap.appendChild(gar);
					} else if (activeSlug === 'newyear') {
						var nySz = Math.max(50, Math.round(140 * accentFactor));
						var nyCorner = function(right){
							return '<svg width="' + nySz + '" height="' + nySz + '" viewBox="0 0 140 140" xmlns="http://www.w3.org/2000/svg" style="position:fixed;bottom:0;' + (right ? 'right:0;transform:scaleX(-1)' : 'left:0') + ';opacity:' + (opacity * 0.9) + ';">'
								+ '<defs><radialGradient id="nyG" cx="0%" cy="100%" r="100%"><stop offset="0%" stop-color="rgba(250,204,21,.45)"/><stop offset="100%" stop-color="rgba(250,204,21,0)"/></radialGradient></defs>'
								+ '<rect width="140" height="140" fill="url(#nyG)"/>'
								+ '<path d="M18,122 L21,112 L24,122 L34,125 L24,128 L21,138 L18,128 L8,125 Z" fill="#fef08a" style="animation:wseTwinkle 2s infinite"/>'
								+ '<path d="M56,96 L58,89 L60,96 L67,98 L60,100 L58,107 L56,100 L49,98 Z" fill="#f5d78e" style="animation:wseTwinkle 2.6s .6s infinite"/>'
								+ '<path d="M88,120 L90,115 L92,120 L97,122 L92,124 L90,129 L88,124 L83,122 Z" fill="#ffffff" style="animation:wseTwinkle 1.8s .3s infinite"/>'
								+ '</svg>';
						};
						accentWrap.innerHTML = nyCorner(false) + nyCorner(true);
					} else if (activeSlug === 'spring' || activeSlug === 'easter') {
						var brW = Math.max(60, Math.round(160 * accentFactor));
						var brH = Math.max(42, Math.round(110 * accentFactor));
						var branch = function(right){
							return '<svg width="' + brW + '" height="' + brH + '" viewBox="0 0 160 110" xmlns="http://www.w3.org/2000/svg" style="position:fixed;top:' + (adminBarOffset) + 'px;' + (right ? 'right:0;transform:scaleX(-1)' : 'left:0') + ';opacity:' + (opacity * 0.92) + ';filter:drop-shadow(0 3px 8px rgba(0,0,0,.15));">'
								+ '<path d="M-4,18 Q48,22 92,48 Q120,64 148,54" stroke="#5c4033" stroke-width="4" fill="none" stroke-linecap="round"/>'
								+ '<path d="M52,30 Q68,14 86,12" stroke="#5c4033" stroke-width="2.4" fill="none" stroke-linecap="round"/>'
								+ '<circle cx="32" cy="20" r="8" fill="#fbcfe8"/><circle cx="32" cy="20" r="3" fill="#f472b6"/>'
								+ '<circle cx="64" cy="34" r="9.5" fill="#f9a8d4"/><circle cx="64" cy="34" r="3.2" fill="#fce7f3"/>'
								+ '<circle cx="88" cy="14" r="7" fill="#fce7f3"/><circle cx="88" cy="14" r="2.5" fill="#fb7185"/>'
								+ '<circle cx="112" cy="54" r="8.5" fill="#fbcfe8"/><circle cx="112" cy="54" r="3" fill="#f472b6"/>'
								+ '<circle cx="144" cy="54" r="6.5" fill="#f9a8d4"/><circle cx="144" cy="54" r="2.2" fill="#fff"/>'
								+ (activeSlug === 'easter' ? '<ellipse cx="44" cy="40" rx="6.5" ry="9" fill="#fef08a" stroke="#fff" stroke-width="1.2"/><ellipse cx="102" cy="34" rx="5.5" ry="7.8" fill="#bae6fd" stroke="#fff" stroke-width="1.2"/>' : '')
								+ '</svg>';
						};
						accentWrap.innerHTML = branch(false) + branch(true);
					} else if (activeSlug === 'halloween') {
						var hmSz = Math.max(48, Math.round(130 * accentFactor));
						accentWrap.innerHTML = '<svg width="' + hmSz + '" height="' + hmSz + '" viewBox="0 0 130 130" xmlns="http://www.w3.org/2000/svg" style="position:fixed;top:' + (adminBarOffset + 10) + 'px;right:20px;opacity:' + opacity + ';filter:drop-shadow(0 0 22px rgba(251,191,36,.45));">'
							+ '<defs><radialGradient id="hm" cx="45%" cy="45%" r="55%"><stop offset="0%" stop-color="#fef3c7"/><stop offset="70%" stop-color="#fbbf24"/><stop offset="100%" stop-color="#d97706"/></radialGradient></defs>'
							+ '<circle cx="65" cy="65" r="36" fill="url(#hm)"/>'
							+ '<circle cx="78" cy="56" r="29" fill="rgba(24,24,27,.14)"/>'
							+ '</svg>';
					} else if (activeSlug === 'summer') {
						var sumSz = Math.max(100, Math.round(280 * accentFactor));
						accentWrap.innerHTML = '<div style="position:fixed;top:0;right:0;width:' + sumSz + 'px;height:' + sumSz + 'px;background:radial-gradient(circle at top right,rgba(253,224,71,.28),rgba(251,146,60,.12) 45%,transparent 75%);animation:wsePulseGlow 5s ease-in-out infinite;"></div>';
					} else if (activeSlug === 'valentines') {
						var valH = Math.max(16, Math.round(40 * accentFactor));
						accentWrap.innerHTML = '<div style="position:fixed;bottom:0;left:0;right:0;height:' + valH + 'px;background:linear-gradient(to top,rgba(190,24,93,.16),transparent);"></div>';
					} else if (activeSlug === 'rain') {
						var rainH = Math.max(18, Math.round(48 * accentFactor));
						accentWrap.innerHTML = '<div style="position:fixed;bottom:0;left:0;right:0;height:' + rainH + 'px;background:linear-gradient(to top,rgba(148,163,184,.18),transparent);"></div>';
					}

					document.body.appendChild(accentWrap);
					cleanupFns.push(function(){ accentWrap.remove(); });
				}

				// Center-Arc Luxury Animated Fly-By (Santa Sleigh, Comet, Winged Heart, Butterfly, Bats!).
				var showFlyby = (opt.enable_flyby !== undefined) ? !!opt.enable_flyby : !!opt.flying_santa;
				if (isMobile && opt.flyby_mobile_enabled !== undefined && !opt.flyby_mobile_enabled) {
					showFlyby = false;
				}
				var flybyEl = null, flybyTrail = [];
				if (showFlyby) {
					flybyEl = document.createElement('div');
					flybyEl.setAttribute('aria-hidden', 'true');
					flybyEl.style.cssText = 'position:fixed;left:0;top:0;pointer-events:none;z-index:' + (cfg.zIndex + 2) + ';opacity:0;will-change:transform,opacity;filter:drop-shadow(0 10px 22px rgba(0,0,0,.35));';

					var fSize = Math.max(60, Math.min(700, parseInt(opt.flyby_size || 280, 10)));
					if (opt.flyby_media && /^https?:\/\//i.test(opt.flyby_media)) {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.style.filter = 'drop-shadow(0 8px 20px rgba(0,0,0,.28))';
						mountMediaAsset(flybyEl, opt.flyby_media, false);
					} else if (activeSlug === 'christmas') {
						// Refined luxury silhouette: Victorian sleigh + Santa + 3 galloping stags, champagne-gold rim glow.
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.style.filter = 'drop-shadow(0 0 14px rgba(245,215,142,.42)) drop-shadow(0 8px 20px rgba(0,0,0,.38))';
						flybyEl.innerHTML = '<svg viewBox="0 0 540 120" width="100%" xmlns="http://www.w3.org/2000/svg">'
							+ '<defs>'
							+ '<linearGradient id="wsLuxSil" x1="0" y1="0" x2="1" y2="0.4">'
							+ '<stop offset="0%" stop-color="#1c1917"/>'
							+ '<stop offset="60%" stop-color="#292524"/>'
							+ '<stop offset="100%" stop-color="#3f3326"/>'
							+ '</linearGradient>'
							+ '<linearGradient id="wsLuxGold" x1="0" y1="0" x2="1" y2="0">'
							+ '<stop offset="0%" stop-color="rgba(245,215,142,.3)"/>'
							+ '<stop offset="50%" stop-color="#f5d78e"/>'
							+ '<stop offset="100%" stop-color="#d4a348"/>'
							+ '</linearGradient>'
							+ '<radialGradient id="wsHalo" cx="50%" cy="50%" r="50%">'
							+ '<stop offset="0%" stop-color="rgba(254,243,199,.38)"/>'
							+ '<stop offset="100%" stop-color="rgba(254,243,199,0)"/>'
							+ '</radialGradient>'
							+ '</defs>'
							// Soft golden backlight ribbon along path
							+ '<path d="M18,86 Q200,56 500,48" stroke="url(#wsHalo)" stroke-width="26" fill="none" stroke-linecap="round"/>'
							// Fine antique gold reins arcing gracefully across all 3 stags
							+ '<path d="M138,54 Q205,62 276,47" stroke="url(#wsLuxGold)" stroke-width="1.25" fill="none"/>'
							+ '<path d="M276,47 Q330,44 374,38" stroke="url(#wsLuxGold)" stroke-width="1.15" fill="none"/>'
							+ '<path d="M374,38 Q426,34 468,30" stroke="url(#wsLuxGold)" stroke-width="1.05" fill="none"/>'
							// Sculpted Victorian Sleigh & Santa Silhouette
							+ '<g fill="url(#wsLuxSil)" stroke="url(#wsLuxGold)" stroke-width="0.9" stroke-linejoin="round">'
							// Ornate curved runners
							+ '<path d="M16,90 C8,86 10,74 20,76 C14,80 18,90 36,92 L126,90 C140,89 150,82 156,70 C158,66 154,62 150,66 C146,75 138,83 122,84 L38,85 Z"/>'
							+ '<path d="M46,85 L44,74 M82,85 L82,74 M114,84 L118,72" stroke="url(#wsLuxGold)" stroke-width="1.8" fill="none"/>'
							// Sweeping sleigh body
							+ '<path d="M24,44 C20,42 18,50 24,58 C30,68 42,76 62,76 L118,75 C132,75 142,67 146,56 C138,60 126,60 116,56 L92,56 C86,56 78,48 66,46 C54,44 40,46 24,44 Z"/>'
							// Gift sack silhouette behind Santa
							+ '<path d="M34,47 C30,36 38,24 54,26 C64,27 72,34 74,48 Z"/>'
							// Dignified Santa silhouette with brimmed fur cap & flowing coat
							+ '<path d="M78,56 L82,34 C84,26 94,24 102,28 L108,36 C112,40 120,44 128,46 C126,50 116,51 108,49 L104,58 Z"/>'
							+ '<path d="M88,24 C87,16 94,10 104,13 C112,15 117,22 120,24 C114,24 108,21 102,21 C96,21 92,23 88,24 Z"/>'
							+ '<circle cx="121" cy="24" r="2.2" fill="#f5d78e" stroke="none"/>'
							+ '</g>'
							// Stag 1 (Rear, slightly lower)
							+ '<g transform="translate(216,30) scale(0.92)" fill="url(#wsLuxSil)" stroke="url(#wsLuxGold)" stroke-width="0.65">'
							+ '<path d="M12,34 C20,28 36,24 52,26 C62,27 68,20 72,12 C75,6 82,4 88,7 C91,8 92,11 88,13 C82,15 76,17 72,22 C69,28 66,35 58,38 C46,40 34,40 24,38 Z"/>'
							+ '<path d="M16,34 L6,29 C10,27 14,28 16,32 Z"/>'
							+ '<path d="M22,36 L8,54 L13,56 L27,39 Z"/>'
							+ '<path d="M32,37 L22,56 L27,57 L36,39 Z"/>'
							+ '<path d="M56,35 L68,54 L73,52 L61,34 Z"/>'
							+ '<path d="M64,31 L82,44 L85,40 L67,27 Z"/>'
							+ '<path d="M74,9 L70,-4 M71,2 L64,0 M77,8 L81,-6 M79,1 L86,-1" stroke="url(#wsLuxGold)" stroke-width="1.3" stroke-linecap="round" fill="none"/>'
							+ '</g>'
							// Stag 2 (Middle, rising stride)
							+ '<g transform="translate(314,20) scale(0.96)" fill="url(#wsLuxSil)" stroke="url(#wsLuxGold)" stroke-width="0.65">'
							+ '<path d="M12,34 C20,28 36,24 52,26 C62,27 68,20 72,12 C75,6 82,4 88,7 C91,8 92,11 88,13 C82,15 76,17 72,22 C69,28 66,35 58,38 C46,40 34,40 24,38 Z"/>'
							+ '<path d="M16,34 L6,29 C10,27 14,28 16,32 Z"/>'
							+ '<path d="M22,36 L6,52 L11,55 L27,39 Z"/>'
							+ '<path d="M32,37 L26,57 L31,57 L37,39 Z"/>'
							+ '<path d="M56,35 L70,52 L75,50 L61,34 Z"/>'
							+ '<path d="M64,31 L84,42 L87,38 L67,27 Z"/>'
							+ '<path d="M74,9 L70,-5 M71,2 L63,0 M77,8 L82,-7 M79,1 L87,-1" stroke="url(#wsLuxGold)" stroke-width="1.3" stroke-linecap="round" fill="none"/>'
							+ '</g>'
							// Stag 3 (Lead stag, full majestic leap)
							+ '<g transform="translate(414,10) scale(1.0)" fill="url(#wsLuxSil)" stroke="url(#wsLuxGold)" stroke-width="0.65">'
							+ '<path d="M12,34 C20,28 36,24 52,26 C62,27 68,20 72,12 C75,6 82,4 88,7 C91,8 92,11 88,13 C82,15 76,17 72,22 C69,28 66,35 58,38 C46,40 34,40 24,38 Z"/>'
							+ '<path d="M16,34 L6,29 C10,27 14,28 16,32 Z"/>'
							+ '<path d="M22,36 L4,50 L9,54 L27,39 Z"/>'
							+ '<path d="M32,37 L18,54 L23,56 L37,39 Z"/>'
							+ '<path d="M56,35 L74,48 L78,44 L61,32 Z"/>'
							+ '<path d="M64,31 L86,38 L88,33 L67,26 Z"/>'
							+ '<path d="M74,9 L69,-6 M71,2 L63,-1 M77,8 L83,-8 M79,1 L88,-2" stroke="url(#wsLuxGold)" stroke-width="1.35" stroke-linecap="round" fill="none"/>'
							+ '</g>'
							+ '</svg>';
					} else if (activeSlug === 'newyear' || activeSlug === 'summer') {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.innerHTML = '<svg viewBox="0 0 180 50" width="100%" xmlns="http://www.w3.org/2000/svg">'
							+ '<defs><linearGradient id="cmT" x1="0" y1="0" x2="1" y2="0"><stop offset="0%" stop-color="rgba(254,240,138,0)"/><stop offset="100%" stop-color="#fde047"/></linearGradient></defs>'
							+ '<path d="M0,26 Q80,24 148,25" stroke="url(#cmT)" stroke-width="4" stroke-linecap="round"/>'
							+ '<polygon points="150,7 154,19 167,19 156.5,27 160,39 150,31.5 140,39 143.5,27 133,19 146,19" fill="#fef08a"/>'
							+ '</svg>';
					} else if (activeSlug === 'valentines') {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.innerHTML = '<svg viewBox="0 0 120 70" width="100%" xmlns="http://www.w3.org/2000/svg">'
							+ '<path d="M40,36 Q18,12 4,26 Q18,34 38,44" fill="#fff1f2" opacity=".92"/>'
							+ '<path d="M80,36 Q102,12 116,26 Q102,34 82,44" fill="#fff1f2" opacity=".92"/>'
							+ '<path d="M60,56 C40,42 36,28 46,20 C52,15 58,20 60,25 C62,20 68,15 74,20 C84,28 80,42 60,56 Z" fill="#e11d48"/>'
							+ '</svg>';
					} else if (activeSlug === 'spring' || activeSlug === 'easter') {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale * 0.65) : Math.round(fSize * 0.65)) + 'px';
						var bCol = activeSlug === 'easter' ? '#fde047' : '#f472b6';
						flybyEl.innerHTML = '<svg viewBox="0 0 80 60" width="100%" xmlns="http://www.w3.org/2000/svg">'
							+ '<path d="M40,30 Q18,2 6,22 Q10,44 36,36" fill="' + bCol + '" opacity=".9"/>'
							+ '<path d="M40,30 Q62,2 74,22 Q70,44 44,36" fill="' + bCol + '" opacity=".9"/>'
							+ '<ellipse cx="40" cy="34" rx="3" ry="13" fill="#3f3f46"/>'
							+ '</svg>';
					} else if (activeSlug === 'halloween') {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.innerHTML = '<svg viewBox="0 0 140 60" width="100%" xmlns="http://www.w3.org/2000/svg">'
							+ '<path d="M42,26 Q26,8 12,24 Q24,26 32,32 Q38,28 42,36 Q46,28 52,32 Q60,26 72,24 Q58,8 42,26 Z" fill="#18181b"/>'
							+ '<path d="M98,16 Q86,4 76,14 Q85,16 91,20 Q95,18 98,24 Q101,18 105,20 Q111,16 120,14 Q110,4 98,16 Z" fill="#27272a"/>'
							+ '</svg>';
					} else {
						flybyEl.style.width = (isMobile ? Math.round(fSize * mScale) : fSize) + 'px';
						flybyEl.innerHTML = '<svg viewBox="0 0 140 50" width="100%" xmlns="http://www.w3.org/2000/svg"><ellipse cx="70" cy="28" rx="46" ry="14" fill="rgba(226,232,240,.55)"/><ellipse cx="52" cy="22" rx="22" ry="13" fill="rgba(241,245,249,.6)"/><ellipse cx="86" cy="20" rx="20" ry="12" fill="rgba(241,245,249,.6)"/></svg>';
					}

					document.body.appendChild(flybyEl);
					var fTimer = null, fInterval = null;
					function launchFlyby() {
						if (!running || paused) return;
						flybyEl.style.animation = 'none';
						void flybyEl.offsetWidth;
						var dur = Math.max(8, Math.round(13 / Math.max(0.6, speed * 0.9)));
						flybyEl.style.animation = 'wseArcFly ' + dur + 's cubic-bezier(.32,.05,.62,.95) 1 forwards';
					}
					fTimer = setTimeout(launchFlyby, cfg.preview ? 300 : 2200);
					fInterval = setInterval(launchFlyby, 24000);
					cleanupFns.push(function(){
						clearTimeout(fTimer); clearInterval(fInterval); flybyEl.remove();
					});
				}

				// Greeting Banner (always visible in Preview mode!).
				var bannerDismissKey = 'wse_banner_dismissed_' + activeSlug;
				var bannerDismissed = false;
				if (!cfg.preview) {
					try {
						var bu = parseInt(localStorage.getItem(bannerDismissKey) || '0', 10);
						if (bu && Date.now() < bu) bannerDismissed = true;
					} catch(e) {}
				}
				var bannerMobileOk = !isMobile || !!cfg.preview || opt.banner_mobile_enabled === undefined || !!opt.banner_mobile_enabled;
				if ((opt.banner_enabled || !!cfg.preview) && opt.banner_text && !bannerDismissed && bannerMobileOk) {
					var bannerEl = document.createElement('div');
					bannerEl.setAttribute('role', 'region');
					bannerEl.setAttribute('aria-label', 'Seasonal greeting');
					var isTop = opt.banner_position === 'top';
					var topOffset = adminBarOffset + (activeSlug === 'christmas' && opt.extra ? 26 : 0);
					var animMode = opt.banner_anim || 'slide_stay';
					var staySec = Math.max(3, Math.min(60, parseInt(opt.banner_duration || 8, 10)));
					var bMargin = Math.max(0, Math.min(64, parseInt(opt.banner_side_margin !== undefined ? opt.banner_side_margin : 16, 10)));
					var bFont = isMobile ? '12px' : '13px';
					var hideTransform = isTop ? 'translateY(-140%)' : 'translate(-50%, 140%)';
					var showTransform = isTop ? 'translateY(0)' : 'translate(-50%, 0)';
					var baseStyle = 'position:fixed;z-index:' + (cfg.zIndex + 3) + ';box-sizing:border-box;display:flex;align-items:center;justify-content:center;gap:10px;background:' + (opt.banner_bg || '#0f3d26') + ';color:' + (opt.banner_color || '#f8f0d8') + ';font:600 ' + bFont + '/1.35 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.28);border:1px solid rgba(255,255,255,.16);pointer-events:auto;transition:transform .55s cubic-bezier(.22,1,.36,1),opacity .45s ease;';
					if (isTop) {
						bannerEl.style.cssText = baseStyle + 'left:' + (isMobile ? bMargin : 0) + 'px;right:' + (isMobile ? bMargin : 0) + 'px;top:' + topOffset + 'px;padding:' + (isMobile ? '8px 36px 8px 12px;border-radius:0 0 12px 12px;' : '9px 40px 9px 16px;');
					} else {
						var bPad = isMobile ? '8px 10px 8px 14px' : '9px 12px 9px 18px';
						bannerEl.style.cssText = baseStyle + 'left:50%;transform:' + showTransform + ';width:max-content;max-width:calc(100vw - ' + (bMargin * 2) + 'px);bottom:' + (activeSlug === 'christmas' && showAccent ? 22 : 16) + 'px;padding:' + bPad + ';border-radius:24px;text-align:center;';
					}
					if (animMode !== 'static') {
						bannerEl.style.transform = hideTransform;
						bannerEl.style.opacity = '0';
					}

					var textNode;
					if (opt.banner_link && /^https?:\/\//i.test(opt.banner_link)) {
						textNode = document.createElement('a');
						textNode.href = opt.banner_link;
						textNode.style.cssText = 'color:inherit;text-decoration:underline;text-underline-offset:2px;';
					} else {
						textNode = document.createElement('span');
					}
					textNode.textContent = opt.banner_text;
					bannerEl.appendChild(textNode);

					var closeBanner = document.createElement('button');
					closeBanner.type = 'button';
					closeBanner.textContent = '×';
					closeBanner.setAttribute('aria-label', 'Dismiss banner');
					closeBanner.style.cssText = 'background:rgba(255,255,255,.18);color:inherit;border:0;width:20px;height:20px;line-height:18px;border-radius:999px;cursor:pointer;font-size:14px;padding:0;flex:0 0 auto;' + (isTop ? 'position:absolute;right:10px;top:50%;transform:translateY(-50%);' : '');
					function dismissBanner() {
						bannerEl.style.transform = hideTransform;
						bannerEl.style.opacity = '0';
						setTimeout(function(){ bannerEl.remove(); }, 500);
					}
					closeBanner.addEventListener('click', function(){
						if (!cfg.preview) {
							try { localStorage.setItem(bannerDismissKey, String(Date.now() + 86400000)); } catch(e) {}
						}
						dismissBanner();
					});
					bannerEl.appendChild(closeBanner);
					document.body.appendChild(bannerEl);

					var bInTimer = null, bOutTimer = null;
					if (animMode !== 'static') {
						bInTimer = setTimeout(function(){
							bannerEl.style.transform = showTransform;
							bannerEl.style.opacity = '1';
						}, 450);
						if (animMode === 'slide_auto') {
							bOutTimer = setTimeout(dismissBanner, 450 + staySec * 1000);
						}
					}
					cleanupFns.push(function(){ clearTimeout(bInTimer); clearTimeout(bOutTimer); bannerEl.remove(); });
				}

				if (cfg.dismissButton || cfg.preview) {
					var btn = document.createElement('button');
					btn.type = 'button';
					btn.textContent = cfg.preview ? 'Preview: ' + activeSlug + ' ×' : '✕ Effects';
					btn.style.cssText = 'position:fixed;right:12px;bottom:14px;z-index:' + (cfg.zIndex + 4) + ';padding:5px 10px;border-radius:999px;border:1px solid rgba(0,0,0,.15);background:rgba(255,255,255,.9);color:#1f2937;font:600 11px/1.2 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;cursor:pointer;backdrop-filter:blur(4px);box-shadow:0 2px 8px rgba(0,0,0,.12);';
					btn.addEventListener('click', function(){
						if (!cfg.preview) {
							try { localStorage.setItem(dismissKey, String(Date.now() + 86400000)); } catch(e) {}
						}
						stop();
					});
					document.body.appendChild(btn);
					cleanupFns.push(function(){ btn.remove(); });
				}

				// Particle engine.
				var rand = function(a, b) { return a + Math.random() * (b - a); };
				var particles = [], fireworks = [], bats = [];
				var baseCounts = { christmas: 62, newyear: 50, valentines: 26, spring: 38, easter: 36, summer: 38, halloween: 30, rain: 78 };
				var count = Math.max(10, Math.round((baseCounts[activeSlug] || 40) * mult));
				var palettes = {
					newyear: ['#fde047', '#f59e0b', '#f43f5e', '#38bdf8', '#a78bfa', '#ffffff'],
					spring: ['#fbcfe8', '#f9a8d4', '#fce7f3', '#f472b6'],
					easter: ['#fbcfe8', '#fef08a', '#bae6fd', '#bbf7d0', '#ddd6fe'],
					halloween: ['#ea580c', '#c2410c', '#d97706', '#b45309', '#9a3412'],
					valentines: ['#f43f5e', '#fb7185', '#ec4899', '#fda4af']
				};
				var snowColor = (opt.snow_color && /^#[0-9a-f]{3,6}$/i.test(opt.snow_color)) ? opt.snow_color : '#ffffff';
				var snowShape = opt.snow_shape || 'mixed';

				function makeParticle(initial) {
					var p = {
						x: rand(0, W),
						y: initial ? rand(-H, H) : (activeSlug === 'valentines' ? H + 20 : -20),
						r: rand(2, 6), vx: rand(-0.6, 0.6), vy: rand(0.6, 1.8),
						a: rand(0, Math.PI * 2), va: rand(-0.04, 0.04),
						sway: rand(0.5, 1.8), alpha: rand(0.5, 1.0), color: '#ffffff', kind: 'default'
					};
					if (activeSlug === 'christmas') {
						p.kind = (snowShape === 'flakes') ? 'flake' : (snowShape === 'circles' ? 'circle' : (Math.random() < 0.45 ? 'flake' : 'circle'));
						p.r = p.kind === 'flake' ? rand(4.5, 9.5) : rand(1.6, 4.4);
						p.vy = rand(0.6, 1.7);
						p.color = snowColor;
					} else if (activeSlug === 'newyear') {
						p.w = rand(5, 10); p.h = rand(3, 6); p.vy = rand(1.2, 2.8);
						p.color = palettes.newyear[Math.floor(Math.random() * palettes.newyear.length)];
					} else if (activeSlug === 'valentines') {
						p.r = rand(6, 13); p.vy = -rand(0.5, 1.4);
						p.color = palettes.valentines[Math.floor(Math.random() * palettes.valentines.length)];
					} else if (activeSlug === 'spring') {
						p.r = rand(4, 9); p.vy = rand(0.7, 1.6); p.vx = rand(0.2, 0.9);
						p.color = palettes.spring[Math.floor(Math.random() * palettes.spring.length)];
					} else if (activeSlug === 'easter') {
						p.kind = (opt.extra && Math.random() < 0.3) ? 'egg' : 'petal';
						p.r = p.kind === 'egg' ? rand(6, 10) : rand(4, 8); p.vy = rand(0.7, 1.7);
						p.color = palettes.easter[Math.floor(Math.random() * palettes.easter.length)];
					} else if (activeSlug === 'summer') {
						p.y = rand(0, H); p.r = rand(1.8, 3.8); p.vx = rand(-0.35, 0.35); p.vy = rand(-0.35, 0.35);
						p.phase = rand(0, Math.PI * 2); p.color = Math.random() < 0.5 ? '#fde68a' : '#fef3c7';
					} else if (activeSlug === 'halloween') {
						p.r = rand(6, 12); p.vy = rand(0.9, 2.1); p.vx = rand(-0.5, 0.8);
						p.color = palettes.halloween[Math.floor(Math.random() * palettes.halloween.length)];
					} else if (activeSlug === 'rain') {
						p.r = rand(10, 20); p.vy = rand(6, 11); p.vx = -1.6; p.alpha = rand(0.25, 0.55);
					}
					if (p.w) p.w *= sizeMult;
					if (p.h) p.h *= sizeMult;
					p.r *= sizeMult;
					return p;
				}

				if (!(activeSlug === 'newyear' && opt.extra === 'fireworks')) {
					for (var i = 0; i < count; i++) particles.push(makeParticle(true));
				}

				if (activeSlug === 'halloween' && opt.extra) {
					for (var bi = 0; bi < Math.max(2, Math.round(3 * mult)); bi++) {
						bats.push({ x: rand(-100, W), y: rand(H * 0.08, H * 0.45), s: rand(0.65, 1.15), vx: rand(1.2, 2.4), phase: rand(0, Math.PI * 2) });
					}
				}

				function drawSnowflake(r, color) {
					ctx.strokeStyle = color;
					ctx.lineWidth = Math.max(0.9, r * 0.14);
					ctx.lineCap = 'round';
					ctx.beginPath();
					for (var k = 0; k < 6; k++) {
						var ang = (Math.PI / 3) * k;
						var x2 = Math.cos(ang) * r, y2 = Math.sin(ang) * r;
						ctx.moveTo(0, 0); ctx.lineTo(x2, y2);
						var bx = Math.cos(ang) * r * 0.58, by = Math.sin(ang) * r * 0.58;
						ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(ang + 0.65) * r * 0.34, by + Math.sin(ang + 0.65) * r * 0.34);
						ctx.moveTo(bx, by); ctx.lineTo(bx + Math.cos(ang - 0.65) * r * 0.34, by + Math.sin(ang - 0.65) * r * 0.34);
					}
					ctx.stroke();
				}

				function drawHeart(x, y, s, color) {
					ctx.fillStyle = color;
					ctx.beginPath();
					ctx.moveTo(x, y + s * 0.3);
					ctx.bezierCurveTo(x, y, x - s * 0.6, y, x - s * 0.6, y + s * 0.35);
					ctx.bezierCurveTo(x - s * 0.6, y + s * 0.7, x, y + s * 0.95, x, y + s * 1.15);
					ctx.bezierCurveTo(x, y + s * 0.95, x + s * 0.6, y + s * 0.7, x + s * 0.6, y + s * 0.35);
					ctx.bezierCurveTo(x + s * 0.6, y, x, y, x, y + s * 0.3);
					ctx.fill();
				}

				function drawBat(b, t) {
					var flap = Math.sin(t * 0.01 + b.phase) * 8;
					ctx.save(); ctx.translate(b.x, b.y); ctx.scale(b.s, b.s);
					ctx.fillStyle = 'rgba(24,24,27,0.75)';
					ctx.beginPath();
					ctx.moveTo(0, 0); ctx.quadraticCurveTo(-12, -10 - flap, -22, -flap * 0.4);
					ctx.quadraticCurveTo(-12, 4, -5, 4); ctx.lineTo(0, 8); ctx.lineTo(5, 4);
					ctx.quadraticCurveTo(12, 4, 22, -flap * 0.4); ctx.quadraticCurveTo(12, -10 - flap, 0, 0);
					ctx.fill(); ctx.restore();
				}

				function spawnFirework() {
					var cx = rand(W * 0.15, W * 0.85), cy = rand(H * 0.12, H * 0.48);
					var col = palettes.newyear[Math.floor(Math.random() * palettes.newyear.length)];
					var n = Math.round(24 * Math.min(1.4, mult));
					for (var i = 0; i < n; i++) {
						var ang = (Math.PI * 2 * i) / n + rand(-0.1, 0.1), spd = rand(1.4, 3.6);
						fireworks.push({ x: cx, y: cy, vx: Math.cos(ang) * spd, vy: Math.sin(ang) * spd, life: 1.0, decay: rand(0.012, 0.022), color: col, r: rand(1.6, 3.0) });
					}
				}

				var raf = null, running = true, paused = false, lastFw = 0;

				function tick(t) {
					if (!running) return;
					if (paused) { raf = requestAnimationFrame(tick); return; }

					ctx.clearRect(0, 0, W, H);
					ctx.globalAlpha = opacity;

					// Stardust trail behind the flying object (Christmas/New Year/Summer).
					if (flybyEl && (activeSlug === 'christmas' || activeSlug === 'newyear' || activeSlug === 'summer')) {
						var rect = flybyEl.getBoundingClientRect();
						if (rect.width > 0 && rect.right > 0 && rect.left < W && Math.random() < 0.75) {
							flybyTrail.push({
								x: rect.left + rect.width * 0.18 + rand(-8, 8),
								y: rect.top + rect.height * 0.65 + rand(-6, 6),
								r: rand(1.4, 3.2), life: 1.0, decay: rand(0.018, 0.032),
								color: Math.random() < 0.5 ? '#fef08a' : '#ffffff'
							});
						}
						for (var ti = flybyTrail.length - 1; ti >= 0; ti--) {
							var tr = flybyTrail[ti];
							tr.life -= tr.decay; tr.y += 0.35;
							if (tr.life <= 0) { flybyTrail.splice(ti, 1); continue; }
							ctx.save(); ctx.globalAlpha = opacity * tr.life;
							ctx.fillStyle = tr.color; ctx.shadowColor = '#facc15'; ctx.shadowBlur = 8;
							ctx.beginPath(); ctx.arc(tr.x, tr.y, tr.r * tr.life, 0, Math.PI * 2); ctx.fill();
							ctx.restore();
						}
					}

					for (var i = 0; i < particles.length; i++) {
						var p = particles[i];
						p.a += p.va * speed;
						if (activeSlug === 'summer') {
							p.x += p.vx * speed; p.y += p.vy * speed;
							if (p.x < -10) p.x = W + 10; if (p.x > W + 10) p.x = -10;
							if (p.y < -10) p.y = H + 10; if (p.y > H + 10) p.y = -10;
						} else if (activeSlug === 'rain') {
							p.x += p.vx * speed; p.y += p.vy * speed;
							if (p.y > H + 20 || p.x < -20) { particles[i] = makeParticle(false); particles[i].x = rand(0, W + 140); }
						} else {
							p.x += (p.vx + Math.sin(p.a) * p.sway * 0.5) * speed;
							p.y += p.vy * speed;
							if (activeSlug === 'valentines' && p.y < -30) particles[i] = makeParticle(false);
							else if (activeSlug !== 'valentines' && p.y > H + 30) particles[i] = makeParticle(false);
						}

						ctx.save();
						if (activeSlug === 'christmas') {
							ctx.globalAlpha = opacity * p.alpha;
							ctx.shadowColor = p.color; ctx.shadowBlur = p.kind === 'flake' ? 5 : 4;
							if (p.kind === 'flake') {
								ctx.translate(p.x, p.y); ctx.rotate(p.a);
								drawSnowflake(p.r, p.color);
							} else {
								ctx.fillStyle = p.color;
								ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
							}
						} else if (activeSlug === 'newyear') {
							ctx.translate(p.x, p.y); ctx.rotate(p.a); ctx.fillStyle = p.color;
							ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
						} else if (activeSlug === 'valentines') {
							ctx.globalAlpha = opacity * p.alpha; drawHeart(p.x, p.y, p.r, p.color);
						} else if (activeSlug === 'spring' || (activeSlug === 'easter' && p.kind === 'petal')) {
							ctx.translate(p.x, p.y); ctx.rotate(p.a); ctx.fillStyle = p.color;
							ctx.beginPath(); ctx.ellipse(0, 0, p.r, p.r * 0.55, 0, 0, Math.PI * 2); ctx.fill();
						} else if (activeSlug === 'easter' && p.kind === 'egg') {
							ctx.translate(p.x, p.y); ctx.rotate(Math.sin(p.a) * 0.35); ctx.fillStyle = p.color;
							ctx.beginPath(); ctx.ellipse(0, 0, p.r * 0.72, p.r, 0, 0, Math.PI * 2); ctx.fill();
							ctx.strokeStyle = 'rgba(255,255,255,0.8)'; ctx.lineWidth = 1.4;
							ctx.beginPath(); ctx.moveTo(-p.r * 0.65, 0); ctx.lineTo(p.r * 0.65, 0); ctx.stroke();
						} else if (activeSlug === 'summer') {
							var glow = 0.25 + 0.75 * Math.abs(Math.sin(t * 0.002 + p.phase));
							ctx.globalAlpha = opacity * glow; ctx.fillStyle = p.color;
							ctx.shadowColor = '#fbbf24'; ctx.shadowBlur = 10;
							ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
						} else if (activeSlug === 'halloween') {
							ctx.translate(p.x, p.y); ctx.rotate(p.a); ctx.fillStyle = p.color;
							ctx.beginPath(); ctx.ellipse(0, 0, p.r, p.r * 0.55, 0, 0, Math.PI * 2); ctx.fill();
							ctx.strokeStyle = 'rgba(67,20,7,0.45)'; ctx.lineWidth = 1;
							ctx.beginPath(); ctx.moveTo(-p.r, 0); ctx.lineTo(p.r, 0); ctx.stroke();
						} else if (activeSlug === 'rain') {
							ctx.globalAlpha = opacity * p.alpha; ctx.strokeStyle = 'rgba(148,163,184,0.85)'; ctx.lineWidth = 1.2;
							ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(p.x - 4, p.y + p.r); ctx.stroke();
						}
						ctx.restore();
					}

					if (activeSlug === 'newyear' && (opt.extra === 'fireworks' || opt.extra === 'both')) {
						if (t - lastFw > (1400 / Math.max(0.6, mult))) { spawnFirework(); lastFw = t; }
						for (var fi = fireworks.length - 1; fi >= 0; fi--) {
							var f = fireworks[fi];
							f.x += f.vx * speed; f.y += f.vy * speed; f.vy += 0.03 * speed; f.life -= f.decay * speed;
							if (f.life <= 0) { fireworks.splice(fi, 1); continue; }
							ctx.save(); ctx.globalAlpha = opacity * Math.max(0, f.life);
							ctx.fillStyle = f.color; ctx.shadowColor = f.color; ctx.shadowBlur = 6;
							ctx.beginPath(); ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2); ctx.fill(); ctx.restore();
						}
					}

					for (var bi = 0; bi < bats.length; bi++) {
						var b = bats[bi];
						b.x += b.vx * speed; b.y += Math.sin(t * 0.002 + b.phase) * 0.6;
						if (b.x > W + 60) { b.x = -60; b.y = rand(H * 0.08, H * 0.45); }
						drawBat(b, t);
					}

					raf = requestAnimationFrame(tick);
				}

				function onVisibility() { paused = document.hidden; }
				document.addEventListener('visibilitychange', onVisibility);
				cleanupFns.push(function(){ document.removeEventListener('visibilitychange', onVisibility); });

				function stop() {
					running = false;
					if (raf) cancelAnimationFrame(raf);
					for (var c = 0; c < cleanupFns.length; c++) cleanupFns[c]();
				}
				raf = requestAnimationFrame(tick);
			})();
			</script>
			<?php
		}
	}

	WSE_Seasonal_Effects::init();
}
