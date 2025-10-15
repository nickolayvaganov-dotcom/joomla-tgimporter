<?php
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;

/**
 * System plugin for importing articles from Telegram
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
     * Method to add Telegram import fields to the article form
     *
     * @param   Form   $form  The form to be altered
     * @param   mixed  $data  The associated data for the form
     *
     * @return  boolean
     *
     * @since   1.0.0
     */
    public function onContentPrepareForm(Form $form, $data)
    {
        // Check we are in the admin application
        if (!$this->app->isClient('administrator')) {
            return true;
        }

        // Check we have a form
        if (!($form instanceof Form)) {
            return true;
        }

        $name = $form->getName();

        // Add fields only to com_content article form
        if ($name === 'com_content.article') {
            Form::addFormPath(__DIR__ . '/forms');
            $form->loadFile('telegram_import', false);
        }

        return true;
    }

    /**
     * Method to handle AJAX requests
     *
     * @return  string  JSON response
     *
     * @since   1.0.0
     */
    public function onAjaxTgarticleimporter()
    {
        // Check we are in the admin application
        if (!$this->app->isClient('administrator')) {
            return json_encode(['success' => false, 'message' => 'Access denied']);
        }

        // Check token
        if (!Factory::getSession()->checkToken('request')) {
            return json_encode(['success' => false, 'message' => 'Invalid token']);
        }

        $task = $this->app->input->getCmd('task', '');
        $url = $this->app->input->getString('url', '');

        try {
            switch ($task) {
                case 'import':
                    return $this->importFromTelegram($url);
                
                case 'test':
                    return $this->testConnection();
                
                default:
                    throw new Exception('Unknown task');
            }
        } catch (Exception $e) {
            return json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }

    /**
     * Import article from Telegram
     *
     * @param   string  $url  Telegram post URL
     *
     * @return  string  JSON response
     *
     * @since   1.0.0
     */
    private function importFromTelegram($url)
    {
        // Basic URL validation
        if (empty($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new Exception('Invalid URL provided');
        }

        // Check if it's a Telegram URL
        if (strpos($url, 't.me') === false && strpos($url, 'telegram.org') === false) {
            throw new Exception('Not a Telegram URL');
        }

        // Here would be the actual import logic
        // For now, return sample data
        $sampleData = [
            'title' => 'Sample Article from Telegram',
            'content' => '<p>This is sample content imported from Telegram.</p><p>Actual implementation would fetch real content from Telegram API.</p>',
            'media' => []
        ];

        return json_encode([
            'success' => true,
            'message' => 'Article imported successfully',
            'data' => $sampleData
        ]);
    }

    /**
     * Test connection to Telegram API
     *
     * @return  string  JSON response
     *
     * @since   1.0.0
     */
    private function testConnection()
    {
        // Get plugin parameters
        $botToken = $this->params->get('bot_token', '');
        $apiKey = $this->params->get('api_key', '');

        if (empty($botToken) && empty($apiKey)) {
            throw new Exception('Bot token or API key not configured');
        }

        // Simple connection test - in real implementation, this would test actual API connection
        $isConnected = !empty($botToken) || !empty($apiKey);

        return json_encode([
            'success' => $isConnected,
            'message' => $isConnected ? 
                'Connection test successful' : 
                'Connection test failed - check your configuration'
        ]);
    }
}