<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;

/**
 * Config controller for Telegram Importer DS
 *
 * @since  1.0.0
 */
class TelegramImporterDSControllerConfig extends FormController
{
    /**
     * Save configuration
     *
     * @param   string  $key     The name of the primary key of the URL variable.
     * @param   string  $urlVar  The name of the URL variable if different from the primary key (sometimes required to avoid router collisions).
     *
     * @return  boolean  True if successful, false otherwise.
     *
     * @since   1.0.0
     */
    public function save($key = null, $urlVar = null): bool
    {
        // Check for request forgeries
        $this->checkToken();

        $data = $this->input->post->get('jform', [], 'array');
        
        try {
            // Save settings
            $component = 'com_telegramimporterds';
            $params = new Registry($data);
            
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__extensions'))
                ->set($db->quoteName('params') . ' = ' . $db->quote($params->toString()))
                ->where($db->quoteName('element') . ' = ' . $db->quote($component))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'));
            
            $db->setQuery($query);
            $db->execute();

            $this->setMessage(Text::_('COM_TELEGRAMIMPORTERDS_CONFIG_SAVED'));
            
        } catch (Exception $e) {
            $this->setMessage(Text::sprintf('COM_TELEGRAMIMPORTERDS_CONFIG_SAVE_ERROR', $e->getMessage()), 'error');
            return false;
        }

        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=config', false));
        
        return true;
    }

    /**
     * Test Telegram connection
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function testConnection(): void
    {
        $app = Factory::getApplication();
        
        // Check for request forgeries
        $this->checkToken();

        $apiId = $this->input->getInt('api_id');
        $apiHash = $this->input->getString('api_hash');

        try {
            // Test credentials using helper
            $testHelper = new class($apiId, $apiHash) extends TelegramImporterDSTelegramHelper {
                public function __construct($apiId, $apiHash) 
                {
                    $this->apiId = $apiId;
                    $this->apiHash = $apiHash;
                    $this->sessionPath = JPATH_ADMINISTRATOR . '/components/com_telegramimporterds/sessions';
                    
                    if (!is_dir($this->sessionPath)) {
                        mkdir($this->sessionPath, 0755, true);
                    }
                }
            };

            $result = $testHelper->validateCredentials();
            
            echo json_encode(['success' => $result]);
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }

        $app->close();
    }

    /**
     * Cancel configuration editing
     *
     * @param   string  $key  The name of the primary key of the URL variable.
     *
     * @return  boolean  True if access level checks pass, false otherwise.
     *
     * @since   1.0.0
     */
    public function cancel($key = null): bool
    {
        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=dashboard', false));
        return true;
    }
}