<?php

declare(strict_types=1);

namespace Drupal\farm\Install\Tasks;

use Drupal\Core\Extension\Install\TasksInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Installation tasks for farmOS.
 */
class Farm implements TasksInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function getTasks(array &$install_state): array {
    return [
      self::class . '::install' => [
        'type' => 'normal',
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function alter(array &$tasks, array $install_state): void {

    // Override install task display names to replace "site" with "farmOS".
    $alter_display_names = [
      'install_profile_modules' => $this->t('Install farmOS'),
      'install_configure_form' => $this->t('Configure farmOS'),
    ];
    foreach ($alter_display_names as $task => $display_name) {
      // The core interface incorrectly documents $tasks as "string[]" when it
      // is actually an array of task definition arrays.
      // @see \Drupal\Core\Extension\Install::alter()
      // @phpstan-ignore empty.offset
      if (!empty($tasks[$task]['display_name'])) {
        // @phpstan-ignore offsetAssign.dimType,parameterByRef.type
        $tasks[$task]['display_name'] = $display_name;
      }
    }
  }

  /**
   * Install default farmOS configuration and base modules.
   *
   * @param array $install_state
   *   An array of information about the current installation state.
   */
  public static function install(array $install_state): void {

    // Use private file system by default.
    \Drupal::configFactory()->getEditable('system.file')->set('default_scheme', 'private')->save();

    // Only allow admins to register new users.
    \Drupal::configFactory()->getEditable('user.settings')->set('register', 'admin_only')->save();

    // If the --existing-config flag is set, do not install base modules.
    // We assume that a site that is using configuration management has made
    // its own decisions about which modules should be installed. By installing
    // any additional modules here we could end up with overridden
    // configuration. For example, it is possible that some of the optional
    // base modules have been uninstalled in these instances, and we should not
    // reinstall them.
    if (!empty($install_state['parameters']['existing_config']) && $install_state['parameters']['existing_config'] === TRUE) {
      return;
    }

    // Skip base module installation if this is running in the context of a
    // functional test.
    // @see Drupal\Tests\farm_test\Functional\FarmBrowserTestBase::setUp()
    if (!empty($GLOBALS['farm_test'])) {
      return;
    }

    // Install base modules.
    $modules = [
      'farm_login',
      'farm_setup',
      'farm_ui',
      'farm_update',
    ];
    \Drupal::service('module_installer')->install($modules, TRUE);

    // Initialize the setup wizard state so that the welcome form is displayed
    // on the dashboard.
    \Drupal::service('farm_setup.wizard')->setBlockPluginId('welcome');
  }

}
