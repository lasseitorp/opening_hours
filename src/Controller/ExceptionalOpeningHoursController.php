<?php

namespace Drupal\opening_hours\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Form\FormBuilderInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Class ExceptionalOpeningHoursController
 */
class ExceptionalOpeningHoursController extends ControllerBase {

    /**
   * The form builder service.
   *
   * @var \Drupal\Core\Form\FormBuilderInterface
   */
  protected $formBuilder;

  /**
   * Constructs a opeing_hours controller object.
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
   * Returns a renderable array for the exceptional opening hours page.
   */
  public function content() {   
    $build['add_new'] =  $this->formBuilder->getForm('Drupal\opening_hours\Form\ExceptionalOpeningHoursForm');
    $build['overview'] =  $this->formBuilder->getForm('Drupal\opening_hours\Form\ExceptionalOpeningHoursOverviewForm');
    return $build;
   
  }

}