<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Component\Telegramimporterds\Administrator\Helper\TelegramHelper;
use Joomla\Component\Telegramimporterds\Administrator\Helper\LogHelper;

class ImportController extends AdminController
{
    public function preview()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $channelId = $this->input->getString('channel_id');
        $limit = $this->input->getInt('limit', 10);

        try {
            $params = ComponentHelper::getParams('com_telegramimporterds');
            $botToken = $params->get('bot_token');

            if (empty($botToken)) {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_ERROR_BOT_TOKEN_EMPTY'));
            }

            $telegramHelper = new TelegramHelper($botToken);
            $posts = $telegramHelper->getChannelPosts($channelId, $limit);

            $previewData = [];
            foreach ($posts as $post) {
                $previewData[] = [
                    'id' => $post['id'],
                    'message' => $post['message'] ?? '',
                    'media_count' => count($post['media'] ?? []),
                    'date' => $post['date'] ?? '',
                    'is_imported' => $this->isPostImported($post['id'], $channelId),
                    'is_service' => $this->isServiceMessage($post['message'] ?? '')
                ];
            }

            LogHelper::logDebug("Preview generated for channel {$channelId}", [
                'posts_count' => count($previewData),
                'limit' => $limit
            ]);

            echo json_encode([
                'success' => true,
                'posts' => $previewData
            ]);

        } catch (\Exception $e) {
            LogHelper::logError("Preview failed: " . $e->getMessage(), [
                'channel_id' => $channelId,
                'limit' => $limit
            ]);

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        $app->close();
    }

    public function importPosts()
    {
        Session::checkToken('request') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $channelId = $this->input->getString('channel_id');
        $postIds = $this->input->get('post_ids', [], 'array');
        $categoryId = $this->input->getInt('category_id');
        $authorId = $this->input->getInt('author_id', Factory::getUser()->id);

        try {
            $params = ComponentHelper::getParams('com_telegramimporterds');
            $botToken = $params->get('bot_token');

            if (empty($botToken)) {
                throw new \Exception(Text::_('COM_TELEGRAMIMPORTERDS_ERROR_BOT_TOKEN_EMPTY'));
            }

            $telegramHelper = new TelegramHelper($botToken);
            $importModel = $this->getModel('Import', 'Administrator');

            $results = $importModel->importSelectedPosts(
                $telegramHelper, 
                $channelId, 
                $postIds, 
                $categoryId, 
                $authorId, 
                $params
            );

            LogHelper::logImport($channelId, $postIds, $results);

            echo json_encode([
                'success' => true,
                'results' => $results
            ]);

        } catch (\Exception $e) {
            LogHelper::logError("Import failed: " . $e->getMessage(), [
                'channel_id' => $channelId,
                'post_ids' => $postIds
            ]);

            echo json_encode([
                'success' => false,
                'error' => $e->getMessage()
            ]);
        }

        $app->close();
    }

    public function resetCounter()
    {
        $this->checkToken();

        try {
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__tg_imported_posts'));
            $db->setQuery($query)->execute();

            LogHelper::logDebug("Import counter reset");

            Factory::getApplication()->enqueueMessage(
                Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_RESET_SUCCESS'), 
                'success'
            );

        } catch (\Exception $e) {
            LogHelper::logError("Reset counter failed: " . $e->getMessage());

            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_TELEGRAMIMPORTERDS_IMPORT_RESET_ERROR', $e->getMessage()), 
                'error'
            );
        }

        $this->setRedirect(Route::_('index.php?option=com_telegramimporterds&view=import', false));
    }

    private function isPostImported($postId, $channelId)
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__tg_imported_posts'))
            ->where($db->quoteName('post_id') . ' = ' . (int)$postId)
            ->where($db->quoteName('channel_id') . ' = ' . $db->quote($channelId));
        $db->setQuery($query);
        return (bool) $db->loadResult();
    }

    private function isServiceMessage($message)
    {
        $servicePatterns = [
            '/^\/(start|help|settings|about)/i',
            '/^channel created$/i',
            '/^channel photo updated$/i',
            '/^pinned message$/i',
            '/^group created$/i'
        ];

        foreach ($servicePatterns as $pattern) {
            if (preg_match($pattern, trim($message))) {
                return true;
            }
        }

        return false;
    }
}