<?php

/**
 * @file
 * Contains \Drupal\opening_hours\OpeningHoursService.
 */

namespace Drupal\opening_hours;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;

/**
 * Opening Hours Service.
 */
class OpeningHoursService {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs the Opening Hours Service.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(Connection $database, ConfigFactoryInterface $config_factory) {
    $this->database = $database;
    $this->configFactory = $config_factory;
  }

  /**
   * Returns an array with a set minute interval.
   *
   * @param int $minute_interval
   *   Interval in minutes (e.g. 15 for 00:00, 00:15, 00:30, 00:45).
   *
   * @return array
   *   Associative array of time strings keyed by the same time string.
   */
  public function openingshoursTimeList($minute_interval = 15): array {
    $openhours_intervals = [];

    for ($hour = 0; $hour < 25; $hour++) {
      for ($minute = 0; $minute < 4; $minute++) {
        $time = sprintf('%02d', $hour) . ':' . sprintf('%02d', $minute * $minute_interval);
        $openhours_intervals[$time] = $time;
        if ($hour == 24) {
          break 2;
        }
      }
    }
    return $openhours_intervals;
  }

  /**
   * Gets the weekday index (0 = Monday, 6 = Sunday) for a date string.
   *
   * @param string $date
   *   Date in Y-m-d format.
   *
   * @return int
   *   Day index 0-6.
   */
  protected function getWeekdayIndex(string $date): int {
    $w = (int) date('w', strtotime($date));
    return $w === 0 ? 6 : $w - 1;
  }

  /**
   * Returns opening hours for a given date (exceptional > schedule > default).
   *
   * @param string $date
   *   Date in Y-m-d format.
   *
   * @return array
   *   Keys: opens, closes, closed (bool), source ('exceptional'|'schedule'|'default').
   */
  public function getHoursForDate(string $date): array {
    // 1. Exceptional (single-date override).
    $row = $this->database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['opens', 'closes', 'closed'])
      ->condition('e.date', $date, '=')
      ->execute()
      ->fetchObject();

    if ($row) {
      return [
        'opens' => $row->opens,
        'closes' => $row->closes,
        'closed' => (bool) $row->closed,
        'source' => 'exceptional',
      ];
    }

    // 2. Schedule (date within a batch range); use weight DESC then id DESC.
    $schedule = $this->getActiveScheduleForDate($date);
    if ($schedule) {
      $day_index = $this->getWeekdayIndex($date);
      $day_row = $this->database->select('opening_hours_schedule_day', 'd')
        ->fields('d', ['opens', 'closes', 'closed'])
        ->condition('d.schedule_id', $schedule->id, '=')
        ->condition('d.day_index', $day_index, '=')
        ->execute()
        ->fetchObject();

      if ($day_row) {
        return [
          'opens' => $day_row->opens,
          'closes' => $day_row->closes,
          'closed' => (bool) $day_row->closed,
          'source' => 'schedule',
        ];
      }
    }

    // 3. Default week from config.
    $settings = $this->configFactory->get('opening_hours.settings')->get('settings') ?? [];
    $day_index = $this->getWeekdayIndex($date);
    $day_settings = $settings['day' . $day_index] ?? [];

    return [
      'opens' => $day_settings['day-' . $day_index . '-opens'] ?? '09:00',
      'closes' => $day_settings['day-' . $day_index . '-closes'] ?? '17:00',
      'closed' => (bool) ($day_settings['day-' . $day_index . '-closed'] ?? FALSE),
      'source' => 'default',
    ];
  }

  /**
   * Returns the active schedule (batch) for a date, if any.
   *
   * When multiple schedules cover the date, the one with highest weight wins;
   * then highest id.
   *
   * @param string $date
   *   Date in Y-m-d format.
   *
   * @return object|null
   *   Schedule row (id, label, start_date, end_date, weight) or NULL.
   */
  public function getActiveScheduleForDate(string $date): ?object {
    $row = $this->database->select('opening_hours_schedule', 's')
      ->fields('s', ['id', 'label', 'start_date', 'end_date', 'weight'])
      ->condition('s.start_date', $date, '<=')
      ->condition('s.end_date', $date, '>=')
      ->orderBy('s.weight', 'DESC')
      ->orderBy('s.id', 'DESC')
      ->range(0, 1)
      ->execute()
      ->fetchObject();

    return $row ?: NULL;
  }

  /**
   * Returns today's date (Y-m-d) in the site default timezone.
   *
   * @return string
   *   Date in Y-m-d form.
   */
  public function getTodaysDateYmd(): string {
    $now = new \DateTimeImmutable('now', $this->getSiteDateTimeZone());
    return $now->format('Y-m-d');
  }

  /**
   * Seconds from now until the start of the next day in the site default timezone.
   *
   * Suitable for #cache max-age for output that is keyed to the current calendar day.
   *
   * @return int
   *   Non-negative max-age in seconds.
   */
  public function getMaxAgeUntilStartOfNextDay(): int {
    $now = new \DateTimeImmutable('now', $this->getSiteDateTimeZone());
    $start_of_next = $now->setTime(0, 0, 0)->modify('+1 day');
    return max(0, $start_of_next->getTimestamp() - $now->getTimestamp());
  }

  /**
   * Returns the active DateTimeZone for the site.
   *
   * @return \DateTimeZone
   *   Timezone from system date config, with safe fallbacks.
   */
  protected function getSiteDateTimeZone(): \DateTimeZone {
    $id = (string) $this->configFactory->get('system.date')->get('timezone.default');
    if ($id === '' || $id === '0') {
      $id = \date_default_timezone_get();
    }
    try {
      return new \DateTimeZone($id);
    }
    catch (\Exception $e) {
      // Fall back to UTC on invalid or missing config.
      return new \DateTimeZone('UTC');
    }
  }

}
