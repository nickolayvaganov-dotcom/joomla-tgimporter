<?php
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;

class TgimporterControllerConfig extends FormController
{
    public function save($key = null, $urlVar = null)
    {
        $app = Factory::getApplication();
        $data = $app->input->post->get('jform', [], 'array');

        // Валидация данных
        $botToken = $data['bot_token'] ?? '';
        $channelId = $data['channel_id'] ?? '';
        $categoryId = (int)($data['category_id'] ?? 0);

        if (empty($botToken) || empty($channelId) || $categoryId <= 0) {
            $app->enqueueMessage('Заполните все обязательные поля.', 'error');
            $this->setRedirect('index.php?option=com_tgimporter');
            return false;
        }

        // Сохраняем параметры
        $params = ComponentHelper::getParams('com_tgimporter');
        $params->set('bot_token', $botToken);
        $params->set('channel_id', $channelId);
        $params->set('category_id', $categoryId);

        // --- Код для сохранения параметров в #__extensions ---
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($params->toArray())))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_tgimporter'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'));
        $db->setQuery($query)->execute();
        // ---

        $app->enqueueMessage('Настройки сохранены.', 'success');
        $this->setRedirect('index.php?option=com_tgimporter');
    }
}