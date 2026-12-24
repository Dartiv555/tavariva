<?php

namespace Drupal\tv_menu\Plugin\Block;

use Drupal\Component\Transliteration\TransliterationInterface;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Menu\MenuLinkTreeInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Displays the catalog as a responsive mega menu.
 */
#[Block(
  id: 'tv_menu_catalog',
  admin_label: new TranslatableMarkup('Megamenu Tavariva'),
  category: new TranslatableMarkup('Tavariva'),
)]
final class CatalogBlock extends BlockBase implements ContainerFactoryPluginInterface {

  private const CATALOG = 'tv-catalog';
  private const SHORTCUTS = 'tv-shortcuts';
  private const QUICK_DEPARTMENTS = ['elektronika', 'dom-i-ogrod', 'agd', 'narzedzia'];

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly MenuLinkTreeInterface $menuTree,
    private readonly TransliterationInterface $catalogTransliteration,
    private readonly ModuleHandlerInterface $moduleHandler,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('menu.link_tree'),
      $container->get('transliteration'),
      $container->get('module_handler'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts(): array {
    return Cache::mergeContexts(parent::getCacheContexts(), [
      'route.menu_active_trails:' . self::CATALOG,
      'route.menu_active_trails:' . self::SHORTCUTS,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags(): array {
    return Cache::mergeTags(parent::getCacheTags(), [
      'config:system.menu.' . self::CATALOG,
      'config:system.menu.' . self::SHORTCUTS,
    ]);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $build = $this->buildMenu(self::CATALOG, 3);
    if (empty($build['#items'])) {
      return $build;
    }
    $nativeItems = $build['#items'];
    $build['#items'] = \Drupal\tv_menu\CatalogPresentation::arrange($nativeItems);

    $discovery = $this->moduleHandler->moduleExists('tv_discovery');
    $shortcuts = $this->buildMenu($discovery ? 'main' : self::SHORTCUTS, 1);
    CacheableMetadata::createFromRenderArray($build)
      ->merge(CacheableMetadata::createFromRenderArray($shortcuts))
      ->applyTo($build);

    $module_path = $this->moduleHandler->getModule('tv_menu')->getPath();
    $design = json_decode(file_get_contents($module_path . '/departments.json'), TRUE, 512, JSON_THROW_ON_ERROR);
    $department_shortcuts = [];
    foreach ($build['#items'] as &$item) {
      $key = $this->getKey((string) $item['title']);
      $item['design'] = ($item['design'] ?? []) + ($design[$key] ?? []);
      $item['has_page'] = !$item['url']->isRouted() || !in_array($item['url']->getRouteName(), ['<nolink>', '<button>'], TRUE);
      if (!empty($item['design']['imageUrl'])) {
        $item['design']['imageUrl'] = base_path() . $module_path . '/images/' . $item['design']['imageUrl'];
      }
      if ($this->moduleHandler->moduleExists('tv_merchandising')) {
        $promotion = \Drupal\tv_merchandising\Products::menu($item['original_link']);
        $item['promotion'] = $promotion['build'];
        if (!$promotion['original']) $item['design'] = array_intersect_key($item['design'], array_flip(['iconName', 'shortDesc']));
        $item['has_promotion'] = !empty($promotion['build']['#product']);
        CacheableMetadata::createFromRenderArray($build)->merge($promotion['cache'])->applyTo($build);
      }
      $item['has_feature'] = !empty($item['has_promotion']) || !empty($item['design']['title']);
      if ($item['has_page'] && in_array($key, self::QUICK_DEPARTMENTS, TRUE)) {
        $department_shortcuts[$key] = $item;
      }
    }
    unset($item);

    $build['#theme'] = 'tv_menu_catalog';
    $build['#shortcuts'] = $shortcuts['#items'] ?? [];
    foreach ($build['#shortcuts'] as &$shortcut) {
      $shortcut['appearance'] = match ($this->getKey((string) $shortcut['title'])) {
        'promocje' => 'promo',
        'klub-tavariva' => 'club',
        default => 'default',
      };
    }
    unset($shortcut);
    $build['#department_shortcuts'] = array_filter(array_replace(array_fill_keys(self::QUICK_DEPARTMENTS, NULL), $department_shortcuts));
    $build['#department_shortcuts'] = \Drupal\tv_menu\CatalogPresentation::shortcuts($nativeItems) ?: $build['#department_shortcuts'];
    if ($discovery) $build['#department_shortcuts'] = [];
    $build['#attached']['library'][] = 'tv_menu/navigation';
    return $build;
  }

  /**
   * Builds all enabled, accessible branches up to the requested depth.
   */
  private function buildMenu(string $name, int $depth): array {
    $parameters = $this->menuTree->getCurrentRouteMenuTreeParameters($name);
    $parameters->expandedParents = [];
    $parameters->onlyEnabledLinks()->setMaxDepth($depth);
    $tree = $this->menuTree->load($name, $parameters);
    $tree = $this->menuTree->transform($tree, [
      ['callable' => 'menu.default_tree_manipulators:checkAccess'],
      ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ]);
    return $this->menuTree->build($tree);
  }

  /**
   * Matches the Polish department names used in the prototype.
   */
  private function getKey(string $title): string {
    $ascii = strtolower($this->catalogTransliteration->transliterate($title, 'pl'));
    return trim(preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
  }

}
