<?php

namespace Drupal\tv_checkout;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Link;
use Drupal\Core\Url;

/** Presentation improvements without replacing Commerce validation or submission. */
final class CheckoutExperience {
  public static function alterForm(array $form, FormStateInterface $state): array {
    $form['#attributes']['class'][] = 'tv-checkout-form';
    $form['#attached']['library'][] = 'tavariva_them/checkout';
    $form['#attributes']['data-tv-checkout-form'] = '';
    $step = $form['#step_id'];
    $order = $state->getFormObject()->getOrder();
    if (isset($form['contact_information']['email'])) {
      $form['contact_information']['email']['#description'] = t('Na ten adres otrzymasz informacje o zamówieniu. Sprawdź, czy jest poprawny.');
    }
    if (isset($form['login']['guest'])) {
      $form['login']['guest']['#title'] = t('Kupuję bez konta');
      $form['login']['guest']['#weight'] = -10;
      $form['login']['guest']['text'] = ['#markup' => '<p>' . t('Wystarczy e-mail i dane do zamówienia. Rejestracja nie jest potrzebna.') . '</p>', '#weight' => -5];
      $form['login']['guest']['continue']['#value'] = t('Kontynuuj bez konta');
      $form['login']['returning_customer']['#title'] = t('Mam już konto');
      $form['login']['returning_customer']['submit']['#value'] = t('Zaloguj się');
      $form['login']['returning_customer']['name']['#attributes']['autocomplete'] = 'username';
      unset($form['login']['returning_customer']['name']['#attributes']['autofocus']);
      $form['login']['returning_customer']['password']['#attributes']['autocomplete'] = 'current-password';
      $form['login']['returning_customer']['forgot_password']['#title'] = t('Nie pamiętam hasła');
    }
    if (isset($form['payment_information']['add_payment_method'])) {
      $payment = &$form['payment_information']['add_payment_method'];
      if (isset($payment['billing_information'])) {
        $payment['billing_information']['#weight'] = -20;
        $payment['billing_information']['#prefix'] = '<h3 class="tv-checkout__section-label">' . t('Dane rozliczeniowe') . '</h3>' . ($payment['billing_information']['#prefix'] ?? '');
      }
      if (isset($payment['payment_details']['number'])) {
        $options = $form['payment_information']['#payment_options'] ?? [];
        $selected = $form['payment_information']['payment_method']['#value'] ?? $form['payment_information']['payment_method']['#default_value'] ?? '';
        $gatewayId = isset($options[$selected]) ? $options[$selected]->getPaymentGatewayId() : '';
        $gateway = $gatewayId ? \Drupal\commerce_payment\Entity\PaymentGateway::load($gatewayId) : NULL;
        $payment['payment_details']['#prefix'] = '<h3 class="tv-checkout__section-label">' . t('Płatność') . '</h3>' . ($payment['payment_details']['#prefix'] ?? '');
        if ($gateway && str_starts_with($gateway->getPluginId(), 'example_')) {
          $payment['payment_details']['test_notice'] = ['#type' => 'html_tag', '#tag' => 'p', '#attributes' => ['class' => ['tv-checkout__test-notice']], '#value' => t('Zamówienie testowe. Użyj karty testowej 4111 1111 1111 1111, przyszłej daty i kodu 123. Nie podawaj prawdziwej karty.'), '#weight' => -10];
        }
      }
    }
    if (isset($form['sidebar']['order_summary']['summary'])) {
      $form['sidebar']['order_summary']['summary'] = ['#theme' => 'commerce_checkout_order_summary', '#order_entity' => $order, '#checkout_step' => $step];
    }
    if (isset($form['sidebar']['coupon_redemption'])) {
      $form['sidebar']['coupon_redemption']['#type'] = 'details';
      $form['sidebar']['coupon_redemption']['#title'] = t('Masz kod rabatowy?');
      $form['sidebar']['coupon_redemption']['#open'] = !empty($state->getValue(['sidebar', 'coupon_redemption', 'form', 'code']));
      if (isset($form['sidebar']['coupon_redemption']['form']['apply'])) { $form['sidebar']['coupon_redemption']['form']['apply']['#value'] = t('Zastosuj kod'); }
    }
    if (isset($form['actions']['next'])) {
      $form['actions']['next']['#value'] = $step === 'review' ? t('Zamawiam i płacę') : ($step === 'order_information' ? t('Przejdź do podsumowania') : $form['actions']['next']['#value']);
      $previous = $state->getFormObject()->getPreviousStepId($step);
      $back = $previous ? Url::fromRoute('commerce_checkout.form', ['commerce_order' => $order->id(), 'step' => $previous]) : Url::fromRoute('commerce_cart.page');
      unset($form['actions']['next']['#suffix']);
      $form['actions']['back'] = Link::fromTextAndUrl($step === 'review' ? t('Popraw dane') : t('Wróć'), $back)->toRenderable();
      $form['actions']['back']['#attributes']['class'][] = 'tv-checkout__back';
    }
    return $form;
  }

  public static function afterBuild(array $form, FormStateInterface $state): array {
    self::fields($form);
    return $form;
  }

  private static function fields(array &$element, string $key = ''): void {
    $labels = ['email' => 'Adres e-mail', 'email_confirm' => 'Powtórz adres e-mail', 'given_name' => 'Imię', 'family_name' => 'Nazwisko', 'organization' => 'Firma (opcjonalnie)', 'address_line1' => 'Ulica i numer domu', 'address_line2' => 'Numer mieszkania / dodatkowy adres (opcjonalnie)', 'postal_code' => 'Kod pocztowy', 'locality' => 'Miejscowość', 'country_code' => 'Kraj', 'security_code' => 'Kod CVC / CVV', 'code' => 'Kod rabatowy'];
    if (isset($labels[$key], $element['#title'])) { $element['#title'] = t($labels[$key]); }
    if ($key === 'name' && ($element['#type'] ?? '') === 'textfield') { $element['#title'] = t('Nazwa użytkownika'); }
    if ($key === 'password' && isset($element['#title'])) { $element['#title'] = t('Hasło'); }
    if ($key === 'number' && str_contains(implode(' ', $element['#parents'] ?? []), 'payment_details')) {
      $element['#title'] = t('Numer karty');
      $element['#attributes']['inputmode'] = 'numeric';
    }
    if (($element['#type'] ?? '') === 'email') {
      $element['#attributes'] = ['autocomplete' => 'email', 'inputmode' => 'email', 'autocapitalize' => 'none', 'spellcheck' => 'false'] + ($element['#attributes'] ?? []);
    }
    if ($key === 'postal_code' && isset($element['#type'])) {
      $element['#element_validate'][] = [self::class, 'postalCode'];
      // Do not constrain international addresses to a numeric keyboard.
      $element['#attributes']['autocomplete'] = 'postal-code';
    }
    if ($key === 'security_code') { $element['#attributes']['inputmode'] = 'numeric'; }
    if ($key === 'address_line2' && isset($element['#type'])) { $element['#title_display'] = 'before'; }
    foreach ($element as $childKey => &$child) {
      if (is_array($child) && !str_starts_with((string) $childKey, '#')) { self::fields($child, (string) $childKey); }
    }
  }

  public static function postalCode(array &$element, FormStateInterface $state): void {
    $countryPath = array_slice($element['#parents'], 0, -1);
    $countryPath[] = 'country_code';
    $values = $state->getValues();
    if (NestedArray::getValue($values, $countryPath) !== 'PL') { return; }
    $digits = preg_replace('/[\s-]/u', '', (string) $element['#value']);
    if (preg_match('/^[0-9]{5}$/D', $digits)) {
      $element['#value'] = substr($digits, 0, 2) . '-' . substr($digits, 2);
      $state->setValueForElement($element, $element['#value']);
    }
    elseif (trim((string) $element['#value']) !== '') {
      $state->setError($element, t('Wpisz kod pocztowy w formacie 00-000 (możesz też podać 5 cyfr bez myślnika).'));
    }
  }
}
