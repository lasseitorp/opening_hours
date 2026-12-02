<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\opening_hours\Form\ExceptionalOpeningHoursForm;
use Drupal\opening_hours\Form\ExceptionalOpeningHoursOverviewForm;

/**
 * Controller for the exceptional opening hours page.
 */
final class ExceptionalOpeningHoursController extends ControllerBase {

  /**
   * Returns a renderable array for the exceptional opening hours page.
   */
  public function content(): array {
    return [
      'add_new' => $this->formBuilder()->getForm(ExceptionalOpeningHoursForm::class),
      'overview' => $this->formBuilder()->getForm(ExceptionalOpeningHoursOverviewForm::class),
    ];
  }

}
