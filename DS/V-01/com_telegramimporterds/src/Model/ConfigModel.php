<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;

class ConfigModel extends FormModel
{
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(
            'com_telegramimporterds.config',
            'config',
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    protected function loadFormData()
    {
        $data = ComponentHelper::getParams('com_telegramimporterds')->toArray();
        
        if (isset($data['channels']) && is_string($data['channels'])) {
            $data['channels'] = json_decode($data['channels'], true) ?: [];
        }

        $this->preprocessData('com_telegramimporterds.config', $data);

        return $data;
    }

    public function save($data)
    {
        $app = Factory::getApplication();
        
        try {
            if (!$this->validateData($data)) {
                return false;
            }

            if (isset($data['channels']) && is_array($data['channels'])) {
                $data['channels'] = json_encode($data['channels']);
            }

            $params = ComponentHelper::getParams('com_telegramimporterds');
            
            foreach ($data as $key => $value) {
                $params->set($key, $value);
            }

            $this->saveComponentParams($params);

            $app->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_SETTINGS_SAVED'), 'success');
            return true;

        } catch (\Exception $e) {
            $app->enqueueMessage(Text::sprintf('COM_TELEGRAMIMPORTERDS_SETTINGS_SAVE_ERROR', $e->getMessage()), 'error');
            return false;
        }
    }

    private function validateData(&$data)
    {
        $app = Factory::getApplication();

        if (empty($data['bot_token'])) {
            $app->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_ERROR_BOT_TOKEN_EMPTY'), 'error');
            return false;
        }

        if (!empty($data['api_url']) && !filter_var($data['api_url'], FILTER_VALIDATE_URL)) {
            $app->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_ERROR_API_URL_INVALID'), 'error');
            return false;
        }

        $numericFields = [
            'import_interval' => ['min' => 5, 'max' => 1440],
            'image_quality' => ['min' => 10, 'max' => 100],
            'max_posts_per_import' => ['min' => 1, 'max' => 1000],
            'max_log_size' => ['min' => 1, 'max' => 100]
        ];

        foreach ($numericFields as $field => $limits) {
            if (isset($data[$field])) {
                $value = (int)$data[$field];
                if ($value < $limits['min'] || $value > $limits['max']) {
                    $app->enqueueMessage(
                        Text::sprintf('COM_TELEGRAMIMPORTERDS_ERROR_FIELD_RANGE', 
                            Text::_('COM_TELEGRAMIMPORTERDS_' . strtoupper($field) . '_LABEL'),
                            $limits['min'],
                            $limits['max']
                        ),
                        'error'
                    );
                    return false;
                }
                $data[$field] = $value;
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

    public function testTelegramConnection($botToken, $channelId = null)
    {
        try {
            $helper = new \Joomla\Component\Telegramimporterds\Administrator\Helper\TelegramHelper($botToken);
            return $helper->testConnection($channelId);
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function getCategories()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select(['id', 'title'])
            ->from('#__categories')
            ->where('extension = ' . $db->quote('com_content'))
            ->where('published = 1')
            ->order('lft ASC');
        
        $db->setQuery($query);
        return $db->loadObjectList();
    }

    public function getUsers()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select(['id', 'name', 'username'])
            ->from('#__users')
            ->where('block = 0')
            ->order('name ASC');
        
        $db->setQuery($query);
        return $db->loadObjectList();
    }
}