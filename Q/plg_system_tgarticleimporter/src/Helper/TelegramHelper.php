<?php

namespace PlgSystemTgarticleimporter\Helper;

use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Factory;

class TelegramHelper
{
    private $botToken;
    private $channelId;

    public function __construct($botToken, $channelId)
    {
        $this->botToken = $botToken;
        $this->channelId = $channelId;
    }

    public function getLatestPosts($limit = 5)
    {
        $this->log('Getting posts from channel');

        $url = "https://api.telegram.org/bot{$this->botToken}/getUpdates?offset=0&limit={$limit}";
        $response = HttpFactory::getHttp()->get($url);

        if ($response->code !== 200) {
            $this->log('Failed to fetch updates from Telegram API');
            return [];
        }

        $data = json_decode($response->body, true);

        if (!isset($data['ok']) || !$data['ok']) {
            $this->log('Telegram API returned error: ' . ($data['description'] ?? 'Unknown error'));
            return [];
        }

        $posts = [];
        foreach ($data['result'] as $update) {
            $message = $update['message'] ?? $update['channel_post'] ?? null;

            if (!$message) {
                continue;
            }

            // Пропускаем команды бота
            if (isset($message['text']) && strpos($message['text'], '/') === 0) {
                $this->log('Skipping bot command: ' . $message['text']);
                continue;
            }

            $text = $message['text'] ?? '';
            $photo = $message['photo'][0]['file_id'] ?? null;

            $imageUrl = $photo ? $this->getPhotoUrl($photo) : null;

            $posts[] = [
                'id'         => $message['message_id'],
                'message_id' => $message['message_id'],
                'channel_id' => $message['chat']['id'] ?? null,
                'title'      => substr(strip_tags($text), 0, 80),
                'content'    => $this->formatText($text),
                'image'      => $imageUrl,
            ];
        }

        $this->log('Found ' . count($posts) . ' posts');
        return $posts;
    }

    private function getPhotoUrl($fileId)
    {
        $url = "https://api.telegram.org/bot{$this->botToken}/getFile?file_id={$fileId}";
        $response = HttpFactory::getHttp()->get($url);
        $data = json_decode($response->body, true);

        if (isset($data['result']['file_path'])) {
            return "https://api.telegram.org/file/bot{$this->botToken}/{$data['result']['file_path']}";
        }

        return null;
    }

    public function downloadImage($url)
    {
        try {
            $this->log('Downloading image: ' . $url);

            $response = HttpFactory::getHttp()->get($url);

            if ($response->code !== 200) {
                $this->log('Failed to download image: HTTP ' . $response->code);
                return null;
            }

            $imageData = $response->body;
            $fileName = 'images/tgimport/' . uniqid() . '.jpg';
            $filePath = JPATH_ROOT . '/' . $fileName;

            // Создаём папку, если её нет
            $dir = dirname($filePath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            // Сохраняем изображение с проверкой
            if (file_put_contents($filePath, $imageData)) {
                $this->log('Image saved: ' . $fileName);
                return $fileName;
            } else {
                $this->log('Failed to save image to: ' . $filePath);
            }
        } catch (Exception $e) {
            $this->log('Exception during image download: ' . $e->getMessage());
        }

        return null;
    }

    private function log($message)
    {
        $log = Factory::getApplication()->getLogger();
        $log->info('[TelegramHelper] ' . $message, ['category' => 'tgimporter']);
    }

    private function formatText($text)
    {
        // Заменяем Telegram-форматирование на HTML
        $text = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        // Пример: можно добавить обработку **жирного** и _курсива_
        // $text = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $text);
        // $text = preg_replace('/_(.*?)_/', '<em>$1</em>', $text);
        return $text;
    }
}