<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\Factory;

class TelegramImporterDSModelImport extends BaseModel
{
    public function importFromTelegram($channel, $limit = 10)
    {
        if (empty($channel)) {
            throw new Exception('Канал не указан');
        }

        $helper = new TelegramImporterDSTelegramHelper();
        $importHelper = new TelegramImporterDSImportHelper();
        
        $result = $helper->getChannelMessages($channel, $limit);
        $messages = $result['messages'];
        
        $imported = 0;
        $total = count($messages);

        foreach ($messages as $message) {
            if ($this->shouldImportMessage($message)) {
                try {
                    $importHelper->importMessageAsArticle($message);
                    $imported++;
                } catch (Exception $e) {
                    TelegramImporterDSLogHelper::logError(
                        'Ошибка импорта сообщения',
                        ['message_id' => $message['id'], 'error' => $e->getMessage()]
                    );
                }
            }
        }

        // Создаем запись в архиве
        $archiveHelper = new TelegramImporterDSArchiveHelper();
        $archiveHelper->createArchiveRecord($channel, $imported, $total);

        TelegramImporterDSLogHelper::logImport($channel, $imported, $total);

        return [
            'imported' => $imported,
            'total' => $total,
            'channel_info' => $result['channel_info']
        ];
    }

    public function previewChannel($channel, $limit = 5)
    {
        if (empty($channel)) {
            throw new Exception('Канал не указан');
        }

        $helper = new TelegramImporterDSTelegramHelper();
        $result = $helper->getChannelMessages($channel, $limit);
        
        $previewMessages = [];
        
        foreach ($result['messages'] as $message) {
            $previewMessages[] = [
                'id' => $message['id'],
                'text' => $this->extractMessageText($message),
                'date' => date('Y-m-d H:i:s', $message['date']),
                'media' => isset($message['media']) ? $message['media']['_'] : null
            ];
        }

        return $previewMessages;
    }

    protected function shouldImportMessage($message)
    {
        // Пропускаем пустые сообщения
        if (empty($message['message']) && !isset($message['media'])) {
            return false;
        }

        // Пропускаем служебные сообщения
        if (isset($message['action'])) {
            return false;
        }

        return true;
    }

    protected function extractMessageText($message)
    {
        $text = $message['message'] ?? '';
        
        if (empty($text) && isset($message['media'])) {
            $mediaType = $message['media']['_'];
            switch ($mediaType) {
                case 'messageMediaPhoto':
                    $text = '[Фото]';
                    break;
                case 'messageMediaDocument':
                    $text = '[Документ]';
                    break;
                default:
                    $text = '[Медиа]';
            }
        }

        return substr($text, 0, 200) . (strlen($text) > 200 ? '...' : '');
    }
}