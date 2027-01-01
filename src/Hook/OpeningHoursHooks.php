<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Hook;

use Drupal\config_ignore\ConfigIgnoreConfig;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for the Opening Hours module.
 */
final class OpeningHoursHooks {

  public function __construct(
    private readonly ExtensionPathResolver $extensionPathResolver,
  ) {}

  /**
   * Implements hook_locale_translation_projects_alter().
   *
   * Points Drupal's locale system at the local .po files so that
   * `drush locale:check && drush locale:update` picks them up without a
   * drupal.org project page or a remote translation server.
   */
  #[Hook('locale_translation_projects_alter')]
  public function localeTranslationProjectsAlter(array &$projects): void {
    $path = $this->extensionPathResolver->getPath('module', 'opening_hours');
    $projects['opening_hours']['info']['interface translation server pattern'] = $path . '/translations/%project.%language.po';
  }

  /**
   * Implements hook_config_ignore_ignored_alter().
   *
   * The regular hours are edited on the live site, so a config import must
   * never overwrite them. Only updates are ignored: the hours still come along
   * when an import installs the module, and go when an import uninstalls it.
   */
  #[Hook('config_ignore_ignored_alter')]
  public function configIgnoreIgnoredAlter(ConfigIgnoreConfig $ignored): void {
    $list = $ignored->getList('import', 'update');
    $list[] = 'opening_hours.settings';
    $ignored->setList('import', 'update', $list);
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'opening_hours_exceptional_block' => [
        'variables' => [
          'items' => NULL,
          'colon' => NULL,
          'spacer' => NULL,
          'hide_closing_time' => NULL,
          'message' => NULL,
        ],
        'render element' => 'children',
      ],
      'opening_hours_today_block' => [
        'variables' => [
          'opening_time' => NULL,
          'closing_time' => NULL,
          'hide_closing_time' => NULL,
          'closed' => NULL,
        ],
        'render element' => 'children',
      ],
      'opening_hours_regular_block' => [
        'variables' => [
          'items' => NULL,
          'group' => NULL,
          'colon' => NULL,
          'spacer' => NULL,
          'hide_closing_time' => NULL,
          'message' => NULL,
        ],
        'render element' => 'children',
      ],
    ];
  }

}
