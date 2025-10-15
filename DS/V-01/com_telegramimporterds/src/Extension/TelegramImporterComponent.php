<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;

class TelegramImporterComponent extends MVCComponent
{
    public function getParams()
    {
        return ComponentHelper::getParams('com_telegramimporterds');
    }

    public function testComponent()
    {
        $results = [
            'database' => $this->testDatabase(),
            'filesystem' => $this->testFilesystem(),
            'permissions' => $this->testPermissions(),
            'telegram_api' => $this->testTelegramApi()
        ];

        return $results;
    }

    private function testDatabase()
    {
        try {
            $db = Factory::getDbo();
            $tables = $db->getTableList();
            
            $requiredTables = ['#__tg_imported_posts', '#__tg_channels'];
            $missingTables = [];
            
            foreach ($requiredTables as $table) {
                $tableName = str_replace('#__', $db->getPrefix(), $table);
                if (!in_array($tableName, $tables)) {
                    $missingTables[] = $table;
                }
            }
            
            return [
                'status' => empty($missingTables),
                'message' => empty($missingTables) ? 'Все таблицы существуют' : 'Отсутствуют таблицы: ' . implode(', ', $missingTables)
            ];
            
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Ошибка базы данных: ' . $e->getMessage()
            ];
        }
    }

    private function testFilesystem()
    {
        $paths = [
            JPATH_ROOT . '/images/telegram_import',
            JPATH_ROOT . '/tmp/telegram_backups',
            JPATH_ADMINISTRATOR . '/logs'
        ];

        $results = [];
        foreach ($paths as $path) {
            if (!is_dir($path)) {
                if (!mkdir($path, 0755, true)) {
                    $results[] = "Не удалось создать директорию: $path";
                }
            }
            
            if (!is_writable($path)) {
                $results[] = "Нет прав на запись в: $path";
            }
        }

        return [
            'status' => empty($results),
            'message' => empty($results) ? 'Все директории доступны' : implode('; ', $results)
        ];
    }

    private function testPermissions()
    {
        $requiredFunctions = [
            'curl_init',
            'json_decode',
            'file_get_contents',
            'imagecreatefromjpeg'
        ];

        $missingFunctions = [];
        foreach ($requiredFunctions as $function) {
            if (!function_exists($function)) {
                $missingFunctions[] = $function;
            }
        }

        return [
            'status' => empty($missingFunctions),
            'message' => empty($missingFunctions) ? 'Все функции доступны' : 'Отсутствуют функции: ' . implode(', ', $missingFunctions)
        ];
    }

    private function testTelegramApi()
    {
        $params = $this->getParams();
        $botToken = $params->get('bot_token');
        
        if (empty($botToken)) {
            return [
                'status' => false,
                'message' => 'Bot Token не настроен'
            ];
        }

        try {
            $http = new \Joomla\CMS\Http\Http();
            $response = $http->get("https://api.telegram.org/bot{$botToken}/getMe");
            
            if ($response->code === 200) {
                $data = json_decode($response->body);
                return [
                    'status' => true,
                    'message' => "API доступен. Бот: {$data->result->first_name} (@{$data->result->username})"
                ];
            } else {
                return [
                    'status' => false,
                    'message' => "Ошибка API: {$response->code}"
                ];
            }
            
        } catch (\Exception $e) {
            return [
                'status' => false,
                'message' => 'Ошибка подключения: ' . $e->getMessage()
            ];
        }
    }
}