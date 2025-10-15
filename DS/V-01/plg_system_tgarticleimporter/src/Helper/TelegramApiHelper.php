<?php
namespace TgArticleImporter\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

class TelegramApiHelper
{
    protected $params;
    protected $http;
    
    public function __construct($params = null)
    {
        $this->params = $params ?: $this->getParams();
        $this->http = HttpFactory::getHttp();
    }
    
    private function getParams()
    {
        // Правильный способ получения параметров плагина в Joomla 5
        $plugin = PluginHelper::getPlugin('system', 'tgarticleimporter');
        return new \Joomla\Registry\Registry($plugin->params ?? []);
    }
    
    public function getPostData($url)
    {
        // Валидация URL
        if (!$this->isValidTelegramUrl($url)) {
            throw new \Exception(Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_ERROR_INVALID_URL'));
        }
        
        // Получаем параметры
        $botToken = $this->params->get('bot_token', '');
        $apiKey = $this->params->get('api_key', '');
        
        // Здесь будет логика получения данных из Telegram
        // Пока возвращаем тестовые данные
        return [
            'title' => 'Тестовая статья из Telegram',
            'content' => 'Содержание тестовой статьи...',
            'media' => []
        ];
    }
    
    public function testConnection()
    {
        try {
            // Тестовая проверка подключения
            $response = $this->http->get('https://api.telegram.org');
            return $response->code === 200;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    private function isValidTelegramUrl($url)
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false &&
               strpos($url, 't.me') !== false;
    }
}