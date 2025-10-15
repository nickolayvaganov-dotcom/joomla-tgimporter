<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Filesystem\File;

/**
 * Installation script for Telegram Importer DS component
 * 
 * @package     com_telegramimporterds
 * @author      Nick-DS
 * @copyright   Copyright (C) 2024 Nick-DS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 * @since       1.0.0
 */
class Com_TelegramImporterDSInstallerScript
{
    /**
     * Installation method
     *
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function install(InstallerAdapter $parent): void
    {
        $this->createTables();
        $this->enablePlugin();
        $this->loadLanguage();
        
        Factory::getApplication()->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_INSTALL_SUCCESS'));
    }

    /**
     * Uninstallation method
     *
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function uninstall(InstallerAdapter $parent): void
    {
        // Очистка сессий Telegram
        $sessionPath = JPATH_ADMINISTRATOR . '/components/com_telegramimporterds/sessions';
        if (Folder::exists($sessionPath)) {
            Folder::delete($sessionPath);
        }
        
        Factory::getApplication()->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_UNINSTALL_SUCCESS'));
    }

    /**
     * Update method
     *
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function update(InstallerAdapter $parent): void
    {
        $this->updateTables();
        $this->loadLanguage();
        
        Factory::getApplication()->enqueueMessage(
            Text::sprintf('COM_TELEGRAMIMPORTERDS_UPDATE_SUCCESS', $parent->getManifest()->version)
        );
    }

    /**
     * Preflight method
     *
     * @param   string            $type    The type of change (install, update or discover_install)
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public function preflight(string $type, InstallerAdapter $parent): bool
    {
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            throw new RuntimeException(Text::_('COM_TELEGRAMIMPORTERDS_PHP_VERSION_ERROR'));
        }

        if (version_compare(JVERSION, '5.0.0', '<')) {
            throw new RuntimeException(Text::_('COM_TELEGRAMIMPORTERDS_JOOMLA_VERSION_ERROR'));
        }

        return true;
    }

    /**
     * Postflight method
     *
     * @param   string            $type    The type of change (install, update or discover_install)
     * @param   InstallerAdapter  $parent  The class calling this method
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function postflight(string $type, InstallerAdapter $parent): void
    {
        if ($type === 'install') {
            $this->createDefaultSettings();
        }
    }

    /**
     * Create database tables
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function createTables(): void
    {
        $db = Factory::getDbo();
        
        $queries = [
            "CREATE TABLE IF NOT EXISTS `#__telegram_import_archive` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `channel` varchar(255) NOT NULL,
                `imported_count` int(11) NOT NULL DEFAULT 0,
                `total_count` int(11) NOT NULL DEFAULT 0,
                `import_date` datetime NOT NULL,
                `params` text,
                `status` varchar(50) NOT NULL DEFAULT 'completed',
                PRIMARY KEY (`id`),
                KEY `idx_channel` (`channel`),
                KEY `idx_import_date` (`import_date`),
                KEY `idx_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"
        ];

        foreach ($queries as $query) {
            try {
                $db->setQuery($query)->execute();
            } catch (Exception $e) {
                Log::add('Error creating table: ' . $e->getMessage(), Log::ERROR, 'com_telegramimporterds');
            }
        }
    }

    /**
     * Update database tables
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function updateTables(): void
    {
        // Логика обновления таблиц для будущих версий
    }

    /**
     * Enable system plugin
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function enablePlugin(): void
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('tgarticleimporter'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'));

        try {
            $db->setQuery($query)->execute();
        } catch (Exception $e) {
            Log::add('Error enabling plugin: ' . $e->getMessage(), Log::ERROR, 'com_telegramimporterds');
        }
    }

    /**
     * Create default settings
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function createDefaultSettings(): void
    {
        // Создание папки для сессий
        $sessionPath = JPATH_ADMINISTRATOR . '/components/com_telegramimporterds/sessions';
        if (!Folder::exists($sessionPath)) {
            Folder::create($sessionPath);
            File::write($sessionPath . '/index.html', '<!DOCTYPE html><title></title>');
        }
    }

    /**
     * Load language files
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function loadLanguage(): void
    {
        $lang = Factory::getLanguage();
        $lang->load('com_telegramimporterds', JPATH_ADMINISTRATOR);
        $lang->load('com_telegramimporterds.sys', JPATH_ADMINISTRATOR);
    }
}