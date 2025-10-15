<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;

class TelegramImporterDSViewArchive extends BaseHtmlView
{
    protected $items;
    protected $pagination;
    protected $state;

    public function display($tpl = null)
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE_TITLE'), 'archive');
        ToolbarHelper::deleteList('', 'archive.delete');
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_telegramimporterds');
    }
}