<?php

/**
 * @file
 * Post-update functions for Tavariva Megamenu.
 */

use Drupal\system\Entity\Menu;

/**
 * Creates the editable shortcuts menu for existing installations.
 */
function tv_menu_post_update_add_shortcuts_menu(): void {
  if (!Menu::load('tv-shortcuts')) {
    Menu::create([
      'id' => 'tv-shortcuts',
      'label' => 'Skróty Tavariva',
      'description' => 'Skróty obok przycisku Wszystkie kategorie.',
      'langcode' => 'pl',
      'dependencies' => ['enforced' => ['module' => ['tv_menu']]],
    ])->save();
  }
}
