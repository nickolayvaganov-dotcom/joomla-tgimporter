<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Language\Text;

class ImportHelper
{
    public static function isPostImported($postId, $channelId)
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

    public function importPosts($telegramHelper, $channelId, $postIds, $categoryId, $authorId, $params)
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'skipped' => 0,
            'details' => []
        ];

        $posts = $telegramHelper->getChannelPosts($channelId, 0);

        foreach ($posts as $post) {
            if (!in_array($post['id'], $postIds)) {
                continue;
            }

            if (self::isPostImported($post['id'], $channelId)) {
                $results['skipped']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'skipped',
                    'message' => 'Already imported'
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
                    'article_id' => $articleId
                ];

            } catch (\Exception $e) {
                $results['failed']++;
                $results['details'][] = [
                    'id' => $post['id'],
                    'status' => 'failed',
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    private function createArticle($post, $categoryId, $authorId, $params)
    {
        $db = Factory::getDbo();
        $date = Factory::getDate();

        $content = $this->prepareContent($post, $params);

        $title = $this->generateTitle($post['message'] ?? '');
        $alias = $this->generateAlias($title);

        $article = new \stdClass();
        $article->title = $title;
        $article->alias = $alias;
        $article->introtext = $content;
        $article->fulltext = '';
        $article->state = 1;
        $article->catid = $categoryId;
        $article->created = $date->toSql();
        $article->created_by = $authorId;
        $article->language = '*';
        $article->publish_up = $date->toSql();
        $article->access = 1;
        $article->metadata = '{"robots":"","author":"","rights":"","xreference":""}';

        $db->insertObject('#__content', $article);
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

        return $content;
    }

    private function processMedia($mediaItems, $params)
    {
        $mediaContent = '';

        foreach ($mediaItems as $media) {
            if ($media['type'] === 'photo') {
                $imagePath = $this->downloadImage($media['url']);
                if ($imagePath) {
                    $mediaContent .= '<div class="telegram-image">';
                    $mediaContent .= '<img src="' . $imagePath . '" alt="" style="max-width: 100%; height: auto;" />';
                    $mediaContent .= '</div>';
                }
            }
        }

        return $mediaContent;
    }

    private function downloadImage($url)
    {
        $imageData = file_get_contents($url);
        if ($imageData === false) {
            return null;
        }

        $filename = uniqid() . '.jpg';
        $filepath = JPATH_ROOT . '/images/telegram_import/' . $filename;

        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        if (file_put_contents($filepath, $imageData)) {
            return 'images/telegram_import/' . $filename;
        }

        return null;
    }

    private function generateTitle($message)
    {
        if (empty($message)) {
            return 'Telegram Post ' . date('Y-m-d H:i:s');
        }

        $message = strip_tags($message);
        $lines = explode("\n", $message);
        $firstLine = trim($lines[0]);

        if (mb_strlen($firstLine) > 10 && mb_strlen($firstLine) < 80) {
            return $firstLine;
        }

        return mb_substr($message, 0, 60) . '...';
    }

    private function generateAlias($title)
    {
        $alias = OutputFilter::stringURLSafe($title);
        if (trim(str_replace('-', '', $alias)) == '') {
            $alias = Factory::getDate()->format('Y-m-d-H-i-s');
        }
        return $alias;
    }

    private function markAsImported($postId, $channelId, $articleId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__tg_imported_posts'))
            ->columns([$db->quoteName('post_id'), $db->quoteName('channel_id'), $db->quoteName('article_id'), $db->quoteName('imported_at')])
            ->values((int)$postId . ', ' . $db->quote($channelId) . ', ' . (int)$articleId . ', ' . $db->quote(Factory::getDate()->toSql()));
        $db->setQuery($query)->execute();
    }
}