<?php
defined('_JEXEC') or die;

namespace TelegramImporterDS\Component\TelegramImporterDS\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\DispatcherInterface;
use Joomla\CMS\Application\CMSApplicationInterface;

/**
 * Admin dispatcher for Telegram Importer DS component
 *
 * @since  1.0.0
 */
class AdminDispatcher implements DispatcherInterface
{
    /**
     * The application instance
     *
     * @var    CMSApplicationInterface
     * @since  1.0.0
     */
    protected $app;

    /**
     * Constructor
     *
     * @param   CMSApplicationInterface  $app  The application
     *
     * @since   1.0.0
     */
    public function __construct(CMSApplicationInterface $app)
    {
        $this->app = $app;
    }

    /**
     * Dispatch the component
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function dispatch(): void
    {
        // For admin components, dispatching is handled by Joomla's MVC
        // This method can be empty as the actual dispatching happens
        // through the component's controllers and views
    }
}