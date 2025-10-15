<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('jquery.framework');
HTMLHelper::_('form.csrf');
?>
<script>
jQuery(document).ready(function($) {
    $('#import-form').on('submit', function(e) {
        var channel = $('#jform_channel').val();
        if (!channel) {
            alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNEL_ERROR'); ?>');
            e.preventDefault();
            return false;
        }
        
        $('#import-button').prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORTING'); ?>');
    });
});
</script>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_TITLE'); ?></h3>
                </div>
                <div class="card-body">
                    <form action="<?php echo Route::_('index.php?option=com_telegramimporterds&task=import.startImport'); ?>" method="post" name="adminForm" id="import-form" class="form-horizontal">
                        
                        <div class="mb-3">
                            <label for="jform_channel" class="form-label">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_FIELD'); ?>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input type="text" name="channel" id="jform_channel" class="form-control" 
                                       placeholder="<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_PLACEHOLDER'); ?>" 
                                       value="<?php echo $this->escape($this->form->getValue('channel')); ?>">
                            </div>
                            <div class="form-text"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL_DESC'); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="jform_limit" class="form-label">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_LIMIT_FIELD'); ?>
                            </label>
                            <input type="number" name="limit" id="jform_limit" class="form-control" 
                                   value="<?php echo $this->escape($this->form->getValue('limit', 10)); ?>" 
                                   min="1" max="100">
                            <div class="form-text"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LIMIT_DESC'); ?></div>
                        </div>

                        <div class="mb-3">
                            <label for="jform_category" class="form-label">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CATEGORY_FIELD'); ?>
                            </label>
                            <?php echo $this->form->getInput('category'); ?>
                            <div class="form-text"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CATEGORY_DESC'); ?></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_FIELD'); ?>
                            </label>
                            <div>
                                <button type="button" class="btn btn-outline-primary" id="preview-channel">
                                    <span class="fa fa-eye"></span>
                                    <?php echo Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_BUTTON'); ?>
                                </button>
                            </div>
                            <div id="preview-results" class="mt-3" style="display:none;"></div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="import_media" id="jform_import_media" 
                                       class="form-check-input" value="1" 
                                       <?php echo $this->form->getValue('import_media') ? 'checked' : ''; ?>>
                                <label for="jform_import_media" class="form-check-label">
                                    <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_MEDIA_FIELD'); ?>
                                </label>
                            </div>
                            <div class="form-text"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_MEDIA_DESC'); ?></div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary btn-lg" id="import-button">
                                <span class="fa fa-upload"></span>
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_START_IMPORT_BUTTON'); ?>
                            </button>
                            <a href="<?php echo Route::_('index.php?option=com_telegramimporterds'); ?>" class="btn btn-secondary">
                                <?php echo Text::_('JCANCEL'); ?>
                            </a>
                        </div>

                        <input type="hidden" name="task" value="">
                        <?php echo HTMLHelper::_('form.token'); ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_TIPS'); ?></h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h6><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_1_TITLE'); ?></h6>
                        <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_1_DESC'); ?></p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_2_TITLE'); ?></h6>
                        <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_2_DESC'); ?></p>
                    </div>
                    
                    <div class="alert alert-success">
                        <h6><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_3_TITLE'); ?></h6>
                        <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TIP_3_DESC'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
jQuery(document).ready(function($) {
    $('#preview-channel').on('click', function() {
        var channel = $('#jform_channel').val();
        var limit = $('#jform_limit').val();
        
        if (!channel) {
            alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNEL_ERROR'); ?>');
            return;
        }
        
        var results = $('#preview-results');
        results.show().html('<div class="alert alert-info"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LOADING_PREVIEW'); ?></div>');
        
        $.ajax({
            url: 'index.php?option=com_telegramimporterds&task=import.preview&format=json',
            type: 'POST',
            data: {
                channel: channel,
                limit: limit,
                '<?php echo JSession::getFormToken(); ?>': 1
            },
            success: function(response) {
                if (response.success) {
                    var html = '<h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_RESULTS'); ?></h5>';
                    
                    if (response.messages.length > 0) {
                        response.messages.forEach(function(message, index) {
                            html += '<div class="card mb-2">';
                            html += '<div class="card-body">';
                            html += '<h6 class="card-title"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_MESSAGE'); ?> ' + (index + 1) + '</h6>';
                            html += '<p class="card-text">' + message.text + '</p>';
                            html += '<small class="text-muted"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_DATE'); ?>: ' + message.date + '</small>';
                            if (message.media) {
                                html += '<br><small class="text-info"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_MEDIA'); ?>: ' + message.media + '</small>';
                            }
                            html += '</div></div>';
                        });
                    } else {
                        html += '<div class="alert alert-warning"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_MESSAGES_FOUND'); ?></div>';
                    }
                    
                    results.html(html);
                } else {
                    results.html('<div class="alert alert-danger">' + response.error + '</div>');
                }
            },
            error: function() {
                results.html('<div class="alert alert-danger"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_ERROR'); ?></div>');
            }
        });
    });
});
</script>