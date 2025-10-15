<?php
namespace TgArticleImporter\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Filter\InputFilter;

class ContentProcessor
{
    public function processContent($content)
    {
        // Очистка контента
        $filter = InputFilter::getInstance();
        $cleanedContent = $filter->clean($content, 'html');
        
        // Дополнительная обработка (форматирование, ссылки и т.д.)
        $processedContent = $this->formatContent($cleanedContent);
        
        return $processedContent;
    }
    
    private function formatContent($content)
    {
        // Преобразование Markdown-like синтаксиса Telegram в HTML
        $content = $this->convertTelegramFormatting($content);
        
        // Обработка ссылок
        $content = $this->processLinks($content);
        
        return $content;
    }
    
    private function convertTelegramFormatting($content)
    {
        // **жирный** → <strong>жирный</strong>
        $content = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $content);
        
        // *курсив* → <em>курсив</em>
        $content = preg_replace('/\*(.*?)\*/', '<em>$1</em>', $content);
        
        return $content;
    }
    
    private function processLinks($content)
    {
        // Автоматическое преобразование URL в ссылки
        $content = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<a href="$1" target="_blank">$1</a>',
            $content
        );
        
        return $content;
    }
}