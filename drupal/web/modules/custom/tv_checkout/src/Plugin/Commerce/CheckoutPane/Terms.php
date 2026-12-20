<?php

namespace Drupal\tv_checkout\Plugin\Commerce\CheckoutPane;

use Drupal\commerce_checkout\Attribute\CommerceCheckoutPane;
use Drupal\commerce_checkout\Plugin\Commerce\CheckoutPane\CheckoutPaneBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

#[CommerceCheckoutPane(id: 'tv_terms', label: new TranslatableMarkup('Regulamin i zamówienie'), default_step: 'review', wrapper_element: 'fieldset')]
final class Terms extends CheckoutPaneBase {
  public function buildPaneForm(array $pane_form, FormStateInterface $form_state, array &$complete_form) {
    $pane_form['terms'] = ['#type' => 'link', '#title' => 'Przeczytaj regulamin sklepu', '#url' => \Drupal\tv_support\InformationPages::url('regulamin'), '#attributes' => ['target' => '_blank', 'rel' => 'noopener']];
    $pane_form['accept'] = ['#type' => 'checkbox', '#title' => 'Akceptuję regulamin sklepu i składam zamówienie z obowiązkiem zapłaty.', '#required' => TRUE];
    if (isset($complete_form['actions']['next']['#value'])) { $complete_form['actions']['next']['#value'] = $this->t('Zamawiam i płacę'); }
    return $pane_form;
  }
  public function submitPaneForm(array &$pane_form, FormStateInterface $form_state, array &$complete_form) {
    $node = \Drupal\tv_support\InformationPages::node('regulamin');
    $this->order->setData('tv_terms', ['accepted' => \Drupal::time()->getCurrentTime(), 'sha256' => hash('sha256', \Drupal\tv_support\InformationPages::body('regulamin')), 'node_id' => $node?->id(), 'revision_id' => $node?->getRevisionId(), 'seller' => \Drupal::config('tv_support.settings')->get('seller_name')]);
  }
}
