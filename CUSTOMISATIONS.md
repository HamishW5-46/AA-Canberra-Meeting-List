# Customisations

This plugin is a local custom fork of Twelve Step Meeting List for AA Canberra use. It is not intended to receive upstream WordPress plugin updates.

## Local Plugin Identity

- Changed the plugin name from `12 Step Meeting List` to `AA Canberra Meeting List`.
- Changed the plugin description to `Customised version of Twelve Step Meeting List, developed by Code4Recoery`.
- Changed the plugin author to `Hamish`.
- Changed the plugin version to `3.19.12-aacanberra.1`.
- Left the text domain as `12-step-meeting-list` so existing strings, options, and translations keep working.

## Local Assets

- Replaced the externally hosted TSML UI script with local `assets/js/app.js`.
- Replaced the externally hosted Unsplash online meeting image with local `assets/img/online-image.jpeg`.
- Updated source and built block metadata to use the local online meeting image.
- Updated compiled legacy public CSS to use the local online meeting image.
- Updated the TSML UI bundle's online meeting background image to use the local image.

## TSML UI Links

- Added two public-facing printable meeting list links for the TSML UI via the `AA_CANBERRA_TSML_UI_CUSTOM_LINKS` PHP constant.
- The links are passed through `tsml_react_config.custom_links` and placed below the TSML UI search/filter controls.
- Feedback notification emails and TSML UI mailto links render meeting links under the `AA_CANBERRA_TSML_UI_FEEDBACK_PUBLIC_ORIGIN` PHP constant.
- The local `assets/js/app.js` enqueue uses the file modified time as its cache-busting version.
- Real TSML UI source is bundled under `tools/tsml-ui`, pinned to upstream Code4Recovery commit `fef58db87ded610e1660fa246d48e374f11b54b5`.
- Run `npm run build:tsml-ui` from WSL to rebuild `assets/js/app.js` and `assets/js/app.js.map`.
- Run `npm run build:tsml-ui:readable` from WSL when `assets/js/unminified_app.js` also needs refreshing.
- `assets/js/unminified_app.js` is a readable generated bundle for audit/debugging only; edit `tools/tsml-ui/src` instead.

## Meeting Feedback Form

- Replaced TSML UI meeting feedback `mailto:` links with an in-page React modal form.
- The form requires first name and initial, email address, message, and a verified meeting slug. Phone number is optional.
- Feedback form submissions use the `aa_canberra_meeting_feedback` AJAX action and retain server-side recipient control through TSML feedback addresses or meeting-specific feed feedback emails.
- Basic spam controls include a WordPress nonce, hidden honeypot field, mandatory form-open timestamp, real meeting validation, and transient send rate limits by email address and IP plus meeting.
- Cloudflare Turnstile is enabled automatically when `CF_TURNSTILE_SITE_KEY` and `CF_TURNSTILE_SECRET_KEY` constants are defined, such as in production `wp-config.php`.
- The Turnstile site key is passed to the React app; the secret key is only used server-side for Cloudflare Siteverify.
- Canberra feedback emails include the result of forwarding the serialized comments and suggested changes to the GSO `tsml_feedback` endpoint. The GSO handoff is isolated in `includes/feedback-gso.php` behind `aac_gso_submit_feedback($meeting, $submission, $changes)`, returning a structured result object for email rendering. `AA_CANBERRA_GSO_FEEDBACK_MODE` supports `mock_success`, `mock_failure`, `mock_nonce_retry`, and `live`; all environments default to mock success, while live mode is allowed only in production unless `AA_CANBERRA_GSO_FEEDBACK_LIVE_ALLOWED` is true.

## Meeting Admin Lock

- Locked direct editing and creation of `tsml_meeting` posts in wp-admin because meetings are maintained by an external feed.
- The Meetings, Regions, and Districts lists remain visible for review and filtering.
- The Add New button/form, row edit/delete/trash actions, title edit links, and bulk actions are hidden on the locked admin lists.
- Direct access to meeting edit screens redirects back to the Meetings list with an admin notice.
- Import, cron, and WP-CLI update paths remain available so the external feed can continue to manage meeting records.

## Dashboard Address Settings

- Removed the full TSML Settings submenu at `/wp-admin/edit.php?post_type=tsml_meeting&page=settings`.
- Direct access to the removed Settings URL redirects to the WordPress dashboard.
- Added a dashboard widget for managing feedback email addresses and change notification email addresses only.
- Feedback notification emails and TSML UI mailto links render meeting links under `https://meetings.aa.org.au/` instead of the local WordPress domain.
- Removed the original TSML dashboard contribution/help widget.
- Hardcoded removed settings to Alcoholics Anonymous, kilometres, public contact visibility, Australia/Sydney timezone, TSML UI, and automatic imports on.
- Inactive imported meetings are filtered out before buffering, so feed-owned inactive records are not imported and existing feed-owned inactive records are removed on the next source sync.
- Removed the manual CSV import, Example CSV, and Automatic Imports controls from the Import & Export screen.

## Imported Meeting Locations

- Preserve the feed's formatted address and coordinates when both coordinates are finite numbers within latitude/longitude bounds. Missing or invalid coordinate pairs still use the existing geocoding path.
- Check published address, coordinates, and approximate status before skipping an unchanged feed hash. This repairs locations overwritten by older geocoding results on the next automatic or manual feed refresh, without deleting meetings or clearing caches.
- Coordinate-only upstream corrections now queue an update. Once the published location matches, subsequent refreshes skip it normally.
- Run the standalone PHP regression checks with `php tools/tests/import-locations.php`. These exercise the real import functions with in-memory WordPress storage and do not contact live services.
