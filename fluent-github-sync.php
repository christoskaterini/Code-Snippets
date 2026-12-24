<?php
/**
 * Title: Fluent Snippets GitHub Sync
 * Author: Christos Kanotidis
 * Version: 1.2.0
 * Usage: Syncs shared PHP snippets from a GitHub repo into Fluent Snippets storage while keeping local ad-hoc snippets untouched. Fluent Snippets: Run on "Admin Only".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CK_Fluent_GitHub_Sync' ) ) {

	final class CK_Fluent_GitHub_Sync {

		const OPTION_SETTINGS   = 'ck_fs_sync_settings';
		const OPTION_STATE      = 'ck_fs_sync_state';
		const TRANSIENT_TREE    = 'ck_fs_sync_remote_tree';
		const TRANSIENT_FOLDERS = 'ck_fs_sync_remote_folders';
		const PAGE_SLUG         = 'ck-fluent-github-sync';
		const FILE_PREFIX       = 'lib-';
		const NONCE_SAVE        = 'ck_fs_sync_save';
		const NONCE_ACTION      = 'ck_fs_sync_action';

		public static function init() {
			if ( ! is_admin() ) {
				return;
			}
			add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
			add_action( 'admin_post_ck_fs_sync_save', array( __CLASS__, 'handle_save_settings' ) );
			add_action( 'admin_post_ck_fs_sync_run', array( __CLASS__, 'handle_sync_action' ) );
		}

		public static function register_menu() {
			add_options_page(
				'GitHub Snippet Sync',
				'GitHub Snippet Sync',
				'manage_options',
				self::PAGE_SLUG,
				array( __CLASS__, 'render_page' )
			);
		}

		private static function get_defaults() {
			return array(
				'repo'            => 'christoskaterini/Code-Snippets',
				'branch'          => 'main',
				'folders'         => 'snippets',
				'exclude_folders' => array(),
				'token'           => '',
			);
		}

		public static function get_settings() {
			$saved = get_option( self::OPTION_SETTINGS, array() );
			return wp_parse_args( is_array( $saved ) ? $saved : array(), self::get_defaults() );
		}

		private static function get_effective_token( $settings = null ) {
			if ( defined( 'CK_FS_SYNC_TOKEN' ) && CK_FS_SYNC_TOKEN ) {
				return (string) CK_FS_SYNC_TOKEN;
			}
			if ( null === $settings ) {
				$settings = self::get_settings();
			}
			return isset( $settings['token'] ) ? (string) $settings['token'] : '';
		}

		private static function get_storage_dir() {
			if ( defined( 'FLUENT_SNIPPETS_STORAGE_DIR' ) && FLUENT_SNIPPETS_STORAGE_DIR ) {
				return rtrim( FLUENT_SNIPPETS_STORAGE_DIR, '/\\' );
			}
			return rtrim( WP_CONTENT_DIR, '/\\' ) . '/fluent-snippet-storage';
		}

		private static function parse_folders( $folders_raw ) {
			if ( is_array( $folders_raw ) ) {
				$parts = array_map( 'trim', $folders_raw );
			} else {
				$parts = array_map( 'trim', explode( ',', (string) $folders_raw ) );
			}
			$clean = array();
			foreach ( $parts as $p ) {
				$p = trim( str_replace( '\\', '/', (string) $p ), '/' );
				if ( $p !== '' ) {
					$clean[] = $p;
				}
			}
			return array_values( array_unique( $clean ) );
		}

		private static function sanitize_repo( $repo ) {
			$repo = trim( (string) $repo );
			$repo = preg_replace( '#^https?://github\.com/#i', '', $repo );
			$repo = preg_replace( '#\.git$#i', '', $repo );
			$repo = trim( $repo, '/' );
			return preg_match( '#^[A-Za-z0-9._-]+/[A-Za-z0-9._-]+$#', $repo ) ? $repo : '';
		}

		private static function github_request( $url, $token = '', $raw = false ) {
			$headers = array(
				'User-Agent'           => 'WordPress-Fluent-Snippets-Sync/1.2',
				'X-GitHub-Api-Version' => '2022-11-28',
				'Accept'               => $raw ? 'application/vnd.github.raw+json' : 'application/vnd.github+json',
			);
			if ( $token !== '' ) {
				$headers['Authorization'] = 'Bearer ' . $token;
			}

			$response = wp_remote_get(
				$url,
				array(
					'headers' => $headers,
					'timeout' => 20,
				)
			);

			if ( is_wp_error( $response ) ) {
				return $response;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$body = wp_remote_retrieve_body( $response );

			if ( $code < 200 || $code >= 300 ) {
				$msg = 'GitHub API error (HTTP ' . $code . ').';
				$dec = json_decode( $body, true );
				if ( is_array( $dec ) && ! empty( $dec['message'] ) ) {
					$msg .= ' ' . sanitize_text_field( $dec['message'] );
				}
				return new WP_Error( 'ck_fs_sync_http_' . $code, $msg );
			}

			if ( $raw ) {
				return $body;
			}

			$data = json_decode( $body, true );
			if ( ! is_array( $data ) ) {
				return new WP_Error( 'ck_fs_sync_json', 'Invalid JSON returned by GitHub API.' );
			}
			return $data;
		}

		private static function is_path_excluded( $path, $excluded_folders ) {
			if ( empty( $excluded_folders ) ) {
				return false;
			}
			$dir = strpos( $path, '/' ) !== false ? dirname( $path ) : '';
			if ( $dir === '' ) {
				return false;
			}
			$dir_lower = strtolower( trim( $dir, '/' ) );
			$segments  = explode( '/', $dir_lower );

			foreach ( $excluded_folders as $ex ) {
				$ex_lower = strtolower( trim( $ex, '/' ) );
				if ( $ex_lower === '' ) {
					continue;
				}
				if ( $dir_lower === $ex_lower || strpos( $dir_lower, $ex_lower . '/' ) === 0 ) {
					return true;
				}
				if ( strpos( $ex_lower, '/' ) === false && in_array( $ex_lower, $segments, true ) ) {
					return true;
				}
			}
			return false;
		}

		private static function path_to_group( $remote_path ) {
			if ( strpos( $remote_path, '/' ) === false ) {
				return 'shared';
			}
			$dir = dirname( $remote_path );
			return sanitize_title( basename( $dir ) );
		}

		private static function fetch_remote_files( $force = false ) {
			if ( ! $force ) {
				$cached = get_transient( self::TRANSIENT_TREE );
				if ( is_array( $cached ) ) {
					return $cached;
				}
			}

			$settings = self::get_settings();
			$repo     = self::sanitize_repo( $settings['repo'] );
			$branch   = trim( (string) $settings['branch'] );
			$token    = self::get_effective_token( $settings );
			$folders  = self::parse_folders( $settings['folders'] );

			if ( ! $repo ) {
				return new WP_Error( 'ck_fs_sync_repo', 'Invalid GitHub repository format. Use owner/repo.' );
			}
			if ( $branch === '' ) {
				$branch = 'main';
			}

			$url  = sprintf( 'https://api.github.com/repos/%s/git/trees/%s?recursive=1', $repo, rawurlencode( $branch ) );
			$data = self::github_request( $url, $token, false );
			if ( is_wp_error( $data ) ) {
				return $data;
			}

			$tree       = isset( $data['tree'] ) && is_array( $data['tree'] ) ? $data['tree'] : array();
			$files      = array();
			$all_groups = array();

			foreach ( $tree as $item ) {
				if ( empty( $item['type'] ) || $item['type'] !== 'blob' || empty( $item['path'] ) ) {
					continue;
				}
				$path = $item['path'];
				if ( substr( strtolower( $path ), -4 ) !== '.php' ) {
					continue;
				}
				if ( basename( $path ) === 'fluent-github-sync.php' ) {
					continue;
				}
				if ( ! empty( $folders ) ) {
					$matched = false;
					foreach ( $folders as $folder ) {
						if ( strpos( $path, $folder . '/' ) === 0 ) {
							$matched = true;
							break;
						}
					}
					if ( ! $matched ) {
						continue;
					}
				}

				$group = self::path_to_group( $path );
				if ( ! isset( $all_groups[ $group ] ) ) {
					$all_groups[ $group ] = 0;
				}
				$all_groups[ $group ]++;

				$local_name     = self::path_to_local_filename( $path );
				$files[ $path ] = array(
					'path'       => $path,
					'sha'        => isset( $item['sha'] ) ? (string) $item['sha'] : '',
					'size'       => isset( $item['size'] ) ? (int) $item['size'] : 0,
					'local_file' => $local_name,
					'group'      => $group,
					'label'      => ucwords( str_replace( array( '-', '_' ), ' ', basename( $path, '.php' ) ) ),
				);
			}

			ksort( $all_groups );
			ksort( $files );
			set_transient( self::TRANSIENT_FOLDERS, $all_groups, 15 * MINUTE_IN_SECONDS );
			set_transient( self::TRANSIENT_TREE, $files, 15 * MINUTE_IN_SECONDS );
			return $files;
		}

		private static function path_to_local_filename( $remote_path ) {
			$base = basename( $remote_path, '.php' );
			$slug = sanitize_title( $base );
			if ( $slug === '' ) {
				$slug = substr( md5( $remote_path ), 0, 10 );
			}
			return self::FILE_PREFIX . $slug . '.php';
		}

		private static function parse_fluent_header( $content ) {
			$meta = array();
			if ( preg_match( '#//\s*<Internal Doc Start>\s*/\*(.*?)\*/#is', $content, $m ) ) {
				$lines = preg_split( '/\r\n|\r|\n/', $m[1] );
				foreach ( $lines as $line ) {
					if ( preg_match( '/^\s*\*?\s*@([a-zA-Z0-9_-]+)\s*:\s*(.*)\s*$/', $line, $kv ) ) {
						$meta[ strtolower( $kv[1] ) ] = trim( $kv[2] );
					}
				}
			}
			return $meta;
		}

		private static function extract_doc_block( $content ) {
			$head = substr( ltrim( $content ), 0, 4000 );
			if ( ! preg_match( '#^(?:<\?php\s*)?/\*\*(.*?)\*/#is', $head, $doc ) ) {
				if ( ! preg_match( '#^(?:<\?php\s*)?/\*(.*?)\*/#is', $head, $doc ) ) {
					return '';
				}
			}
			return $doc[1];
		}

		private static function extract_doc_field( $content, $keys ) {
			$block = self::extract_doc_block( $content );
			if ( $block === '' ) {
				return '';
			}
			foreach ( $keys as $key ) {
				if ( preg_match( '/^\s*\*?\s*' . preg_quote( $key, '/' ) . '\s*:\s*(.+)$/im', $block, $m ) ) {
					return trim( $m[1] );
				}
			}
			return '';
		}

		private static function strip_leading_php_tag( $code ) {
			$code = ltrim( $code );
			if ( strpos( $code, '<?php' ) === 0 ) {
				$code = substr( $code, 5 );
			}
			return ltrim( $code, "\r\n" );
		}

		private static function build_fluent_file( $remote_code, $remote_path, $existing_local_content = '' ) {
			$existing_meta = $existing_local_content !== '' ? self::parse_fluent_header( $existing_local_content ) : array();
			$remote_meta   = self::parse_fluent_header( $remote_code );

			$fallback_name = ucwords( str_replace( array( '-', '_' ), ' ', basename( $remote_path, '.php' ) ) );
			$title         = self::extract_doc_field( $remote_code, array( 'Title', 'Plugin Name' ) );
			$desc          = self::extract_doc_field( $remote_code, array( 'Description', 'Usage' ) );
			$group_default = self::path_to_group( $remote_path );

			$run_at_default = ( stripos( self::extract_doc_block( $remote_code ), 'Admin Only' ) !== false ) ? 'backend' : 'all';

			$name        = ! empty( $remote_meta['name'] ) ? $remote_meta['name'] : ( $title !== '' ? $title : $fallback_name );
			$description = ! empty( $remote_meta['description'] ) ? $remote_meta['description'] : $desc;
			$type        = ! empty( $remote_meta['type'] ) ? $remote_meta['type'] : 'PHP';
			$run_at      = ! empty( $existing_meta['run_at'] ) ? $existing_meta['run_at'] : ( ! empty( $remote_meta['run_at'] ) ? $remote_meta['run_at'] : $run_at_default );
			$priority    = ! empty( $existing_meta['priority'] ) ? $existing_meta['priority'] : ( ! empty( $remote_meta['priority'] ) ? $remote_meta['priority'] : '10' );
			$status      = ! empty( $existing_meta['status'] ) ? $existing_meta['status'] : 'draft';
			$group       = ! empty( $existing_meta['group'] ) ? $existing_meta['group'] : ( ! empty( $remote_meta['group'] ) ? $remote_meta['group'] : $group_default );
			$tags        = isset( $existing_meta['tags'] ) ? $existing_meta['tags'] : ( isset( $remote_meta['tags'] ) ? $remote_meta['tags'] : 'github-sync' );
			$condition   = ! empty( $existing_meta['condition'] ) ? $existing_meta['condition'] : ( ! empty( $remote_meta['condition'] ) ? $remote_meta['condition'] : '{"status":"no","run_if":"assertive","items":[[]]}' );

			$body = $remote_code;
			if ( preg_match( '#^<\?php\s*//\s*<Internal Doc Start>.*?//\s*<Internal Doc End>\s*\?>\s*#is', $body ) ) {
				$body = preg_replace( '#^<\?php\s*//\s*<Internal Doc Start>.*?//\s*<Internal Doc End>\s*\?>\s*#is', '', $body );
			} else {
				$body = self::strip_leading_php_tag( $body );
			}

			$clean_line = function ( $v ) {
				return trim( str_replace( array( "\r", "\n" ), ' ', (string) $v ) );
			};

			$now        = current_time( 'mysql' );
			$user_id    = get_current_user_id() ? get_current_user_id() : 1;
			$created_by = ! empty( $existing_meta['created_by'] ) ? $existing_meta['created_by'] : (string) $user_id;
			$created_at = ! empty( $existing_meta['created_at'] ) ? $existing_meta['created_at'] : $now;

			$header  = "<?php\n";
			$header .= "// <Internal Doc Start>\n";
			$header .= "/*\n";
			$header .= " * @name: " . $clean_line( $name ) . "\n";
			$header .= " * @tags: " . $clean_line( $tags ) . "\n";
			$header .= " * @description: " . $clean_line( $description ) . "\n";
			$header .= " * @type: " . $clean_line( $type ) . "\n";
			$header .= " * @status: " . $clean_line( $status ) . "\n";
			$header .= " * @created_by: " . $clean_line( $created_by ) . "\n";
			$header .= " * @created_at: " . $clean_line( $created_at ) . "\n";
			$header .= " * @updated_at: " . $clean_line( $now ) . "\n";
			$header .= " * @is_valid: 1\n";
			$header .= " * @updated_by: " . (int) $user_id . "\n";
			$header .= " * @priority: " . $clean_line( $priority ) . "\n";
			$header .= " * @group: " . $clean_line( $group ) . "\n";
			$header .= " * @condition: " . $clean_line( $condition ) . "\n";
			$header .= " * @load_as_file: \n";
			$header .= " * @run_at: " . $clean_line( $run_at ) . "\n";
			$header .= " */\n";
			$header .= "// <Internal Doc End> ?>\n";
			$header .= "<?php\n";

			if ( stripos( $body, 'ABSPATH' ) === false ) {
				$header .= "if ( ! defined( 'ABSPATH' ) ) { exit; }\n\n";
			}

			return $header . ltrim( $body, "\r\n" );
		}

		public static function handle_save_settings() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Unauthorized.' );
			}
			check_admin_referer( self::NONCE_SAVE );

			$current = self::get_settings();
			$repo    = isset( $_POST['repo'] ) ? self::sanitize_repo( wp_unslash( $_POST['repo'] ) ) : '';
			$branch  = isset( $_POST['branch'] ) ? sanitize_text_field( wp_unslash( $_POST['branch'] ) ) : 'main';
			$folders = isset( $_POST['folders'] ) ? sanitize_text_field( wp_unslash( $_POST['folders'] ) ) : '';
			$token   = isset( $_POST['token'] ) ? trim( (string) wp_unslash( $_POST['token'] ) ) : '';
			$clear   = ! empty( $_POST['clear_token'] );

			if ( ! empty( $_POST['exclude_folders_present'] ) ) {
				$raw_excluded    = isset( $_POST['exclude_folders'] ) && is_array( $_POST['exclude_folders'] ) ? wp_unslash( $_POST['exclude_folders'] ) : array();
				$exclude_folders = self::parse_folders( array_map( 'sanitize_text_field', $raw_excluded ) );
			} else {
				$exclude_folders = self::parse_folders( $current['exclude_folders'] );
			}

			if ( $clear ) {
				$new_token = '';
			} elseif ( $token !== '' ) {
				$new_token = $token;
			} else {
				$new_token = isset( $current['token'] ) ? $current['token'] : '';
			}

			update_option(
				self::OPTION_SETTINGS,
				array(
					'repo'            => $repo !== '' ? $repo : $current['repo'],
					'branch'          => $branch !== '' ? $branch : 'main',
					'folders'         => $folders,
					'exclude_folders' => $exclude_folders,
					'token'           => $new_token,
				),
				false
			);

			delete_transient( self::TRANSIENT_TREE );
			delete_transient( self::TRANSIENT_FOLDERS );
			self::redirect_with_notice( 'Settings saved.', 'success' );
		}

		public static function handle_sync_action() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Unauthorized.' );
			}
			check_admin_referer( self::NONCE_ACTION );

			$action = isset( $_POST['sync_do'] ) ? sanitize_key( wp_unslash( $_POST['sync_do'] ) ) : '';

			if ( $action === 'check' ) {
				$files = self::fetch_remote_files( true );
				if ( is_wp_error( $files ) ) {
					self::redirect_with_notice( $files->get_error_message(), 'error' );
				}
				$groups = get_transient( self::TRANSIENT_FOLDERS );
				$gcount = is_array( $groups ) ? count( $groups ) : 0;
				self::redirect_with_notice( sprintf( 'Fetched %d snippet(s) across %d folder(s).', count( $files ), $gcount ), 'success' );
			}

			if ( $action === 'save_exclusions' ) {
				$current      = self::get_settings();
				$raw_excluded = isset( $_POST['exclude_folders'] ) && is_array( $_POST['exclude_folders'] ) ? wp_unslash( $_POST['exclude_folders'] ) : array();
				$current['exclude_folders'] = self::parse_folders( array_map( 'sanitize_text_field', $raw_excluded ) );
				update_option( self::OPTION_SETTINGS, $current, false );
				self::redirect_with_notice( 'Folder visibility updated.', 'success' );
			}

			if ( $action === 'pull' ) {
				$selected = isset( $_POST['paths'] ) && is_array( $_POST['paths'] ) ? array_map( 'wp_unslash', $_POST['paths'] ) : array();
				if ( empty( $selected ) ) {
					self::redirect_with_notice( 'No snippets selected to sync.', 'warning' );
				}

				$files = self::fetch_remote_files( true );
				if ( is_wp_error( $files ) ) {
					self::redirect_with_notice( $files->get_error_message(), 'error' );
				}

				$storage_dir = self::get_storage_dir();
				if ( ! is_dir( $storage_dir ) && ! wp_mkdir_p( $storage_dir ) ) {
					self::redirect_with_notice( 'Fluent Snippets storage folder not found and could not be created: ' . $storage_dir, 'error' );
				}

				$settings = self::get_settings();
				$repo     = self::sanitize_repo( $settings['repo'] );
				$branch   = $settings['branch'] !== '' ? $settings['branch'] : 'main';
				$token    = self::get_effective_token( $settings );
				$state    = get_option( self::OPTION_STATE, array() );
				if ( ! is_array( $state ) ) {
					$state = array();
				}

				$synced = 0;
				$errors = array();

				foreach ( $selected as $path ) {
					if ( ! isset( $files[ $path ] ) ) {
						continue;
					}
					$info       = $files[ $path ];
					$local_name = sanitize_file_name( $info['local_file'] );
					if ( strpos( $local_name, self::FILE_PREFIX ) !== 0 ) {
						continue;
					}

					$encoded_path = implode( '/', array_map( 'rawurlencode', explode( '/', $path ) ) );
					$url          = sprintf( 'https://api.github.com/repos/%s/contents/%s?ref=%s', $repo, $encoded_path, rawurlencode( $branch ) );
					$raw_code     = self::github_request( $url, $token, true );

					if ( is_wp_error( $raw_code ) ) {
						$errors[] = $path . ': ' . $raw_code->get_error_message();
						continue;
					}

					$target_path = $storage_dir . DIRECTORY_SEPARATOR . $local_name;
					$existing    = file_exists( $target_path ) ? (string) file_get_contents( $target_path ) : '';
					$final_code  = self::build_fluent_file( $raw_code, $path, $existing );

					$written = @file_put_contents( $target_path, $final_code, LOCK_EX );
					if ( false === $written ) {
						$errors[] = $path . ': Failed to write ' . $local_name;
						continue;
					}

					$state[ $path ] = array(
						'sha'        => $info['sha'],
						'local_file' => $local_name,
						'synced_at'  => current_time( 'mysql' ),
					);
					$synced++;
				}

				update_option( self::OPTION_STATE, $state, false );

				$msg = sprintf( 'Synced %d snippet(s) into Fluent Snippets. New snippets start as Draft.', $synced );
				if ( ! empty( $errors ) ) {
					$msg .= ' Errors: ' . implode( ' | ', $errors );
					self::redirect_with_notice( $msg, 'warning' );
				}
				self::redirect_with_notice( $msg, 'success' );
			}

			self::redirect_with_notice( 'Unknown action.', 'error' );
		}

		private static function redirect_with_notice( $message, $type = 'success' ) {
			set_transient(
				'ck_fs_sync_notice_' . get_current_user_id(),
				array(
					'message' => $message,
					'type'    => $type,
				),
				60
			);
			wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) );
			exit;
		}

		public static function render_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$settings      = self::get_settings();
			$state         = get_option( self::OPTION_STATE, array() );
			$state         = is_array( $state ) ? $state : array();
			$has_const     = defined( 'CK_FS_SYNC_TOKEN' ) && CK_FS_SYNC_TOKEN;
			$has_token     = ! empty( $settings['token'] ) || $has_const;
			$storage_dir   = self::get_storage_dir();
			$storage_ok    = is_dir( $storage_dir ) && is_writable( $storage_dir );
			$excluded_list = self::parse_folders( $settings['exclude_folders'] );
			$excluded_map  = array_flip( array_map( 'strtolower', $excluded_list ) );

			$notice_key = 'ck_fs_sync_notice_' . get_current_user_id();
			$notice     = get_transient( $notice_key );
			if ( $notice ) {
				delete_transient( $notice_key );
			}

			$remote_files  = self::fetch_remote_files( false );
			$remote_groups = get_transient( self::TRANSIENT_FOLDERS );
			$remote_groups = is_array( $remote_groups ) ? $remote_groups : array();

			$connected       = ! is_wp_error( $remote_files ) && is_array( $remote_files );
			$open_settings   = ! $connected;
			$grouped_visible = array();
			$count_updates   = 0;
			$count_new       = 0;
			$count_uptodate  = 0;

			if ( $connected ) {
				foreach ( $remote_files as $path => $info ) {
					if ( self::is_path_excluded( $path, $excluded_list ) ) {
						continue;
					}
					$local_path   = $storage_dir . DIRECTORY_SEPARATOR . $info['local_file'];
					$local_exists = file_exists( $local_path );
					$saved_sha    = isset( $state[ $path ]['sha'] ) ? (string) $state[ $path ]['sha'] : '';
					$synced_at    = isset( $state[ $path ]['synced_at'] ) ? (string) $state[ $path ]['synced_at'] : '';
					$local_name   = $info['label'];
					$local_status = 'none';

					if ( $local_exists ) {
						$local_meta = self::parse_fluent_header( (string) file_get_contents( $local_path ) );
						if ( ! empty( $local_meta['name'] ) ) {
							$local_name = $local_meta['name'];
						}
						$local_status = ! empty( $local_meta['status'] ) ? $local_meta['status'] : 'draft';
					}

					if ( ! $local_exists ) {
						$sync_status = 'new';
						$count_new++;
					} elseif ( $saved_sha !== '' && $saved_sha === $info['sha'] ) {
						$sync_status = 'ok';
						$count_uptodate++;
					} else {
						$sync_status = 'update';
						$count_updates++;
					}

					$info['display_name'] = $local_name;
					$info['local_status'] = $local_status;
					$info['sync_status']  = $sync_status;
					$info['synced_at']    = $synced_at;
					$grouped_visible[ $info['group'] ][ $path ] = $info;
				}
				ksort( $grouped_visible );
			}
			?>
			<style>
				.ckfs-wrap { max-width: 1120px; }
				.ckfs-topbar {
					display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
					gap: 12px; background: #fff; border: 1px solid #dcdcde; border-radius: 6px;
					padding: 14px 18px; margin: 16px 0;
				}
				.ckfs-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; font-size: 13px; color: #3c434a; }
				.ckfs-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 5px; }
				.ckfs-dot-ok { background: #00a32a; }
				.ckfs-dot-warn { background: #dba617; }
				.ckfs-dot-err { background: #d63638; }
				.ckfs-card {
					background: #fff; border: 1px solid #dcdcde; border-radius: 6px; margin-bottom: 16px; overflow: hidden;
				}
				.ckfs-card > summary {
					padding: 12px 18px; cursor: pointer; font-weight: 600; font-size: 13.5px;
					background: #f6f7f7; border-bottom: 1px solid transparent; list-style: none;
				}
				.ckfs-card[open] > summary { border-bottom-color: #dcdcde; }
				.ckfs-card-body { padding: 16px 18px; }
				.ckfs-toolbar {
					display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
					gap: 10px; padding: 12px 16px; background: #f6f7f7; border-bottom: 1px solid #dcdcde;
				}
				.ckfs-chips { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
				.ckfs-chip {
					border: 1px solid #c3c4c7; background: #fff; color: #2c3338; border-radius: 999px;
					padding: 4px 12px; font-size: 12.5px; cursor: pointer; line-height: 1.5;
				}
				.ckfs-chip.is-active { background: #2271b1; border-color: #2271b1; color: #fff; }
				.ckfs-group-head {
					display: flex; align-items: center; justify-content: space-between;
					padding: 9px 16px; background: #f0f0f1; border-top: 1px solid #dcdcde; font-weight: 600; font-size: 13px;
				}
				.ckfs-group:first-child .ckfs-group-head { border-top: none; }
				.ckfs-table { width: 100%; border-collapse: collapse; }
				.ckfs-table td { padding: 10px 16px; border-top: 1px solid #f0f0f1; vertical-align: middle; font-size: 13px; }
				.ckfs-table tr:hover td { background: #f9fafb; }
				.ckfs-cb { width: 28px; }
				.ckfs-sub { color: #646970; font-size: 12px; margin-top: 2px; }
				.ckfs-pill {
					display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600;
				}
				.ckfs-pill-update { background: #fcf0f1; color: #b32d2e; }
				.ckfs-pill-new { background: #e8f3fb; color: #135e96; }
				.ckfs-pill-ok { background: #edfaef; color: #007017; }
				.ckfs-pill-pub { background: #edfaef; color: #007017; }
				.ckfs-pill-draft { background: #f0f0f1; color: #50575e; }
				.ckfs-pill-none { color: #8c8f94; font-weight: 400; }
				.ckfs-footer {
					display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
					gap: 10px; padding: 12px 16px; background: #f6f7f7; border-top: 1px solid #dcdcde;
				}
				.ckfs-folder-grid { display: flex; flex-wrap: wrap; gap: 8px 18px; align-items: center; }
				.ckfs-folder-tag { display: inline-flex; align-items: center; gap: 5px; font-size: 13px; }
			</style>

			<div class="wrap ckfs-wrap">
				<h1 style="display:flex; align-items:center; gap:10px;">
					GitHub Snippet Sync
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=fluent-snippets' ) ); ?>" class="page-title-action">Open Fluent Snippets</a>
				</h1>

				<?php if ( is_array( $notice ) ) : ?>
					<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible">
						<p><?php echo esc_html( $notice['message'] ); ?></p>
					</div>
				<?php endif; ?>

				<?php if ( ! $storage_ok ) : ?>
					<div class="notice notice-error">
						<p>Storage directory is missing or not writable: <code><?php echo esc_html( $storage_dir ); ?></code></p>
					</div>
				<?php endif; ?>

				<div class="ckfs-topbar">
					<div class="ckfs-meta">
						<span>
							<span class="ckfs-dot <?php echo $connected ? 'ckfs-dot-ok' : 'ckfs-dot-err'; ?>"></span>
							<strong><?php echo esc_html( $settings['repo'] ); ?></strong>
							<code><?php echo esc_html( $settings['branch'] ); ?></code>
						</span>
						<span>
							Token:
							<?php if ( $has_const ) : ?>
								<strong>wp-config.php</strong>
							<?php elseif ( ! empty( $settings['token'] ) ) : ?>
								<strong>Saved</strong>
							<?php else : ?>
								<span>None</span>
							<?php endif; ?>
						</span>
						<?php if ( $connected ) : ?>
							<span>
								<?php if ( $count_updates > 0 ) : ?>
									<strong style="color:#b32d2e;"><?php echo (int) $count_updates; ?> update(s)</strong> &middot;
								<?php endif; ?>
								<?php echo (int) $count_new; ?> new &middot;
								<?php echo (int) $count_uptodate; ?> up to date
							</span>
						<?php endif; ?>
					</div>
					<div style="display:flex; gap:8px; align-items:center;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0;">
							<input type="hidden" name="action" value="ck_fs_sync_run">
							<input type="hidden" name="sync_do" value="check">
							<?php wp_nonce_field( self::NONCE_ACTION ); ?>
							<button type="submit" class="button">Refresh from GitHub</button>
						</form>
					</div>
				</div>

				<details class="ckfs-card" <?php echo $open_settings ? 'open' : ''; ?>>
					<summary>Connection &amp; Credentials</summary>
					<div class="ckfs-card-body">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="ck_fs_sync_save">
							<?php wp_nonce_field( self::NONCE_SAVE ); ?>
							<table class="form-table" role="presentation" style="margin-top:0;">
								<tr>
									<th scope="row"><label for="ck_repo">GitHub Repository</label></th>
									<td>
										<input type="text" id="ck_repo" name="repo" class="regular-text" value="<?php echo esc_attr( $settings['repo'] ); ?>" placeholder="owner/repo">
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="ck_branch">Branch</label></th>
									<td>
										<input type="text" id="ck_branch" name="branch" class="regular-text" value="<?php echo esc_attr( $settings['branch'] ); ?>" placeholder="main">
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="ck_folders">Root Folder</label></th>
									<td>
										<input type="text" id="ck_folders" name="folders" class="regular-text" value="<?php echo esc_attr( $settings['folders'] ); ?>" placeholder="snippets">
										<p class="description">Subfolders inside <code><?php echo esc_html( $settings['folders'] ? $settings['folders'] : 'root' ); ?></code> are discovered automatically.</p>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="ck_token">GitHub Token</label></th>
									<td>
										<?php if ( $has_const ) : ?>
											<p><strong>Using <code>CK_FS_SYNC_TOKEN</code> from <code>wp-config.php</code>.</strong></p>
										<?php else : ?>
											<input type="password" id="ck_token" name="token" class="regular-text" autocomplete="new-password" placeholder="<?php echo $has_token ? 'Token saved (leave blank to keep)' : 'Optional for public repos'; ?>">
											<?php if ( $has_token ) : ?>
												<label style="margin-left:10px;"><input type="checkbox" name="clear_token" value="1"> Clear saved token</label>
											<?php endif; ?>
											<p class="description">Fine-grained token with <strong>Contents: Read-only</strong> (private repos only). Or define <code>CK_FS_SYNC_TOKEN</code> in <code>wp-config.php</code>.</p>
										<?php endif; ?>
									</td>
								</tr>
							</table>
							<?php submit_button( 'Save Connection Settings', 'primary', 'submit', false ); ?>
						</form>
					</div>
				</details>

				<?php if ( ! empty( $remote_groups ) || ! empty( $excluded_list ) ) : ?>
					<details class="ckfs-card" <?php echo ! empty( $excluded_list ) ? '' : ''; ?>>
						<summary>Folders on This Site (<?php echo (int) count( $grouped_visible ); ?> visible<?php echo ! empty( $excluded_list ) ? ', ' . (int) count( $excluded_list ) . ' excluded' : ''; ?>)</summary>
						<div class="ckfs-card-body">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="ck_fs_sync_run">
								<input type="hidden" name="sync_do" value="save_exclusions">
								<?php wp_nonce_field( self::NONCE_ACTION ); ?>
								<p class="description" style="margin-top:0; margin-bottom:10px;">Check any folder to <strong>exclude</strong> it from this site's sync list:</p>
								<div class="ckfs-folder-grid">
									<?php
									$display_groups = $remote_groups;
									foreach ( $excluded_list as $saved_ex ) {
										$found = false;
										foreach ( $display_groups as $g_name => $g_count ) {
											if ( strtolower( $g_name ) === strtolower( $saved_ex ) ) {
												$found = true;
												break;
											}
										}
										if ( ! $found ) {
											$display_groups[ $saved_ex ] = null;
										}
									}
									ksort( $display_groups );
									foreach ( $display_groups as $group_name => $count ) :
										$is_checked = isset( $excluded_map[ strtolower( $group_name ) ] );
									?>
										<label class="ckfs-folder-tag">
											<input type="checkbox" name="exclude_folders[]" value="<?php echo esc_attr( $group_name ); ?>" <?php checked( $is_checked ); ?>>
											<code><?php echo esc_html( $group_name ); ?></code>
											<span class="description"><?php echo null !== $count ? '(' . (int) $count . ')' : '(missing)'; ?></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p style="margin:12px 0 0;">
									<button type="submit" class="button">Apply Folder Visibility</button>
								</p>
							</form>
						</div>
					</details>
				<?php endif; ?>

				<?php if ( is_wp_error( $remote_files ) ) : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html( $remote_files->get_error_message() ); ?></p>
					</div>
				<?php elseif ( empty( $grouped_visible ) ) : ?>
					<div class="ckfs-card">
						<div class="ckfs-card-body">No snippets match the current folder settings.</div>
					</div>
				<?php else : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ckfs-sync-form" class="ckfs-card">
						<input type="hidden" name="action" value="ck_fs_sync_run">
						<input type="hidden" name="sync_do" value="pull">
						<?php wp_nonce_field( self::NONCE_ACTION ); ?>

						<div class="ckfs-toolbar">
							<div class="ckfs-chips" id="ckfs-chips">
								<button type="button" class="ckfs-chip is-active" data-group="all">All</button>
								<?php foreach ( $grouped_visible as $group_name => $items ) : ?>
									<button type="button" class="ckfs-chip" data-group="<?php echo esc_attr( $group_name ); ?>">
										<?php echo esc_html( $group_name ); ?> (<?php echo (int) count( $items ); ?>)
									</button>
								<?php endforeach; ?>
							</div>
							<div style="display:flex; gap:8px; align-items:center;">
								<input type="search" id="ckfs-search" placeholder="Search snippets..." style="width:200px;">
							</div>
						</div>

						<div id="ckfs-groups">
							<?php foreach ( $grouped_visible as $group_name => $items ) : ?>
								<div class="ckfs-group" data-group="<?php echo esc_attr( $group_name ); ?>">
									<div class="ckfs-group-head">
										<label style="display:flex; align-items:center; gap:8px; margin:0; cursor:pointer;">
											<input type="checkbox" class="ckfs-group-cb" data-group="<?php echo esc_attr( $group_name ); ?>">
											<span><?php echo esc_html( $group_name ); ?></span>
											<span class="description" style="font-weight:400;">(<?php echo (int) count( $items ); ?>)</span>
										</label>
									</div>
									<table class="ckfs-table">
										<tbody>
											<?php foreach ( $items as $path => $info ) :
												$sync_s = $info['sync_status'];
												$checked = ( $sync_s === 'update' );
												$search_hay = strtolower( $info['display_name'] . ' ' . $path . ' ' . $info['local_file'] . ' ' . $group_name );
											?>
												<tr class="ckfs-row" data-group="<?php echo esc_attr( $group_name ); ?>" data-sync="<?php echo esc_attr( $sync_s ); ?>" data-search="<?php echo esc_attr( $search_hay ); ?>">
													<td class="ckfs-cb">
														<input type="checkbox" name="paths[]" value="<?php echo esc_attr( $path ); ?>" class="ckfs-item-cb" data-group="<?php echo esc_attr( $group_name ); ?>" <?php checked( $checked ); ?>>
													</td>
													<td>
														<strong><?php echo esc_html( $info['display_name'] ); ?></strong>
														<div class="ckfs-sub"><code><?php echo esc_html( basename( $path ) ); ?></code> &rarr; <code><?php echo esc_html( $info['local_file'] ); ?></code></div>
													</td>
													<td style="width:140px;">
														<?php if ( $sync_s === 'update' ) : ?>
															<span class="ckfs-pill ckfs-pill-update">Update available</span>
														<?php elseif ( $sync_s === 'new' ) : ?>
															<span class="ckfs-pill ckfs-pill-new">New</span>
														<?php else : ?>
															<span class="ckfs-pill ckfs-pill-ok">Up to date</span>
														<?php endif; ?>
													</td>
													<td style="width:120px;">
														<?php if ( $info['local_status'] === 'published' ) : ?>
															<span class="ckfs-pill ckfs-pill-pub">Published</span>
														<?php elseif ( $info['local_status'] === 'draft' ) : ?>
															<span class="ckfs-pill ckfs-pill-draft">Draft</span>
														<?php else : ?>
															<span class="ckfs-pill-none">Not installed</span>
														<?php endif; ?>
													</td>
													<td style="width:145px; color:#646970; font-size:12px;">
														<?php echo $info['synced_at'] ? esc_html( $info['synced_at'] ) : '—'; ?>
													</td>
												</tr>
											<?php endforeach; ?>
										</tbody>
									</table>
								</div>
							<?php endforeach; ?>
						</div>

						<div class="ckfs-footer">
							<div style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
								<button type="button" class="button button-small" id="ckfs-sel-updates">Select updates</button>
								<button type="button" class="button button-small" id="ckfs-sel-new">Select new</button>
								<button type="button" class="button button-small" id="ckfs-sel-none">Clear</button>
								<span class="description" style="margin-left:6px;">Local snippets untouched &middot; Published/Draft preserved</span>
							</div>
							<button type="submit" class="button button-primary" id="ckfs-submit-btn">Sync Selected</button>
						</div>
					</form>

					<script>
					(function () {
						const form = document.getElementById('ckfs-sync-form');
						if (!form) return;
						const chips = form.querySelectorAll('.ckfs-chip');
						const search = document.getElementById('ckfs-search');
						const submitBtn = document.getElementById('ckfs-submit-btn');
						let activeGroup = 'all';

						function updateCount() {
							const n = form.querySelectorAll('.ckfs-item-cb:checked').length;
							submitBtn.textContent = n > 0 ? 'Sync Selected (' + n + ')' : 'Sync Selected';
						}

						function applyFilters() {
							const q = (search.value || '').trim().toLowerCase();
							form.querySelectorAll('.ckfs-group').forEach(function (grp) {
								const g = grp.getAttribute('data-group');
								let visibleRows = 0;
								grp.querySelectorAll('.ckfs-row').forEach(function (row) {
									const matchGroup = (activeGroup === 'all' || activeGroup === g);
									const matchSearch = (!q || row.getAttribute('data-search').indexOf(q) !== -1);
									const show = matchGroup && matchSearch;
									row.style.display = show ? '' : 'none';
									if (show) visibleRows++;
								});
								grp.style.display = visibleRows > 0 ? '' : 'none';
							});
						}

						chips.forEach(function (chip) {
							chip.addEventListener('click', function () {
								chips.forEach(function (c) { c.classList.remove('is-active'); });
								chip.classList.add('is-active');
								activeGroup = chip.getAttribute('data-group');
								applyFilters();
							});
						});

						search.addEventListener('input', applyFilters);

						form.querySelectorAll('.ckfs-group-cb').forEach(function (gcb) {
							gcb.addEventListener('change', function () {
								const g = gcb.getAttribute('data-group');
								form.querySelectorAll('.ckfs-row[data-group="' + g + '"]').forEach(function (row) {
									if (row.style.display !== 'none') {
										row.querySelector('.ckfs-item-cb').checked = gcb.checked;
									}
								});
								updateCount();
							});
						});

						form.querySelectorAll('.ckfs-item-cb').forEach(function (cb) {
							cb.addEventListener('change', updateCount);
						});

						document.getElementById('ckfs-sel-updates').addEventListener('click', function () {
							form.querySelectorAll('.ckfs-row').forEach(function (row) {
								row.querySelector('.ckfs-item-cb').checked = (row.getAttribute('data-sync') === 'update');
							});
							updateCount();
						});

						document.getElementById('ckfs-sel-new').addEventListener('click', function () {
							form.querySelectorAll('.ckfs-row').forEach(function (row) {
								row.querySelector('.ckfs-item-cb').checked = (row.getAttribute('data-sync') === 'new');
							});
							updateCount();
						});

						document.getElementById('ckfs-sel-none').addEventListener('click', function () {
							form.querySelectorAll('.ckfs-item-cb, .ckfs-group-cb').forEach(function (cb) { cb.checked = false; });
							updateCount();
						});

						updateCount();
					})();
					</script>
				<?php endif; ?>
			</div>
			<?php
		}
	}

	CK_Fluent_GitHub_Sync::init();
}
