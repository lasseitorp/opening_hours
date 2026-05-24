<?php

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for the Schedules (date-range) opening hours page.
 */
class ScheduleOpeningHoursController extends ControllerBase {

  /**
   * The form builder service.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected $formBuilder;

  /**
   * Constructs a ScheduleOpeningHoursController.
   *
   * @param \Drupal\Core\Form\FormBuilderInterface $form_builder
   *   The form builder service.
   */
  public function __construct(FormBuilderInterface $form_builder) {
    $this->formBuilder = $form_builder;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('form_builder')
    );
  }

  /**
   * Returns a renderable array for the schedules opening hours page.
   *
   * @return array
   *   Render array with add form and overview form.
   */
  public function content() {
    $build['overview'] = $this->formBuilder->getForm('Drupal\opening_hours\Form\ScheduleOpeningHoursOverviewForm');
    $build['add_new_title'] = [
      '#type' => 'html_tag',
      '#tag' => 'h2',
      '#value' => $this->t('Add schedule'),
      '#weight' => 10,
    ];
    $build['add_new'] = [
      '#type' => 'container',
      '#weight' => 11,
    ];
    $build['add_new']['form'] = $this->formBuilder->getForm('Drupal\opening_hours\Form\ScheduleOpeningHoursForm');
    return $build;
  }

}
