=== PDF Resource Library ===
Contributors: muhammadwasif
Tags: pdf, downloads, shortcode, modal, lead capture
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 8.1
Stable tag: 1.1.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Publish PDF resources in a responsive frontend library with category filters, AJAX pagination, an email-capture modal, mailing-list storage, and download tracking.

== Description ==

PDF Resource Library adds a `pdf_resource` custom post type for downloadable PDFs. Administrators can assign categories, choose or enter PDF URLs, display resources via shortcode, capture email leads before opening PDFs, review mailing-list records, export subscriber data, and track download activity.

Shortcode:

`[pdf_resource_library posts_per_page="12" columns="4" category="" orderby="date" order="DESC" show_excerpt="yes" show_category="yes" show_date="yes" show_filters="yes" pagination="ajax"]`

== Installation ==

1. Upload the `pdf-resource-library` folder to `/wp-content/plugins/`.
2. Activate the plugin through the WordPress Plugins screen.
3. Create PDF Resources under `PDF Resources`.
4. Add the shortcode to any page or post.

== Frequently Asked Questions ==

= How do I add a PDF? =

Create or edit a `PDF Resource` post and use the `PDF Resource File` meta box to select a PDF from the media library or paste an external PDF URL.

= Where are captured emails stored? =

In the custom database table `{prefix}_pdf_resource_subscribers`, accessible from `PDF Resources > Mailing List`.

== Changelog ==

= 1.1.4 =
* Made modal closing reliable after a download and added source-post tracking to mailing-list exports.

= 1.1.3 =
* Fixed the email form control being stripped from the public download popup.

= 1.1.2 =
* Simplified the download modal to one email-aware download action.

= 1.1.1 =
* Made every resource tile a single gated download link and enhanced the selected-resource preview in the popup.

= 1.1.0 =
* Redesigned the public resource library and fixed resource and PDF links.

= 1.0.0 =
* Initial release.
