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

		public function __construct() {
			add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_styles_scripts' ] );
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

			// Keep the default avatar when it is asked for, for example on Settings > Discussion.
			if ( ! empty( $args['force_default'] ) ) {
				return $args;
			}

			$user_id = $this->get_avatar_user_id( $id_or_email );
			if ( ! $user_id ) {
				return $args;
			}

			$attachment_id = (int) get_user_meta( $user_id, 'easy-author-avatar-profile-image', true );
			if ( ! $attachment_id ) {
				return $args;
			}

			$size = (int) $args['size'];
			$url  = wp_get_attachment_image_url( $attachment_id, [ $size, $size ] );

			// Keep the default avatar when the attachment no longer exists.
			if ( ! $url ) {
				return $args;
			}

			$args['url']          = $url;
			$args['found_avatar'] = true;

			// Use the image's Media Library alt text when the caller gave none.
			if ( empty( $args['alt'] ) ) {
				$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
				if ( '' !== $alt ) {
					$args['alt'] = $alt;
				}
			}

			return $args;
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
				// WordPress shows no avatar for some comment types, such as pingbacks.
				if ( ! is_avatar_comment_type( get_comment_type( $id_or_email ) ) ) {
					return 0;
				}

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

	$easy_author_avatar_image = new easy_author_avatar_image();
}
