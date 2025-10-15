<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;

class TelegramImporterDSArchiveHelper
{
    public function createArchiveRecord($channel, $importedCount, $totalCount, $params = [])
    {
        $db = Factory::getDbo();
        $date = Factory::getDate()->toSql();

        $archiveData = [
            'channel' => $channel,
            'imported_count' => $importedCount,
            'total_count' => $totalCount,
            'import_date' => $date,
            'params' => json_encode($params),
            'status' => 'completed'
        ];

        $db->insertObject('#__telegram_import_archive', $archiveData);
        
        return $db->insertid();
    }

    public function getArchiveList($limit = 20)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__telegram_import_archive'))
            ->order($db->quoteName('import_date') . ' DESC')
            ->setLimit($limit);

        $db->setQuery($query);
        return $db->loadObjectList();
    }

    public function deleteArchive($id)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__telegram_import_archive'))
            ->where($db->quoteName('id') . ' = ' . (int)$id);

        $db->setQuery($query);
        return $db->execute();
    }
}