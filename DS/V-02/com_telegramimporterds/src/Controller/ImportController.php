<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * Import controller for Telegram Importer DS
 *
 * @since  1.0.0
 */
class TelegramImporterDSControllerImport extends BaseController
{
    /**
     * Start import process
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function startImport(): void
    {
        // Check for request forgeries
        $this->checkToken();

        $app = Factory::getApplication();
        $channel = $this->input->getString('channel');
        $limit = $this->input->getInt('limit', 10);
        
        try {
            $model = $this->getModel('Import');
            $result = $model->importFromTelegram($channel, $limit);
            
            $app->enqueueMessage(
                Text::sprintf('COM_TELEGRAMIMPORTERDS_IMPORT_SUCCESS', $result['imported'], $result['total'])
            );
        } catch (Exception $e) {
            $app->enqueueMessage($e->getMessage(), 'error');
        }
        
        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=import', false));
    }

    /**
     * Preview channel messages
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function preview(): void
    {
        // Check for request forgeries
        $this->checkToken();

        $channel = $this->input->getString('channel');
        $limit = $this->input->getInt('limit', 5);
        
        try {
            $model = $this->getModel('Import');
            $messages = $model->previewChannel($channel, $limit);
            
            echo json_encode(['success' => true, 'messages' => $messages]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        
        $app = Factory::getApplication();
        $app->close();
    }

    /**
     * Cancel import
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function cancel(): void
    {
        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=dashboard', false));
    }
}