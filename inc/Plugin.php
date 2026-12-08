<?php

namespace Wolf\Events;

use Wolf\Core\Migration\Migrator;

class Plugin
{
    public function run()
    {

        register_activation_hook(__FILE__, [$this, 'activate']);
        register_deactivation_hook(__FILE__, [$this, 'deactivate']);

        add_action('plugins_loaded', [$this, 'setup']);
        add_action('init', [$this, 'init']);
    }

    public function setup()
    {
    }

    public function init()
    {
        // On init, not plugins_loaded: the migrations create pages, which
        // needs the rewrite rules and the post types.
        Migrator::upgrade('wolf-events', WOLF_EVENTS_PLUGIN_DIR, __NAMESPACE__, WOLF_EVENTS_PLUGIN_VERSION);

        $api = new Api();
        $api->setup();

        // "Mes événements" section of the profile page (wolf-profile plugin)
        (new Profile\EventsSection())->register();

        // Title of the event on the registration page
        (new RegistrationPageTitle())->register();

        $this->registerBlocks();
    }

    public function registerBlocks()
    {
        wp_register_block_types_from_metadata_collection(WOLF_EVENTS_PLUGIN_DIR . 'build', WOLF_EVENTS_PLUGIN_DIR . 'build/blocks-manifest.php');
    }

    public function activate()
    {
        $installer = new Installer();
        $installer->run();
    }

    public function deactivate()
    {
        $uninstaller = new Uninstaller();
        $uninstaller->run();
    }
}