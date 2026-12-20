<?php

namespace Drupal\hs_slider\MediaLibrary;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Core\Session\AccountInterface;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\media_library\MediaLibraryOpenerInterface;
use Drupal\media_library\MediaLibraryState;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Connects the core Media Library dialog to a slider configuration field.
 */
class SliderMediaLibraryOpener implements MediaLibraryOpenerInterface {

  public function checkAccess(MediaLibraryState $state, AccountInterface $account) {
    $parameters = $state->getOpenerParameters();
    $valid = (int) ($parameters['uid'] ?? -1) === (int) $account->id()
      && preg_match('/^hs-slider-media-[A-Za-z0-9_-]+$/D', $parameters['input_id'] ?? '')
      && $state->getAvailableSlots() === 1;
    $result = AccessResult::allowedIf((bool) $valid)->addCacheContexts(['user']);
    $result = $result->andIf(AccessResult::allowedIfHasPermission($account, 'administer blocks'));
    foreach ($state->getAllowedTypeIds() as $id) {
      $type = MediaType::load($id);
      $result = $result->andIf(AccessResult::allowedIf($type && $type->getSource()->getPluginId() === 'image'));
      if ($type) {
        $result->addCacheableDependency($type);
      }
    }
    return $result;
  }

  public function getSelectionResponse(MediaLibraryState $state, array $selected_ids) {
    if (!$this->checkAccess($state, \Drupal::currentUser())->isAllowed()) {
      throw new AccessDeniedHttpException();
    }
    if (count($selected_ids) !== 1) {
      throw new BadRequestHttpException('Wybierz jedno zdjęcie.');
    }
    $media = Media::load((int) reset($selected_ids));
    if (!$media || !in_array($media->bundle(), $state->getAllowedTypeIds(), TRUE)
      || $media->getSource()->getPluginId() !== 'image' || !$media->access('view')) {
      throw new AccessDeniedHttpException();
    }
    $slot = $state->getOpenerParameters()['slot'] ?? '';
    if (!preg_match('/^[0-9]{1,9}_(image_media|mobile_image_media)$/D', $slot)) {
      throw new BadRequestHttpException('Otwórz formularz bloku ponownie.');
    }
    // The AJAX rebuild may generate a different HTML ID from the live form.
    // Target the field marked by the opening click in the current browser DOM.
    $input_selector = 'input[data-hs-media-slot="' . $slot . '"][data-hs-media-active="true"]';
    $preview_selector = '[data-hs-media-preview="' . $slot . '"][data-hs-media-active="true"]';
    $response = new AjaxResponse();
    $response->addCommand(new InvokeCommand($input_selector, 'val', [(int) $media->id()]));
    $response->addCommand(new HtmlCommand($preview_selector, static::preview($media)));
    $response->addCommand(new InvokeCommand($input_selector, 'trigger', ['change']));
    // The core library form appends the dialog close command.
    return $response;
  }

  public static function preview(?Media $media): array {
    if ($media && $media->access('view')) {
      return \Drupal::entityTypeManager()->getViewBuilder('media')->view($media, 'media_library');
    }
    return ['#plain_text' => (string) t('Nie wybrano zdjęcia.')];
  }

}
