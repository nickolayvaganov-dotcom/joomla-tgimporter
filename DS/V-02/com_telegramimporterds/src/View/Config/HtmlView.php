<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;

class TelegramImporterDSViewConfig extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $this->form = $this->get('Form');

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_CONFIG_TITLE'), 'cog');
        ToolbarHelper::apply('config.save');
        ToolbarHelper::cancel('config.cancel');
        ToolbarHelper::preferences('com_telegramimporterds');
    }
}