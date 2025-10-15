<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;

class TelegramImporterDSViewDashboard extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $this->stats = $this->get('Stats');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD_TITLE'), 'home');
        ToolbarHelper::preferences('com_telegramimporterds');
    }

    protected function getStats()
    {
        $db = Factory::getDbo();
        
        // Статистика импорта
        $query = $db->getQuery(true)
            ->select('COUNT(*) as total_imports, SUM(imported_count) as total_articles')
            ->from($db->quoteName('#__telegram_import_archive'));

        $db->setQuery($query);
        return $db->loadObject();
    }
}