<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\Factory;
use Joomla\Component\Telegramimporterds\Administrator\Helper\ArchiveHelper;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class ArchiveModel extends BaseModel
{
    public function getArchiveStats()
    {
        $db = Factory::getDbo();
        
        $query = $db->getQuery(true)
            ->select('COUNT(*) as total_articles')
            ->from($db->quoteName('#__tg_imported_posts', 'ip'))
            ->innerJoin(
                $db->quoteName('#__content', 'c') . 
                ' ON ip.article_id = c.id'
            );
        
        LogHelper::logSql((string)$query);

        try {
            $db->setQuery($query);
            $totalArticles = $db->loadResult();

            $imagesDir = JPATH_ROOT . '/images/telegram_import';
            $imagesSize = $this->getDirectorySize($imagesDir);
            $imagesCount = $this->countImages($imagesDir);

            $query = $db->getQuery(true)
                ->select('MIN(imported_at) as first_import, MAX(imported_at) as last_import')
                ->from($db->quoteName('#__tg_imported_posts'));
            
            LogHelper::logSql((string)$query);
            $db->setQuery($query);
            $importDates = $db->loadObject();

            $stats = [
                'total_articles' => (int)$totalArticles,
                'images_size' => $imagesSize,
                'images_size_formatted' => $this->formatFilesize($imagesSize),
                'images_count' => $imagesCount,
                'first_import' => $importDates->first_import,
                'last_import' => $importDates->last_import
            ];

            LogHelper::logDebug("Archive stats calculated", $stats);

            return $stats;

        } catch (\Exception $e) {
            LogHelper::logError("Failed to get archive stats", [
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    public function getDiskSpace()
    {
        $tmpDir = JPATH_ROOT . '/tmp';
        $totalSpace = disk_total_space($tmpDir);
        $freeSpace = disk_free_space($tmpDir);
        $usedSpace = $totalSpace - $freeSpace;
        
        return [
            'total' => $this->formatFilesize($totalSpace),
            'free' => $this->formatFilesize($freeSpace),
            'used' => $this->formatFilesize($usedSpace),
            'used_percent' => round(($usedSpace / $totalSpace) * 100, 2)
        ];
    }

    public function getBackupList()
    {
        $archiveHelper = new ArchiveHelper();
        return $archiveHelper->getBackupList();
    }

    private function getDirectorySize($directory)
    {
        if (!is_dir($directory)) {
            return 0;
        }
        
        $size = 0;
        try {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS)
            );
            
            foreach ($files as $file) {
                $size += $file->getSize();
            }
        } catch (\Exception $e) {
            LogHelper::logDebug("Error calculating directory size", [
                'directory' => $directory,
                'error' => $e->getMessage()
            ]);
        }
        
        return $size;
    }

    private function countImages($directory)
    {
        if (!is_dir($directory)) {
            return 0;
        }
        
        $count = 0;
        try {
            $files = scandir($directory);
            foreach ($files as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }
                
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                    $count++;
                }
            }
        } catch (\Exception $e) {
            LogHelper::logDebug("Error counting images", [
                'directory' => $directory,
                'error' => $e->getMessage()
            ]);
        }
        
        return $count;
    }

    private function formatFilesize($bytes)
    {
        if ($bytes == 0) {
            return '0 B';
        }
        
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $base = log($bytes, 1024);
        $unit = floor($base);
        
        return round($bytes / pow(1024, $unit), 2) . ' ' . $units[$unit];
    }
}