<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\FormModel;
use Joomla\CMS\Factory;

class TelegramImporterDSModelConfig extends FormModel
{
    public function getForm($data = array(), $loadData = true)
    {
        $form = $this->loadForm(
            'com_telegramimporterds.config',
            'config',
            array('control' => 'jform', 'load_data' => $loadData)
        );

        if (empty($form)) {
            return false;
        }

        return $form;
    }

    protected function loadFormData()
    {
        $component = JComponentHelper::getComponent('com_telegramimporterds');
        return $component->params;
    }

    public function validateCredentials($apiId, $apiHash)
    {
        try {
            $helper = new TelegramImporterDSTelegramHelper();
            return $helper->validateCredentials();
        } catch (Exception $e) {
            $this->setError($e->getMessage());
            return false;
        }
    }
}