<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;

class PlgSystemTgarticleimporterInstallerScript
{
    public function preflight($type, $parent)
    {
        // Проверяем совместимость с Joomla
        if (version_compare(JVERSION, '4.0.0', '<')) {
            throw new RuntimeException('This plugin requires Joomla 4.0 or later.');
        }
        
        Factory::getApplication()->enqueueMessage('Preparing to install Telegram Article Importer...', 'message');
        return true;
    }
    
    public function install($parent)
    {
        Factory::getApplication()->enqueueMessage('Telegram Article Importer installed successfully', 'message');
        return true;
    }
    
    public function uninstall($parent)
    {
        Factory::getApplication()->enqueueMessage('Telegram Article Importer uninstalled', 'message');
        return true;
    }
    
    public function update($parent)
    {
        Factory::getApplication()->enqueueMessage('Telegram Article Importer updated successfully', 'message');
        return true;
    }
    
    public function postflight($type, $parent)
    {
        if ($type === 'install' || $type === 'update') {
            // Активируем плагин после установки/обновления
            $this->enablePlugin();
            
            Factory::getApplication()->enqueueMessage(
                'Telegram Article Importer has been ' . $type . 'ed successfully. Please configure the plugin in System → Plugins.',
                'message'
            );
        }
        
        return true;
    }
    
    private function enablePlugin()
    {
        try {
            $db = Factory::getDbo();
            
            // Проверяем, существует ли уже запись плагина
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('tgarticleimporter'));
            
            $db->setQuery($query);
            $exists = (int) $db->loadResult();
            
            if ($exists) {
                // Активируем существующий плагин
                $query = $db->getQuery(true)
                    ->update($db->quoteName('#__extensions'))
                    ->set($db->quoteName('enabled') . ' = 1')
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('tgarticleimporter'));
                
                $db->setQuery($query);
                $db->execute();
                
                Factory::getApplication()->enqueueMessage('Plugin activated successfully.', 'message');
            } else {
                Factory::getApplication()->enqueueMessage(
                    'Plugin record not found. Please enable it manually in System → Plugins.',
                    'warning'
                );
            }
            
        } catch (Exception $e) {
            Factory::getApplication()->enqueueMessage(
                'Could not enable plugin automatically: ' . $e->getMessage() . '. Please enable it manually in System → Plugins.',
                'warning'
            );
        }
    }
}