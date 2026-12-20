<?php

namespace Drupal\tv_support\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;

final class SubmissionController extends ControllerBase {
  public function listing(): array {
    $query = \Drupal::database()->select('tv_support_submission', 's')->fields('s')->orderBy('created', 'DESC')->extend('Drupal\Core\Database\Query\PagerSelectExtender')->limit(30);
    $rows = [];
    foreach ($query->execute() as $row) {
      $rows[] = [Link::fromTextAndUrl($row->reference, Url::fromRoute('tv_support.submission', ['submission' => $row->id])), $row->kind === 'withdrawal' ? 'Odstąpienie' : 'Kontakt', $row->subject, $row->status, \Drupal::service('date.formatter')->format($row->created, 'short'), $row->confirmed ? 'Wysłane' : 'Oczekuje na wysyłkę'];
    }
    return ['#cache' => ['max-age' => 0], 'table' => ['#type' => 'table', '#header' => ['Numer', 'Rodzaj', 'Temat', 'Status', 'Data otrzymania', 'Potwierdzenie klienta'], '#rows' => $rows, '#empty' => 'Brak zgłoszeń.'], 'pager' => ['#type' => 'pager']];
  }
}
