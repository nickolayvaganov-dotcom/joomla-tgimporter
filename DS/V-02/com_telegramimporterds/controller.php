<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Telegram Importer DS Component Controller
 *
 * @since  1.0.0
 */
class TelegramImporterDSController extends BaseController
{
    /**
     * The default view
     *
     * @var    string
     * @since  1.0.0
     */
    protected $default_view = 'dashboard';

    /**
     * Display method
     *
     * @param   boolean  $cachable   If true, the view output will be cached
     * @param   array    $urlparams  An array of safe URL parameters and their variable types
     *
     * @return  BaseController  This object to support chaining
     *
     * @since   1.0.0
     */
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        
        // Check access
        if (!$user->authorise('core.manage', 'com_telegramimporterds')) {
            throw new Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // Set default view if not set
        $view = $app->input->get('view', 'dashboard');
        $app->input->set('view', $view);

        // Add submenu
        $this->addSubmenu($view);

        return parent::display($cachable, $urlparams);
    }

    /**
     * Add the submenu
     *
     * @param   string  $view  The view name
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addSubmenu($view)
    {
        // Only add submenu in admin component
        if (Factory::getApplication()->isClient('administrator')) {
            JHtmlSidebar::addEntry(
                Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD'),
                'index.php?option=com_telegramimporterds&view=dashboard',
                $view == 'dashboard'
            );

            JHtmlSidebar::addEntry(
                Text::_('COM_TELEGRAMIMPORTERDS_IMPORT'),
                'index.php?option=com_telegramimporterds&view=import',
                $view == 'import'
            );

            JHtmlSidebar::addEntry(
                Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE'),
                'index.php?option=com_telegramimporterds&view=archive',
                $view == 'archive'
            );

            JHtmlSidebar::addEntry(
                Text::_('COM_TELEGRAMIMPORTERDS_CONFIG'),
                'index.php?option=com_telegramimporterds&view=config',
                $view == 'config'
            );
        }
    }
}