<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>

<form action="<?php echo Route::_('index.php?option=com_telegramimporterds&view=config'); ?>" 
      method="post" name="adminForm" id="adminForm" class="form-validate">

    <div class="row">
        <div class="col-md-12">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="icon-cog" aria-hidden="true"></span>
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIGURATION'); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <?php echo HTMLHelper::_('bootstrap.startTabSet', 'myTab', ['active' => 'basic']); ?>
                    
                    <!-- Основные настройки -->
                    <?php echo HTMLHelper::_('bootstrap.addTab', 'myTab', 'basic', Text::_('COM_TELEGRAMIMPORTERDS_BASIC_SETTINGS')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo $this->form->renderField('bot_token'); ?>
                                <?php echo $this->form->renderField('api_url'); ?>
                                <?php echo $this->form->renderField('auto_import'); ?>
                                <?php echo $this->form->renderField('import_interval'); ?>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="test_channel"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_CHANNEL'); ?></label>
                                    <input type="text" id="jform_test_channel" class="form-control" 
                                           placeholder="@channelname" />
                                    <small class="form-text text-muted">
                                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_CHANNEL_DESC'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    <?php echo HTMLHelper::_('bootstrap.endTab'); ?>
                    
                    <!-- Настройки каналов -->
                    <?php echo HTMLHelper::_('bootstrap.addTab', 'myTab', 'channels', Text::_('COM_TELEGRAMIMPORTERDS_CHANNELS')); ?>
                        <div class="alert alert-info">
                            <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNELS_CONFIGURATION'); ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNELS_CONFIGURATION_DESC'); ?></p>
                        </div>
                        
                        <div id="channels-container">
                            <?php if (!empty($this->item['channels'])): ?>
                                <?php foreach ($this->item['channels'] as $index => $channel): ?>
                                    <div class="channel-row card mb-3">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <label><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_ID'); ?></label>
                                                    <input type="text" name="jform[channels][<?php echo $index; ?>][channel_id]" 
                                                           class="form-control" value="<?php echo htmlspecialchars($channel['channel_id'] ?? ''); ?>" 
                                                           placeholder="@channelname" />
                                                </div>
                                                <div class="col-md-3">
                                                    <label><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_NAME'); ?></label>
                                                    <input type="text" name="jform[channels][<?php echo $index; ?>][channel_name]" 
                                                           class="form-control" value="<?php echo htmlspecialchars($channel['channel_name'] ?? ''); ?>" 
                                                           placeholder="<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_NAME_PLACEHOLDER'); ?>" />
                                                </div>
                                                <div class="col-md-3">
                                                    <label><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CATEGORY'); ?></label>
                                                    <select name="jform[channels][<?php echo $index; ?>][category_id]" class="form-control">
                                                        <option value=""><?php echo Text::_('JSELECT'); ?></option>
                                                        <?php foreach ($this->getModel()->getCategories() as $category): ?>
                                                            <option value="<?php echo $category->id; ?>" 
                                                                <?php echo ($channel['category_id'] ?? '') == $category->id ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($category->title); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label><?php echo Text::_('COM_TELEGRAMIMPORTERDS_AUTHOR'); ?></label>
                                                    <select name="jform[channels][<?php echo $index; ?>][author_id]" class="form-control">
                                                        <option value=""><?php echo Text::_('JSELECT'); ?></option>
                                                        <?php foreach ($this->getModel()->getUsers() as $user): ?>
                                                            <option value="<?php echo $user->id; ?>" 
                                                                <?php echo ($channel['author_id'] ?? '') == $user->id ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($user->name); ?> (<?php echo $user->username; ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-1">
                                                    <label>&nbsp;</label>
                                                    <button type="button" class="btn btn-danger btn-block" onclick="removeChannel(this)">
                                                        <span class="icon-minus"></span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="row mt-2">
                                                <div class="col-md-12">
                                                    <label class="checkbox-inline">
                                                        <input type="checkbox" name="jform[channels][<?php echo $index; ?>][is_active]" value="1" 
                                                            <?php echo ($channel['is_active'] ?? 1) ? 'checked' : ''; ?> /> 
                                                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_ACTIVE'); ?>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        
                        <button type="button" class="btn btn-success" onclick="addChannel()">
                            <span class="icon-plus"></span>
                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_ADD_CHANNEL'); ?>
                        </button>
                    <?php echo HTMLHelper::_('bootstrap.endTab'); ?>
                    
                    <!-- Настройки импорта -->
                    <?php echo HTMLHelper::_('bootstrap.addTab', 'myTab', 'import', Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_SETTINGS')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo $this->form->renderField('download_images'); ?>
                                <?php echo $this->form->renderField('image_quality'); ?>
                                <?php echo $this->form->renderField('embed_videos'); ?>
                            </div>
                            <div class="col-md-6">
                                <?php echo $this->form->renderField('article_state'); ?>
                                <?php echo $this->form->renderField('max_posts_per_import'); ?>
                                <?php echo $this->form->renderField('default_category'); ?>
                                <?php echo $this->form->renderField('default_author'); ?>
                            </div>
                        </div>
                    <?php echo HTMLHelper::_('bootstrap.endTab'); ?>
                    
                    <!-- Логирование -->
                    <?php echo HTMLHelper::_('bootstrap.addTab', 'myTab', 'logging', Text::_('COM_TELEGRAMIMPORTERDS_LOGGING')); ?>
                        <div class="row">
                            <div class="col-md-6">
                                <?php echo $this->form->renderField('enable_logging'); ?>
                                <?php echo $this->form->renderField('log_level'); ?>
                                <?php echo $this->form->renderField('max_log_size'); ?>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LOG_MANAGEMENT'); ?></h4>
                                    </div>
                                    <div class="card-body">
                                        <button type="button" class="btn btn-warning" 
                                                onclick="Joomla.submitbutton('display.clearLogs')">
                                            <span class="icon-delete"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CLEAR_LOGS'); ?>
                                        </button>
                                        <a href="index.php?option=com_telegramimporterds&task=display.downloadLog&type=main" 
                                           class="btn btn-info">
                                            <span class="icon-download"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_DOWNLOAD_MAIN_LOG'); ?>
                                        </a>
                                        <a href="index.php?option=com_telegramimporterds&task=display.downloadLog&type=sql" 
                                           class="btn btn-info">
                                            <span class="icon-download"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_DOWNLOAD_SQL_LOG'); ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php echo HTMLHelper::_('bootstrap.endTab'); ?>
                    
                    <?php echo HTMLHelper::_('bootstrap.endTabSet'); ?>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="" />
    <input type="hidden" name="option" value="com_telegramimporterds" />
    <input type="hidden" name="view" value="config" />
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<script>
// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Инициализация chosen для select элементов
    jQuery('select').chosen();
    
    // Добавляем первый канал, если их нет
    if (document.getElementById('channels-container').children.length === 0) {
        addChannel();
    }
});
</script>