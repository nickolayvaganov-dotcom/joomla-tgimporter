<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Archive controller for Telegram Importer DS
 *
 * @since  1.0.0
 */
class TelegramImporterDSControllerArchive extends BaseController
{
    /**
     * Delete archive record
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function delete(): void
    {
        // Check for request forgeries
        $this->checkToken();

        $ids = $this->input->get('cid', [], 'array');
        
        try {
            $model = $this->getModel('Archive');
            
            foreach ($ids as $id) {
                $model->deleteArchive((int)$id);
            }
            
            Factory::getApplication()->enqueueMessage(Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE_DELETED'));
        } catch (Exception $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }
        
        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=archive', false));
    }
}