=== Event Pages for The Events Calendar ===
Contributors: aeeckhout
Tags: events, the events calendar, event page, event header, hero
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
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

The sidebar shows The Events Calendar's own blocks, rendered for the event: date and time with the "Add to calendar" links in the same card, venue (with its map), price, website and organizer. Empty sections are skipped, and a block shown in the sidebar is hidden in the content so nothing appears twice. On small screens the sidebar goes between the hero and the content. A map plugin that replaces The Events Calendar's venue map also works in the sidebar.

The Events Calendar 6.0 or later must be installed and active. Without it, the plugin stays inactive and an admin notice explains why.

This plugin is not developed by or affiliated with The Events Calendar, StellarWP or Liquid Web.

= Customization =

Style the hero and the layout with CSS custom properties (see the top of `assets/css/hero.css` and `assets/css/layout.css`) or override its view by copying it to `your-theme/event-pages-for-the-events-calendar/hero.php`.

If your theme ships its own `tribe/events/single-event-blocks.php` template, the theme template is used and you can call `eptec_render_event_hero()` from it.

Filters for developers:

* `eptec_hero_taxonomies`: taxonomies shown as badges. Default `array( 'tribe_events_cat' )`.
* `eptec_hero_link_terms`: link badges to their archive. Default `true`.
* `eptec_hero_max_terms`: maximum badges per taxonomy, `0` for no limit.
* `eptec_hero_status`: hero status, empty or `ongoing`, `ended`, `canceled`, `postponed`.
* `eptec_hero_show_calendar_links`: show "Add to calendar" links (Google Calendar, iCalendar) in the hero. Default `false`.
* `eptec_hide_datetime_block`: hide the "Event Date Time" block below the hero. Default `true`.
* `eptec_hero_data` and `eptec_hero_html`: hero data and HTML.
* `eptec_sidebar_enabled`: show the sidebar. Default `true`.
* `eptec_sidebar_sections`: sidebar sections in display order. Remove a key to hide one, reorder the array, or add a section with a `block` (or several `blocks` in the same card, with optional `attrs`) or a `callback` returning HTML.
* `eptec_sidebar_position`: `right` (default) or `left`.
* `eptec_sidebar_mobile_position`: `before` (default) or `after` the content on small screens.
* `eptec_view_path`: path of a view.

== Frequently Asked Questions ==

= How do I hide the map in the sidebar? =

`add_filter( 'eptec_sidebar_sections', function ( $sections ) { $sections['venue']['attrs'] = array( 'showMap' => false ); return $sections; } );`

= Does it work without The Events Calendar? =

No. The plugin only changes single event pages of The Events Calendar.

= How do I show tags in the hero as well as categories? =

`add_filter( 'eptec_hero_taxonomies', fn() => array( 'tribe_events_cat', 'post_tag' ) );`

= The hero does not appear on my events =

The hero is used for events built with the block editor. Check that your theme does not provide its own `tribe/events/single-event-blocks.php` template; if it does, call `eptec_render_event_hero()` from it.

== Changelog ==

= 1.1.0 =

* New: event details sidebar next to the content, built from The Events Calendar blocks (date and time with calendar links, venue, price, website, organizer), with duplicates hidden in the content.
* New filters for the sidebar sections, side and position on small screens.
* Sidebar blocks keep the settings saved on the same blocks in the event content (button text, organizers, map...); without them, the event organizers and a neutral "Event website" button are shown.

= 1.0.0 =

* First release as a standalone plugin. The hero comes from Alex TEC Components 3.2.0, which is now split into Upcoming Events for The Events Calendar and this plugin.
* Renamed functions, hooks, CSS classes and custom properties to the `eptec` prefix.
