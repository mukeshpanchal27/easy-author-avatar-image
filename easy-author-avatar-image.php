<?php
/**
 * Plugin Name: Easy Author Avatar Image
 * Description: Upload an author image right from your profile page with the click of a button.
 * Version: 1.6.1
 * Author: Mukesh Panchal
 * Author URI: https://mukeshpanchal.com/
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: easy-author-avatar-image
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'easy_author_avatar_image' ) ) {
	class easy_author_avatar_image {
		private $plugin_name = 'easy-author-avatar-image';
		private $version     = '1.6.1';

		/**
		 * Value stored in the core avatar_default option when the local default avatar is chosen.
		 */
		const DEFAULT_AVATAR_KEY = 'eaai_local';

		/**
		 * Option that holds the attachment ID of the local default avatar.
		 */
		const DEFAULT_AVATAR_OPTION = 'eaai_default_avatar';

		/**
		 * Option that turns off every avatar request to Gravatar.
		 */
		const DISABLE_GRAVATAR_OPTION = 'eaai_disable_gravatar';

		public function __construct() {
			add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles_scripts' ] );
			add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_discussion_scripts' ] );
			add_action( 'admin_init', [ $this, 'register_default_avatar_setting' ] );
			add_filter( 'avatar_defaults', [ $this, 'add_default_avatar_choice' ] );
			add_action( 'delete_attachment', [ $this, 'delete_default_avatar_for_attachment' ] );
			add_action( 'show_user_profile', [ $this, 'admin_author_img_upload' ] );
			add_action( 'edit_user_profile', [ $this, 'admin_author_img_upload' ] );
			add_action( 'personal_options_update', [ $this, 'author_save_custom_img' ] );
			add_action( 'edit_user_profile_update', [ $this, 'author_save_custom_img' ] );
			add_filter( 'pre_get_avatar_data', [ $this, 'filter_avatar_data' ], 10, 2 );
			add_action( 'delete_attachment', [ $this, 'delete_avatar_meta_for_attachment' ] );

			add_action( 'wp_head', [ $this, 'eaai_render_generator' ] );

			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ $this, 'eaai_plugin_action_links_add_settings' ] );
		}

		public function eaai_render_generator(): void {
			echo '<meta name="generator" content="easy-author-avatar-image ' . esc_attr( $this->version ) . '">' . "\n";
		}

		public function enqueue_styles_scripts( $hook_suffix ) {
			// The avatar field only appears on the profile screens.
			if ( ! in_array( $hook_suffix, array( 'profile.php', 'user-edit.php' ), true ) ) {
				return;
			}

			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/easy-author-avatar-image.css', array(), $this->version, 'all' );

			wp_enqueue_media();

			wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/easy-author-avatar-image.js', array( 'jquery', 'wp-a11y' ), $this->version, false );

			wp_localize_script(
				$this->plugin_name,
				'easy_author_avatar_image',
				array(
					'_media_title'           => __( 'Choose Profile Picture', 'easy-author-avatar-image' ),
					'_media_button_title'    => __( 'Select', 'easy-author-avatar-image' ),
					'_delete_button_conform' => __( 'Are you sure you want to remove this profile picture?', 'easy-author-avatar-image' ),
					'_upload_button_text'    => __( 'Upload New Profile Picture', 'easy-author-avatar-image' ),
					'_change_button_text'    => __( 'Change Profile Picture', 'easy-author-avatar-image' ),
				)
			);
		}

		/**
		 * Load the default avatar picker on Settings > Discussion.
		 *
		 * @param string $hook_suffix The current admin page.
		 */
		public function enqueue_discussion_scripts( $hook_suffix ) {
			if ( 'options-discussion.php' !== $hook_suffix ) {
				return;
			}

			wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/easy-author-avatar-image.css', array(), $this->version, 'all' );

			wp_enqueue_media();

			wp_enqueue_script( $this->plugin_name . '-settings', plugin_dir_url( __FILE__ ) . 'js/easy-author-avatar-image-settings.js', array( 'media-views' ), $this->version, true );

			wp_localize_script(
				$this->plugin_name . '-settings',
				'eaaiDefaultAvatar',
				array(
					'title'  => __( 'Choose Default Avatar', 'easy-author-avatar-image' ),
					'button' => __( 'Use as Default Avatar', 'easy-author-avatar-image' ),
					'change' => __( 'Change Image', 'easy-author-avatar-image' ),
				)
			);
		}

		/**
		 * Save the default avatar image with the other Discussion settings.
		 */
		public function register_default_avatar_setting() {
			register_setting(
				'discussion',
				self::DEFAULT_AVATAR_OPTION,
				array(
					'type'              => 'integer',
					'default'           => 0,
					'sanitize_callback' => array( $this, 'sanitize_default_avatar' ),
				)
			);

			register_setting(
				'discussion',
				self::DISABLE_GRAVATAR_OPTION,
				array(
					'type'              => 'boolean',
					'default'           => false,
					'sanitize_callback' => array( $this, 'sanitize_checkbox' ),
				)
			);

			// Core hides rows with this class when "Show Avatars" is off.
			add_settings_field(
				self::DISABLE_GRAVATAR_OPTION,
				__( 'Gravatar', 'easy-author-avatar-image' ),
				array( $this, 'render_disable_gravatar_field' ),
				'discussion',
				'avatars',
				array(
					'class' => 'avatar-settings' . ( get_option( 'show_avatars' ) ? '' : ' hide-if-js' ),
				)
			);
		}

		/**
		 * Store a checkbox as 1 or 0.
		 *
		 * @param mixed $value Submitted value.
		 * @return int
		 */
		public function sanitize_checkbox( $value ) {
			return empty( $value ) ? 0 : 1;
		}

		/**
		 * Print the "Never load avatars from Gravatar" checkbox on Settings > Discussion.
		 */
		public function render_disable_gravatar_field() {
			?>
			<label for="<?php echo esc_attr( self::DISABLE_GRAVATAR_OPTION ); ?>">
				<input type="checkbox" id="<?php echo esc_attr( self::DISABLE_GRAVATAR_OPTION ); ?>" name="<?php echo esc_attr( self::DISABLE_GRAVATAR_OPTION ); ?>" value="1" <?php checked( self::is_gravatar_disabled() ); ?> />
				<?php esc_html_e( 'Never load avatars from Gravatar', 'easy-author-avatar-image' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'People without their own profile picture see the Default Avatar from this site instead. Mystery Person, Blank and Local image work without Gravatar. Gravatar Logo and the generated choices, such as Identicon, are made by Gravatar, so they show Mystery Person while this is on.', 'easy-author-avatar-image' ); ?>
			</p>
			<?php
		}

		/**
		 * Accept only image attachments as the default avatar.
		 *
		 * @param mixed $value Submitted attachment ID.
		 * @return int Attachment ID, or 0.
		 */
		public function sanitize_default_avatar( $value ) {
			$attachment_id = absint( $value );

			return ( $attachment_id && wp_attachment_is_image( $attachment_id ) ) ? $attachment_id : 0;
		}

		/**
		 * Add the local image to the "Default Avatar" choices on Settings > Discussion.
		 *
		 * WordPress prints each choice's label without escaping, so the label can hold
		 * the picker button and the hidden field. WordPress adds the radio button and a
		 * preview, which filter_avatar_data() fills with the chosen image.
		 *
		 * @param array $defaults Default avatar choices, keyed by value.
		 * @return array
		 */
		public function add_default_avatar_choice( $defaults ) {
			$attachment_id = (int) get_option( self::DEFAULT_AVATAR_OPTION, 0 );
			$has_image     = $attachment_id && wp_get_attachment_image_url( $attachment_id );

			ob_start();
			?>
			<?php esc_html_e( 'Local image', 'easy-author-avatar-image' ); ?>
			<input type="hidden" name="<?php echo esc_attr( self::DEFAULT_AVATAR_OPTION ); ?>" id="eaai-default-avatar-id" value="<?php echo $has_image ? esc_attr( (string) $attachment_id ) : ''; ?>" />
			<button type="button" class="button" id="eaai-default-avatar-choose">
				<?php $has_image ? esc_html_e( 'Change Image', 'easy-author-avatar-image' ) : esc_html_e( 'Choose Image', 'easy-author-avatar-image' ); ?>
			</button>
			<span class="description eaai-default-avatar-description">
				<?php esc_html_e( 'Shown to everyone without their own profile picture, including people who have a Gravatar. These avatars are not loaded from Gravatar.', 'easy-author-avatar-image' ); ?>
			</span>
			<?php
			$defaults[ self::DEFAULT_AVATAR_KEY ] = trim( (string) ob_get_clean() );

			return $defaults;
		}

		/**
		 * Stop using the default avatar image when it is deleted from the Media Library.
		 *
		 * @param int $post_id The attachment being deleted.
		 */
		public function delete_default_avatar_for_attachment( $post_id ) {
			if ( (int) get_option( self::DEFAULT_AVATAR_OPTION, 0 ) !== (int) $post_id ) {
				return;
			}

			delete_option( self::DEFAULT_AVATAR_OPTION );
			self::reset_avatar_default();
		}

		/**
		 * Switch the "Default Avatar" setting back to Mystery Person when it uses the local image.
		 *
		 * Without the plugin, WordPress would send the unknown value to Gravatar.
		 */
		public static function reset_avatar_default() {
			if ( self::DEFAULT_AVATAR_KEY === get_option( 'avatar_default' ) ) {
				update_option( 'avatar_default', 'mystery' );
			}
		}

		public function admin_author_img_upload( $user ) {

			if ( ! current_user_can( 'edit_user', $user->ID ) || ! current_user_can( 'upload_files' ) ) {
				return false;
			}

			$avatar     = get_user_meta( $user->ID, 'easy-author-avatar-profile-image', true );
			$avatar_url = wp_get_attachment_image_url( $avatar );

			$button_class = ! $avatar_url ? ' easy-author-avatar-image-hide' : '';
			?>

			<div class="easy-author-avatar-image-upload-wrap" id="easy-author-avatar-image-upload-wrap">
				<input type="hidden" id="easy-author-avatar-image-id" class="easy-author-avatar-image-input" name="easy-author-avatar-image-id" value="<?php echo isset( $avatar ) ? esc_attr( $avatar ) : ''; ?>">
				<h2><?php esc_html_e( 'Easy Author Avatar Image', 'easy-author-avatar-image' ); ?></h2>

				<table class="easy-author-avatar-image-form-table">
					<tbody>
						<tr class="easy-author-avatar-image-user-profile-picture">
							<th><?php esc_html_e( 'Profile Picture', 'easy-author-avatar-image' ); ?></th>
							<td>
								<img class="avatar avatar-96 photo easy-author-avatar-img<?php echo esc_attr( $button_class ); ?>" id="easy-author-avatar-image-custom" src="<?php echo $avatar_url ? esc_url( $avatar_url ) : ''; ?>" width="96" height="96" alt="" />

								<div class="easy-author-avatar-image-upload-action">

									<button type="button" class="button easy-author-avatar-image-upload" id="easy-author-avatar-image-upload">
										<?php
										if ( $avatar_url ) {
											echo esc_html__( 'Change Profile Picture', 'easy-author-avatar-image' );
										} else {
											echo esc_html__( 'Upload New Profile Picture', 'easy-author-avatar-image' );
										}
										?>
									</button>
									<button type="button" id="easy-author-avatar-image-delete-btn" class="button easy-author-avatar-image-remove <?php echo esc_attr( $button_class ); ?>">
										<?php esc_html_e( 'Delete profile picture', 'easy-author-avatar-image' ); ?>
									</button>
								</div>

								<div id="easy-author-avatar-image-notice" class="notice notice-warning inline easy-author-avatar-image-notice easy-author-avatar-image-hide">
									<p>
										<?php
										// Name the same button the screen shows at the bottom of the form.
										if ( defined( 'IS_PROFILE_PAGE' ) && IS_PROFILE_PAGE ) {
											esc_html_e( 'Press "Update Profile" to save this change.', 'easy-author-avatar-image' );
										} else {
											esc_html_e( 'Press "Update User" to save this change.', 'easy-author-avatar-image' );
										}
										?>
									</p>
								</div>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			<?php
		}

		public function delete_avatar_meta_for_attachment( $post_id ) {
			$post_id = (int) $post_id;

			// Find the users first, so the action below can name them. User meta is
			// shared by every site on a network, so search all sites.
			$user_ids = get_users(
				array(
					'blog_id'    => 0,
					'fields'     => 'ID',
					'meta_key'   => 'easy-author-avatar-profile-image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => (string) $post_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);

			// Remove this attachment from every user who uses it as their avatar.
			delete_metadata( 'user', 0, 'easy-author-avatar-profile-image', $post_id, true );

			foreach ( $user_ids as $user_id ) {
				/** This action is documented in easy-author-avatar-image.php */
				do_action( 'eaai_avatar_deleted', (int) $user_id, $post_id );
			}
		}

		public function author_save_custom_img( $user_id ) {

			// Match the render check: the field is only shown to users who can upload files.
			if ( ! current_user_can( 'edit_user', $user_id ) || ! current_user_can( 'upload_files' ) ) {
				return;
			}

			// Core verifies the update-user_{$user_id} nonce before this hook fires.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( ! isset( $_POST['easy-author-avatar-image-id'] ) ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$attachment_id     = absint( wp_unslash( $_POST['easy-author-avatar-image-id'] ) );
			$old_attachment_id = (int) get_user_meta( $user_id, 'easy-author-avatar-profile-image', true );

			if ( $attachment_id ) {
				// Only accept image attachments.
				if ( ! wp_attachment_is_image( $attachment_id ) ) {
					return;
				}

				// Saving the profile without changing the avatar is not an update.
				if ( $attachment_id === $old_attachment_id ) {
					return;
				}

				update_user_meta( $user_id, 'easy-author-avatar-profile-image', $attachment_id );

				/**
				 * Fires after a user's avatar is set or changed.
				 *
				 * @since 1.7
				 *
				 * @param int $user_id           The user ID.
				 * @param int $attachment_id     The new avatar attachment ID.
				 * @param int $old_attachment_id The previous avatar attachment ID, or 0 when the user had none.
				 */
				do_action( 'eaai_avatar_updated', (int) $user_id, $attachment_id, $old_attachment_id );
				return;
			}

			delete_user_meta( $user_id, 'easy-author-avatar-profile-image' );

			if ( $old_attachment_id ) {
				/**
				 * Fires after a user's avatar is removed.
				 *
				 * This runs when the user deletes the avatar on their profile, and when the
				 * avatar image is deleted from the Media Library.
				 *
				 * @since 1.7
				 *
				 * @param int $user_id           The user ID.
				 * @param int $old_attachment_id The removed avatar attachment ID.
				 */
				do_action( 'eaai_avatar_deleted', (int) $user_id, $old_attachment_id );
			}
		}

		/**
		 * Use the custom avatar for every avatar WordPress builds.
		 *
		 * This filter runs inside get_avatar_data(), so it covers get_avatar(),
		 * get_avatar_url(), the REST API and the block editor. Setting 'url'
		 * here also stops WordPress from building a Gravatar URL.
		 *
		 * @param array $args        Avatar arguments, already processed by WordPress.
		 * @param mixed $id_or_email User ID, email, WP_User, WP_Post or WP_Comment.
		 * @return array Avatar arguments.
		 */
		public function filter_avatar_data( $args, $id_or_email ) {
			// Another plugin has already chosen an avatar.
			if ( isset( $args['url'] ) ) {
				return $args;
			}

			// WordPress shows no avatar for some comment types, such as pingbacks.
			if ( $this->is_comment_without_avatar( $id_or_email ) ) {
				return $args;
			}

			// The default avatar is asked for, for example on Settings > Discussion.
			if ( ! empty( $args['force_default'] ) ) {
				return $this->apply_default_avatar( $args );
			}

			$user_id       = $this->get_avatar_user_id( $id_or_email );
			$attachment_id = $user_id ? (int) get_user_meta( $user_id, 'easy-author-avatar-profile-image', true ) : 0;
			$url           = $attachment_id ? $this->get_image_url( $attachment_id, $args ) : false;

			// No custom avatar, or its image no longer exists.
			if ( ! $url ) {
				return $this->apply_default_avatar( $args );
			}

			$args['url']          = $url;
			$args['found_avatar'] = true;

			return $this->apply_alt_text( $args, $attachment_id );
		}

		/**
		 * Use the local default avatar when the "Default Avatar" setting selects it.
		 *
		 * @param array $args Avatar arguments.
		 * @return array Avatar arguments.
		 */
		private function apply_default_avatar( $args ) {
			if ( self::DEFAULT_AVATAR_KEY === $args['default'] ) {
				$attachment_id = (int) get_option( self::DEFAULT_AVATAR_OPTION, 0 );
				$url           = $attachment_id ? $this->get_image_url( $attachment_id, $args ) : false;

				if ( $url ) {
					// found_avatar stays false, so get_avatar() adds the avatar-default class.
					$args['url'] = $url;

					return $this->apply_alt_text( $args, $attachment_id );
				}

				// No image is chosen, or it no longer exists. Gravatar does not know our
				// value, so ask it for Mystery Person instead.
				$args['default'] = 'mm';
			}

			if ( self::is_gravatar_disabled() ) {
				$args['url'] = self::get_local_fallback_url( $args['default'] );
			}

			return $args;
		}

		/**
		 * Whether the "Never load avatars from Gravatar" setting is on.
		 *
		 * @return bool
		 */
		public static function is_gravatar_disabled() {
			return (bool) get_option( self::DISABLE_GRAVATAR_OPTION, false );
		}

		/**
		 * Get a local image for a core "Default Avatar" choice, for use without Gravatar.
		 *
		 * Blank uses the transparent image that WordPress ships. Every other choice uses
		 * the plugin's own Mystery Person image. Gravatar Logo and the generated choices,
		 * such as Identicon, are made by Gravatar, so they have no local version.
		 *
		 * @param string|false $default_avatar The "Default Avatar" value, after WordPress maps it.
		 * @return string Image URL.
		 */
		public static function get_local_fallback_url( $default_avatar ) {
			if ( 'blank' === $default_avatar ) {
				return includes_url( 'images/blank.gif' );
			}

			return plugins_url( 'images/mystery-person.svg', __FILE__ );
		}

		/**
		 * Get the URL of an image at the requested avatar size.
		 *
		 * @param int   $attachment_id Image attachment ID.
		 * @param array $args          Avatar arguments.
		 * @return string|false Image URL, or false when the image does not exist.
		 */
		private function get_image_url( $attachment_id, $args ) {
			$size = (int) $args['size'];

			return wp_get_attachment_image_url( $attachment_id, [ $size, $size ] );
		}

		/**
		 * Use the image's Media Library alt text when the caller gave none.
		 *
		 * @param array $args          Avatar arguments.
		 * @param int   $attachment_id Image attachment ID.
		 * @return array Avatar arguments.
		 */
		private function apply_alt_text( $args, $attachment_id ) {
			if ( empty( $args['alt'] ) ) {
				$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
				if ( '' !== $alt ) {
					$args['alt'] = $alt;
				}
			}

			return $args;
		}

		/**
		 * Whether the avatar request is for a comment type that WordPress shows no avatar for.
		 *
		 * @param mixed $id_or_email User ID, email, WP_User, WP_Post or WP_Comment.
		 * @return bool
		 */
		private function is_comment_without_avatar( $id_or_email ) {
			if ( is_object( $id_or_email ) && isset( $id_or_email->comment_ID ) ) {
				$id_or_email = get_comment( $id_or_email );
			}

			return $id_or_email instanceof WP_Comment && ! is_avatar_comment_type( get_comment_type( $id_or_email ) );
		}

		/**
		 * Find the user an avatar request is for, the same way get_avatar_data() does.
		 *
		 * @param mixed $id_or_email User ID, email, WP_User, WP_Post or WP_Comment.
		 * @return int User ID, or 0 when no user matches.
		 */
		private function get_avatar_user_id( $id_or_email ) {
			if ( is_object( $id_or_email ) && isset( $id_or_email->comment_ID ) ) {
				$id_or_email = get_comment( $id_or_email );
			}

			$user = false;

			if ( is_numeric( $id_or_email ) ) {
				$user = get_user_by( 'id', absint( $id_or_email ) );
			} elseif ( is_string( $id_or_email ) ) {
				$user = get_user_by( 'email', $id_or_email );
			} elseif ( $id_or_email instanceof WP_User ) {
				$user = $id_or_email;
			} elseif ( $id_or_email instanceof WP_Post ) {
				$user = get_user_by( 'id', (int) $id_or_email->post_author );
			} elseif ( $id_or_email instanceof WP_Comment ) {
				// filter_avatar_data() has already skipped comment types without avatars.
				if ( ! empty( $id_or_email->user_id ) ) {
					$user = get_user_by( 'id', (int) $id_or_email->user_id );
				}

				// A registered user who commented while logged out.
				if ( ! $user && ! empty( $id_or_email->comment_author_email ) ) {
					$user = get_user_by( 'email', $id_or_email->comment_author_email );
				}
			}

			return $user ? (int) $user->ID : 0;
		}

		public function eaai_plugin_action_links_add_settings( $links ) {
			if ( ! is_array( $links ) ) {
				return $links;
			}

			if ( ! current_user_can( 'edit_user', get_current_user_id() ) ) {
				return $links;
			}

			// Add link as the first plugin action link.
			$settings_link = sprintf(
				'<a href="%s">%s</a>',
				esc_url( get_edit_profile_url() . '#easy-author-avatar-image-upload-wrap' ),
				esc_html__( 'Add Profile Picture', 'easy-author-avatar-image' )
			);

			return array_merge(
				array( 'settings' => $settings_link ),
				$links
			);
		}
	}

	$eaai_plugin = new easy_author_avatar_image();

	register_deactivation_hook( __FILE__, array( 'easy_author_avatar_image', 'reset_avatar_default' ) );
}
