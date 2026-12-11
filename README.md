# Easy Author Avatar Image

## Description

Easy Author Avatar Image is a WordPress plugin that allows site administrators and users to easily upload and manage custom avatar images for author profiles. This plugin replaces the default WordPress avatar with a personalized image, enhancing user profiles and author boxes across your site.

## Features

- Upload custom avatar images for users
- Supports multiple image formats
- Integrates with WordPress user profile page
- Replaces the default avatar wherever a theme or WordPress calls `get_avatar()`, such as comments, author boxes, and the Users screen
- Fallback to default avatar if no custom image is set
- Lightweight and easy to use

## Installation

1. Download the plugin and unzip the file.
2. Upload the `easy-author-avatar-image` folder to the `/wp-content/plugins/` directory.
3. Activate the plugin through the 'Plugins' menu in WordPress.
4. Go to your user profile to upload or change your avatar image.

## Usage

- Navigate to **Users > Your Profile**.
- Use the avatar upload section to select and save your custom image.
- The new avatar will appear wherever your author image is displayed.

## Frequently Asked Questions

**Q: Can I revert to the default avatar?**  
A: Yes, simply remove your custom image from your profile.

## Local development

You need [Docker](https://www.docker.com/) and [Node.js](https://nodejs.org/) 22.13 or later.

Install the pinned `@wordpress/env` version from `package-lock.json`:

```bash
npm ci
```

Start a local WordPress site with the plugin active:

```bash
npm run wp-env start
```

The site runs at http://localhost:8888. If that port is busy, `wp-env` picks the next free port and prints it. Log in at `/wp-admin` with the username `admin` and the password `password`.

Other useful commands:

```bash
npm run wp-env stop                    # Stop the site
npm run wp-env run cli wp plugin list  # Run a WP-CLI command
npm run wp-env destroy                 # Delete the site and its data
```

To test on another WordPress or PHP version, create a `.wp-env.override.json` file. Git ignores it. For example, to test on the minimum supported WordPress version:

```json
{
	"core": "WordPress/WordPress#6.9",
	"phpVersion": "7.4"
}
```

Run the code checks with Composer:

```bash
composer install
composer lint     # PHPCS
composer analyse  # PHPStan
```

## License

This plugin is licensed under the GPL v2 or later.

## Credits

Developed by Mukesh and contributors.
