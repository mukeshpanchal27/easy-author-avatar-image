=== Easy Author Avatar Image ===
Contributors: mukesh27
Tags: avatar, user profile, gravatar, custom photo, profile
Donate link: https://www.paypal.com/paypalme/mukeshpanchal27
Tested up to: 7.2
Stable tag: 1.6.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Upload an author image right from your profile page with the click of a button.

== Description ==

Easy Author Avatar Image gives you the option to do exactly that - easily add an author image to your profile page. Once you install this plugin, you'll have a new option in the Your Profile tab (under Users) called Profile Picture, complete with a media upload box that allows you to upload your very own author picture. 

Whether you call it an avatar, an author image, or an author picture, Easy Author Avatar Image is a "Works Out Of The Box" solution to a common problem.

= What's Next =

If you find this plugin useful, please leave a good rating and consider checking out my other plugins:

* <a href="https://wordpress.org/plugins/enhanced-comment-validation/" rel="friend" title="Enhanced Comment Validation">Enhanced Comment Validation</a> - Setup a comment validation for comment form.

* <a href="https://wordpress.org/plugins/easy-maintenance-mode-by-wpkoder/" rel="friend" title="Easy Maintenance Mode">Easy Maintenance Mode</a> - Setup a Maintenance Mode for your website.

* <a href="https://wordpress.org/plugins/landing-page-for-wc-categories-tags/" rel="friend" title="Landing page for WC Archive Pages">Landing page for WC Archive Pages</a> - allow you to add Rich text for your WooCommerce archive( Shop, Product Category, Product Tags ) pages.

== Installation ==

1. Download the plugin from the plugin directory. 
2. Navigate to Plugins, then click on Add New. 
3. Click on Upload.
4. Find the file you downloaded (easy-author-avatar-image.zip) and upload it.
5. Activate the plugin through the 'Plugins' menu in WordPress
6. Go to Users->Profile, or click Add Profile Picture under the plugin name on the Plugins screen, and get started! Users who can upload files, such as Authors, Editors and Administrators, can set their own image. Administrators can also set an image for other users.

== Frequently Asked Questions ==

= Does this plugin work with PHP 8? =
Yes.

= Is this plugin working with the latest WordPress versions? =

Yes, It is compatible with the latest WordPress.

= Can I use this plugin in my language? =

Yes. this plugin is translated ready. But If your language is not available you can make one. If you want to help us to translate this plugin to your language you are welcome.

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

1. Upload Custom Avatar Image
2. Choose a profile picture from the Media Library. The avatar uses the image's Alt Text.
3. Settings > Discussion: use a local image as the default avatar, and never load avatars from Gravatar.
4. Profile pictures and the local default avatar in post comments.

== Changelog ==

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
