<?php
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * System plugin for enhancing Telegram imported articles
 *
 * @since  1.0.0
 */
class PlgSystemTgarticleimporter extends CMSPlugin
{
    /**
     * Load the language file on instantiation
     *
     * @var    boolean
     * @since  1.0.0
     */
    protected $autoloadLanguage = true;

    /**
     * Application object
     *
     * @var    \Joomla\CMS\Application\CMSApplication
     * @since  1.0.0
     */
    protected $app;

    /**
     * Database object
     *
     * @var    \Joomla\Database\DatabaseDriver
     * @since  1.0.0
     */
    protected $db;

    /**
     * Constructor
     *
     * @param   object  &$subject  The object to observe
     * @param   array   $config    An optional associative array of configuration settings.
     *
     * @since   1.0.0
     */
    public function __construct(&$subject, $config = array())
    {
        parent::__construct($subject, $config);
    }

    /**
     * This event is triggered after the framework has loaded and the application initialise method has been called.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onAfterInitialise()
    {
        // Plugin logic can be added here if needed
    }

    /**
     * This is the first stage in preparing content for output and is the most common point for content orientated plugins to do their work.
     *
     * @param   string   $context  The context of the content being passed to the plugin.
     * @param   object   &$article The article object.  Note $article->text is also available
     * @param   mixed    &$params  The article params
     * @param   integer  $page     The 'page' number
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onContentPrepare($context, &$article, &$params, $page = 0)
    {
        // Don't run this plugin when the content is being indexed
        if ($context === 'com_finder.indexer') {
            return;
        }

        // Check for valid context and article object
        if (!is_object($article)) {
            return;
        }

        // Check if we have text property (for com_content)
        if (!property_exists($article, 'text')) {
            // For some components, the content might be in different properties
            if (property_exists($article, 'introtext') && property_exists($article, 'fulltext')) {
                $article->text = $article->introtext . $article->fulltext;
            } else {
                return;
            }
        }

        // Auto-convert Telegram formatting if enabled
        if ($this->params->get('auto_convert', 1)) {
            $article->text = $this->convertTelegramFormatting($article->text);
        }

        // Add Telegram styles
        $this->addTelegramStyles();
    }

    /**
     * The content should be displayed after the content has been prepared and before it's displayed.
     *
     * @param   string   $context  The context of the content being passed to the plugin.
     * @param   object   &$article The article object
     * @param   mixed    &$params  The article params
     * @param   integer  $page     The 'page' number
     *
     * @return  string
     *
     * @since   1.0.0
     */
    public function onContentAfterDisplay($context, &$article, &$params, $page = 0)
    {
        // Only process com_content articles
        if (strpos($context, 'com_content') === false) {
            return '';
        }

        // Show Telegram source if enabled and available
        if ($this->params->get('show_telegram_source', 1)) {
            return $this->displayTelegramSource($article);
        }

        return '';
    }

    /**
     * Convert Telegram formatting to HTML
     *
     * @param   string  $text  The text to convert
     *
     * @return  string  The converted text
     *
     * @since   1.0.0
     */
    protected function convertTelegramFormatting($text)
    {
        if (empty($text)) {
            return $text;
        }

        // Array of patterns and replacements
        $replacements = [
            // Bold: **text** or __text__
            '/\*\*(.*?)\*\*/s' => '<strong>$1</strong>',
            '/__(.*?)__/s' => '<strong>$1</strong>',
            
            // Italic: *text* or _text_
            '/\*(.*?)\*/s' => '<em>$1</em>',
            '/_(.*?)_/s' => '<em>$1</em>',
            
            // Inline code: `text`
            '/`(.*?)`/s' => '<code>$1</code>',
            
            // Preformatted text: ```text```
            '/```(.*?)```/s' => '<pre>$1</pre>',
            
            // Links: [text](url)
            '/\[([^\]]+)\]\(([^)]+)\)/s' => '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>'
        ];

        foreach ($replacements as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text);
        }

        return $text;
    }

    /**
     * Display Telegram source information
     *
     * @param   object  $article  The article object
     *
     * @return  string  HTML to display
     *
     * @since   1.0.0
     */
    protected function displayTelegramSource($article)
    {
        // Check if article has metadata
        if (!isset($article->metadata) || empty($article->metadata)) {
            return '';
        }

        try {
            $metadata = json_decode($article->metadata);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return '';
            }

            if (!isset($metadata->telegram_source)) {
                return '';
            }

            $source = $metadata->telegram_source;
            
            $channel = isset($source->channel) ? htmlspecialchars($source->channel, ENT_QUOTES, 'UTF-8') : 'unknown';
            $messageId = isset($source->message_id) ? htmlspecialchars($source->message_id, ENT_QUOTES, 'UTF-8') : '0';
            $date = isset($source->date) ? htmlspecialchars($source->date, ENT_QUOTES, 'UTF-8') : 'unknown';

            return '<div class="telegram-source">'
                . '<span class="tg-badge">' . Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_TELEGRAM') . '</span>'
                . '<small>' . Text::sprintf('PLG_SYSTEM_TGARTICLEIMPORTER_SOURCE_INFO', $channel, $messageId, $date) . '</small>'
                . '</div>';

        } catch (Exception $e) {
            // Silent fail if there's any error processing metadata
            return '';
        }
    }

    /**
     * Add Telegram-specific CSS styles
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function addTelegramStyles()
    {
        static $stylesAdded = false;

        if ($stylesAdded) {
            return;
        }

        $css = '
        <style>
            .telegram-source {
                background: #f8f9fa;
                border: 1px solid #e9ecef;
                border-radius: 4px;
                padding: 8px 12px;
                margin: 15px 0;
                font-size: 0.85em;
                color: #6c757d;
            }
            .tg-badge {
                background: #0088cc;
                color: white;
                padding: 2px 6px;
                border-radius: 3px;
                font-size: 0.75em;
                font-weight: bold;
                margin-right: 8px;
            }
            .telegram-imported {
                border-left: 3px solid #0088cc;
                padding-left: 12px;
                margin: 10px 0;
            }
        </style>';

        try {
            $doc = Factory::getApplication()->getDocument();
            if ($doc instanceof \Joomla\CMS\Document\HtmlDocument) {
                $doc->addCustomTag($css);
            }
        } catch (Exception $e) {
            // Silent fail if we can't add styles
        }

        $stylesAdded = true;
    }

    /**
     * Content before save event
     *
     * @param   string   $context  The context of the content being passed to the plugin.
     * @param   object   $article  The article object
     * @param   boolean  $isNew    If the content is just about to be created.
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public function onContentBeforeSave($context, $article, $isNew)
    {
        // Only process com_content articles
        if (strpos($context, 'com_content.article') === false) {
            return true;
        }

        // Auto-convert Telegram formatting on save if enabled
        if ($this->params->get('auto_convert', 1)) {
            $this->processArticleContent($article);
        }

        return true;
    }

    /**
     * Process article content for Telegram formatting
     *
     * @param   object  $article  The article object
     *
     * @return  void
     *
     * @since   1.0.0
     */
    protected function processArticleContent(&$article)
    {
        if (isset($article->introtext)) {
            $article->introtext = $this->convertTelegramFormatting($article->introtext);
        }
        
        if (isset($article->fulltext)) {
            $article->fulltext = $this->convertTelegramFormatting($article->fulltext);
        }
    }
}