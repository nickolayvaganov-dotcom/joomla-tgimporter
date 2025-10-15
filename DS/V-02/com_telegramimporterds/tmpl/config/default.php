<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');
?>
<script>
jQuery(document).ready(function($) {
    $('#test-connection').on('click', function() {
        var apiId = $('#jform_api_id').val();
        var apiHash = $('#jform_api_hash').val();
        
        if (!apiId || !apiHash) {
            alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CREDENTIALS_REQUIRED'); ?>');
            return;
        }
        
        var button = $(this);
        button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status"></span> <?php echo Text::_('COM_TELEGRAMIMPORTERDS_TESTING'); ?>');
        
        $.ajax({
            url: 'index.php?option=com_telegramimporterds&task=config.testConnection&format=json',
            type: 'POST',
            data: {
                api_id: apiId,
                api_hash: apiHash,
                '<?php echo JSession::getFormToken(); ?>': 1
            },
            success: function(response) {
                if (response.success) {
                    alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_SUCCESS'); ?>');
                } else {
                    alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_ERROR'); ?>: ' + response.error);
                }
            },
            error: function() {
                alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONNECTION_ERROR'); ?>');
            },
            complete: function() {
                button.prop('disabled', false).html('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_CONNECTION'); ?>');
            }
        });
    });
});
</script>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <form action="<?php echo JRoute::_('index.php?option=com_telegramimporterds&view=config&layout=edit'); ?>" method="post" name="adminForm" id="item-form" class="form-validate">
                
                <div class="card">
                    <div class="card-header">
                        <h3><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TELEGRAM_API_CONFIG'); ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('api_id'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('api_hash'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <button type="button" class="btn btn-outline-primary" id="test-connection">
                                <span class="fa fa-plug"></span>
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_CONNECTION'); ?>
                            </button>
                            <small class="form-text text-muted">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_API_CREDENTIALS_HELP'); ?>
                            </small>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h3><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_SETTINGS'); ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('default_category'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('default_limit'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('import_media'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('auto_publish'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h3><?php echo Text::_('COM_TELEGRAMIMPORTERDS_ADVANCED_SETTINGS'); ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('session_path'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <?php echo $this->form->renderField('log_level'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <?php echo $this->form->renderField('cleanup_days'); ?>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="task" value="config.save" />
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </div>
    </div>
</div>