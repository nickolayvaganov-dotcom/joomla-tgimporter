<?php
namespace TgArticleImporter\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\Form;
use TgArticleImporter\Helper\TelegramApiHelper;
use TgArticleImporter\Helper\ContentProcessor;
use TgArticleImporter\Helper\MediaDownloader;

class TgArticleImporter extends CMSPlugin
{
    protected $autoloadLanguage = true;
    
    public function onAfterInitialise()
    {
        $app = Factory::getApplication();
        
        if (!$app->isClient('administrator')) {
            return;
        }
        
        // Настройка логирования
        $this->setupLogging();
    }
    
    private function setupLogging()
    {
        // Создаем папку logs если её нет
        $logPath = JPATH_ADMINISTRATOR . '/logs';
        if (!is_dir($logPath)) {
            mkdir($logPath, 0755, true);
        }
        
        $logFile = $logPath . '/plg_system_tgarticleimporter.log.php';
        
        if (!file_exists($logFile)) {
            $header = "<?php die('Direct Access Not Permitted'); ?>\n\n";
            file_put_contents($logFile, $header);
        }
    }
    
    public function onContentPrepareForm(Form $form, $data)
    {
        // Добавляем поле для импорта из Telegram в форму создания статьи
        if ($form->getName() === 'com_content.article') {
            // Создаем поле на лету вместо загрузки из файла
            $form->load('
                <form>
                    <fields name="tgarticleimporter">
                        <fieldset name="telegram_import" label="PLG_SYSTEM_TGARTICLEIMPORTER_TELEGRAM_IMPORT">
                            <field
                                name="telegram_url"
                                type="url"
                                label="PLG_SYSTEM_TGARTICLEIMPORTER_TELEGRAM_URL"
                                description="PLG_SYSTEM_TGARTICLEIMPORTER_TELEGRAM_URL_DESC"
                                size="50"
                            />
                            <field
                                name="import_button"
                                type="button"
                                label="PLG_SYSTEM_TGARTICLEIMPORTER_IMPORT_BUTTON"
                                class="btn btn-primary"
                                onclick="tgArticleImporter.importFromTelegram()"
                            />
                            <field
                                name="test_button"
                                type="button"
                                label="PLG_SYSTEM_TGARTICLEIMPORTER_TEST_BUTTON"
                                class="btn btn-secondary"
                                onclick="tgArticleImporter.testConnection()"
                            />
                        </fieldset>
                    </fields>
                </form>
            ');
        }
        
        return true;
    }
    
    public function onAjaxTgarticleimporter()
    {
        $app = Factory::getApplication();
        $input = $app->input;
        
        $task = $input->getCmd('task', '');
        $url = $input->getString('url', '');
        
        // Проверяем токен для безопасности
        if (!Factory::getSession()->checkToken('request')) {
            throw new \Exception(Text::_('JINVALID_TOKEN'));
        }
        
        try {
            switch ($task) {
                case 'import':
                    return $this->importFromTelegram($url);
                
                case 'test':
                    return $this->testConnection();
                
                default:
                    throw new \Exception(Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_ERROR_UNKNOWN_TASK'));
            }
        } catch (\Exception $e) {
            $this->logError($e->getMessage());
            return json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
    }
    
    private function importFromTelegram($url)
    {
        // Получаем хелперы из контейнера
        $container = Factory::getContainer();
        $telegramHelper = $container->get(TelegramApiHelper::class);
        $contentProcessor = $container->get(ContentProcessor::class);
        $mediaDownloader = $container->get(MediaDownloader::class);
        
        // Получаем данные из Telegram
        $postData = $telegramHelper->getPostData($url);
        
        if (!$postData) {
            throw new \Exception(Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_ERROR_NO_DATA'));
        }
        
        // Обрабатываем контент
        $processedContent = $contentProcessor->processContent($postData['content']);
        
        // Загружаем медиафайлы если включено в настройках
        $mediaFiles = [];
        if ($this->params->get('download_media', 1) && !empty($postData['media'])) {
            $mediaFiles = $mediaDownloader->downloadMedia($postData['media']);
        }
        
        return json_encode([
            'success' => true,
            'data' => [
                'title' => $postData['title'],
                'content' => $processedContent,
                'media' => $mediaFiles,
                'auto_publish' => $this->params->get('auto_publish', 0)
            ]
        ]);
    }
    
    private function testConnection()
    {
        $telegramHelper = Factory::getContainer()->get(TelegramApiHelper::class);
        $isConnected = $telegramHelper->testConnection();
        
        return json_encode([
            'success' => $isConnected,
            'message' => $isConnected ? 
                Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_TEST_SUCCESS') :
                Text::_('PLG_SYSTEM_TGARTICLEIMPORTER_TEST_FAILED')
        ]);
    }
    
    private function logError($message)
    {
        // Используем стандартную систему логирования Joomla
        Factory::getApplication()->enqueueMessage($message, 'error');
        
        // Дополнительное логирование в файл
        $logEntry = new \JLogEntry(
            $message,
            \JLog::ERROR,
            'plg_system_tgarticleimporter'
        );
        \JLog::add($logEntry);
    }
}