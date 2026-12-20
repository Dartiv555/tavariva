<?php

namespace Drupal\hs_stock_csv\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Drupal\hs_stock_csv\CustomerApiKeys;
use Drupal\hs_stock_csv\CustomerPrices;
use Drupal\hs_stock_csv\CustomerUi;

/**
 * CSRF-protected customer key rotation and revocation, with one-time display.
 */
final class CustomerApiKeyForm extends FormBase {

  public function getFormId() { return 'hs_stock_csv_customer_api_key'; }

  public function buildForm(array $form, FormStateInterface $form_state) {
    $account = CustomerPrices::account();
    $metadata = CustomerApiKeys::metadata((int) $account->id());
    $form['#attributes']['class'][] = 'hs-customer';
    $form['#cache']['max-age'] = 0;
    $form['#attached'] = ['library' => ['hs_stock_csv/customer'], 'http_header' => CustomerUi::httpHeaders()];
    $form['header'] = ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__header']],
      'heading' => CustomerUi::heading('Klucz API', 'Połącz swój sklep z cennikiem Wholesaler.', 'Integracje'),
      'back' => CustomerUi::link('Wróć do Wholesaler', 'hs_stock_csv.customer_prices'),
    ];
    $form['key'] = ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__card', 'hs-customer__key-card']]];
    $form['key']['status'] = ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__key-status']],
      'title' => ['#type' => 'html_tag', '#tag' => 'h3', '#value' => 'Dostęp do Twojego cennika'],
      'badge' => ['#type' => 'html_tag', '#tag' => 'span', '#value' => $metadata ? 'Klucz aktywny' : 'Brak klucza', '#attributes' => ['class' => ['hs-customer__stock', $metadata ? 'hs-customer__stock--available' : 'hs-customer__stock--unknown']]],
    ];
    $form['key']['help'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => 'Klucz pozwala tylko pobierać Twoje ceny i stany magazynowe. Nie daje dostępu do edycji ani do cen innych grup.', '#attributes' => ['class' => ['hs-customer__lead']]];
    $form['key']['connection'] = ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__connection']],
      'endpoint' => ['#type' => 'textfield', '#title' => 'Adres pliku CSV (HTTPS)', '#default_value' => Url::fromRoute('hs_stock_csv.customer_csv', [], ['absolute' => TRUE])->toString(), '#attributes' => ['readonly' => 'readonly', 'data-hs-copy-source' => 'csv-endpoint', 'class' => ['hs-customer__input']]],
      'copy' => CustomerUi::copyButton('csv-endpoint', 'Kopiuj adres CSV'),
      'status' => CustomerUi::copyStatus(),
    ];
    $form['key']['usage'] = ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__usage']],
      'title' => ['#type' => 'html_tag', '#tag' => 'h4', '#value' => 'Jak używać klucza?'],
      'text' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => 'W importerze swojego sklepu podaj powyższy adres i nagłówek uwierzytelniający:'],
      'header' => ['#type' => 'html_tag', '#tag' => 'code', '#value' => 'Authorization: Bearer TWÓJ_KLUCZ'],
    ];
    $form['key']['notice'] = ['#type' => 'html_tag', '#tag' => 'p', '#value' => 'Klucz pokażemy tylko raz, po wygenerowaniu. Zachowaj go jak hasło. Wygenerowanie nowego klucza natychmiast unieważni poprzedni.', '#attributes' => ['class' => ['hs-customer__notice']]];
    $form['key']['actions'] = ['#type' => 'actions', '#attributes' => ['class' => ['hs-customer__actions']]];
    $form['key']['actions']['generate'] = ['#type' => 'submit', '#theme' => 'hs_stock_csv_customer_submit', '#value' => $metadata ? 'Wygeneruj nowy klucz' : 'Wygeneruj klucz API', '#attributes' => ['class' => ['hs-customer__button', 'hs-customer__button--primary']]];
    if ($metadata) {
      $form['key']['actions']['revoke'] = ['#type' => 'submit', '#theme' => 'hs_stock_csv_customer_submit', '#value' => 'Unieważnij klucz', '#submit' => ['::revoke'], '#attributes' => ['class' => ['hs-customer__button', 'hs-customer__button--danger']]];
    }
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      if (!\Drupal::request()->isSecure()) {
        throw new \RuntimeException('Wygenerowanie klucza wymaga HTTPS.');
      }
      CustomerPrices::store();
      $key = CustomerApiKeys::rotate(CustomerPrices::account());
      // Do not put the raw key in config, messages, session or cached form state.
      $build = ['#type' => 'container', '#attributes' => CustomerUi::attributes(), '#cache' => ['max-age' => 0], '#attached' => ['library' => ['hs_stock_csv/customer']],
        'header' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__header']], 'heading' => CustomerUi::heading('Twój nowy klucz API', 'Skopiuj go teraz. Nie będzie można go ponownie wyświetlić.', 'Wholesaler')],
        'secret' => ['#type' => 'container', '#attributes' => ['class' => ['hs-customer__card', 'hs-customer__key-card']],
          'value' => ['#type' => 'html_tag', '#tag' => 'pre', '#value' => $key, '#attributes' => ['class' => ['hs-customer__secret'], 'data-hs-copy-source' => 'new-api-key', 'tabindex' => '0']],
          'copy' => CustomerUi::copyButton('new-api-key', 'Kopiuj klucz API'),
          'status' => CustomerUi::copyStatus(),
          'notice' => ['#type' => 'html_tag', '#tag' => 'p', '#value' => 'Zapisz klucz w bezpiecznym miejscu. Nie umieszczaj go w adresie URL i nie udostępniaj publicznie.', '#attributes' => ['class' => ['hs-customer__notice']]],
          'back' => CustomerUi::link('Wróć do ustawień klucza', 'hs_stock_csv.customer_api_key'),
        ],
      ];
      $response = \Drupal::service('main_content_renderer.html')->renderResponse($build, \Drupal::request(), \Drupal::routeMatch());
      foreach (CustomerPrices::headers() as $name => $value) { $response->headers->set($name, $value); }
      $form_state->setResponse($response);
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
      $form_state->setRebuild();
    }
  }

  public function revoke(array &$form, FormStateInterface $form_state): void {
    try {
      CustomerApiKeys::revoke((int) CustomerPrices::account()->id());
      $this->messenger()->addStatus('Klucz API został unieważniony.');
      $form_state->setRedirect('hs_stock_csv.customer_api_key');
    }
    catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
      $form_state->setRebuild();
    }
  }

}
