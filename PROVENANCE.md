# Provenance

Calendar Dashboard is an independent companion application. Its dashboard
widget behavior derives from the AGPL-licensed Nextcloud Calendar widget, with
the original Nextcloud copyright retained in
`lib/Dashboard/UpcomingEventsWidget.php`.

The timezone corrections were developed in the `pi0n00r/calendar` fork and
validated against Nextcloud Calendar releases before extraction into this
companion app. The fixed-offset parser correction was subsequently accepted in
Sabre VObject. This app retains local normalization for older stored objects and
supported Nextcloud versions.

No code from Bridgette is required at runtime.
