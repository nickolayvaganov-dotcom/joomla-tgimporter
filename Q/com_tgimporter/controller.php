<?php
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

class TgimporterController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        // По умолчанию показываем настройки
        $view = $this->input->getCmd('view', 'config');
        $this->input->set('view', $view);

        parent::display($cachable, $urlparams);
    }
}