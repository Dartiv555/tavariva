<?php
namespace Drupal\tv_support;
use Drupal\node\Entity\Node;
use Drupal\Core\Url;
final class InformationPages {
  public static function node(string $key): ?Node {
    $id = \Drupal::state()->get('tv_content.pages', [])[$key] ?? NULL;
    return $id ? Node::load($id) : NULL;
  }
  public static function body(string $key): string {
    if (\Drupal::moduleHandler()->moduleExists('tv_content')) {
      $node = self::node($key);
      if (!$node || !$node->isPublished()) throw new \RuntimeException('Strona informacji nie jest opublikowana.');
      return (string) $node->get('body')->value;
    }
    return (string) \Drupal::config('tv_support.pages')->get('pages.' . $key . '.body');
  }
  public static function url(string $key): Url { return self::node($key)?->toUrl() ?? Url::fromRoute('tv_support.page', ['page' => $key]); }
}
