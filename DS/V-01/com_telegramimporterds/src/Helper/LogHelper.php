<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Factory;

class LogHelper
{
    const MAIN_LOG = 'com_telegramimporterds.log';
    const SQL_LOG = 'com_telegramimporterds_sql.log';
    const MAX_LOG_SIZE = 5 * 1024 * 1024; // 5MB

    public static function log($message, $context = [], $level = 'INFO', $logType = 'main')
    {
        $logDir = JPATH_ADMINISTRATOR . '/logs';
        if (!Folder::exists($logDir)) {
            Folder::create($logDir, 0755);
        }

        $logFile = $logDir . '/' . ($logType === 'sql' ? self::SQL_LOG : self::MAIN_LOG);

        if (File::exists($logFile) && filesize($logFile) > self::MAX_LOG_SIZE) {
            self::rotateLog($logFile);
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '';
        $logMessage = "[{$timestamp}] [{$level}] {$message}";
        
        if (!empty($contextStr)) {
            $logMessage .= " | Context: " . $contextStr;
        }
        
        $logMessage .= "\n";

        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    public static function logDebug($message, $context = [])
    {
        if (Factory::getApplication()->get('debug')) {
            self::log($message, $context, 'DEBUG');
        }
    }

    public static function logError($message, $context = [])
    {
        self::log($message, $context, 'ERROR');
    }

    public static function logSql($query, $context = [])
    {
        self::log($query, $context, 'SQL', 'sql');
    }

    public static function logImport($channelId, $postIds, $results)
    {
        self::log('Import operation completed', [
            'channel_id' => $channelId,
            'post_ids_count' => count($postIds),
            'results' => $results
        ], 'IMPORT');
    }

    public static function logTelegramApi($method, $params, $response)
    {
        self::log("Telegram API: {$method}", [
            'params' => $params,
            'response' => $response
        ], 'TELEGRAM_API');
    }

    private static function rotateLog($logFile)
    {
        $backupFile = $logFile . '.' . date('Y-m-d-His');
        if (File::exists($logFile)) {
            File::copy($logFile, $backupFile);
            File::delete($logFile);
        }
    }

    public static function getLogStats()
    {
        $mainLog = JPATH_ADMINISTRATOR . '/logs/' . self::MAIN_LOG;
        $sqlLog = JPATH_ADMINISTRATOR . '/logs/' . self::SQL_LOG;

        $stats = [
            'main' => [
                'exists' => false,
                'size' => 0,
                'entries' => 0
            ],
            'sql' => [
                'exists' => false,
                'size' => 0,
                'entries' => 0
            ]
        ];

        if (File::exists($mainLog)) {
            $stats['main']['exists'] = true;
            $stats['main']['size'] = filesize($mainLog);
            $content = file_get_contents($mainLog);
            $stats['main']['entries'] = substr_count($content, "\n");
        }

        if (File::exists($sqlLog)) {
            $stats['sql']['exists'] = true;
            $stats['sql']['size'] = filesize($sqlLog);
            $content = file_get_contents($sqlLog);
            $stats['sql']['entries'] = substr_count($content, "\n");
        }

        return $stats;
    }

    public static function clearLogs()
    {
        $mainLog = JPATH_ADMINISTRATOR . '/logs/' . self::MAIN_LOG;
        $sqlLog = JPATH_ADMINISTRATOR . '/logs/' . self::SQL_LOG;

        if (File::exists($mainLog)) {
            File::delete($mainLog);
        }

        if (File::exists($sqlLog)) {
            File::delete($sqlLog);
        }

        return true;
    }
}