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
   * A maximum lower than the minimum is a range that runs past midnight
   * (e.g. 10 to 1 gives 10:00 … 23:45, 00:00 … 01:00), in that order.
   *
   * @param int $minute_interval
   *   Interval in minutes (e.g. 15 for 00:00, 00:15, 00:30, 00:45).
   *
   * @return array
   *   Associative array of time strings keyed by the same time string.
   */
  public function openingHoursTimeList($minute_interval = NULL): array {
    $config = $this->configFactory->get('opening_hours.settings');
    $time_range = $config->get('time_range') ?? [];

    $min_hour = (int) ($time_range['minimum'] ?? 0);
    $max_hour = (int) ($time_range['maximum'] ?? 24);
    $interval = $minute_interval ?? (int) ($time_range['interval'] ?? 15);

    $hours = $max_hour >= $min_hour
      ? range($min_hour, $max_hour)
      : array_merge(range($min_hour, 23), range(0, $max_hour));
    $last_hour_index = array_key_last($hours);

    $openhours_intervals = [];
    $steps_per_hour = (int) (60 / $interval);

    foreach ($hours as $index => $hour) {
      // The last hour only gets its full hour (e.g. 01:00, not 01:15).
      $steps = $index === $last_hour_index ? 1 : $steps_per_hour;
      for ($step = 0; $step < $steps; $step++) {
        $time = sprintf('%02d:%02d', $hour, $step * $interval);
        $openhours_intervals[$time] = $time;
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
   * Returns the opening hours in effect now.
   *
   * Hours that close past midnight (e.g. 10:00 - 01:00) still apply after
   * midnight, so at 00:30 on Saturday this returns Friday's hours.
   *
   * @param int|null $now
   *   Unix timestamp, defaults to the current time.
   *
   * @return array
   *   The keys of getHoursForDate(), plus 'date' (Y-m-d of the day whose
   *   hours apply) and 'max_age' (seconds until the result can change).
   */
  public function getCurrentHours(?int $now = NULL): array {
    $now ??= time();
    $today = date('Y-m-d', $now);
    $yesterday = date('Y-m-d', strtotime($today . ' -1 day'));

    $previous = $this->getHoursForDate($yesterday);
    if (!$previous['closed'] && $previous['closes'] < $previous['opens'] && date('H:i', $now) < $previous['closes']) {
      return $previous + [
        'date' => $yesterday,
        'max_age' => strtotime($today . ' ' . $previous['closes']) - $now,
      ];
    }

    return $this->getHoursForDate($today) + [
      'date' => $today,
      // At midnight today's hours may still apply, but must be checked again.
      'max_age' => strtotime($today . ' +1 day') - $now,
    ];
  }

  /**
   * Returns the number of seconds until midnight (start of next day).
   *
   * Used to set a cache max-age so today-specific blocks expire at day rollover.
   *
   * @return int
   *   Seconds remaining until midnight.
   */
  public function getMaxAgeUntilStartOfNextDay(): int {
    return strtotime('tomorrow midnight') - time();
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
}
