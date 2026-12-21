# Event Pages for The Events Calendar

WordPress plugin that improves single event pages of
[The Events Calendar](https://wordpress.org/plugins/the-events-calendar/).
User documentation lives in [`readme.txt`](readme.txt); the roadmap in
[`TODO.md`](TODO.md).

Companion plugin:
[Upcoming Events for The Events Calendar](https://github.com/Alex5060/upcoming-events-for-the-events-calendar).
Both come from the former *Alex TEC Components* plugin; this repository keeps
the history of its hero module.

## Structure

| Path | Role |
| --- | --- |
| `event-pages-for-the-events-calendar.php` | Bootstrap, dependency check, translations |
| `includes/class-event-hero.php` | Hero data, rendering, TEC template override, "Event Date Time" block hiding |
| `includes/class-sidebar.php` | Event details sidebar: section registry, TEC blocks rendered on the server, duplicates hidden in the content |
| `includes/functions.php` | Public API (`eptec_render_event_hero()`) and theme-overridable views |
| `tec-templates/single-event-blocks.php` | TEC block-editor single event template with the hero and the sidebar |
| `views/hero.php` | Hero markup, overridable in `your-theme/event-pages-for-the-events-calendar/hero.php` |
| `assets/css/hero.css`, `assets/css/layout.css` | Hero and two-column layout styles, CSS custom properties |
| `languages/` | POT and bundled French translation |

Prefix: `eptec_` for PHP, `eptec-` for CSS.

## CI and releases

`.github/workflows/ci.yml` calls the shared workflows of
[`Alex5060/wp-plugin-ci`](https://github.com/Alex5060/wp-plugin-ci): PHP lint,
Plugin Check on the `git archive` package (see `.gitattributes`) and, on a
`vX.Y.Z` tag, a GitHub release with `event-pages-for-the-events-calendar.zip`.

To release: bump `Version:` and `EPTEC_VERSION` in the main file and
`Stable tag:` in `readme.txt`, commit, then push a `vX.Y.Z` tag.
