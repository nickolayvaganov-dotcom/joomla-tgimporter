<?php
namespace TgArticleImporter\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Path;
use Joomla\CMS\Http\HttpFactory;

class MediaDownloader
{
    protected $http;
    
    public function __construct()
    {
        $this->http = HttpFactory::getHttp();
    }
    
    public function downloadMedia($mediaUrls)
    {
        $downloadedFiles = [];
        
        foreach ($mediaUrls as $mediaUrl) {
            try {
                $filename = $this->downloadFile($mediaUrl);
                if ($filename) {
                    $downloadedFiles[] = $filename;
                }
            } catch (\Exception $e) {
                // Логируем ошибку, но продолжаем обработку
                Factory::getApplication()->enqueueMessage(
                    'Ошибка загрузки медиа: ' . $e->getMessage(),
                    'warning'
                );
            }
        }
        
        return $downloadedFiles;
    }
    
    private function downloadFile($url)
    {
        $response = $this->http->get($url);
        
        if ($response->code !== 200) {
            throw new \Exception('HTTP error: ' . $response->code);
        }
        
        // Определяем расширение файла
        $extension = $this->getFileExtension($url, $response->headers['Content-Type'] ?? '');
        $filename = $this->generateFilename($extension);
        $filepath = JPATH_ROOT . '/images/' . $filename;
        
        // Сохраняем файл
        if (File::write($filepath, $response->body)) {
            return $filename;
        }
        
        throw new \Exception('Failed to save file: ' . $filename);
    }
    
    private function getFileExtension($url, $contentType)
    {
        // Пытаемся получить расширение из URL
        $path = parse_url($url, PHP_URL_PATH);
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        
        if (!$extension) {
            // Получаем расширение из Content-Type
            $extension = $this->getExtensionFromMimeType($contentType);
        }
        
        return $extension ?: 'jpg'; // fallback
    }
    
    private function getExtensionFromMimeType($mimeType)
    {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'application/pdf' => 'pdf'
        ];
        
        return $mimeMap[$mimeType] ?? null;
    }
    
    private function generateFilename($extension)
    {
        return 'tg_import_' . uniqid() . '.' . $extension;
    }
}