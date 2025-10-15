<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class TelegramImporterDSViewImport extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $this->form = $this->get('Form');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_TITLE'), 'upload');
        ToolbarHelper::back('JTOOLBAR_BACK', 'index.php?option=com_telegramimporterds');
    }
}