<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Component\TelegramImporterDS\Administrator\Extension\TelegramImporterComponent;

/**
 * The component service provider.
 *
 * @since  1.0.0
 */
return new class implements ServiceProviderInterface
{
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function register(Container $container)
    {
        $container->registerServiceProvider(new MVCFactory('\\Joomla\\Component\\TelegramImporterDS'));
        
        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new TelegramImporterComponent(
                    $container->get('MVCFactory')
                );
                
                $component->setRegistry($container->get(Registry::class));
                
                return $component;
            }
        );
    }
};