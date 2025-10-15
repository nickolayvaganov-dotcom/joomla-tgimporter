<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Filesystem\File;

class Com_TelegramimporterdsInstallerScript
{
    public function install(InstallerAdapter $parent)
    {
        $this->createTables();
        $this->createDirectories();
        $this->createDefaultConfig();
        
        Factory::getApplication()->enqueueMessage(
            Text::_('COM_TELEGRAMIMPORTERDS_INSTALL_SUCCESS'), 
            'success'
        );
    }

    public function uninstall(InstallerAdapter $parent)
    {
        $this->cleanupDirectories();
        Factory::getApplication()->enqueueMessage(
            Text::_('COM_TELEGRAMIMPORTERDS_UNINSTALL_SUCCESS'), 
            'success'
        );
    }

    public function update(InstallerAdapter $parent)
    {
        $this->createTables();
        $this->createDirectories();
        Factory::getApplication()->enqueueMessage(
            Text::_('COM_TELEGRAMIMPORTERDS_UPDATE_SUCCESS'), 
            'success'
        );
    }

    private function createTables()
    {
        $db = Factory::getDbo();
        
        $tables = [
            '#__tg_imported_posts' => "
                CREATE TABLE IF NOT EXISTS `#__tg_imported_posts` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `post_id` bigint(20) NOT NULL,
                    `channel_id` varchar(255) NOT NULL,
                    `article_id` int(11) NOT NULL,
                    `imported_at` datetime NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `idx_post_channel` (`post_id`, `channel_id`),
                    KEY `idx_channel_id` (`channel_id`),
                    KEY `idx_article_id` (`article_id`),
                    KEY `idx_imported_at` (`imported_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            
            '#__tg_channels' => "
                CREATE TABLE IF NOT EXISTS `#__tg_channels` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `channel_id` varchar(255) NOT NULL,
                    `channel_name` varchar(255) NOT NULL,
                    `category_id` int(11) NOT NULL,
                    `last_import` datetime DEFAULT NULL,
                    `is_active` tinyint(1) NOT NULL DEFAULT 1,
                    `created_at` datetime NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `idx_channel_id` (`channel_id`),
                    KEY `idx_category_id` (`category_id`),
                    KEY `idx_is_active` (`is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ",
            
            '#__tg_import_logs' => "
                CREATE TABLE IF NOT EXISTS `#__tg_import_logs` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `channel_id` varchar(255) NOT NULL,
                    `posts_count` int(11) NOT NULL,
                    `success_count` int(11) NOT NULL,
                    `failed_count` int(11) NOT NULL,
                    `imported_at` datetime NOT NULL,
                    `details` text,
                    PRIMARY KEY (`id`),
                    KEY `idx_channel_id` (`channel_id`),
                    KEY `idx_imported_at` (`imported_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            "
        ];

        foreach ($tables as $table => $sql) {
            try {
                $db->setQuery($sql)->execute();
            } catch (Exception $e) {
                Factory::getApplication()->enqueueMessage(
                    Text::sprintf('COM_TELEGRAMIMPORTERDS_TABLE_CREATE_ERROR', $table, $e->getMessage()),
                    'warning'
                );
            }
        }
    }

    private function createDirectories()
    {
        $directories = [
            JPATH_ROOT . '/images/telegram_import',
            JPATH_ROOT . '/tmp/telegram_backups',
            JPATH_ADMINISTRATOR . '/logs/com_telegramimporterds'
        ];

        foreach ($directories as $directory) {
            if (!Folder::exists($directory)) {
                if (!Folder::create($directory, 0755)) {
                    Factory::getApplication()->enqueueMessage(
                        Text::sprintf('COM_TELEGRAMIMPORTERDS_DIRECTORY_CREATE_ERROR', $directory),
                        'warning'
                    );
                }
            }
            
            // Создаем .htaccess для защиты директорий
            $htaccess = $directory . '/.htaccess';
            if (!File::exists($htaccess)) {
                File::write($htaccess, "Order Deny,Allow\nDeny from all");
            }
        }
    }

    private function cleanupDirectories()
    {
        $directories = [
            JPATH_ROOT . '/images/telegram_import',
            JPATH_ADMINISTRATOR . '/logs/com_telegramimporterds'
        ];

        foreach ($directories as $directory) {
            if (Folder::exists($directory)) {
                if (!Folder::delete($directory)) {
                    Factory::getApplication()->enqueueMessage(
                        Text::sprintf('COM_TELEGRAMIMPORTERDS_DIRECTORY_DELETE_ERROR', $directory),
                        'warning'
                    );
                }
            }
        }
    }

    private function createDefaultConfig()
    {
        $defaultParams = [
            'bot_token' => '',
            'api_url' => 'https://api.telegram.org',
            'auto_import' => 0,
            'import_interval' => 60,
            'download_images' => 1,
            'image_quality' => 85,
            'embed_videos' => 1,
            'article_state' => 1,
            'max_posts_per_import' => 50,
            'enable_logging' => 1,
            'log_level' => 'error',
            'max_log_size' => 5
        ];

        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('params')
            ->from('#__extensions')
            ->where('element = ' . $db->quote('com_telegramimporterds'))
            ->where('type = ' . $db->quote('component'));
        
        $db->setQuery($query);
        $currentParams = $db->loadResult();
        
        if ($currentParams) {
            $currentParams = json_decode($currentParams, true);
            $mergedParams = array_merge($defaultParams, $currentParams);
        } else {
            $mergedParams = $defaultParams;
        }

        $query = $db->getQuery(true)
            ->update('#__extensions')
            ->set('params = ' . $db->quote(json_encode($mergedParams)))
            ->where('element = ' . $db->quote('com_telegramimporterds'))
            ->where('type = ' . $db->quote('component'));
        
        $db->setQuery($query)->execute();
    }

    public function preflight($type, $parent)
    {
        // Проверяем версию Joomla
        if (version_compare(JVERSION, '4.0', '<')) {
            throw new RuntimeException('COM_TELEGRAMIMPORTERDS_JOOMLA_VERSION_ERROR');
        }

        // Проверяем версию PHP
        if (version_compare(PHP_VERSION, '8.0', '<')) {
            throw new RuntimeException('COM_TELEGRAMIMPORTERDS_PHP_VERSION_ERROR');
        }
    }

    public function postflight($type, $parent)
    {
        if ($type == 'install') {
            $this->enablePlugin();
        }
    }

    private function enablePlugin()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update('#__extensions')
            ->set('enabled = 1')
            ->where('element = ' . $db->quote('tgarticleimporter'))
            ->where('type = ' . $db->quote('plugin'))
            ->where('folder = ' . $db->quote('system'));
        
        $db->setQuery($query)->execute();
    }
}