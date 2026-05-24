<?php

/**
 * @file
 * Contains \Drupal\opening_hours\Form\ExceptionalOpeningHoursPreviewForm.
 */
namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Exceptional opening hours overview form.
 */
class ExceptionalOpeningHoursOverviewForm extends FormBase {

 /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'exceptional_opening_hours_overview_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $todays_date = date('Y-m-d');

    $database = \Drupal::database();
    $query = $database->select('opening_hours_exceptional', 'e')
      ->orderBy('e.date', 'ASC')
      ->condition('e.date', $todays_date, '>=')
      ->fields('e', ['id', 'date', 'opens', 'closes', 'closed', 'alias']);
    $result = $query->execute()->fetchAll();

    $form = [];
    $specials = [];
    $options = [];

    foreach($result as $row) {
        $specials[$row->id]['id'] = $row->id;
        $specials[$row->id]['date'] = $row->date;
        $specials[$row->id]['opens'] = $row->opens;
        $specials[$row->id]['closes'] = $row->closes;
        $specials[$row->id]['closed'] = $row->closed;
        $specials[$row->id]['alias'] = $row->alias;
    }

    $header = [
        'date' => t('Date'),
        'alias' => t('Alias'),
        'opens' => t('Opens'),
        'closes' => t('Closes'),
        'closed' => t('Closed', array(), array('context' => 'Opening hours')),
    ];
  
    foreach ($specials as $special) {
        if ($special['closed'] == 1) {
            $special['opens'] = '-';
            $special['closes'] = '-';
            $special['closed'] = t('Closed', array(), array('context' => 'Opening hours'));
        } else {
            $special['closed'] = '-';
        }
          
        $options[$special['id']] = [
        'date' => $special['date'],
        'opens' => $special['opens'],
        'closes' => $special['closes'],
        'closed' => $special['closed'],
        'alias' => $special['alias'],
        ];
    }
    $form['table'] = [
        '#type' => 'tableselect',
        '#header' => $header,
        '#options' => $options,
        '#empty' => t('No future exceptional dates found'),
    ];

    $form['submit'] = [
        '#type' => 'submit',
        '#value' => t('Delete'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {}

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $table = $form_state->getValue('table');
    if (!is_array($table)) {
      return;
    }
    foreach ($table as $post) {
      if ($post > 0) {
        $database = \Drupal::database();
        $database->delete('opening_hours_exceptional')
          ->condition('id', $post)
          ->execute();
      }
    }
    Cache::invalidateTags(['opening_hours_exceptional']);
  }


}


