<?php
namespace Drupal\tv_auth;

/** Enables the standard Commerce address book for its customer owner. */
final class AccountSetup {
  public static function install(): void {
    $role = \Drupal\user\Entity\Role::load('authenticated');
    if (!$role) { return; }
    $permissions = ['view own customer profile', 'create customer profile', 'update own customer profile', 'delete own customer profile'];
    $available = \Drupal::service('user.permissions')->getPermissions();
    foreach ($permissions as $permission) {
      if (!isset($available[$permission])) { throw new \RuntimeException('Unknown address-book permission: ' . $permission); }
      $role->grantPermission($permission);
    }
    $role->save();
  }
}
