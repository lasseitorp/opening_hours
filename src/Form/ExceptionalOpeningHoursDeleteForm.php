<?php

declare(strict_types=1);

namespace Drupal\opening_hours\Form;

use Drupal\Core\Cache\Cache;
use Drupal\Core\Database\Connection;
use Drupal\Core\Form\ConfirmFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Asks for confirmation before deleting an exceptional date.
 */
final class ExceptionalOpeningHoursDeleteForm extends ConfirmFormBase {

  /**
   * ID of the exceptional date.
   */
  protected string $id;

  /**
   * The exceptional date, formatted as Y-m-d.
   */
  protected string $date;

  public function __construct(
    protected Connection $database,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'exceptional_opening_hours_delete_form';
  }

  /**
   * {@inheritdoc}
   */
  public function getQuestion(): TranslatableMarkup {
    return $this->t('Are you sure you want to delete the exceptional date @date?', ['@date' => $this->date]);
  }

  /**
   * {@inheritdoc}
   */
  public function getConfirmText(): TranslatableMarkup {
    return $this->t('Delete');
  }

  /**
   * {@inheritdoc}
   */
  public function getCancelUrl(): Url {
    return Url::fromRoute('opening_hours.exceptional');
  }

  /**
   * {@inheritdoc}
   *
   * @param array $form
   *   The form.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   * @param string $id
   *   ID of the exceptional date to delete.
   */
  public function buildForm(array $form, FormStateInterface $form_state, string $id = ''): array {
    $this->id = $id;
    $this->date = $this->database->select('opening_hours_exceptional', 'e')
      ->fields('e', ['date'])
      ->condition('e.id', $id)
      ->execute()
      ->fetchField() ?: throw new NotFoundHttpException();

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->database->delete('opening_hours_exceptional')
      ->condition('id', $this->id)
      ->execute();
    Cache::invalidateTags(['opening_hours_exceptional']);

    $this->messenger()->addStatus($this->t('The exceptional date @date has been deleted.', ['@date' => $this->date]));
    $form_state->setRedirectUrl($this->getCancelUrl());
  }

}
