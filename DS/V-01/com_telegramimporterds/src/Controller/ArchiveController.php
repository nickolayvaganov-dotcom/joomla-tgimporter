<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Filesystem\File;
use Joomla\Component\Telegramimporterds\Administrator\Helper\ArchiveHelper;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class ArchiveController extends AdminController
{
    public function create()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $format = $this->input->getCmd('format', 'zip');
        $includeImages = $this->input->getBool('include_images', true);

        try {
            $archiveHelper = new ArchiveHelper();
            $archivePath = $archiveHelper->createBackupArchive($format, $includeImages);

            if ($archivePath && file_exists($archivePath)) {
                $filename = basename($archivePath);
                
                LogHelper::log("Archive created successfully", [
                    'filename' => $filename,
                    'format' => $format,
                    'include_images' => $includeImages
                ]);

                echo json_encode([
                    'success' => true,
                    'filename' => $filename,
                    'message' => Text::sprintf('COM_TELEGRAMIMPORTERDS_ARCHIVE_CREATED', $filename)
                ]);
            } else {
                throw new \Exception('Failed to create archive file');
            }

        } catch (\Exception $e) {
            LogHelper::logError("Archive creation failed", [
                'error' => $e->getMessage(),
                'format' => $format
            ]);

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        $app->close();
    }

    public function download()
    {
        $filename = $this->input->getCmd('file', '');

        if (empty($filename)) {
            $this->setRedirect(
                Route::_('index.php?option=com_telegramimporterds&view=archive', false),
                Text::_('COM_TELEGRAMIMPORTERDS_NO_FILE_SPECIFIED'),
                'error'
            );
            return;
        }

        $filepath = JPATH_ROOT . '/tmp/' . $filename;

        if (!file_exists($filepath) || strpos($filename, 'telegram_backup_') !== 0) {
            $this->setRedirect(
                Route::_('index.php?option=com_telegramimporterds&view=archive', false),
                Text::_('COM_TELEGRAMIMPORTERDS_FILE_NOT_FOUND'),
                'error'
            );
            return;
        }

        try {
            $this->sendFile($filepath);
            LogHelper::log("Archive downloaded", ['filename' => $filename]);

        } catch (\Exception $e) {
            $this->setRedirect(
                Route::_('index.php?option=com_telegramimporterds&view=archive', false),
                Text::sprintf('COM_TELEGRAMIMPORTERDS_DOWNLOAD_ERROR', $e->getMessage()),
                'error'
            );
        }
    }

    public function export()
    {
        $format = $this->input->getCmd('format', 'json');
        $limit = $this->input->getInt('limit', 0);

        try {
            $archiveHelper = new ArchiveHelper();
            $exportData = $archiveHelper->getExportData($limit);

            $filename = 'telegram_export_' . date('Y-m-d_H-i-s') . '.' . $format;
            $filepath = JPATH_ROOT . '/tmp/' . $filename;

            switch ($format) {
                case 'json':
                    file_put_contents($filepath, json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                    break;
                case 'csv':
                    $this->exportToCsv($exportData, $filepath);
                    break;
                case 'xml':
                    $this->exportToXml($exportData, $filepath);
                    break;
                default:
                    throw new \Exception('Unsupported format: ' . $format);
            }

            if (file_exists($filepath)) {
                $this->sendFile($filepath, $filename);
                LogHelper::log("Export completed", [
                    'format' => $format,
                    'filename' => $filename,
                    'records' => count($exportData)
                ]);
            } else {
                throw new \Exception('Failed to create export file');
            }

        } catch (\Exception $e) {
            $this->setRedirect(
                Route::_('index.php?option=com_telegramimporterds&view=archive', false),
                Text::sprintf('COM_TELEGRAMIMPORTERDS_EXPORT_ERROR', $e->getMessage()),
                'error'
            );
        }
    }

    public function delete()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $filename = $this->input->getString('file');

        try {
            if (empty($filename)) {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_NO_FILE_SPECIFIED'));
            }

            $filepath = JPATH_ROOT . '/tmp/' . $filename;

            if (!file_exists($filepath) || strpos($filename, 'telegram_backup_') !== 0) {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_FILE_NOT_FOUND'));
            }

            if (File::delete($filepath)) {
                LogHelper::log("Backup deleted", ['filename' => $filename]);
                
                echo json_encode([
                    'success' => true,
                    'message' => Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_DELETED')
                ]);
            } else {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_DELETE_FAILED'));
            }

        } catch (\Exception $e) {
            LogHelper::logError("Backup deletion failed", [
                'filename' => $filename,
                'error' => $e->getMessage()
            ]);

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        $app->close();
    }

    private function sendFile($filepath, $downloadName = null)
    {
        if ($downloadName === null) {
            $downloadName = basename($filepath);
        }

        $filesize = filesize($filepath);
        $extension = strtolower(pathinfo($downloadName, PATHINFO_EXTENSION));

        $mimeTypes = [
            'zip' => 'application/zip',
            'json' => 'application/json',
            'csv' => 'text/csv',
            'xml' => 'application/xml'
        ];

        $mimeType = $mimeTypes[$extension] ?? 'application/octet-stream';

        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . $filesize);

        readfile($filepath);
        Factory::getApplication()->close();
    }

    private function exportToCsv($data, $filepath)
    {
        $fp = fopen($filepath, 'w');
        fwrite($fp, "\xEF\xBB\xBF");
        
        fputcsv($fp, [
            'ID', 'Title', 'Content Preview', 'Category', 
            'Author', 'Created', 'Telegram ID', 'Status'
        ], ';');
        
        foreach ($data as $item) {
            $contentPreview = strip_tags($item['content']);
            $contentPreview = substr($contentPreview, 0, 100) . (strlen($contentPreview) > 100 ? '...' : '');
            
            fputcsv($fp, [
                $item['id'],
                $item['title'],
                $contentPreview,
                $item['category'],
                $item['author'],
                $item['created'],
                $item['telegram_id'],
                $item['state'] == 1 ? 'Published' : 'Unpublished'
            ], ';');
        }
        
        fclose($fp);
    }

    private function exportToXml($data, $filepath)
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><telegram_export></telegram_export>');
        $xml->addAttribute('export_date', date('Y-m-d H:i:s'));
        $xml->addAttribute('total_articles', count($data));

        foreach ($data as $item) {
            $article = $xml->addChild('article');
            $article->addChild('id', $item['id']);
            $article->addChild('title', htmlspecialchars($item['title'], ENT_XML1, 'UTF-8'));
            
            $content = $article->addChild('content');
            $content->addCData($item['content']);
            
            $article->addChild('category', htmlspecialchars($item['category'], ENT_XML1, 'UTF-8'));
            $article->addChild('author', htmlspecialchars($item['author'], ENT_XML1, 'UTF-8'));
            $article->addChild('created', $item['created']);
            $article->addChild('telegram_id', $item['telegram_id']);
            $article->addChild('status', $item['state'] == 1 ? 'published' : 'unpublished');
        }

        $xml->asXML($filepath);
    }
}