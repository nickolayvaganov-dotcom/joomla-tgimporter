<?php
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
// use Joomla\CMS\Factory; // Не нужен тут, если не используется напрямую

// --- Получение параметров из $this->params, установленной в view.html.php ---
$params = $this->params;
// --- Конец получения параметров ---

// --- Получение списка пользователей из $this->userOptions, установленного в view.html.php ---
$userOptions = $this->userOptions;
// --- Конец получения списка пользователей ---
?>

<div class="span10">
    <h2><?php echo Text::_('COM_TGIMPORTER_CONFIG_HEADER'); ?></h2>

    <form action="<?php echo Route::_('index.php?option=com_tgimporter'); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
        <div class="control-group">
            <div class="control-label">
                <label id="bot_token-lbl" for="bot_token"><?php echo Text::_('COM_TGIMPORTER_BOT_TOKEN_LABEL'); ?></label>
            </div>
            <div class="controls">
                <!-- Используем $params для получения значения -->
                <input type="text" name="params[bot_token]" id="bot_token" value="<?php echo $this->escape($params->get('bot_token')); ?>" class="required">
            </div>
        </div>

        <div class="control-group">
            <div class="control-label">
                <label id="channel_id-lbl" for="channel_id"><?php echo Text::_('COM_TGIMPORTER_CHANNEL_ID_LABEL'); ?></label>
            </div>
            <div class="controls">
                <!-- Используем $params для получения значения -->
                <input type="text" name="params[channel_id]" id="channel_id" value="<?php echo $this->escape($params->get('channel_id')); ?>" class="required">
            </div>
        </div>

        <div class="control-group">
            <div class="control-label">
                <label id="category_id-lbl" for="category_id"><?php echo Text::_('COM_TGIMPORTER_CATEGORY_ID_LABEL'); ?></label>
            </div>
            <div class="controls">
                <!-- Используем $params для получения значения -->
                <?php echo HTMLHelper::_('select.genericlist', HTMLHelper::_('category.options', 'com_content'), 'params[category_id]', 'class="required"', 'value', 'text', $params->get('category_id'), 'category_id'); ?>
            </div>
        </div>

        <div class="control-group">
            <div class="control-label">
                <label id="author_id-lbl" for="author_id"><?php echo Text::_('COM_TGIMPORTER_AUTHOR_ID_LABEL'); ?></label>
            </div>
            <div class="controls">
                <!-- Используем $params для получения значения и $userOptions для списка -->
                <?php echo HTMLHelper::_('select.genericlist', $userOptions, 'params[author_id]', '', 'value', 'text', $params->get('author_id'), 'author_id'); ?>
            </div>
        </div>

        <div class="control-group">
            <div class="control-label">
                <label id="import_limit-lbl" for="import_limit"><?php echo Text::_('COM_TGIMPORTER_IMPORT_LIMIT_LABEL'); ?></label>
            </div>
            <div class="controls">
                <!-- Используем $params для получения значения -->
                <input type="number" name="params[import_limit]" id="import_limit" value="<?php echo (int) $params->get('import_limit', 5); ?>" min="1">
            </div>
        </div>

        <input type="hidden" name="task" value="" />
        <?php echo HTMLHelper::_('form.token'); ?>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('JSAVE'); ?></button>
        <a href="<?php echo Route::_('index.php?option=com_tgimporter&task=import.reset'); ?>" class="btn btn-warning"><?php echo Text::_('COM_TGIMPORTER_RESET_COUNTER'); ?></a>
        <a href="<?php echo Route::_('index.php?option=com_tgimporter&task=import.run'); ?>" class="btn btn-success"><?php echo Text::_('COM_TGIMPORTER_RUN_IMPORT'); ?></a>
        <a href="<?php echo Route::_('index.php?option=com_tgimporter&task=import.testConnection'); ?>" class="btn btn-info"><?php echo Text::_('COM_TGIMPORTER_TEST_CONNECTION'); ?></a>
    </form>
</div>