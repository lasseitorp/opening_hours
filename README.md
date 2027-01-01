# Opening Hours

A Drupal module for managing and displaying business opening hours. Configure a default weekly schedule, define date-range schedules for seasonal periods, and set single-day overrides. Place the results on your site using three configurable blocks.

**Package:** Emotion  
**Version:** 2.3.0  
**Drupal compatibility:** ^11.4 || ^12  
**PHP:** 8.4 or later  
**Requires:** [Config Ignore](https://www.drupal.org/project/config_ignore) ^3.4, which doesn't support Drupal 12 yet

## Features

- **Default weekly hours** — Set opening and closing times for each day of the week (Monday–Sunday), including a closed-day option.
- **Schedules** — Create date-range schedules (e.g. "Easter") with their own weekly hours. When ranges overlap, the schedule with the highest weight wins; ties are broken by the most recently created schedule.
- **Exceptional overrides** — Override hours for individual dates (holidays, special events). Optional alias labels (e.g. "Christmas Eve") and a note shown under the date and time are supported.
- **Three display blocks** — Show the regular week, today's hours, or upcoming exceptional dates.
- **Configurable time pickers** — Control the minimum hour, maximum hour, and interval (15, 30, or 60 minutes) used in admin forms. A maximum lower than the minimum runs past midnight (e.g. 10 to 01 for a restaurant open until 01:00).
- **Translations** — Includes English and Swedish (sv) translation files.

## How hours are resolved

When determining opening hours for a given date, the module applies the following priority:

1. **Exceptional override** — A single-date entry in the database takes precedence.
2. **Active schedule** — If the date falls within a schedule's date range, that schedule's hours for the matching weekday are used.
3. **Default week** — Falls back to the default weekly configuration.

The `OpeningHoursService::getHoursForDate()` method implements this logic and is available for custom integrations.

## Installation

1. Require the module with Composer (`composer require lasseitorp/opening_hours`, with the GitHub repository added as a `vcs` repository), or place it in your Drupal `modules` directory (e.g. `modules/custom/opening_hours`).
2. Enable the module:

   ```bash
   drush en opening_hours -y
   ```

   Or enable it via **Extend** (`/admin/modules`).

3. Grant the **Administer opening hours** permission to the appropriate roles.

## Configuration

Navigate to **Configuration → Content → Opening Hours** (`/admin/config/content/opening_hours/regular`).

| Tab           | Path                                              | Description                                           |
| ------------- | ------------------------------------------------- | ----------------------------------------------------- |
| **Default**   | `/admin/config/content/opening_hours/regular`     | Set the default weekly opening hours.                 |
| **Schedules** | `/admin/config/content/opening_hours/schedules`   | Manage date-range schedules with custom weekly hours. |
| **Overrides** | `/admin/config/content/opening_hours/exceptional` | Add, edit, or remove single-date exceptional hours.   |
| **Settings**  | `/admin/config/content/opening_hours/settings`    | Configure time picker range and granularity.          |

## Blocks

Place blocks via **Structure → Block layout** (`/admin/structure/block`).

| Block                         | Plugin ID           | Description                                                         |
| ----------------------------- | ------------------- | ------------------------------------------------------------------- |
| **Regular opening hours**     | `regular_block`     | Displays the default weekly schedule.                               |
| **Opening hours today**       | `today_block`       | Displays today's resolved hours (exceptional → schedule → default). After midnight it shows the previous day's hours until they close. |
| **Exceptional opening hours** | `exceptional_block` | Lists upcoming exceptional dates from today onward.                 |

### Block configuration options

All three blocks share some display options:

- Hide closing times
- Add colon after weekday (regular and exceptional blocks)
- Add space between weekday and time (regular and exceptional blocks)
- Optional message (rich text) above the hours list (regular and exceptional blocks)

The **Regular opening hours** block additionally supports:

- Group adjacent days with the same hours (e.g. "Mon – Fri")
- Display full day names instead of abbreviations

## Permissions

| Permission                 | Description                                                   |
| -------------------------- | ------------------------------------------------------------- |
| `administer opening hours` | Access configuration pages and manage all opening hours data. |
| `view opening hours`       | View opening hours (for future access-control use).           |

## Developer reference

### Service

Inject `OpeningHoursService` (autowired by class, or by the service ID `opening_hours.services`):

```php
/** @var \Drupal\opening_hours\OpeningHoursService $service */
$service = \Drupal::service('opening_hours.services');

// Get resolved hours for a date.
$hours = $service->getHoursForDate('2026-12-24');
// Returns: ['opens' => '10:00', 'closes' => '14:00', 'closed' => FALSE, 'source' => 'exceptional']

// Get the hours in effect now. Hours that close past midnight still apply
// after midnight; 'date' is the day they belong to, 'max_age' the seconds
// until the result can change.
$current = $service->getCurrentHours();

// Get the active schedule for a date, if any.
$schedule = $service->getActiveScheduleForDate('2026-04-05');

// Get time options for select lists (respects Settings configuration).
$times = $service->openingHoursTimeList();
```

### Cache

Blocks use appropriate cache tags (`config:opening_hours.settings`, `opening_hours_exceptional`, `opening_hours_schedule`). The **Regular opening hours** and **Exceptional opening hours** blocks also use the custom `day` cache context, which invalidates cached output once per calendar day.

The **Opening hours today** block loads its hours from `/opening-hours/today`. That response carries the same three tags, plus the `timezone` and `day` cache contexts. It expires at midnight, or at the previous day's closing time while those hours run past midnight.

- **Dynamic Page Cache** stores it until it expires, or until hours are saved. The internal page cache skips this route, because it can't expire the entry on time on sites where the browser cache max age is off.
- **Reverse proxies** (Varnish, CDNs) get `s-maxage` until it expires for anonymous users, capped at the site's **Browser and proxy cache maximum age** (`0` means proxies don't cache it), plus `Vary: Cookie`. Saving hours purges them if they are purged by cache tag.
- **Browsers** get `max-age=0` and an `ETag`, so they check on every request and get a `304 Not Modified` when nothing has changed.

### Theme hooks

| Theme hook                        | Template                                              |
| --------------------------------- | ----------------------------------------------------- |
| `opening_hours_regular_block`     | `templates/opening-hours-regular-block.html.twig`     |
| `opening_hours_today_block`       | `templates/opening-hours-today-block.html.twig`       |
| `opening_hours_exceptional_block` | `templates/opening-hours-exceptional-block.html.twig` |

Override these templates in your theme to customize markup. Base styles are provided via the `opening_hours/opening_hours_base_styles` library (`css/opening-hours.css`).

### Database schema

| Table                        | Purpose                                                                 |
| ---------------------------- | ----------------------------------------------------------------------- |
| `opening_hours_exceptional`  | Single-date overrides with optional alias and note.                     |
| `opening_hours_schedule`     | Date-range schedules with label and weight.                             |
| `opening_hours_schedule_day` | Per-weekday hours for each schedule (day index 0 = Monday, 6 = Sunday). |

### Configuration

Default settings are stored in `opening_hours.settings` (exportable via Configuration Management). Weekday keys use `day0` (Monday) through `day6` (Sunday).

The hours are edited on the live site, so a config import never overwrites `opening_hours.settings`. The module tells Config Ignore this itself, so sites don't need to add it to their ignore list. Exports still include the settings. Keep `opening_hours.settings.yml` in the sync directory: an import without the file deletes the hours.

A site that had the module without Config Ignore gets it enabled by `drush updatedb`. Export the configuration afterwards, or the next import stops when it tries to uninstall Config Ignore.

## Weekday index

Throughout the module, weekdays are indexed as:

| Index | Day       |
| ----- | --------- |
| 0     | Monday    |
| 1     | Tuesday   |
| 2     | Wednesday |
| 3     | Thursday  |
| 4     | Friday    |
| 5     | Saturday  |
| 6     | Sunday    |

## License

GPL-2.0-or-later, like Drupal itself. See [LICENSE.txt](LICENSE.txt) for the GPL version 2 text.
