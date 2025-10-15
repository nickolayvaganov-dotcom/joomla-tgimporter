<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Log\Log;
use Joomla\Registry\Registry;

class TelegramImporterDSTelegramHelper
{
    protected $apiId;
    protected $apiHash;
    protected $sessionPath;

    public function __construct()
    {
        $params = $this->getParams();
        $this->apiId = $params->get('api_id');
        $this->apiHash = $params->get('api_hash');
        $this->sessionPath = JPATH_ADMINISTRATOR . '/components/com_telegramimporterds/sessions';
        
        if (!is_dir($this->sessionPath)) {
            mkdir($this->sessionPath, 0755, true);
        }
    }

    public function getClient()
    {
        if (!class_exists('\\danog\\MadelineProto\\API')) {
            throw new RuntimeException('MadelineProto library not found. Please install via Composer.');
        }

        $sessionFile = $this->sessionPath . '/session.madeline';
        
        $settings = [
            'app_info' => [
                'api_id' => $this->apiId,
                'api_hash' => $this->apiHash,
            ],
            'logger' => [
                'logger_level' => 4,
                'logger' => new TelegramLogger(),
            ],
        ];

        return new \danog\MadelineProto\API($sessionFile, $settings);
    }

    public function getChannelMessages(string $channel, int $limit = 100, int $offset = 0): array
    {
        try {
            $madelineProto = $this->getClient();
            
            $channelInfo = $madelineProto->getPwrChat($channel);
            
            $messages = $madelineProto->messages->getHistory([
                'peer' => $channel,
                'limit' => $limit,
                'offset_id' => $offset,
                'add_offset' => 0,
            ]);

            return [
                'channel_info' => $channelInfo,
                'messages' => $messages['messages'] ?? []
            ];

        } catch (Exception $e) {
            Log::add('Telegram API Error: ' . $e->getMessage(), Log::ERROR, 'com_telegramimporterds');
            throw new RuntimeException('Ошибка получения данных из Telegram: ' . $e->getMessage());
        }
    }

    public function validateCredentials(): bool
    {
        if (empty($this->apiId) || empty($this->apiHash)) {
            throw new RuntimeException('API ID и API Hash не настроены');
        }

        try {
            $madelineProto = $this->getClient();
            $me = $madelineProto->getSelf();
            return !empty($me);
        } catch (Exception $e) {
            throw new RuntimeException('Ошибка валидации учетных данных: ' . $e->getMessage());
        }
    }

    protected function getParams(): Registry
    {
        return ComponentHelper::getParams('com_telegramimporterds');
    }
}

class TelegramLogger
{
    public function __construct(protected int $level = 4) {}

    public function logger($level, string $message, string $file = ''): void
    {
        if ($level <= $this->level) {
            Log::add("Telegram [$level]: $message", Log::INFO, 'com_telegramimporterds');
        }
    }
}