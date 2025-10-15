<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class ArchiveHelper
{
    public function getExportData($limit = null)
    {
        $db = Factory::getDbo();
        
        $query = $db->getQuery(true)
            ->select([
                'c.id', 'c.title', 'c.alias', 'c.introtext', 'c.fulltext',
                'c.created', 'c.created_by', 'c.state', 'c.catid',
                'ip.post_id as telegram_id', 'ip.imported_at',
                'cat.title as category_name',
                'u.name as author_name'
            ])
            ->from($db->quoteName('#__content', 'c'))
            ->leftJoin(
                $db->quoteName('#__tg_imported_posts', 'ip') . 
                ' ON c.id = ip.article_id'
            )
            ->leftJoin(
                $db->quoteName('#__categories', 'cat') . 
                ' ON c.catid = cat.id'
            )
            ->leftJoin(
                $db->quoteName('#__users', 'u') . 
                ' ON c.created_by = u.id'
            )
            ->where('ip.post_id IS NOT NULL')
            ->order('c.created DESC');

        if ($limit) {
            $query->setLimit($limit);
        }

        LogHelper::logSql((string)$query, ['limit' => $limit]);

        try {
            $db->setQuery($query);
            $articles = $db->loadObjectList();

            $exportData = [];
            foreach ($articles as $article) {
                $exportData[] = [
                    'id' => $article->id,
                    'title' => $article->title,
                    'alias' => $article->alias,
                    'content' => $article->introtext . $article->fulltext,
                    'category' => $article->category_name,
                    'author' => $article->author_name,
                    'created' => $article->created,
                    'telegram_id' => $article->telegram_id,
                    'imported_at' => $article->imported_at,
                    'state' => $article->state
                ];
            }

            LogHelper::logDebug("Export data prepared", [
                'records_count' => count($exportData),
                'limit' => $limit
            ]);

            return $exportData;

        } catch (\Exception $e) {
            LogHelper::logError("Failed to get export data", [
                'error' => $e->getMessage(),
                'query' => (string)$query
            ]);
            throw $e;
        }
    }

    public function createBackupArchive($format = 'zip', $includeImages = true)
    {
        $timestamp = date('Y-m-d_H-i-s');
        $backupDir = JPATH_ROOT . '/tmp/tg_backup_' . $timestamp;
        
        if (!Folder::exists($backupDir)) {
            Folder::create($backupDir, 0755);
        }

        try {
            $exportData = $this->getExportData();
            $this->saveExportFiles($backupDir, $exportData);

            if ($includeImages) {
                $this->copyImagesToBackup($backupDir);
            }

            $archivePath = $this->createArchive($backupDir, $format);

            Folder::delete($backupDir);

            LogHelper::log("Backup archive created", [
                'format' => $format,
                'include_images' => $includeImages,
                'archive_path' => $archivePath,
                'records_count' => count($exportData)
            ]);

            return $archivePath;

        } catch (\Exception $e) {
            if (Folder::exists($backupDir)) {
                Folder::delete($backupDir);
            }
            
            LogHelper::logError("Backup creation failed", [
                'error' => $e->getMessage(),
                'format' => $format
            ]);
            throw $e;
        }
    }

    private function saveExportFiles($backupDir, $data)
    {
        file_put_contents(
            $backupDir . '/articles.json',
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $this->saveAsCsv($backupDir . '/articles.csv', $data);

        $this->saveAsXml($backupDir . '/articles.xml', $data);

        $this->saveStatistics($backupDir, $data);
    }

    private function saveAsCsv($filepath, $data)
    {
        $fp = fopen($filepath, 'w');
        fwrite($fp, "\xEF\xBB\xBF");
        
        fputcsv($fp, [
            'ID', 'Title', 'Content Preview', 'Category', 
            'Author', 'Created', 'Telegram ID', 'Imported At', 'Status'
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
                $item['imported_at'],
                $item['state'] == 1 ? 'Published' : 'Unpublished'
            ], ';');
        }
        
        fclose($fp);
    }

    private function saveAsXml($filepath, $data)
    {
        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><telegram_articles></telegram_articles>');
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
            $article->addChild('imported_at', $item['imported_at']);
            $article->addChild('status', $item['state'] == 1 ? 'published' : 'unpublished');
        }

        $xml->asXML($filepath);
    }

    private function saveStatistics($backupDir, $data)
    {
        $stats = [
            'total_articles' => count($data),
            'export_date' => date('Y-m-d H:i:s'),
            'categories' => [],
            'import_period' => [
                'first_import' => null,
                'last_import' => null
            ]
        ];

        foreach ($data as $item) {
            $category = $item['category'];
            if (!isset($stats['categories'][$category])) {
                $stats['categories'][$category] = 0;
            }
            $stats['categories'][$category]++;
        }

        if (!empty($data)) {
            $importDates = array_column($data, 'imported_at');
            $stats['import_period']['first_import'] = min($importDates);
            $stats['import_period']['last_import'] = max($importDates);
        }

        file_put_contents(
            $backupDir . '/statistics.json',
            json_encode($stats, JSON_PRETTY_PRINT)
        );
    }

    private function copyImagesToBackup($backupDir)
    {
        $imagesDir = $backupDir . '/images';
        if (!Folder::exists($imagesDir)) {
            Folder::create($imagesDir);
        }

        $sourceDirs = [
            JPATH_ROOT . '/images/telegram_import'
        ];

        foreach ($sourceDirs as $sourceDir) {
            if (Folder::exists($sourceDir)) {
                $this->copyDirectory($sourceDir, $imagesDir . '/' . basename($sourceDir));
            }
        }
    }

    private function copyDirectory($source, $destination)
    {
        if (!Folder::exists($destination)) {
            Folder::create($destination);
        }

        $files = Folder::files($source);
        foreach ($files as $file) {
            if (in_array(strtolower(File::getExt($file)), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                File::copy($source . '/' . $file, $destination . '/' . $file);
            }
        }
    }

    private function createArchive($sourceDir, $format)
    {
        $archiveName = 'telegram_backup_' . date('Y-m-d_H-i-s') . '.' . $format;
        $archivePath = JPATH_ROOT . '/tmp/' . $archiveName;

        if ($format === 'zip') {
            $this->createZipArchive($sourceDir, $archivePath);
        }

        return $archivePath;
    }

    private function createZipArchive($sourceDir, $archivePath)
    {
        $zip = new \ZipArchive();
        
        if ($zip->open($archivePath, \ZipArchive::CREATE) === true) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sourceDir),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $file) {
                if (!$file->isDir()) {
                    $filePath = $file->getRealPath();
                    $relativePath = substr($filePath, strlen($sourceDir) + 1);
                    
                    $zip->addFile($filePath, $relativePath);
                }
            }
            
            $zip->close();
        } else {
            throw new \Exception('Failed to create ZIP archive');
        }
    }

    public function getBackupList()
    {
        $backupDir = JPATH_ROOT . '/tmp';
        $files = scandir($backupDir);
        
        $backups = [];
        foreach ($files as $file) {
            if (preg_match('/^telegram_backup_.*\.(zip|json|csv|xml)$/', $file)) {
                $filepath = $backupDir . '/' . $file;
                $backups[] = [
                    'name' => $file,
                    'path' => $filepath,
                    'size' => filesize($filepath),
                    'modified' => filemtime($filepath),
                    'size_formatted' => $this->formatFilesize(filesize($filepath))
                ];
            }
        }

        usort($backups, function($a, $b) {
            return $b['modified'] - $a['modified'];
        });

        return $backups;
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