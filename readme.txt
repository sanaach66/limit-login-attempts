=== Limit Login Attempts ===
Contributors: Jabran Arshad
Tags: security, login, brute force, protection, lockout
Requires at least: 5.0
Tested up to: 6.4
Requires PHP: 7.2
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enhance WordPress login security by limiting the number of failed login attempts and blocking suspicious IPs.

== Description ==

**Limit Login Attempts** is a powerful security plugin that protects your WordPress site from brute force attacks by limiting the number of failed login attempts from a single IP address.

= Key Features =

* **Automatic Lockouts** - Block users after a configurable number of failed login attempts
* **Customizable Settings** - Set your own limits for attempts and lockout duration
* **IP-Based Tracking** - Track failed attempts by IP address
* **Admin Dashboard** - View all active lockouts in a clean, organized table
* **Manual Reset** - Reset individual lockouts or all lockouts with one click
* **Email Notifications** - Get notified when an IP is locked out multiple times
* **Automatic Expiry** - Lockouts expire automatically using WordPress transients
* **No Database Tables** - Uses WordPress options and transients for lightweight operation
* **WordPress Standards** - Follows WordPress coding standards and best practices
* **Secure Code** - Proper sanitization, escaping, and nonce verification

= How It Works =

1. The plugin tracks failed login attempts per IP address
2. After reaching the maximum attempts (default: 3), the IP is locked out
3. The lockout lasts for a configurable duration (default: 15 minutes)
4. After the lockout expires, the attempt count is automatically reset
5. Admins can view and manually reset lockouts from the dashboard

= Settings =

Configure the plugin from **Settings → Limit Login Attempts**:

* **Max Login Attempts** - Number of failed attempts before lockout (1-10)
* **Lockout Duration** - How long the lockout lasts in minutes (1-1440)
* **Email Notifications** - Receive alerts for repeated lockouts
* **Admin Email** - Email address for security notifications

= Security Features =

* Protects against brute force attacks
* Prevents password guessing
* Monitors suspicious login activity
* Optional email alerts for administrators
* Clean, professional admin interface

= Developer Friendly =

* Object-oriented architecture
* Well-documented code
* Follows WordPress coding standards
* Extensible with hooks and filters
* Prefixed functions to avoid conflicts

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Go to **Plugins → Add New**
3. Search for "Limit Login Attempts"
4. Click **Install Now** and then **Activate**

= Manual Installation =

1. Download the plugin ZIP file
2. Extract the contents
3. Upload the `limit-login-attempts` folder to `/wp-content/plugins/`
4. Activate the plugin through the **Plugins** menu in WordPress

= Configuration =

1. Go to **Settings → Limit Login Attempts**
2. Configure your preferred settings
3. Click **Save Changes**

== Frequently Asked Questions ==

= How many failed login attempts are allowed by default? =

By default, users are allowed 3 failed login attempts before being locked out.

= How long does a lockout last? =

The default lockout duration is 15 minutes, but you can configure this in the settings (1-1440 minutes).

= Can I reset a lockout manually? =

Yes! Go to **Settings → Limit Login Attempts** and click the **Reset** button next to any locked IP address.

= Will this plugin slow down my site? =

No. The plugin uses WordPress transients for efficient data storage and only runs during login attempts.

= Does this plugin create custom database tables? =

No. The plugin uses WordPress options and transients, so no custom tables are created.

= Can I receive email notifications? =

Yes. Enable email notifications in the settings to receive alerts when an IP is locked out more than 3 times in 24 hours.

= What happens after a successful login? =

The attempt count for that IP address is automatically reset.

= Can I customize the error message? =

The error message is translatable and follows WordPress standards. You can customize it using translation files.

= Is this plugin compatible with other security plugins? =

Yes. This plugin uses WordPress hooks and follows best practices, making it compatible with most security plugins.

== Screenshots ==

1. Admin settings page with configuration options
2. Active lockouts table showing blocked IP addresses
3. Statistics dashboard with lockout counts
4. Settings interface for customizing limits

== Changelog ==

= 1.0.0 =
* Initial release
* Track failed login attempts by IP address
* Configurable lockout limits and duration
* Admin dashboard with active lockouts table
* Manual reset for individual or all lockouts
* Email notifications for repeated lockouts
* Statistics and monitoring
* WordPress Settings API integration
* Automatic lockout expiry using transients

== Upgrade Notice ==

= 1.0.0 =
Initial release of Limit Login Attempts. Protect your WordPress site from brute force attacks today!

== Privacy Policy ==

This plugin stores IP addresses and login attempt data temporarily using WordPress transients. This data is used solely for security purposes and is automatically deleted after the lockout period expires. No personal data is sent to external servers.

== Support ==

For support, feature requests, or bug reports, please contact the plugin author.

== Credits ==

Developed by Jabran Arshad with a focus on security, performance, and WordPress best practices.
