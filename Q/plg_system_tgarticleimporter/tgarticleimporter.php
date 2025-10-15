<?php

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Component\ComponentHelper;

class PlgSystemTgarticleimporter extends CMSPlugin
{
    protected $autoloadLanguage = true;

    public function onAfterRoute()
    {
        $this->log('Plugin tgarticleimporter triggered (onAfterRoute)');
        $this->importPosts();
    }

    public function importPosts()
    {
        $botToken = $this->params->get('bot_token');
        $channelId = $this->params->get('channel_id');
        $categoryId = $this->params->get('category_id');
        $importLimit = (int) $this->params->get('import_limit', 5);
        $authorId = $this->params->get('author_id', Factory::getUser()->id);

        if (!$botToken || !$channelId || !$categoryId) {
            $this->log('Plugin missing parameters: bot_token=' . ($botToken ? 'SET' : 'MISSING') . ', channel_id=' . ($channelId ? 'SET' : 'MISSING') . ', category_id=' . ($categoryId ? 'SET' : 'MISSING'));
            return;
        }

        $this->log('Plugin has all parameters, starting import');
        $this->log('Bot Token: ' . substr($botToken, 0, 10) . '...');
        $this->log('Channel ID: ' . $channelId);
        $this->log('Category ID: ' . $categoryId);
        $this->log('Import Limit: ' . $importLimit);
        $this->log('Author ID: ' . $authorId);

        // Подключаем хелпер вручную
        $helperPath = JPATH_PLUGINS . '/system/tgarticleimporter/src/Helper/TelegramHelper.php';
        if (file_exists($helperPath)) {
            require_once $helperPath;
        } else {
            $this->log('TelegramHelper.php not found at: ' . $helperPath);
            return;
        }

        $helper = new \PlgSystemTgarticleimporter\Helper\TelegramHelper($botToken, $channelId);
        $posts = $helper->getLatestPosts($importLimit);

        $this->log('Posts received from Telegram: ' . count($posts));

        foreach ($posts as $post) {
            $this->log('Processing post ID: ' . $post['id'] . ', Title: ' . $post['title']);

            if ($this->isPostAlreadyImported($post['id'])) {
                $this->log('Post already imported: ' . $post['id'] . ', skipping.');
                continue;
            }

            $this->log('Creating article for post: ' . $post['id']);
            $this->createArticle($post, $authorId);
            $this->markPostAsImported($post['id'], $post['message_id'] ?? null, $post['channel_id'] ?? null, null);
        }
    }

    private function createArticle($post, $authorId)
    {
        $db = Factory::getDbo();
        $alias = $this->makeAliasUnique($post['title']);

        $this->log('Generated unique alias: ' . $alias . ' for title: ' . $post['title']);

        // Создаем новый материал
        $article = Table::getInstance('Content', 'JTable');

        $article->set('catid', $this->params->get('category_id'));
        $article->set('title', $post['title']);
        $article->set('alias', $alias);
        $article->set('introtext', $post['content']);
        $article->set('fulltext', '');
        $article->set('created', Factory::getDate()->toSql());
        $article->set('state', 1); // Опубликовано
        $article->set('created_by', $authorId);
        $article->set('access', 1); // Публичный доступ
        $article->set('hits', 0); // Просмотры
        $article->set('featured', 0); // Не избранное
        $article->set('version', 1); // Версия
        $article->set('language', '*'); // Все языки

        // Устанавливаем значения по умолчанию для полей, которые могут не иметь значений
        $article->set('images', '{}'); // Пустой JSON для изображений
        $article->set('urls', '{}');  // Пустой JSON для URL
        $article->set('attribs', '{}'); // Пустой JSON для атрибутов
        $article->set('metadesc', ''); // Пустое описание
        $article->set('metakey', ''); // Пустые ключевые слова
        $article->set('metadata', '{}'); // Пустой JSON для метаданных
        $article->set('metarobots', ''); // Пустое значение для robots
        $article->set('publish_up', Factory::getDate()->toSql()); // Публиковать сейчас
        $article->set('publish_down', '0000-00-00 00:00:00'); // Без окончания публикации

        // Загружаем изображение, если есть
        if ($post['image']) {
            $this->log('Downloading image for post: ' . $post['image']);
            $imagePath = $this->downloadImage($post['image']);
            if ($imagePath) {
                $article->set('images', json_encode(['image_intro' => $imagePath]));
                $this->log('Image downloaded and set: ' . $imagePath);
            } else {
                $this->log('Failed to download image for post: ' . $post['image']);
            }
        } else {
            $this->log('No image for post: ' . $post['id']);
        }

        if ($article->store()) {
            $this->log('Article saved successfully: (ID: ' . $article->id . ')');
            // Обновляем article_id в таблице импорта
            $this->updateArticleId($post['id'], $article->id);
        } else {
            $this->log('Article save failed: ' . $article->getError());
        }
    }

    private function makeAliasUnique($title)
    {
        $alias = JApplicationHelper::stringURLSafe($title);
        $this->log('Initial alias for title "' . $title . '": ' . $alias);

        $db = Factory::getDbo();
        $i = 0;

        do {
            $currentAlias = $alias . ($i ? '-' . $i : '');
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__content'))
                ->where($db->quoteName('alias') . ' = ' . $db->quote($currentAlias));
            $db->setQuery($query);
            $exists = (bool)$db->loadResult();

            if ($exists) {
                $this->log('Alias "' . $currentAlias . '" already exists, trying next...');
            } else {
                $this->log('Alias "' . $currentAlias . '" is unique, using it.');
            }

            $i++;
        } while ($exists);

        return $currentAlias;
    }

    private function downloadImage($url)
    {
        $helperPath = JPATH_PLUGINS . '/system/tgarticleimporter/src/Helper/TelegramHelper.php';
        if (file_exists($helperPath)) {
            require_once $helperPath;
        } else {
            $this->log('TelegramHelper.php not found in downloadImage: ' . $helperPath);
            return null;
        }

        $helper = new \PlgSystemTgarticleimporter\Helper\TelegramHelper(
            $this->params->get('bot_token'),
            $this->params->get('channel_id')
        );
        return $helper->downloadImage($url);
    }

    private function isPostAlreadyImported($postId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tg_imported_posts'))
            ->where($db->quoteName('post_id') . ' = ' . (int)$postId);
        $db->setQuery($query);
        $result = (bool)$db->loadResult();
        
        if ($result) {
            $this->log('Post ID ' . $postId . ' found in imported posts table.');
        } else {
            $this->log('Post ID ' . $postId . ' not found in imported posts table.');
        }
        
        return $result;
    }

    private function markPostAsImported($postId, $messageId = null, $channelId = null, $articleId = null)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->insert($db->quoteName('#__tg_imported_posts'))
              ->columns($db->quoteName(['post_id', 'message_id', 'channel_id', 'imported_at', 'article_id']))
              ->values(
                  (int)$postId . ', ' . 
                  ($messageId ? (int)$messageId : 'NULL') . ', ' . 
                  ($channelId ? $db->quote($channelId) : 'NULL') . ', ' . 
                  $db->quote(Factory::getDate()->toSql()) . ', ' . 
                  ($articleId ? (int)$articleId : 'NULL')
              );
        $db->setQuery($query)->execute();
        $this->log('Marked post as imported in DB: ' . $postId);
    }

    private function updateArticleId($postId, $articleId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->update($db->quoteName('#__tg_imported_posts'))
              ->set($db->quoteName('article_id') . ' = ' . (int)$articleId)
              ->where($db->quoteName('post_id') . ' = ' . (int)$postId);
        $db->setQuery($query)->execute();
        $this->log('Updated article_id for post: ' . $postId . ' to: ' . $articleId);
    }

    private function log($message)
    {
        $log = Factory::getApplication()->getLogger();
        $log->info('[Telegram Importer] ' . $message, ['category' => 'tgimporter']);
    }
}