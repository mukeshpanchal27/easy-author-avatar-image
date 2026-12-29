=== Easy Author Avatar Image ===
Contributors: mukesh27
Tags: avatar, user profile, gravatar, custom photo, privacy
Donate link: https://www.paypal.com/paypalme/mukeshpanchal27
Tested up to: 7.2
Stable tag: 1.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add a profile picture from the Media Library, set a local default avatar, and stop loading avatars from Gravatar.

== Description ==

Easy Author Avatar Image lets each user pick their own profile picture from the Media Library. You don't need a Gravatar account, and there is nothing to set up.

After you activate the plugin, go to Users > Profile. You'll see a new Profile Picture section. Press the button, choose or upload an image, and save your profile.

= Features =

* **Profile picture from the Media Library.** Users who can upload files, such as Authors, Editors and Administrators, can set their own picture. Administrators can also set a picture for other users.
* **Shown everywhere WordPress shows an avatar.** This includes comments, the admin screens, the block editor, the Avatar block and the REST API.
* **Alt text.** The avatar uses the Alt Text you set for the image in the Media Library.
* **Local default avatar.** Choose your own image to replace Mystery Person for everyone without a profile picture.
* **Never load avatars from Gravatar.** One setting stops all avatar requests to gravatar.com, so visitors' browsers do not send email hashes or IP addresses to Gravatar.
* **Clean uninstall.** Deleting the plugin removes its settings and each user's profile picture choice. The images stay in the Media Library.

= What's Next =

If you find this plugin useful, please leave a good rating and consider checking out my other plugins:

* <a href="https://wordpress.org/plugins/enhanced-comment-validation/" rel="friend" title="Enhanced Comment Validation">Enhanced Comment Validation</a> - Set up validation for the comment form.

* <a href="https://wordpress.org/plugins/easy-maintenance-mode-by-wpkoder/" rel="friend" title="Easy Maintenance Mode">Easy Maintenance Mode</a> - Set up a maintenance mode for your website.

* <a href="https://wordpress.org/plugins/landing-page-for-wc-categories-tags/" rel="friend" title="Landing page for WC Archive Pages">Landing page for WC Archive Pages</a> - allow you to add Rich text for your WooCommerce archive( Shop, Product Category, Product Tags ) pages.

== Installation ==

1. Go to Plugins > Add New Plugin.
2. Search for "Easy Author Avatar Image".
3. Press Install Now, then Activate.
4. Go to Users > Profile, or click Add Profile Picture under the plugin name on the Plugins screen.

Optional: go to Settings > Discussion to choose a local default avatar, or to stop loading avatars from Gravatar.

== Frequently Asked Questions ==

= What are the requirements? =

WordPress 6.9 or later, and PHP 7.4 or later. The plugin is tested with PHP 7.4 up to PHP 8.4.

= Can I use this plugin in my language? =

Yes. The plugin is ready for translation. If your language is missing, you can help translate it on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/easy-author-avatar-image/).

= Who can set a profile picture? =

Users who can upload files, such as Authors, Editors and Administrators, can set their own picture. Administrators can also set a picture for other users on the Edit User screen. Subscribers cannot upload files, so an Administrator sets their picture.

= Where does the profile picture show? =

Everywhere WordPress shows an avatar: comments, the admin bar, the Users screen, the block editor, the Avatar block and the REST API. It also shows on comments a user wrote while logged out, when the comment email matches their account.

Theme and plugin code that calls `get_avatar()`, `get_avatar_url()` or `get_avatar_data()` gets the profile picture too.

= How do I set the avatar's alt text? =

Edit the image in the Media Library and fill in its Alt Text. The avatar uses that text. This also works for the local default avatar.

If a theme or plugin passes its own alt text when it shows the avatar, the plugin keeps that text.

= Can I replace Mystery Person with my own image? =

Yes. Go to Settings > Discussion. Under "Default Avatar", select "Local image", press "Choose Image", pick an image from the Media Library, and save.

Everyone without their own profile picture then sees this image, including people who have a Gravatar. These avatars are not loaded from Gravatar.

If you delete the image from the Media Library, or deactivate the plugin, the setting goes back to Mystery Person.

= Can I stop loading avatars from Gravatar? =

Yes. Go to Settings > Discussion, tick "Never load avatars from Gravatar", and save. Your site then makes no avatar requests to gravatar.com, so visitors' browsers do not send email hashes or IP addresses to Gravatar.

People without their own profile picture see the Default Avatar from your site instead:

* Mystery Person shows a Mystery Person image that comes with the plugin.
* Blank shows a transparent image.
* Local image shows the image you chose.
* Gravatar Logo and the generated choices, such as Identicon, are made by Gravatar. They show Mystery Person while this setting is on.

= Can my code react when a user's avatar changes? =

Yes. The plugin fires two actions:

* `eaai_avatar_updated( $user_id, $attachment_id, $old_attachment_id )` runs after a user sets or changes their avatar. `$old_attachment_id` is 0 when the user had no avatar before.
* `eaai_avatar_deleted( $user_id, $old_attachment_id )` runs after a user's avatar is removed. This happens when the user deletes it on their profile, and when the image is deleted from the Media Library.

Neither action runs when a profile is saved without changing the avatar.

= Where can I suggest a new feature or report a bug? =

Please use [the issue tracker on Easy Author Avatar Image's GitHub repo](https://github.com/mukeshpanchal27/easy-author-avatar-image/issues) as it's easier to keep track of issues there, rather than on the wordpress.org support forums.

= Do you accept donations? =

[I am accepting donation](https://www.paypal.com/paypalme/mukeshpanchal27) and any support you can give will help me maintain this plugin and keep it free for everyone.

In addition, if you like the plugin then I'd love for you to leave a review. Tell all your friends about it too!

== Screenshots ==

1. The Profile Picture section on the Profile page.
2. Choose a profile picture from the Media Library. The avatar uses the image's Alt Text.
3. Settings > Discussion: use a local image as the default avatar, and never load avatars from Gravatar.
4. Profile pictures and the local default avatar in post comments.

== Changelog ==

= 1.7 =
* Added: Use your own image as the site-wide default avatar, in place of Mystery Person
* Added: A setting to never load avatars from Gravatar
* Added: The avatar uses the image's Alt Text from the Media Library
* Added: Profile pictures now show in the block editor, the Avatar block, the REST API and get_avatar_url()
* Added: The eaai_avatar_updated and eaai_avatar_deleted actions run when a user's avatar changes
* Added: New screenshots, and a Live Preview on wordpress.org
* Fix: The avatar uses an image size that matches the requested size, not always the 150px thumbnail
* Fix: After changing or deleting the profile picture, a notice says to save the profile
* Breaking: Removed the public get_easy_author_image() method and its get_avatar filter. Use the pre_get_avatar_data or get_avatar_data filters instead
* Breaking: The plugin instance global is now $eaai_plugin, not $easy_author_avatar_image
* Dev: Added CI with PHPCS, PHPStan, Plugin Check and integration tests on PHP 7.4 and 8.4
* Dev: Added a wp-env setup for local development

= 1.6.1 =
* Fix: Load the plugin's CSS, JavaScript and the media library only on the profile screens, not on every admin screen
* Fix: Apply the intended spacing between the Change and Delete profile picture buttons

= 1.6 =
* Fix: Saving a profile without upload permission no longer removes the avatar or shows a PHP warning
* Fix: Only image attachments can be saved as the avatar
* Fix: Show the default avatar when the avatar image has been deleted
* Fix: Remove avatar data when the avatar image is deleted
* Fix: Show the custom avatar when get_avatar() receives a user or post object
* Fix: Delete avatar data for all users when the plugin is uninstalled
* Dev: Bump WordPress "Tested up to" to 7.2.
* Dev: Bump WordPress "Requires at least" to 6.9.

= 1.5.1 =
* Added: Added compatibility for latest WordPress version of 7.0
* Added: Bump minimum PHP 7.4
* Fix: Fix errors shown by Plugin Check (PCP)

= 1.5 =
* Added: Settings link on the Plugins screen
* Added: uninstall.php to clean up data on uninstall
* Removed: Onboarding setting page

= 1.4 =
* Added: Added compatibility for latest WordPress version of 6.8
* Fix: PCP issues

= 1.3 =
* Added: Added compatibility for latest WordPress version of 6.4

= 1.2 =
* Fixed: Warning for avatar image.

= 1.1 =
* Added: Added compatibility for latest WordPress version of 5.9.1
* Fixed: Allow only image in Media selection. Props @ravipatel.
* Fixed: Optimize some codes.

= 1.0 =
* Initial release.

== Upgrade Notice ==

= 1.7 =
Adds a local default avatar and a setting to stop loading avatars from Gravatar. For developers: get_easy_author_image() was removed, and the $easy_author_avatar_image global is now $eaai_plugin. See the changelog.
