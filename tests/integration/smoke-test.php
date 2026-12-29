<?php
/**
 * Integration smoke test for Easy Author Avatar Image.
 *
 * Run it inside a WordPress site with the plugin active:
 *
 *     npm run wp-env run cli -- wp eval-file wp-content/plugins/easy-author-avatar-image/tests/integration/smoke-test.php
 *
 * It creates its own users, images, a post and comments, so run it on a
 * throwaway site only. It ends by running uninstall.php. The script exits
 * with an error when any check fails.
 *
 * @package easy-author-avatar-image
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * Collects check results.
 */
final class EAAI_Smoke_Test {

	/**
	 * Number of failed checks.
	 *
	 * @var int
	 */
	public $failed = 0;

	/**
	 * Number of passed checks.
	 *
	 * @var int
	 */
	public $passed = 0;

	/**
	 * Records and prints one check.
	 *
	 * @param string $label  What the check tests.
	 * @param bool   $result Whether it passed.
	 * @param string $detail Extra detail to print.
	 */
	public function check( $label, $result, $detail = '' ) {
		if ( $result ) {
			++$this->passed;
		} else {
			++$this->failed;
		}
		WP_CLI::log( ( $result ? 'PASS  ' : 'FAIL  ' ) . $label . ( '' !== $detail ? "  [$detail]" : '' ) );
	}

	/**
	 * Creates a square JPEG image attachment.
	 *
	 * @param string $name Base file name.
	 * @param int[]  $rgb  Fill colour.
	 * @param int    $px   Width and height in pixels.
	 * @return int Attachment ID.
	 */
	public static function image( $name, $rgb, $px ) {
		$im = imagecreatetruecolor( $px, $px );
		imagefill( $im, 0, 0, (int) imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
		$upload = wp_upload_bits( $name . '.jpg', null, '' );
		imagejpeg( $im, $upload['file'] );

		$id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => $name,
				'post_status'    => 'inherit',
			),
			$upload['file']
		);
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );

		return $id;
	}

	/**
	 * Finds the plugin instance through one of its hooks.
	 *
	 * @return easy_author_avatar_image|null
	 */
	public static function plugin() {
		global $wp_filter;

		foreach ( $wp_filter['personal_options_update']->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( is_array( $callback['function'] ) && $callback['function'][0] instanceof easy_author_avatar_image ) {
					return $callback['function'][0];
				}
			}
		}

		return null;
	}

	/**
	 * Runs every check.
	 */
	public static function run() {
		$t      = new EAAI_Smoke_Test();
		$plugin = self::plugin();
		$has    = static function ( $haystack, $needle ) {
			return false !== strpos( (string) $haystack, $needle );
		};
		$alt_of = static function ( $html ) {
			return preg_match( "/alt='([^']*)'/", $html, $m ) ? $m[1] : '(none)';
		};

		WP_CLI::log( 'PHP ' . PHP_VERSION . ', WordPress ' . get_bloginfo( 'version' ) );

		$t->check( 'Plugin is active and its instance is found', $plugin instanceof easy_author_avatar_image );
		if ( ! $plugin ) {
			WP_CLI::error( 'The plugin is not loaded. Stopping.' );
		}

		// Test data.
		$red  = self::image( 'eaai-smoke-red', array( 200, 40, 40 ), 1200 );
		$blue = self::image( 'eaai-smoke-blue', array( 40, 40, 200 ), 600 );
		update_post_meta( $red, '_wp_attachment_image_alt', 'Red test avatar' );

		$author = wp_insert_user(
			array(
				'user_login'   => 'eaai_smoke_author',
				'user_email'   => 'eaai_smoke_author@example.test',
				'user_pass'    => wp_generate_password(),
				'role'         => 'author',
				'display_name' => 'Smoke Author',
			)
		);
		$plain  = wp_insert_user(
			array(
				'user_login' => 'eaai_smoke_plain',
				'user_email' => 'eaai_smoke_plain@example.test',
				'user_pass'  => wp_generate_password(),
				'role'       => 'author',
			)
		);
		update_user_meta( $author, 'easy-author-avatar-profile-image', $red );

		$post = wp_insert_post(
			array(
				'post_title'   => 'EAAI smoke post',
				'post_name'    => 'eaai-smoke-post',
				'post_content' => 'Test',
				'post_status'  => 'publish',
				'post_author'  => $author,
			)
		);
		wp_insert_post(
			array(
				'post_title'  => 'EAAI plain post',
				'post_status' => 'publish',
				'post_author' => $plain,
			)
		);

		$comment = static function ( $args ) use ( $post ) {
			return get_comment(
				wp_insert_comment(
					array_merge(
						array(
							'comment_post_ID'  => $post,
							'comment_content'  => 'Test',
							'comment_approved' => 1,
						),
						$args
					)
				)
			);
		};

		$c_in    = $comment(
			array(
				'user_id'              => $author,
				'comment_author'       => 'Smoke Author',
				'comment_author_email' => 'eaai_smoke_author@example.test',
			)
		);
		$c_guest = $comment(
			array(
				'user_id'              => 0,
				'comment_author'       => 'Guest',
				'comment_author_email' => 'eaai_smoke_author@example.test',
			)
		);
		$c_ping  = $comment(
			array(
				'comment_type'         => 'pingback',
				'user_id'              => $author,
				'comment_author_email' => 'eaai_smoke_author@example.test',
			)
		);

		WP_CLI::log( '--- Avatar data (#27, #24)' );
		$t->check( 'get_avatar_url( user ID )', $has( get_avatar_url( $author ), 'eaai-smoke-red' ) );
		$t->check( 'get_avatar_url( email )', $has( get_avatar_url( 'eaai_smoke_author@example.test' ), 'eaai-smoke-red' ) );
		$t->check( 'get_avatar_url( WP_User )', $has( get_avatar_url( get_userdata( $author ) ), 'eaai-smoke-red' ) );
		$t->check( 'get_avatar_url( WP_Post )', $has( get_avatar_url( get_post( $post ) ), 'eaai-smoke-red' ) );
		$t->check( 'get_avatar_url( logged-in comment )', $has( get_avatar_url( $c_in ), 'eaai-smoke-red' ) );
		$t->check( 'get_avatar_url( logged-out comment, same email )', $has( get_avatar_url( $c_guest ), 'eaai-smoke-red' ) );
		$t->check( 'Pingback gets no custom avatar', ! $has( get_avatar_url( $c_ping ), 'eaai-smoke-red' ) );
		$t->check( 'User without a custom avatar keeps Gravatar', $has( get_avatar_url( $plain ), 'gravatar.com' ) );

		$url = get_avatar_url( $author, array( 'size' => 300 ) );
		$t->check( 'A 300px avatar uses the 300x300 file', $has( $url, '300x300' ), basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );

		$html = get_avatar( $author, 96, '', '', array( 'class' => 'my-class' ) );
		$t->check( 'get_avatar() adds srcset and decoding, and keeps the class', $has( $html, 'srcset=' ) && $has( $html, 'decoding=' ) && $has( $html, 'my-class' ) );
		$t->check( 'force_default shows the default avatar', ! $has( get_avatar_url( $author, array( 'force_default' => true ) ), 'eaai-smoke-red' ) );

		$other = static function ( $args ) {
			$args['url'] = 'https://example.test/other.png';
			return $args;
		};
		add_filter( 'pre_get_avatar_data', $other, 5 );
		$t->check( 'An avatar URL set by an earlier filter is kept', 'https://example.test/other.png' === get_avatar_url( $author ) );
		remove_filter( 'pre_get_avatar_data', $other, 5 );

		$t->check( 'The core/avatar block uses the custom avatar', $has( do_blocks( '<!-- wp:avatar {"userId":' . $author . ',"size":64} /-->' ), 'eaai-smoke-red' ) );

		wp_set_current_user( 1 );
		$user_data = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/users/' . $author ) )->get_data();
		$t->check( 'REST API users avatar_urls', $has( $user_data['avatar_urls']['48'] ?? '', 'eaai-smoke-red' ) );
		$comment_data = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/comments/' . $c_guest->comment_ID ) )->get_data();
		$t->check( 'REST API comment author_avatar_urls', $has( $comment_data['author_avatar_urls']['48'] ?? '', 'eaai-smoke-red' ) );

		WP_CLI::log( '--- Alt text (#74)' );
		$t->check( 'The Media Library alt text is used', 'Red test avatar' === $alt_of( get_avatar( $author, 48 ) ), $alt_of( get_avatar( $author, 48 ) ) );
		$t->check( "The caller's alt text wins", 'Custom' === $alt_of( get_avatar( $author, 48, '', 'Custom' ) ) );

		WP_CLI::log( '--- Actions (#75)' );
		$log = array();
		add_action(
			'eaai_avatar_updated',
			static function ( $user_id, $new_id, $old_id ) use ( &$log ) {
				$log[] = "updated($user_id,$new_id,$old_id)";
			},
			10,
			3
		);
		add_action(
			'eaai_avatar_deleted',
			static function ( $user_id, $old_id ) use ( &$log ) {
				$log[] = "deleted($user_id,$old_id)";
			},
			10,
			2
		);
		$save = static function ( $user_id, $value ) use ( $plugin ) {
			$_POST['easy-author-avatar-image-id'] = (string) $value;
			$plugin->author_save_custom_img( $user_id );
		};
		$take = static function () use ( &$log ) {
			$got = implode( ' ', $log );
			$log = array();
			return $got;
		};

		$save( $plain, $blue );
		$got = $take();
		$t->check( 'Setting a first avatar fires eaai_avatar_updated', "updated($plain,$blue,0)" === $got, $got );
		$save( $plain, $blue );
		$got = $take();
		$t->check( 'Saving without a change fires nothing', '' === $got, $got );
		$save( $plain, $red );
		$got = $take();
		$t->check( 'Changing the avatar fires eaai_avatar_updated', "updated($plain,$red,$blue)" === $got, $got );
		$save( $plain, '' );
		$got = $take();
		$t->check( 'Deleting on the profile fires eaai_avatar_deleted', "deleted($plain,$red)" === $got, $got );
		$save( $plain, $post );
		$got = $take();
		$t->check( 'A non-image ID is rejected', '' === $got && '' === get_user_meta( $plain, 'easy-author-avatar-profile-image', true ), $got );
		unset( $_POST['easy-author-avatar-image-id'] );

		WP_CLI::log( '--- Deleted images (#21)' );
		$shared = self::image( 'eaai-smoke-shared', array( 0, 0, 0 ), 200 );
		update_user_meta( $author, 'easy-author-avatar-profile-image', $shared );
		update_user_meta( $plain, 'easy-author-avatar-profile-image', $shared );
		wp_delete_attachment( $shared, true );
		$got = explode( ' ', $take() );
		sort( $got );
		$want = array( "deleted($author,$shared)", "deleted($plain,$shared)" );
		sort( $want );
		$t->check( 'Deleting a shared image fires eaai_avatar_deleted for each user', $want === $got, implode( ' ', $got ) );
		$t->check( 'Deleting the image removes both users\' meta', '' === get_user_meta( $author, 'easy-author-avatar-profile-image', true ) && '' === get_user_meta( $plain, 'easy-author-avatar-profile-image', true ) );

		update_user_meta( $author, 'easy-author-avatar-profile-image', 999999 );
		$html = get_avatar( $author );
		$t->check( 'Meta for a missing image falls back to the default avatar, with no empty src', $has( $html, 'gravatar.com' ) && ! $has( $html, "src=''" ) );
		update_user_meta( $author, 'easy-author-avatar-profile-image', $red );

		WP_CLI::log( '--- Local default avatar (#33)' );
		// admin_init does not run under WP-CLI, so register the setting and its sanitizer here.
		$plugin->register_default_avatar_setting();
		update_option( 'eaai_default_avatar', $post );
		$t->check( 'A non-image cannot be the default avatar', 0 === (int) get_option( 'eaai_default_avatar' ) );

		$default = self::image( 'eaai-smoke-default', array( 120, 120, 120 ), 800 );
		update_post_meta( $default, '_wp_attachment_image_alt', 'Default test avatar' );
		update_option( 'eaai_default_avatar', $default );
		update_option( 'avatar_default', 'eaai_local' );

		$choices = $plugin->add_default_avatar_choice( array() );
		$t->check( 'Settings > Discussion lists the local image choice', isset( $choices['eaai_local'] ) && $has( $choices['eaai_local'], 'eaai-default-avatar-choose' ) && $has( $choices['eaai_local'], 'name="eaai_default_avatar"' ) );

		$t->check( 'A user without a custom avatar gets the local default', $has( get_avatar_url( $plain ), 'eaai-smoke-default' ) );
		$t->check( 'A guest email gets the local default', $has( get_avatar_url( 'nobody@example.test' ), 'eaai-smoke-default' ) );
		$t->check( 'A user with a custom avatar keeps it', $has( get_avatar_url( $author ), 'eaai-smoke-red' ) );
		$t->check( 'A pingback still gets no avatar', ! $has( get_avatar_url( $c_ping ), 'eaai-smoke-default' ) );

		$url = get_avatar_url( $plain, array( 'size' => 300 ) );
		$t->check( 'The local default uses the right size', $has( $url, 'eaai-smoke-default-300x300' ), basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) );

		$html = get_avatar( $plain, 48 );
		$t->check( 'The local default has the avatar-default class', $has( $html, 'avatar-default' ) );
		$t->check( 'The local default uses its Media Library alt text', 'Default test avatar' === $alt_of( $html ), $alt_of( $html ) );

		$t->check(
			'The Discussion page preview shows the local image',
			$has(
				get_avatar_url(
					'preview@example.test',
					array(
						'default'       => 'eaai_local',
						'force_default' => true,
					)
				),
				'eaai-smoke-default'
			)
		);
		$t->check(
			'Other Discussion page previews are unchanged',
			$has(
				get_avatar_url(
					'preview@example.test',
					array(
						'default'       => 'identicon',
						'force_default' => true,
					)
				),
				'd=identicon'
			)
		);

		$user_data = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/users/' . $plain ) )->get_data();
		$t->check( 'REST API avatar_urls use the local default', $has( $user_data['avatar_urls']['48'] ?? '', 'eaai-smoke-default' ) );

		delete_option( 'eaai_default_avatar' );
		$t->check( 'Without a chosen image, Gravatar gets Mystery Person', $has( get_avatar_url( $plain ), 'd=mm' ), (string) get_avatar_url( $plain ) );

		update_option( 'eaai_default_avatar', $default );
		wp_delete_attachment( $default, true );
		$t->check( 'Deleting the default image clears the setting', ! get_option( 'eaai_default_avatar' ) && 'mystery' === get_option( 'avatar_default' ) );

		update_option( 'avatar_default', 'eaai_local' );
		easy_author_avatar_image::reset_avatar_default();
		$t->check( 'Deactivation switches the setting back to Mystery Person', 'mystery' === get_option( 'avatar_default' ) );

		WP_CLI::log( '--- Never load avatars from Gravatar (#34)' );
		update_option( 'eaai_disable_gravatar', 'yes' );
		$t->check( 'The setting is stored as 1', 1 === (int) get_option( 'eaai_disable_gravatar' ) );

		$no_gravatar = static function ( $value ) use ( $has ) {
			return ! $has( $value, 'gravatar.com' );
		};
		$mystery     = 'images/mystery-person.svg';
		$t->check( 'The bundled Mystery Person image ships with the plugin', file_exists( dirname( __DIR__, 2 ) . '/' . $mystery ) );

		$expected = array(
			'mystery'          => $mystery,
			'blank'            => 'wp-includes/images/blank.gif',
			'gravatar_default' => $mystery,
			'identicon'        => $mystery,
			'retro'            => $mystery,
		);
		foreach ( $expected as $choice => $file ) {
			update_option( 'avatar_default', $choice );
			$url = get_avatar_url( $plain );
			$t->check( "Default Avatar \"$choice\": local image, no Gravatar", $has( $url, $file ) && $no_gravatar( $url ), basename( (string) $url ) );
		}

		$local = self::image( 'eaai-smoke-local', array( 90, 160, 90 ), 300 );
		update_option( 'eaai_default_avatar', $local );
		update_option( 'avatar_default', 'eaai_local' );
		$t->check( 'Default Avatar "Local image": the chosen image', $has( get_avatar_url( $plain ), 'eaai-smoke-local' ) );
		delete_option( 'eaai_default_avatar' );
		$t->check( 'Local image with no image chosen: Mystery Person, no Gravatar', $has( get_avatar_url( $plain ), $mystery ) );

		update_option( 'avatar_default', 'identicon' );
		$t->check( 'A user with a custom avatar keeps it', $has( get_avatar_url( $author ), 'eaai-smoke-red' ) );
		$t->check( 'A guest email: Mystery Person, no Gravatar', $has( get_avatar_url( 'nobody@example.test' ), $mystery ) );
		$t->check( 'A pingback still gets no avatar', ! get_avatar_url( $c_ping ) );

		$html = get_avatar( $plain, 48 ) . get_avatar( 'nobody@example.test', 48 ) . get_avatar( $c_guest, 48 ) . do_blocks( '<!-- wp:avatar {"userId":' . $plain . ',"size":64} /-->' );
		$t->check( 'get_avatar() and the Avatar block load nothing from Gravatar, srcset included', $no_gravatar( $html ) );
		$t->check( 'The fallback has the avatar-default class', $has( get_avatar( $plain, 48 ), 'avatar-default' ) );

		$previews = '';
		foreach ( array( 'mystery', 'blank', 'gravatar_default', 'identicon', 'wavatar', 'monsterid', 'retro', 'robohash', 'initials', 'color' ) as $choice ) {
			$previews .= get_avatar_url(
				'preview@example.test',
				array(
					'default'       => $choice,
					'force_default' => true,
				)
			);
		}
		$t->check( 'Every Discussion page preview loads nothing from Gravatar', $no_gravatar( $previews ) );

		$user_data = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/users/' . $plain ) )->get_data();
		$t->check( 'REST API avatar_urls load nothing from Gravatar', $no_gravatar( implode( ' ', $user_data['avatar_urls'] ?? array( 'gravatar.com' ) ) ) );

		update_option( 'eaai_disable_gravatar', '' );
		$t->check( 'With the setting off, Gravatar is used again', $has( get_avatar_url( $plain ), 'gravatar.com' ) );

		// Leave the settings on, so the uninstall check below can see them removed.
		update_option( 'eaai_disable_gravatar', 1 );
		update_option( 'eaai_default_avatar', $red );
		update_option( 'avatar_default', 'eaai_local' );

		WP_CLI::log( '--- Uninstall (#23)' );
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			// Core constant that uninstall.php checks, so it has no plugin prefix.
			define( 'WP_UNINSTALL_PLUGIN', 'easy-author-avatar-image/easy-author-avatar-image.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound
		}
		include dirname( __DIR__, 2 ) . '/uninstall.php';
		$left = get_users(
			array(
				'meta_key' => 'easy-author-avatar-profile-image', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'fields'   => 'ID',
			)
		);
		$t->check( 'uninstall.php removes all avatar user meta', array() === $left, count( $left ) . ' users left' );
		$t->check( 'uninstall.php removes the default avatar setting', ! get_option( 'eaai_default_avatar' ) && 'mystery' === get_option( 'avatar_default' ) );
		$t->check( 'uninstall.php removes the Gravatar setting', ! get_option( 'eaai_disable_gravatar' ) );

		// Give the Author their avatar back, for a front-end check after this script.
		update_user_meta( $author, 'easy-author-avatar-profile-image', $red );

		WP_CLI::log( '' );
		if ( $t->failed ) {
			WP_CLI::error( "{$t->failed} failed, {$t->passed} passed." );
		}
		WP_CLI::success( "All {$t->passed} checks passed." );
	}
}

EAAI_Smoke_Test::run();
