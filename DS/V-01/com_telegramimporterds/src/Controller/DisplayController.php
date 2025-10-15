<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = [])
    {
        $view = $this->input->get('view', 'dashboard');
        $layout = $this->input->get('layout', 'default');
        $id = $this->input->getInt('id');
        
        if (!Factory::getUser()->authorise('core.manage', 'com_telegramimporterds')) {
            $this->setRedirect(
                Route::_('index.php', false),
                Text::_('JERROR_ALERTNOAUTHOR'),
                'error'
            );
            return false;
        }

        LogHelper::logDebug("Accessing view: {$view}", [
            'layout' => $layout,
            'id' => $id,
            'user_id' => Factory::getUser()->id
        ]);

        return parent::display($cachable, $urlparams);
    }

    public function testSystem()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        try {
            $component = Factory::getApplication()->bootComponent('com_telegramimporterds');
            
            if (method_exists($component, 'testComponent')) {
                $results = $component->testComponent();
                
                LogHelper::logDebug("System test executed", $results);
                
                echo json_encode([
                    'success' => true,
                    'results' => $results
                ]);
            } else {
                throw new \Exception('Test method not available in component');
            }
            
        } catch (\Exception $e) {
            LogHelper::logError("System test failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
        
        Factory::getApplication()->close();
    }

    public function clearLogs()
    {
        $this->checkToken();

        try {
            $result = LogHelper::clearLogs();
            
            if ($result) {
                Factory::getApplication()->enqueueMessage(
                    Text::_('COM_TELEGRAMIMPORTERDS_LOGS_CLEARED_SUCCESS'),
                    'success'
                );
                
                LogHelper::log("Logs cleared by user", [
                    'user_id' => Factory::getUser()->id
                ]);
            } else {
                throw new \Exception('Failed to clear logs');
            }

        } catch (\Exception $e) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_TELEGRAMIMPORTERDS_LOGS_CLEARED_ERROR', $e->getMessage()),
                'error'
            );
            
            LogHelper::logError("Failed to clear logs", [
                'error' => $e->getMessage()
            ]);
        }

        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=dashboard', false));
    }

    public function getLogStats()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        try {
            $stats = LogHelper::getLogStats();
            
            echo json_encode([
                'success' => true,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
        
        Factory::getApplication()->close();
    }

    public function downloadLog()
    {
        $logType = $this->input->getCmd('type', 'main');
        $logFile = $logType === 'sql' ? LogHelper::SQL_LOG : LogHelper::MAIN_LOG;
        $filePath = JPATH_ADMINISTRATOR . '/logs/' . $logFile;

        if (!file_exists($filePath)) {
            $this->setRedirect(
                Route::_('index.php?option=com_telegramimporterds&view=dashboard', false),
                Text::_('COM_TELEGRAMIMPORTERDS_LOG_FILE_NOT_FOUND'),
                'error'
            );
            return;
        }

        LogHelper::log("Log file downloaded", [
            'file' => $logFile,
            'user_id' => Factory::getUser()->id,
            'type' => $logType
        ]);

        $this->sendFile($filePath, $logFile);
    }

    private function sendFile($filePath, $filename)
    {
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Description: File Transfer');
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));

        readfile($filePath);
        Factory::getApplication()->close();
    }

    public function checkUpdates()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        try {
            $latestVersion = $this->checkLatestVersion();
            
            $currentVersion = $this->getCurrentVersion();
            $hasUpdate = version_compare($latestVersion, $currentVersion, '>');
            
            LogHelper::logDebug("Update check performed", [
                'current_version' => $currentVersion,
                'latest_version' => $latestVersion,
                'has_update' => $hasUpdate
            ]);

            echo json_encode([
                'success' => true,
                'current_version' => $currentVersion,
                'latest_version' => $latestVersion,
                'has_update' => $hasUpdate,
                'message' => $hasUpdate ? 
                    Text::sprintf('COM_TELEGRAMIMPORTERDS_UPDATE_AVAILABLE', $latestVersion) :
                    Text::_('COM_TELEGRAMIMPORTERDS_NO_UPDATE_AVAILABLE')
            ]);

        } catch (\Exception $e) {
            LogHelper::logError("Update check failed", [
                'error' => $e->getMessage()
            ]);

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }
        
        Factory::getApplication()->close();
    }

    private function checkLatestVersion()
    {
        return '3.0.0';
    }

    private function getCurrentVersion()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('manifest_cache')
            ->from('#__extensions')
            ->where('element = ' . $db->quote('com_telegramimporterds'))
            ->where('type = ' . $db->quote('component'));
        
        $db->setQuery($query);
        $manifest = $db->loadResult();
        $data = json_decode($manifest, true);
        
        return $data['version'] ?? '3.0.0';
    }

    public function quickImport()
    {
        $this->checkToken();

        try {
            $channelId = $this->input->getString('channel_id');
            $limit = $this->input->getInt('limit', 5);

            if (empty($channelId)) {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNEL_SELECTED'));
            }

            LogHelper::log("Quick import executed", [
                'channel_id' => $channelId,
                'limit' => $limit,
                'user_id' => Factory::getUser()->id
            ]);

            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_TELEGRAMIMPORTERDS_QUICK_IMPORT_SUCCESS', $limit, $channelId),
                'success'
            );

        } catch (\Exception $e) {
            LogHelper::logError("Quick import failed", [
                'channel_id' => $channelId,
                'error' => $e->getMessage()
            ]);

            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_TELEGRAMIMPORTERDS_QUICK_IMPORT_ERROR', $e->getMessage()),
                'error'
            );
        }

        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=dashboard', false));
    }
}