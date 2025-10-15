<?php
namespace TgArticleImporter\Service;

defined('_JEXEC') or die;

use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use TgArticleImporter\Helper\TelegramApiHelper;
use TgArticleImporter\Helper\ContentProcessor;
use TgArticleImporter\Helper\MediaDownloader;
use Joomla\CMS\Plugin\PluginHelper;

class Provider implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        // Получаем параметры плагина
        $plugin = PluginHelper::getPlugin('system', 'tgarticleimporter');
        $params = new \Joomla\Registry\Registry($plugin->params ?? []);
        
        $container->set(
            TelegramApiHelper::class,
            function (Container $container) use ($params) {
                return new TelegramApiHelper($params);
            }
        );
        
        $container->set(
            ContentProcessor::class,
            function (Container $container) use ($params) {
                return new ContentProcessor($params);
            }
        );
        
        $container->set(
            MediaDownloader::class,
            function (Container $container) use ($params) {
                return new MediaDownloader($params);
            }
        );
    }
}