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
        // Загружаем языковые файлы
        $this->loadLanguage();
        
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        
        // Check access
        if (!$user->authorise('core.manage', 'com_telegramimporterds')) {
            throw new Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }

    /**
     * Load component language files
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function loadLanguage()
    {
        $lang = Factory::getLanguage();
        $lang->load('com_telegramimporterds', JPATH_ADMINISTRATOR);
        $lang->load('com_telegramimporterds.sys', JPATH_ADMINISTRATOR);
    }
}