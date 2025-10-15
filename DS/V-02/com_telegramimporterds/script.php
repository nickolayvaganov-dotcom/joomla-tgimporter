<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;

class Com_TelegramImporterDSInstallerScript
{
    public function install(InstallerAdapter $parent): void
    {
        $this->createTables();
        $this->enablePlugin();
        Factory::getApplication()->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_INSTALL_SUCCESS'));
    }

    public function uninstall(InstallerAdapter $parent): void
    {
        Factory::getApplication()->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_UNINSTALL_SUCCESS'));
    }

    public function update(InstallerAdapter $parent): void
    {
        $this->updateTables();
        Factory::getApplication()->enqueueMessage(
            Text::sprintf('COM_TELEGRAMIMPORTERDS_UPDATE_SUCCESS', $parent->getManifest()->version)
        );
    }

    public function preflight(string $type, InstallerAdapter $parent): bool
    {
        // Проверка PHP версии
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            throw new RuntimeException(Text::_('COM_TELEGRAMIMPORTERDS_PHP_VERSION_ERROR'));
        }

        // Проверка Joomla версии
        if (version_compare(JVERSION, '5.0.0', '<')) {
            throw new RuntimeException(Text::_('COM_TELEGRAMIMPORTERDS_JOOMLA_VERSION_ERROR'));
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $parent): void
    {
        if ($type === 'install') {
            $this->createDefaultSettings();
        }
    }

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

    protected function updateTables(): void
    {
        // Логика обновления таблиц
    }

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

    protected function createDefaultSettings(): void
    {
        // Создание настроек по умолчанию
    }
}