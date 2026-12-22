=== Event Pages for The Events Calendar ===
Contributors: aeeckhout
Tags: events, the events calendar, event page, event header, hero
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A cleaner single event page for The Events Calendar: a hero header and an event details sidebar.

== Description ==

Event Pages gives single events built with the block editor in [The Events Calendar](https://wordpress.org/plugins/the-events-calendar/) a clearer layout: a hero header on top, then your content next to an event details sidebar. The event content keeps the blocks you wrote; the plugin only frames it.

The hero shows:

* the event title;
* a status badge, only when it matters: "Happening now", "Ended", "Canceled" or "Postponed" (the last two come from The Events Calendar event status, with its reason);
* the event categories as badges, linked to their archive;
* the date and time, venue and address;
* the cost, "Free" when it is zero.

A canceled event keeps its date and venue but hides its cost; a postponed event shows its date as "Originally scheduled for…". The "Event Date Time" block is hidden below the hero, which already shows the same information.

The sidebar shows The Events Calendar's own blocks, rendered for the event: date and time with the "Add to calendar" links in the same card, venue (with its map), price, website and organizer. With Event Tickets, the RSVP and ticket forms get their own card, only for events that have some. Empty sections are skipped, and a block shown in the sidebar is hidden in the content so nothing appears twice. On small screens the sidebar goes between the hero and the content. A map plugin that replaces The Events Calendar's venue map also works in the sidebar.

Choose what each page shows in Events > Event page:

* turn the hero and the sidebar on or off (with both off, The Events Calendar page is left untouched);
* put the sidebar on the left or the right, and before or after the content on tablets and phones;
* show or hide each hero element and each sidebar section on desktop, tablet and mobile, and reorder the sections by drag and drop or with arrow buttons;
* add a free zone to the sidebar: a synced pattern of your choice, such as a donation button or a contact.

The status (canceled, postponed...) is always shown: in the hero, or at the top of the sidebar when the hero is off. The settings page warns you when the date or the venue would be shown nowhere on a device. Tablet and phone widths follow the Astra theme when it is active.

The Events Calendar 6.0 or later must be installed and active. Without it, the plugin stays inactive and an admin notice explains why.

This plugin is not developed by or affiliated with The Events Calendar, StellarWP or Liquid Web.

= Customization =

Style the hero and the layout with CSS custom properties (see the top of `assets/css/hero.css` and `assets/css/layout.css`) or override its view by copying it to `your-theme/event-pages-for-the-events-calendar/hero.php`.

If your theme ships its own `tribe/events/single-event-blocks.php` template, the theme template is used and you can call `eptec_render_event_hero()` from it.

Filters for developers, applied after the settings:

* `eptec_hero_taxonomies`: taxonomies shown as badges. Default `array( 'tribe_events_cat' )`.
* `eptec_hero_link_terms`: link badges to their archive. Default `true`.
* `eptec_hero_max_terms`: maximum badges per taxonomy, `0` for no limit.
* `eptec_hero_status`: hero status, empty or `ongoing`, `ended`, `canceled`, `postponed`.
* `eptec_hero_enabled`: show the hero. Default from the settings.
* `eptec_hero_show_calendar_links`: show "Add to calendar" links (Google Calendar, iCalendar) in the hero. Default from the settings, off.
* `eptec_hide_datetime_block`: hide the "Event Date Time" block below the hero. Default `true`, `false` when the hero date is hidden on some devices.
* `eptec_hero_data` and `eptec_hero_html`: hero data and HTML.
* `eptec_sidebar_enabled`: show the sidebar. Default from the settings.
* `eptec_sidebar_sections`: sidebar sections, ordered by the settings. Remove a key to hide one, reorder the array, or add a section with a `block` (or several `blocks` in the same card, with optional `attrs`) or a `callback` returning HTML. `devices` lists the devices a section shows on (`desktop`, `tablet`, `mobile`). `condition`, a callback receiving the event ID, can skip a section.
* `eptec_sidebar_position`: `right` or `left`. Default from the settings.
* `eptec_sidebar_mobile_position`: `before` or `after` the content on tablets and phones. Default from the settings.
* `eptec_sidebar_free_pattern`: ID of the synced pattern shown in the free zone.
* `eptec_enqueue_free_zone_assets` (action): load the assets of a block plugin for the free zone pattern. Registered block assets and Spectra are handled already.
* `eptec_breakpoints`: largest width of `mobile` and `tablet` screens, in pixels. Default 600 and 1024, or Astra's breakpoints.
* `eptec_view_path`: path of a view.

== Frequently Asked Questions ==

= How do I hide the map in the sidebar? =

`add_filter( 'eptec_sidebar_sections', function ( $sections ) { $sections['venue']['attrs'] = array( 'showMap' => false ); return $sections; } );`

= Where are the settings? =

In Events > Event page, or from the "Settings" link in the plugin list. Only administrators can change them.

= I updated a theme copy of hero.php and elements no longer hide per device =

Copies made before 1.2.0 do not know the per-device classes. Add `eptec_hero_visibility_class( $event_hero, 'date' )` (and `terms`, `venue`, `cost`, `calendar`) to the classes of each element, as in the plugin's `views/hero.php`.

= Does it work without The Events Calendar? =

No. The plugin only changes single event pages of The Events Calendar.

= How do I show tags in the hero as well as categories? =

`add_filter( 'eptec_hero_taxonomies', fn() => array( 'tribe_events_cat', 'post_tag' ) );`

= The hero does not appear on my events =

The hero is used for events built with the block editor. Check that your theme does not provide its own `tribe/events/single-event-blocks.php` template; if it does, call `eptec_render_event_hero()` from it.

== Changelog ==

= 1.3.0 =

* New: "RSVP and tickets" sidebar section with Event Tickets. It shows the RSVP and ticket forms of the event, and the link to the visitor's reservations, only when the event has RSVPs or tickets. Events made with the classic editor keep the forms in their content.
* New: sidebar sections accept a `condition` callback.
* Fixed: an empty block the sidebar handles, such as the venue of an event without venue, no longer leaves an empty frame in the content.

= 1.2.1 =

* Sidebar: the venue address and map are stacked, the map full width, instead of side by side in the card. Works with the Google map and with MapSwap's OpenStreetMap map.

= 1.2.0 =

* New: settings page in Events > Event page: hero and sidebar on or off, sidebar side and position on tablets and phones, per-device visibility of hero elements and sidebar sections, section order, free zone with a synced pattern.
* The status opens the sidebar when the hero is off; a warning shows when the date or the venue would be shown nowhere on a device.
* The sidebar goes above or below the content up to the tablet width (Astra's when active), instead of 781 px.
* The free zone loads the styles of its blocks in the page head, Spectra included, even when the event content does not use them.
* Fixed: blocks hidden from the content by an earlier render on the same request.
* The settings are deleted with the plugin.

= 1.1.0 =

* New: event details sidebar next to the content, built from The Events Calendar blocks (date and time with calendar links, venue, price, website, organizer), with duplicates hidden in the content.
* New filters for the sidebar sections, side and position on small screens.
* Sidebar blocks keep the settings saved on the same blocks in the event content (button text, organizers, map...); without them, the event organizers and a neutral "Event website" button are shown.

= 1.0.0 =

* First release as a standalone plugin. The hero comes from Alex TEC Components 3.2.0, which is now split into Upcoming Events for The Events Calendar and this plugin.
* Renamed functions, hooks, CSS classes and custom properties to the `eptec` prefix.
