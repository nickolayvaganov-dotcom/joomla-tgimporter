<?php
defined('_JEXEC') or die;

use Joomla\CMS\Log\Log;
use Joomla\CMS\Factory;

class TelegramImporterDSLogHelper
{
    public static function addLog($message, $type = Log::INFO, $category = 'com_telegramimporterds')
    {
        Log::add($message, $type, $category);
    }

    public static function logImport($channel, $imported, $total, $details = '')
    {
        $message = sprintf(
            'Импорт из канала %s: %d/%d сообщений %s',
            $channel,
            $imported,
            $total,
            $details
        );
        
        self::addLog($message, Log::INFO, 'com_telegramimporterds.import');
    }

    public static function logError($message, $context = [])
    {
        $contextStr = !empty($context) ? json_encode($context) : '';
        $fullMessage = $message . ($contextStr ? ' Context: ' . $contextStr : '');
        
        self::addLog($fullMessage, Log::ERROR, 'com_telegramimporterds.error');
    }
}