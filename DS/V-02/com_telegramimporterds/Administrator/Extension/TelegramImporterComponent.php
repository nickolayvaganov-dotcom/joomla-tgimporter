<?php
defined('_JEXEC') or die;

namespace Joomla\Component\TelegramImporterDS\Administrator\Extension;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\HTML\Registry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Dispatcher\DispatcherInterface;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\Component\TelegramImporterDS\Administrator\Dispatcher\AdminDispatcher;
use InvalidArgumentException;
use RuntimeException;

/**
 * The component class for Telegram Importer DS
 *
 * @since  1.0.0
 */
class TelegramImporterComponent implements ComponentInterface
{
    /**
     * The MVC factory.
     *
     * @var    MVCFactoryInterface
     * @since  1.0.0
     */
    protected $mvcFactory;

    /**
     * The application.
     *
     * @var    CMSApplicationInterface
     * @since  1.0.0
     */
    protected $application;

    /**
     * The registry.
     *
     * @var    Registry
     * @since  1.0.0
     */
    protected $registry;

    /**
     * Constructor.
     *
     * @param   MVCFactoryInterface  $mvcFactory  The MVC factory.
     *
     * @since   1.0.0
     * @throws  InvalidArgumentException
     */
    public function __construct(MVCFactoryInterface $mvcFactory)
    {
        if (!$mvcFactory) {
            throw new InvalidArgumentException('MVC factory is required');
        }
        
        $this->mvcFactory = $mvcFactory;
    }

    /**
     * Returns the component MVC factory.
     *
     * @return  MVCFactoryInterface
     *
     * @since   1.0.0
     */
    public function getMVCFactory(): MVCFactoryInterface
    {
        return $this->mvcFactory;
    }

    /**
     * Returns the component registry.
     *
     * @return  Registry
     *
     * @since   1.0.0
     * @throws  RuntimeException
     */
    public function getRegistry(): Registry
    {
        if (!$this->registry) {
            throw new RuntimeException('Component registry not initialized');
        }
        
        return $this->registry;
    }

    /**
     * Sets the registry.
     *
     * @param   Registry  $registry  The registry.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function setRegistry(Registry $registry): void
    {
        $this->registry = $registry;
    }

    /**
     * Returns the component dispatcher.
     *
     * @param   CMSApplicationInterface  $application  The application
     *
     * @return  DispatcherInterface
     *
     * @since   1.0.0
     */
    public function getDispatcher(CMSApplicationInterface $application): DispatcherInterface
    {
        return new AdminDispatcher($application);
    }

    /**
     * Sets the application.
     *
     * @param   CMSApplicationInterface  $application  The application.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function setApplication(CMSApplicationInterface $application): void
    {
        $this->application = $application;
    }

    /**
     * Returns the component name.
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function getName(): string
    {
        return 'com_telegramimporterds';
    }

    /**
     * Boot the component.
     *
     * @param   string[]  $bootables  The bootable files.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function boot(array $bootables = []): void
    {
        // Load the component language file
        $this->loadLanguage();
        
        // Process bootable files if provided
        if (!empty($bootables)) {
            $this->loadBootables($bootables);
        }
    }

    /**
     * Load the component language file.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function loadLanguage(): void
    {
        $lang = Factory::getLanguage();
        $lang->load('com_telegramimporterds', JPATH_ADMINISTRATOR, null, true);
        $lang->load('com_telegramimporterds.sys', JPATH_ADMINISTRATOR, null, true);
    }

    /**
     * Load bootable files.
     *
     * @param   array  $bootables  The bootable files to load.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function loadBootables(array $bootables): void
    {
        foreach ($bootables as $bootable) {
            if (file_exists($bootable)) {
                require_once $bootable;
            }
        }
    }
}