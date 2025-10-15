<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\HTML\Registry;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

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
        // Register MVC factory for the component
        $container->registerServiceProvider(new MVCFactory('\\TelegramImporterDS'));
        
        // Register the component itself
        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new \TelegramImporterComponent(
                    $container->get('MVCFactory')
                );
                
                // Set registry if available
                if ($container->has(Registry::class)) {
                    $component->setRegistry($container->get(Registry::class));
                }
                
                return $component;
            }
        );
    }
};