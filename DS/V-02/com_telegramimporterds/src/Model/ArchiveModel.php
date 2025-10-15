<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Factory;

class TelegramImporterDSModelArchive extends ListModel
{
    protected function getListQuery()
    {
        $db = $this->getDbo();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__telegram_import_archive'));

        // Фильтрация
        $search = $this->getState('filter.search');
        if (!empty($search)) {
            $query->where($db->quoteName('channel') . ' LIKE ' . $db->quote('%' . $search . '%'));
        }

        // Сортировка
        $orderCol = $this->getState('list.ordering', 'import_date');
        $orderDirn = $this->getState('list.direction', 'DESC');
        $query->order($db->escape($orderCol) . ' ' . $db->escape($orderDirn));

        return $query;
    }

    public function getItems()
    {
        $items = parent::getItems();
        
        // Декодируем параметры
        foreach ($items as &$item) {
            if (!empty($item->params)) {
                $item->params = json_decode($item->params, true);
            }
        }

        return $items;
    }

    protected function populateState($ordering = 'import_date', $direction = 'DESC')
    {
        $search = $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search');
        $this->setState('filter.search', $search);

        parent::populateState($ordering, $direction);
    }
}