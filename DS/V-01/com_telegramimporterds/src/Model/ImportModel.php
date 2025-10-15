<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Language\Text;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class ImportModel extends BaseModel
{
    public function importSelectedPosts($telegramHelper, $channelId, $postIds, $categoryId, $authorId, $params)
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => []
        ];

        $allPosts = $telegramHelper->getChannelPosts($channelId, 100);

        foreach ($allPosts as $post) {
            if (!in_array($post['id'], $postIds)) {
                continue;
            }

            if ($this->isPostImported($post['id'], $channelId)) {
                $results['skipped']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'skipped',
                    'message' => 'ALREADY_IMPORTED'
                ];
                continue;
            }

            if ($this->isServiceMessage($post['message'] ?? '')) {
                $results['skipped']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'skipped',
                    'message' => 'SERVICE_MESSAGE'
                ];
                continue;
            }

            try {
                $articleId = $this->createArticle($post, $categoryId, $authorId, $params);
                $this->markAsImported($post['id'], $channelId, $articleId);

                $results['success']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'success',
                    'article_id' => $articleId,
                    'title' => $this->generateTitle($post['message'] ?? '')
                ];

                LogHelper::logDebug("Post imported successfully", [
                    'post_id' => $post['id'],
                    'article_id' => $articleId
                ]);

            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ];

                LogHelper::logError("Failed to import post", [
                    'post_id' => $post['id'],
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }

    private function createArticle($post, $categoryId, $authorId, $params)
    {
        $db = Factory::getDbo();
        $date = Factory::getDate();

        $content = $this->prepareContent($post, $params);

        if (empty($content)) {
            throw new \Exception('Empty content - skipping post');
        }

        $title = $this->generateTitle($post['message'] ?? '');
        $alias = $this->generateAlias($title);

        $article = new \stdClass();
        $article->title = $title;
        $article->alias = $alias;
        $article->introtext = $content;
        $article->fulltext = '';
        $article->state = $params->get('article_state', 1);
        $article->catid = $categoryId;
        $article->created = $date->toSql();
        $article->created_by = $authorId;
        $article->language = '*';
        $article->publish_up = $date->toSql();
        $article->access = 1;
        $article->metadata = '{"robots":"","author":"","rights":"","xreference":""}';

        $db->insertObject('#__content', $article);
        
        if (!$db->insertid()) {
            throw new \Exception('Failed to insert article into database');
        }

        return $db->insertid();
    }

    private function prepareContent($post, $params)
    {
        $content = '';

        if (!empty($post['message'])) {
            $cleanText = nl2br(htmlspecialchars($post['message'], ENT_QUOTES, 'UTF-8'));
            $content .= '<div class="telegram-message">' . $cleanText . '</div>';
        }

        if (!empty($post['media']) && $params->get('download_images', 1)) {
            $mediaContent = $this->processMedia($post['media'], $params);
            $content .= $mediaContent;
        }

        $content .= '<div class="telegram-source" style="margin-top: 20px; padding-top: 10px; border-top: 1px solid #eee; font-size: 12px; color: #666;">';
        $content .= Text::sprintf('COM_TELEGRAMIMPORTERDS_SOURCE_FOOTER', $post['date'] ?? date('Y-m-d H:i:s'));
        $content .= '</div>';

        return $content;
    }

    private function processMedia($mediaItems, $params)
    {
        $mediaContent = '';

        foreach ($mediaItems as $media) {
            switch ($media['type']) {
                case 'photo':
                    $imagePath = $this->downloadImage($media['url'], $params->get('image_quality', 85));
                    if ($imagePath) {
                        $mediaContent .= '<div class="telegram-image">';
                        $mediaContent .= '<img src="' . $imagePath . '" alt="" style="max-width: 100%; height: auto;" loading="lazy" />';
                        $mediaContent .= '</div>';
                    }
                    break;

                case 'video':
                    if ($params->get('embed_videos', 1)) {
                        $mediaContent .= '<div class="telegram-video">';
                        $mediaContent .= '<video controls style="max-width: 100%;">';
                        $mediaContent .= '<source src="' . $media['url'] . '" type="video/mp4">';
                        $mediaContent .= 'Your browser does not support the video tag.';
                        $mediaContent .= '</video>';
                        $mediaContent .= '</div>';
                    }
                    break;

                case 'document':
                    if (strpos($media['mime_type'] ?? '', 'image/') === 0) {
                        $imagePath = $this->downloadImage($media['url'], $params->get('image_quality', 85));
                        if ($imagePath) {
                            $mediaContent .= '<div class="telegram-document-image">';
                            $mediaContent .= '<img src="' . $imagePath . '" alt="' . ($media['file_name'] ?? '') . '" style="max-width: 100%; height: auto;" loading="lazy" />';
                            $mediaContent .= '</div>';
                        }
                    }
                    break;
            }
        }

        return $mediaContent;
    }

    private function downloadImage($url, $quality = 85)
    {
        try {
            $http = new \Joomla\CMS\Http\Http();
            $response = $http->get($url);

            if ($response->code !== 200) {
                LogHelper::logDebug("Failed to download image", ['url' => $url, 'code' => $response->code]);
                return null;
            }

            $folderPath = JPATH_ROOT . '/images/telegram_import';
            if (!Folder::exists($folderPath)) {
                Folder::create($folderPath, 0755);
            }

            $contentType = $response->headers['Content-Type'] ?? 'image/jpeg';
            $extension = 'jpg';
            if (strpos($contentType, 'image/') !== false) {
                $parts = explode('/', $contentType);
                $extension = $parts[1] ?? 'jpg';
                if ($extension === 'jpeg') $extension = 'jpg';
            }

            $filename = uniqid() . '.' . $extension;
            $filePath = $folderPath . '/' . $filename;

            if (File::write($filePath, $response->body)) {
                $this->optimizeImage($filePath, $quality);
                
                LogHelper::logDebug("Image downloaded successfully", [
                    'filename' => $filename,
                    'size' => filesize($filePath)
                ]);
                
                return 'images/telegram_import/' . $filename;
            }

            return null;

        } catch (\Exception $e) {
            LogHelper::logError("Image download failed", [
                'url' => $url,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function optimizeImage($filePath, $quality)
    {
        try {
            $imageInfo = getimagesize($filePath);
            if (!$imageInfo) return false;

            $mime = $imageInfo['mime'];
            
            switch ($mime) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($filePath);
                    if ($image) {
                        imagejpeg($image, $filePath, $quality);
                        imagedestroy($image);
                    }
                    break;
                    
                case 'image/png':
                    $image = imagecreatefrompng($filePath);
                    if ($image) {
                        imagesavealpha($image, true);
                        imagepng($image, $filePath, 9 - round($quality / 100 * 9));
                        imagedestroy($image);
                    }
                    break;
            }
            
            return true;
            
        } catch (\Exception $e) {
            LogHelper::logDebug("Image optimization failed", [
                'file' => $filePath,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    private function generateTitle($message)
    {
        if (empty($message)) {
            return 'Telegram Post ' . date('Y-m-d H:i:s');
        }

        $message = strip_tags($message);
        $lines = array_filter(explode("\n", $message), function($line) {
            return trim($line) !== '';
        });

        foreach ($lines as $line) {
            $line = trim($line);
            if (mb_strlen($line) > 10 && mb_strlen($line) < 80 && !$this->isServiceMessage($line)) {
                return $line;
            }
        }

        return mb_substr($message, 0, 60) . '...';
    }

    private function generateAlias($title)
    {
        $alias = OutputFilter::stringURLSafe($title);
        if (trim(str_replace('-', '', $alias)) == '') {
            $alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }
        
        return $this->makeAliasUnique($alias);
    }

    private function makeAliasUnique($alias)
    {
        $db = Factory::getDbo();
        $originalAlias = $alias;
        $counter = 1;

        while (true) {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from('#__content')
                ->where('alias = ' . $db->quote($alias));
            $db->setQuery($query);
            
            if ($db->loadResult() == 0) {
                break;
            }
            
            $alias = $originalAlias . '-' . $counter;
            $counter++;
        }
        
        return $alias;
    }

    private function isPostImported($postId, $channelId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tg_imported_posts'))
            ->where($db->quoteName('post_id') . ' = ' . (int)$postId)
            ->where($db->quoteName('channel_id') . ' = ' . $db->quote($channelId));
        $db->setQuery($query);
        return (bool) $db->loadResult();
    }

    private function isServiceMessage($message)
    {
        $servicePatterns = [
            '/^\/(start|help|settings|about)/i',
            '/^channel created$/i',
            '/^channel photo updated$/i',
            '/^pinned message$/i',
            '/^group created$/i'
        ];

        foreach ($servicePatterns as $pattern) {
            if (preg_match($pattern, trim($message))) {
                return true;
            }
        }

        return false;
    }

    private function markAsImported($postId, $channelId, $articleId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__tg_imported_posts'))
            ->columns([
                $db->quoteName('post_id'), 
                $db->quoteName('channel_id'), 
                $db->quoteName('article_id'), 
                $db->quoteName('imported_at')
            ])
            ->values(
                (int)$postId . ', ' . 
                $db->quote($channelId) . ', ' . 
                (int)$articleId . ', ' . 
                $db->quote(Factory::getDate()->toSql())
            );
        $db->setQuery($query)->execute();
    }

    public function getImportStats()
    {
        $db = Factory::getDbo();
        
        $query = $db->getQuery(true)
            ->select([
                'COUNT(*) as total_imported',
                'COUNT(DISTINCT channel_id) as channels_count',
                'MAX(imported_at) as last_import'
            ])
            ->from($db->quoteName('#__tg_imported_posts'));
        $db->setQuery($query);
        
        return $db->loadObject();
    }
}