<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings form for the Glossary Tooltip module.
 */
final class GlossaryTooltipSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'glossary_tooltip_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['glossary_tooltip.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['highlight'] = [
      '#type' => 'radios',
      '#title' => $this->t('Highlight'),
      '#options' => [
        'all' => $this->t('Every occurrence of a term'),
        'first' => $this->t('Only the first occurrence of a term'),
      ],
      '#default_value' => $this->config('glossary_tooltip.settings')->get('highlight') ?: 'all',
      '#description' => $this->t('Terms are managed in the Glossary vocabulary. Occurrences are counted per text field.'),
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('glossary_tooltip.settings')
      ->set('highlight', $form_state->getValue('highlight'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
