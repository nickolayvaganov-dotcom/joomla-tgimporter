<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\Component\Telegramimporterds\Administrator\Extension\TelegramImporterComponent;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface
{
    public function register(Container $container)
    {
        $container->registerServiceProvider(new MVCFactory('\\Joomla\\Component\\Telegramimporterds'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Joomla\\Component\\Telegramimporterds'));
        
        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new TelegramImporterComponent(
                    $container->get('ComponentDispatcherFactory')
                );

                $component->setRegistry($container->get(Registry::class));
                $component->setMVCFactory($container->get('MVCFactory'));

                return $component;
            }
        );
    }
};