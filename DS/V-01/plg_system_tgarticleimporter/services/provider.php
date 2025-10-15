<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use TgArticleImporter\Service\Provider;

// Регистрируем сервис-провайдер
Factory::getContainer()->registerServiceProvider(new Provider());