# Calendar Dashboard

Calendar Dashboard is a small companion app for Nextcloud Calendar. It adds an
**Upcoming events** dashboard widget that calculates dates and relative labels
in each signed-in user's configured Nextcloud timezone and locale.

It addresses three visible failures:

- an event can appear on the wrong local day;
- a late-evening dashboard can label an event as tomorrow when it is two local
  calendar dates away;
- older events carrying a fixed UTC offset can be shifted by the PHP server's
  default timezone.

Timed events are converted to the user's timezone. All-day events retain their
calendar date. Cancelled events are omitted. The app reads through Nextcloud's
public calendar API and never modifies calendar objects.

## Installation

Install and enable `calendar_dashboard`, then add its **Upcoming events** widget
to the Dashboard and remove the Calendar app's standard widget. This is a
one-time switch. The official Calendar app and Calendar Dashboard can then be
updated independently through Nextcloud.

## Compatibility

- Nextcloud 34 and 35
- PHP 8.2 through 8.5
- A configured CalDAV backend and the Nextcloud Calendar app for event links

## Why a companion app?

The official Calendar app already owns the `calendar` app-store and signing
identity. A fork cannot publish updates under that identity. A separate widget
uses supported Nextcloud APIs and survives ordinary Calendar upgrades without
patching vendor files.

## License

AGPL-3.0-or-later. The widget behavior derives from Nextcloud Calendar's AGPL
dashboard widget; attribution is retained in the source.

## Release package

Run `scripts/build-release.sh` from a clean, committed tree. If the app-store
certificate and private key are present at the repository root, the script also
creates the detached signature required by the Nextcloud App Store. The key and
certificate are excluded from Git.
