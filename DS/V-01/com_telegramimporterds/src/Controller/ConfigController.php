<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Session\Session;

class ConfigController extends AdminController
{
    public function save()
    {
        $this->checkToken();

        $app = Factory::getApplication();
        $data = $this->input->post->get('jform', [], 'array');

        if (!$this->validateConfigData($data)) {
            $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=config', false));
            return false;
        }

        try {
            $params = ComponentHelper::getParams('com_telegramimporterds');
            
            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $params->set($key, $value);
            }

            $this->saveComponentParams($params);

            $app->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_SETTINGS_SAVED'), 'success');
            
        } catch (\Exception $e) {
            $app->enqueueMessage(Text::sprintf('COM_TELEGRAMIMPORTERDS_SETTINGS_SAVE_ERROR', $e->getMessage()), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=config', false));
        return true;
    }

    public function testConnection()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $botToken = $this->input->getString('bot_token');
        $channelId = $this->input->getString('channel_id');

        try {
            $helper = new \Joomla\Component\Telegramimporterds\Administrator\Helper\TelegramHelper($botToken);
            $result = $helper->testConnection($channelId);
            
            echo json_encode($result);
            
        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
        
        $app->close();
    }

    private function validateConfigData($data)
    {
        $app = Factory::getApplication();

        if (empty($data['bot_token'])) {
            $app->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_ERROR_BOT_TOKEN_EMPTY'), 'error');
            return false;
        }

        if (!empty($data['channels'])) {
            $channels = json_decode($data['channels'], true) ?: [];
            foreach ($channels as $index => $channel) {
                if (empty($channel['channel_id']) || empty($channel['category_id'])) {
                    $app->enqueueMessage(
                        Text::sprintf('COM_TELEGRAMIMPORTERDS_ERROR_CHANNEL_INCOMPLETE', $index + 1), 
                        'error'
                    );
                    return false;
                }
            }
        }

        return true;
    }

    private function saveComponentParams($params)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_telegramimporterds'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'));
        
        $db->setQuery($query)->execute();
    }
}