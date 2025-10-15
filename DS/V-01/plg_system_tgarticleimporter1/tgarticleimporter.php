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

        // Add fields only to com_content article form
        if ($form->getName() === 'com_content.article') {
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

        $task = $this->app->input->getCmd('task', '');
        $url = $this->app->input->getString('url', '');

        try {
            switch ($task) {
                case 'import':
                    return $this->importFromTelegram($url);
                
                case 'test':
                    return $this->testConnection();
                
                default:
                    return json_encode([
                        'success' => false,
                        'message' => 'Unknown task'
                    ]);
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
        if (strpos($url, 't.me') === false) {
            throw new Exception('Not a Telegram URL');
        }

        // Sample data for demonstration
        $sampleData = [
            'title' => 'Article from Telegram: ' . date('Y-m-d H:i:s'),
            'content' => '<p>This content was imported from Telegram.</p><p>URL: ' . htmlspecialchars($url) . '</p>',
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
        
        if (empty($botToken)) {
            return json_encode([
                'success' => false,
                'message' => 'Bot token not configured'
            ]);
        }

        // Simple validation of token format
        $isValidFormat = preg_match('/^\d+:[A-Za-z0-9_-]+$/', $botToken);
        
        return json_encode([
            'success' => (bool)$isValidFormat,
            'message' => $isValidFormat ? 
                'Bot token format is valid' : 
                'Invalid bot token format'
        ]);
    }

    /**
     * onAfterInitialise event
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onAfterInitialise()
    {
        // Load JavaScript only in admin
        if ($this->app->isClient('administrator')) {
            $this->loadAdminJS();
        }
    }

    /**
     * Load admin JavaScript
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function loadAdminJS()
    {
        $document = Factory::getDocument();
        
        if ($document->getType() !== 'html') {
            return;
        }

        $js = <<<JS
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Joomla === 'undefined') {
        return;
    }
    
    window.tgArticleImporter = {
        importFromTelegram: function() {
            const urlField = document.getElementById('jform_tgarticleimporter_telegram_url');
            const url = urlField ? urlField.value : '';
            
            if (!url) {
                alert('Please enter Telegram URL');
                return;
            }
            
            this.sendRequest('import', url);
        },
        
        testConnection: function() {
            this.sendRequest('test', '');
        },
        
        sendRequest: function(task, url) {
            const token = Joomla.getOptions('csrf.token');
            
            Joomla.request({
                url: 'index.php?option=com_ajax&plugin=tgarticleimporter&group=system&format=json&task=' + task + '&url=' + encodeURIComponent(url) + '&' + token + '=1',
                method: 'GET',
                onSuccess: function(response, xhr) {
                    try {
                        const data = JSON.parse(response);
                        if (data.success) {
                            alert(data.message);
                            if (task === 'import' && data.data) {
                                window.tgArticleImporter.fillArticleFields(data.data);
                            }
                        } else {
                            alert('Error: ' + data.message);
                        }
                    } catch (e) {
                        alert('Error parsing response');
                    }
                },
                onError: function(xhr) {
                    alert('Request failed: ' + xhr.statusText);
                }
            });
        },
        
        fillArticleFields: function(data) {
            // Fill title field
            const titleField = document.getElementById('jform_title');
            if (titleField && data.title) {
                titleField.value = data.title;
            }
            
            // Fill content field
            const contentField = document.getElementById('jform_articletext');
            if (contentField && data.content) {
                if (typeof Joomla !== 'undefined' && Joomla.editors && Joomla.editors.instances['jform_articletext']) {
                    Joomla.editors.instances['jform_articletext'].setValue(data.content);
                } else {
                    contentField.value = data.content;
                }
            }
        }
    };
});
JS;

        $document->addScriptDeclaration($js);
    }
}