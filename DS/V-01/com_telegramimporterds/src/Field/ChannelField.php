<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;

class ChannelField extends ListField
{
    protected $type = 'Channel';

    protected function getOptions()
    {
        $options = [];
        $options[] = HTMLHelper::_('select.option', '', '-- ' . \JText::_('COM_TELEGRAMIMPORTERDS_SELECT_CHANNEL') . ' --');

        try {
            $params = ComponentHelper::getParams('com_telegramimporterds');
            $channels = $params->get('channels', '[]');
            $channels = json_decode($channels, true) ?: [];

            foreach ($channels as $channel) {
                if (!empty($channel['channel_id']) && ($channel['is_active'] ?? true)) {
                    $channelName = $channel['channel_name'] ?: $channel['channel_id'];
                    $options[] = HTMLHelper::_('select.option', $channel['channel_id'], $channelName);
                }
            }

        } catch (\Exception $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'warning');
        }

        return $options;
    }
}