<?php
namespace Joomla\Component\Telegramimporterds\Administrator\View\Import;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Component\ComponentHelper;

class HtmlView extends BaseHtmlView
{
    protected $params;
    protected $channels;

    public function display($tpl = null)
    {
        $this->params = ComponentHelper::getParams('com_telegramimporterds');
        $this->channels = $this->getChannels();
        $this->addToolbar();
        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_MANAGER'), 'download');

        $toolbar = Toolbar::getInstance('toolbar');

        $toolbar->linkButton('primary', 'COM_TELEGRAMIMPORTERDS_SETTINGS')
            ->url('index.php?option=com_telegramimporterds&view=config')
            ->icon('icon-cog');

        $toolbar->linkButton('success', 'COM_TELEGRAMIMPORTERDS_DASHBOARD')
            ->url('index.php?option=com_telegramimporterds&view=dashboard')
            ->icon('icon-dashboard');
    }

    private function getChannels()
    {
        $channels = $this->params->get('channels', '[]');
        $channels = json_decode($channels, true) ?: [];

        $db = Factory::getDbo();
        $categories = $db->setQuery(
            $db->getQuery(true)
                ->select(['id', 'title'])
                ->from('#__categories')
                ->where('extension = ' . $db->quote('com_content'))
                ->where('published = 1')
        )->loadObjectList();

        $categoryTitles = [];
        foreach ($categories as $category) {
            $categoryTitles[$category->id] = $category->title;
        }

        foreach ($channels as &$channel) {
            $channel['category_title'] = $categoryTitles[$channel['category_id']] ?? 'Unknown';
        }

        return $channels;
    }
}