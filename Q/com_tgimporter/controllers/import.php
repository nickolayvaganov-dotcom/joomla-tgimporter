<?php

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Http\HttpFactory;

class TgimporterControllerImport extends FormController
{
    public function run()
    {
        $app = Factory::getApplication();

        // Запуск импорта через плагин
        $plugin = $this->getPluginInstance();
        $plugin->importPosts();

        $app->enqueueMessage('Импорт завершён.', 'success');
        $this->setRedirect('index.php?option=com_tgimporter');
    }

    public function reset()
    {
        $app = Factory::getApplication();

        // Очищаем таблицу импортированных постов
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__tg_imported_posts'));
        $db->setQuery($query)->execute();

        // Дополнительно очищаем кэш
        Factory::getCache()->clean('com_tgimporter');

        $app->enqueueMessage('Счётчик импорта сброшен.', 'success');
        $this->setRedirect('index.php?option=com_tgimporter');
    }

    public function testConnection()
    {
        $app = Factory::getApplication();
        $params = ComponentHelper::getParams('com_tgimporter');
        $botToken = $params->get('bot_token');

        if (empty($botToken)) {
            $app->enqueueMessage('Токен бота не указан.', 'error');
            $this->setRedirect('index.php?option=com_tgimporter');
            return;
        }

        $url = "https://api.telegram.org/bot{$botToken}/getMe";
        $response = HttpFactory::getHttp()->get($url);

        if ($response->code === 200) {
            $data = json_decode($response->body, true);
            if ($data['ok']) {
                $app->enqueueMessage('Соединение с Telegram успешно: ' . $data['result']['first_name'], 'success');
            } else {
                $app->enqueueMessage('Ошибка Telegram API: ' . ($data['description'] ?? 'Неизвестная ошибка'), 'error');
            }
        } else {
            $app->enqueueMessage('Ошибка соединения с Telegram API.', 'error');
        }

        $this->setRedirect('index.php?option=com_tgimporter');
    }

    private function getPluginInstance()
    {
        $plugin = new PlgSystemTgarticleimporter(
            $this->getDispatcher(),
            (array)Joomla\CMS\Plugin\PluginHelper::getPlugin('system', 'tgarticleimporter')
        );
        $plugin->params = ComponentHelper::getParams('com_tgimporter');
        return $plugin;
    }
}