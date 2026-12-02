<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\opening_hours\Form\ScheduleOpeningHoursForm;
use Drupal\opening_hours\Form\ScheduleOpeningHoursOverviewForm;

/**
 * Controller for the Schedules (date-range) opening hours page.
 */
final class ScheduleOpeningHoursController extends ControllerBase {

  /**
   * Returns a renderable array for the schedules opening hours page.
   *
   * @return array
   *   Render array with add form and overview form.
   */
  public function content(): array {
    return [
      'overview' => $this->formBuilder()->getForm(ScheduleOpeningHoursOverviewForm::class),
      'add_new_title' => [
        '#type' => 'html_tag',
        '#tag' => 'h2',
        '#value' => $this->t('Add schedule'),
        '#weight' => 10,
      ],
      'add_new' => [
        '#type' => 'container',
        '#weight' => 11,
        'form' => $this->formBuilder()->getForm(ScheduleOpeningHoursForm::class),
      ],
    ];
  }

}
