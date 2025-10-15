<?php
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory; // Подключаем Factory для получения Database

class TgimporterViewConfig extends HtmlView
{
    // Объявляем свойства, которые будут доступны в шаблоне
    protected $params; // <-- Добавляем свойство для параметров
    protected $userOptions; // <-- Добавляем свойство для списка пользователей

    public function display($tpl = null)
    {
        // --- Получаем параметры компонента ---
        $this->params = ComponentHelper::getParams('com_tgimporter');
        // --- Конец получения параметров ---

        // --- Получаем список пользователей ---
        // Используем Database Directly
        $db = Factory::getContainer()->get('DatabaseDriver');
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name'])) // Выбираем ID и Name
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('block') . ' = 0') // Только активные пользователи (не заблокированные)
            ->order($db->quoteName('name') . ' ASC'); // Сортируем по имени

        $db->setQuery($query);
        try {
            $users = $db->loadObjectList(); // Загружаем как список объектов
        } catch (Exception $e) {
            // Обработка ошибки запроса к БД (опционально)
            $users = [];
            Factory::getApplication()->enqueueMessage('Ошибка загрузки пользователей: ' . $e->getMessage(), 'error');
        }

        // Подготавливаем массив для HTMLHelper::_('select.genericlist')
        // Каждый элемент массива должен быть объектом с 'value' и 'text'
        $this->userOptions = [];
        foreach ($users as $user) {
            $this->userOptions[] = (object) [
                'value' => (int) $user->id,
                'text'  => $this->escape($user->name) // Экранируем HTML в имени
            ];
        }
        // --- Конец получения списка пользователей ---

        // Вызываем родительский метод display
        parent::display($tpl);
    }
}