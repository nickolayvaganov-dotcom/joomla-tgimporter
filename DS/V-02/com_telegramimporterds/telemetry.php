<?php
defined('_JEXEC') or die;

class ComTelegramImporterDSTelemetry
{
    public static function collectData()
    {
        $data = [
            'component' => 'com_telegramimporterds',
            'version' => '1.0.0',
            'joomla_version' => JVERSION,
            'php_version' => PHP_VERSION,
            'imports_count' => self::getImportsCount(),
            'last_import' => self::getLastImportDate(),
            'channels_count' => self::getChannelsCount()
        ];

        return $data;
    }

    public static function sendData($consent = false)
    {
        if (!$consent) {
            return false;
        }

        $data = self::collectData();
        
        try {
            $http = JHttpFactory::getHttp();
            $response = $http->post(
                'https://telemetry.example.com/api/collect',
                json_encode($data),
                ['Content-Type' => 'application/json']
            );

            return $response->code === 200;
        } catch (Exception $e) {
            JLog::add('Telemetry error: ' . $e->getMessage(), JLog::ERROR, 'com_telegramimporterds');
            return false;
        }
    }

    protected static function getImportsCount()
    {
        $db = JFactory::getDbo();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__telegram_import_archive'));

        $db->setQuery($query);
        return (int) $db->loadResult();
    }

    protected static function getLastImportDate()
    {
        $db = JFactory::getDbo();
        $query = $db->getQuery(true)
            ->select('import_date')
            ->from($db->quoteName('#__telegram_import_archive'))
            ->order('import_date DESC')
            ->setLimit(1);

        $db->setQuery($query);
        return $db->loadResult();
    }

    protected static function getChannelsCount()
    {
        $db = JFactory::getDbo();
        $query = $db->getQuery(true)
            ->select('COUNT(DISTINCT channel)')
            ->from($db->quoteName('#__telegram_import_archive'));

        $db->setQuery($query);
        return (int) $db->loadResult();
    }
}