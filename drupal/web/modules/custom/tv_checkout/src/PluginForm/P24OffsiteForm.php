<?php

namespace Drupal\tv_checkout\PluginForm;

use Drupal\Core\Form\FormStateInterface;
use Drupal\commerce_payment\PluginForm\PaymentOffsiteForm;

final class P24OffsiteForm extends PaymentOffsiteForm {
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildConfigurationForm($form, $form_state);
    $url = $this->entity->getPaymentGateway()->getPlugin()->register($this->entity, $form['#return_url']);
    return $this->buildRedirectForm($form, $form_state, $url, [], 'get');
  }
}
