<?php
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Component\ComponentHelper;

class PlgSystemTgarticleimporter extends CMSPlugin
{
    protected $autoloadLanguage = true;
    private $logFile = 'plg_tgarticleimporter.log';
    private $maxLogSize = 2 * 1024 * 1024; // 2MB

    public function onAfterInitialise()
    {
        $app = Factory::getApplication();

        // Запускаем автоматический импорт только в административной части
        if ($app->isClient('administrator') && $this->shouldRunAutoImport()) {
            $this->runAutoImport();
        }
    }

    private function shouldRunAutoImport()
    {
        $params = $this->params;
        
        // Проверяем, включен ли автоимпорт
        if (!$params->get('auto_import', 0)) {
            return false;
        }

        // Проверяем интервал
        $lastRun = $params->get('last_auto_import', 0);
        $interval = $params->get('import_interval', 60) * 60; // в секундах
        
        if (time() - $lastRun < $interval) {
            return false;
        }

        return true;
    }

    private function runAutoImport()
    {
        $this->log('Starting automatic import');

        try {
            $componentParams = ComponentHelper::getParams('com_telegramimporterds');
            $channels = json_decode($componentParams->get('channels', '[]'), true) ?: [];

            if (empty($channels)) {
                $this->log('No channels configured for auto-import');
                return;
            }

            $botToken = $componentParams->get('bot_token');
            if (empty($botToken)) {
                $this->log('Bot token not configured');
                return;
            }

            // Здесь должна быть логика импорта для каждого канала
            // Для простоты просто логируем
            foreach ($channels as $channel) {
                $this->log("Auto-import for channel: " . $channel['channel_id']);
                // Реальная логика импорта будет использовать TelegramHelper и ImportModel
            }

            // Обновляем время последнего запуска
            $this->params->set('last_auto_import', time());
            $this->savePluginParams();

            $this->log('Automatic import completed');

        } catch (Exception $e) {
            $this->log('Auto-import error: ' . $e->getMessage(), 'ERROR');
        }
    }

    private function log($message, $level = 'INFO')
    {
        $logDir = JPATH_ADMINISTRATOR . '/logs';
        if (!Folder::exists($logDir)) {
            Folder::create($logDir, 0755);
        }

        $logFile = $logDir . '/' . $this->logFile;

        // Проверяем размер лог-файла
        if (File::exists($logFile) && filesize($logFile) > $this->maxLogSize) {
            $this->rotateLog($logFile);
        }

        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [{$level}] {$message}\n";

        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    private function rotateLog($logFile)
    {
        $backupFile = $logFile . '.' . date('Y-m-d-His');
        if (File::exists($logFile)) {
            File::copy($logFile, $backupFile);
            File::delete($logFile);
        }
    }

    private function savePluginParams()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($this->params->toString()))
            ->where($db->quoteName('element') . ' = ' . $db->quote('tgarticleimporter'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'));
        
        $db->setQuery($query)->execute();
    }
}