<?php
namespace Joomla\Component\Telegramimporterds\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class HtmlView extends BaseHtmlView
{
    public function display($tpl = null)
    {
        $this->addToolbar();
        $this->importStats = $this->get('ImportStats', 'Import');
        $this->systemInfo = $this->getSystemInfo();
        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD'), 'dashboard');

        $toolbar = Toolbar::getInstance('toolbar');

        $toolbar->linkButton('primary', 'COM_TELEGRAMIMPORTERDS_RUN_IMPORT')
            ->url('index.php?option=com_telegramimporterds&view=import')
            ->icon('icon-download');

        $toolbar->linkButton('info', 'COM_TELEGRAMIMPORTERDS_SETTINGS')
            ->url('index.php?option=com_telegramimporterds&view=config')
            ->icon('icon-cog');

        $toolbar->linkButton('success', 'COM_TELEGRAMIMPORTERDS_TEST_SYSTEM')
            ->url('#')
            ->icon('icon-check')
            ->onclick('testSystem()');

        ToolbarHelper::preferences('com_telegramimporterds');
    }

    private function getSystemInfo()
    {
        $db = Factory::getDbo();
        return [
            'joomla_version' => JVERSION,
            'php_version' => PHP_VERSION,
            'database_version' => $db->getVersion(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'log_entries_count' => count(LogHelper::getLogEntries(1000)),
            'max_execution_time' => ini_get('max_execution_time'),
            'memory_limit' => ini_get('memory_limit')
        ];
    }
}