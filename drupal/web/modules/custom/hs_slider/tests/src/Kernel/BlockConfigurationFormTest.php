<?php

namespace Drupal\Tests\hs_slider\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\Form\SubformState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\hs_slider\Plugin\Block\HsSliderBlock;
use Drupal\media\Entity\MediaType;
use Drupal\Core\Session\AccountInterface;
use Drupal\media_library\MediaLibraryState;
use Symfony\Component\HttpFoundation\Request;

/**
 * Regression coverage for placing blocks before Form API assigns parents.
 *
 * @group hs_slider
 */
class BlockConfigurationFormTest extends KernelTestBase {

  protected static $modules = ['system', 'user', 'field', 'file', 'image', 'media', 'views', 'filter', 'media_library', 'block', 'hs_slider'];

  public function testInitialConfigurationBuild(): void {
    MediaType::create(['id' => 'slider_image', 'label' => 'Slider image', 'source' => 'image'])->save();
    $parent_form = ['settings' => []];
    $subform_state = SubformState::createForSubform($parent_form['settings'], $parent_form, new FormState());
    $manager = $this->container->get('plugin.manager.block');
    $this->assertTrue($manager->hasDefinition('hs_slider'));
    $block = $manager->createInstance('hs_slider', ['slides' => [['title' => 'Existing slide']]]);
    $form = $block->blockForm([], $subform_state);
    $this->assertSame('hidden', $form['slides'][0]['image_media']['#type']);
    $this->assertSame('button', $form['slides'][0]['image_media_widget']['open']['#type']);
    $input_id = $form['slides'][0]['image_media']['#id'];
    $state = $form['slides'][0]['image_media_widget']['open']['#media_library_state'];
    $this->assertSame($input_id, $state->getOpenerParameters()['input_id']);
    $this->assertIsString($state->getOpenerParameters()['uid']);
    $request = Request::create('/media-library?' . http_build_query($state->all()));
    $restored_state = MediaLibraryState::fromRequest($request);
    $this->assertSame($state->getOpenerParameters(), $restored_state->getOpenerParameters());
    $rebuilt = $block->blockForm([], $subform_state);
    $this->assertSame($input_id, $rebuilt['slides'][0]['image_media']['#id']);
    $this->assertTrue($this->container->has('hs_slider.media_library_opener'));
    $this->assertSame('fade', $form['effect']['#default_value']);
  }

  public function testSlideListChangesAndOrdering(): void {
    $manager = $this->container->get('plugin.manager.block');
    $block = $manager->createInstance('hs_slider', ['slides' => array_fill(0, 20, ['title' => 'Old slide'])]);
    $state = new FormState();
    $form = $block->blockForm([], $state);
    $this->assertTrue($form['slides']['add_slide']['#attributes']['hidden']);
    $this->assertArrayNotHasKey('#ajax', $form['slides']['add_slide']);
    $this->assertFalse($form['slides'][0]['#open']);
    $this->assertSame('button', $form['slides'][0]['remove_slide']['#attributes']['type']);
    $state->setUserInput(['settings' => ['slides' => [0 => ['removed' => '1'], 1 => ['title' => 'Keep']]]]);
    $state->setTriggeringElement($form['slides']['add_slide'] + ['#parents' => ['settings', 'slides', 'add_slide']]);
    HsSliderBlock::changeSlideList($form, $state);
    $form = $block->blockForm([], $state);
    $this->assertArrayNotHasKey(0, $form['slides']);
    $this->assertSame('', $form['slides'][20]['title']['#default_value']);
    $this->assertTrue($form['slides']['add_slide']['#attributes']['hidden']);

    $state->setValues([
      'gradient' => $block->defaultConfiguration()['gradient'],
      'slides' => [
        1 => ['title' => 'Keep', 'enabled' => TRUE, 'primary_url' => '', 'secondary_url' => ''],
        20 => ['title' => 'New', 'enabled' => TRUE, 'primary_url' => '', 'secondary_url' => ''],
      ],
    ]);
    $form['slides']['#parents'] = ['settings', 'slides'];
    $state->setUserInput(['settings' => ['slides' => [20 => ['title' => 'New'], 1 => ['title' => 'Keep']]]]);
    $block->blockSubmit($form, $state);
    $saved_slides = $block->getConfiguration()['slides'];
    $this->assertSame(['New', 'Keep'], array_column($saved_slides, 'title'));
    $this->assertArrayNotHasKey('sort_position', $saved_slides[0]);
  }

  public function testAjaxIdentifierAccess(): void {
    MediaType::create(['id' => 'slider_image', 'label' => 'Slider image', 'source' => 'image'])->save();
    $account = $this->createMock(AccountInterface::class);
    $account->method('id')->willReturn(7);
    $account->method('hasPermission')->willReturn(TRUE);
    $opener = $this->container->get('hs_slider.media_library_opener');
    $state = MediaLibraryState::create('hs_slider.media_library_opener', ['slider_image'], 'slider_image', 1, ['uid' => 7, 'input_id' => 'hs-slider-media-0-image-media--AbC_123']);
    $this->assertTrue($opener->checkAccess($state, $account)->isAllowed());
    $wrong_user = MediaLibraryState::create('hs_slider.media_library_opener', ['slider_image'], 'slider_image', 1, ['uid' => 8, 'input_id' => 'hs-slider-media-0-image-media--AbC_123']);
    $this->assertFalse($opener->checkAccess($wrong_user, $account)->isAllowed());
    $invalid_selector = MediaLibraryState::create('hs_slider.media_library_opener', ['slider_image'], 'slider_image', 1, ['uid' => 7, 'input_id' => 'hs-slider-media-0,input']);
    $this->assertFalse($opener->checkAccess($invalid_selector, $account)->isAllowed());
  }

  public function testGradientAndConditionalLibraries(): void {
    $manager = $this->container->get('plugin.manager.block');
    $slide = ['enabled' => TRUE, 'title' => 'Example'];
    $single = $manager->createInstance('hs_slider', ['slides' => [$slide], 'gradient' => ['enabled' => FALSE]]);
    $build = $single->build();
    $this->assertSame(['hs_slider/appearance'], $build['#attached']['library']);
    $this->assertSame('--hs-gradient:none;--hs-gradient-mobile:none;', $build['#gradient_style']);
    $multiple = $manager->createInstance('hs_slider', ['slides' => [$slide, $slide]]);
    $build = $multiple->build();
    $this->assertSame(['hs_slider/slider'], $build['#attached']['library']);
    $this->assertStringContainsString('linear-gradient(90deg,rgba(20,37,61,0.91)', $build['#gradient_style']);
    $empty = $manager->createInstance('hs_slider')->build();
    $this->assertSame([], $empty['#attached']['library']);
  }

  public function testIndependentSlideGradients(): void {
    $manager = $this->container->get('plugin.manager.block');
    $base = ['enabled' => TRUE, 'title' => 'Example'];
    $block = $manager->createInstance('hs_slider', ['slides' => [
      $base,
      $base + ['gradient' => ['override' => TRUE, 'enabled' => FALSE]],
      $base + ['gradient' => ['override' => TRUE, 'enabled' => TRUE, 'start_color' => '#ff0000', 'end_color' => '#0000ff', 'angle' => 180, 'start_opacity' => 50, 'end_opacity' => 10, 'mobile_end_opacity' => 80]],
    ]]);
    $build = $block->build();
    $this->assertSame('', $build['#slides'][0]['gradient_style']);
    $this->assertSame('--hs-gradient:none;--hs-gradient-mobile:none;', $build['#slides'][1]['gradient_style']);
    $this->assertStringContainsString('linear-gradient(180deg,rgba(255,0,0,0.5),rgba(0,0,255,0.1))', $build['#slides'][2]['gradient_style']);
    $this->assertStringContainsString('rgba(0,0,255,0.8)', $build['#slides'][2]['gradient_style']);
    $this->assertStringContainsString('rgba(20,37,61,0.91)', $build['#gradient_style']);
  }

}
