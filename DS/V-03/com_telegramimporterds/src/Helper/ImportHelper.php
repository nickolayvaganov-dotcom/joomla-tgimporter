<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Content;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Filter\InputFilter;

class TelegramImporterDSImportHelper
{
    public function importMessageAsArticle($message, $categoryId = 2, $userId = null)
    {
        if (empty($userId)) {
            $userId = Factory::getUser()->id;
        }

        $contentTable = new Content(Factory::getDbo());

        // Подготовка данных статьи
        $articleData = [
            'catid' => $categoryId,
            'created_by' => $userId,
            'title' => $this->generateTitle($message),
            'introtext' => $this->prepareContent($message),
            'fulltext' => '',
            'state' => 1,
            'language' => '*',
            'publish_up' => Factory::getDate()->toSql(),
            'created' => Factory::getDate()->toSql(),
            'modified' => Factory::getDate()->toSql(),
        ];

        // Обработка медиа-вложений
        if (isset($message['media'])) {
            $mediaContent = $this->processMedia($message['media']);
            $articleData['introtext'] .= $mediaContent;
        }

        if (!$contentTable->bind($articleData)) {
            throw new Exception('Ошибка привязки данных статьи: ' . $contentTable->getError());
        }

        if (!$contentTable->check()) {
            throw new Exception('Ошибка проверки данных статьи: ' . $contentTable->getError());
        }

        if (!$contentTable->store()) {
            throw new Exception('Ошибка сохранения статьи: ' . $contentTable->getError());
        }

        return $contentTable->id;
    }

    protected function generateTitle($message)
    {
        $text = $message['message'] ?? '';
        $date = date('Y-m-d H:i:s', $message['date'] ?? time());
        
        // Создаем заголовок из первых 50 символов текста или используем дату
        if (!empty($text)) {
            $title = substr(strip_tags($text), 0, 50);
            if (strlen($text) > 50) {
                $title .= '...';
            }
        } else {
            $title = 'Сообщение от ' . $date;
        }
        
        return $title;
    }

    protected function prepareContent($message)
    {
        $text = $message['message'] ?? '';
        
        // Очистка и форматирование текста
        $filter = InputFilter::getInstance();
        $text = $filter->clean($text, 'html');
        
        // Сохранение форматирования
        $text = nl2br($text);
        
        return $text;
    }

    protected function processMedia($media)
    {
        $content = '';
        
        switch ($media['_']) {
            case 'messageMediaPhoto':
                $content .= '<p><img src="' . $this->downloadMedia($media) . '" class="img-fluid" alt=""></p>';
                break;
                
            case 'messageMediaDocument':
                if (isset($media['document']['mime_type']) && strpos($media['document']['mime_type'], 'image') !== false) {
                    $content .= '<p><img src="' . $this->downloadMedia($media) . '" class="img-fluid" alt=""></p>';
                }
                break;
        }
        
        return $content;
    }

    protected function downloadMedia($media)
    {
        // Здесь должна быть реализация загрузки медиа-файлов
        // Временно возвращаем заглушку
        return '#';