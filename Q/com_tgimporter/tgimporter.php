<?php
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

// Получаем контроллер по умолчанию
$controller = BaseController::getInstance('Tgimporter');
$controller->execute(Factory::getApplication()->input->get('task', 'display'));
$controller->redirect();