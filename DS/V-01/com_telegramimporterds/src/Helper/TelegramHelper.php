<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Http\Http;
use Joomla\CMS\Factory;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class TelegramHelper
{
    private $botToken;
    private $http;

    public function __construct($botToken)
    {
        $this->botToken = $botToken;
        $this->http = new Http();
    }

    public function testConnection($channelId = null)
    {
        $url = "https://api.telegram.org/bot{$this->botToken}/getMe";

        try {
            $response = $this->http->get($url);

            if ($response->code !== 200) {
                return [
                    'success' => false,
                    'error' => 'HTTP Error: ' . $response->code
                ];
            }

            $data = json_decode($response->body, true);

            if (!$data['ok']) {
                return [
                    'success' => false,
                    'error' => $data['description'] ?? 'Unknown error'
                ];
            }

            $result = [
                'success' => true,
                'bot_name' => $data['result']['first_name'],
                'bot_username' => $data['result']['username']
            ];

            if ($channelId) {
                $channelTest = $this->testChannelAccess($channelId);
                if (!$channelTest['success']) {
                    return $channelTest;
                }
                $result['channel'] = $channelTest;
            }

            LogHelper::logDebug("Telegram connection test successful", $result);

            return $result;

        } catch (\Exception $e) {
            LogHelper::logError("Telegram connection test failed", [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function testChannelAccess($channelId)
    {
        $url = "https://api.telegram.org/bot{$this->botToken}/getChat?chat_id=" . urlencode($channelId);

        try {
            $response = $this->http->get($url);

            if ($response->code !== 200) {
                return [
                    'success' => false,
                    'error' => 'HTTP Error: ' . $response->code
                ];
            }

            $data = json_decode($response->body, true);

            if (!$data['ok']) {
                return [
                    'success' => false,
                    'error' => $data['description'] ?? 'Unknown error'
                ];
            }

            $result = [
                'success' => true,
                'channel_title' => $data['result']['title'] ?? $data['result']['username'] ?? 'Unknown',
                'channel_type' => $data['result']['type'] ?? 'unknown'
            ];

            LogHelper::logDebug("Channel access test successful", $result);

            return $result;

        } catch (\Exception $e) {
            LogHelper::logError("Channel access test failed", [
                'channel_id' => $channelId,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function getChannelPosts($channelId, $limit = 10)
    {
        $url = "https://api.telegram.org/bot{$this->botToken}/getUpdates";

        try {
            $response = $this->http->get($url);

            if ($response->code !== 200) {
                throw new \Exception('HTTP Error: ' . $response->code);
            }

            $data = json_decode($response->body, true);

            if (!$data['ok']) {
                throw new \Exception($data['description'] ?? 'Unknown error');
            }

            $posts = $this->processUpdates($data['result'] ?? [], $channelId, $limit);

            LogHelper::logDebug("Fetched posts from channel", [
                'channel_id' => $channelId,
                'posts_count' => count($posts),
                'limit' => $limit
            ]);

            return $posts;

        } catch (\Exception $e) {
            LogHelper::logError("Failed to fetch posts from channel", [
                'channel_id' => $channelId,
                'error' => $e->getMessage()
            ]);

            throw new \Exception('Failed to fetch posts: ' . $e->getMessage());
        }
    }

    private function processUpdates($updates, $channelId, $limit)
    {
        $posts = [];

        foreach ($updates as $update) {
            if (isset($update['channel_post'])) {
                $post = $update['channel_post'];

                $postChannelId = $post['chat']['username'] ?? $post['chat']['id'];
                if ($postChannelId != $channelId) {
                    continue;
                }

                $processedPost = $this->processPost($post);
                if ($processedPost) {
                    $posts[] = $processedPost;
                }

                if (count($posts) >= $limit) {
                    break;
                }
            }
        }

        usort($posts, function($a, $b) {
            return $a['id'] - $b['id'];
        });

        return $posts;
    }

    private function processPost($post)
    {
        $postId = $post['message_id'] ?? 0;
        $message = $post['text'] ?? $post['caption'] ?? '';

        if ($this->isServiceMessage($message)) {
            return null;
        }

        $processed = [
            'id' => $postId,
            'message' => $message,
            'date' => date('Y-m-d H:i:s', $post['date'] ?? time()),
            'media' => []
        ];

        if (!empty($post['photo'])) {
            $largestPhoto = end($post['photo']);
            $fileUrl = $this->getFileUrl($largestPhoto['file_id']);

            if ($fileUrl) {
                $processed['media'][] = [
                    'type' => 'photo',
                    'url' => $fileUrl,
                    'width' => $largestPhoto['width'] ?? 0,
                    'height' => $largestPhoto['height'] ?? 0
                ];
            }
        }

        if (!empty($post['video'])) {
            $video = $post['video'];
            $fileUrl = $this->getFileUrl($video['file_id']);

            if ($fileUrl) {
                $processed['media'][] = [
                    'type' => 'video',
                    'url' => $fileUrl,
                    'duration' => $video['duration'] ?? 0,
                    'mime_type' => $video['mime_type'] ?? 'video/mp4'
                ];
            }
        }

        if (!empty($post['document'])) {
            $document = $post['document'];
            $mimeType = $document['mime_type'] ?? '';

            if (strpos($mimeType, 'image/') === 0) {
                $fileUrl = $this->getFileUrl($document['file_id']);
                if ($fileUrl) {
                    $processed['media'][] = [
                        'type' => 'document',
                        'url' => $fileUrl,
                        'mime_type' => $mimeType,
                        'file_name' => $document['file_name'] ?? 'image'
                    ];
                }
            }
        }

        return $processed;
    }

    private function getFileUrl($fileId)
    {
        $url = "https://api.telegram.org/bot{$this->botToken}/getFile?file_id={$fileId}";

        try {
            $response = $this->http->get($url);

            if ($response->code !== 200) {
                return null;
            }

            $data = json_decode($response->body, true);

            if (!$data['ok']) {
                return null;
            }

            $filePath = $data['result']['file_path'] ?? '';
            if (empty($filePath)) {
                return null;
            }

            return "https://api.telegram.org/file/bot{$this->botToken}/{$filePath}";

        } catch (\Exception $e) {
            LogHelper::logDebug("Failed to get file URL", [
                'file_id' => $fileId,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function isServiceMessage($message)
    {
        $servicePatterns = [
            '/^\/(start|help|settings|about)/i',
            '/^channel created$/i',
            '/^channel photo updated$/i',
            '/^pinned message$/i',
            '/^group created$/i',
            '/^\/newfeature/i'
        ];

        foreach ($servicePatterns as $pattern) {
            if (preg_match($pattern, trim($message))) {
                return true;
            }
        }

        return false;
    }
}