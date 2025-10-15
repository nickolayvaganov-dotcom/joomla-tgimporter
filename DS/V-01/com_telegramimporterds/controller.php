<?php
defined('_JEXEC') or die;

use Joomla\Component\Telegramimporterds\Administrator\Controller\DisplayController;

$controller = new DisplayController;
$controller->execute(Factory::getApplication()->input->get('task'));
$controller->redirect();