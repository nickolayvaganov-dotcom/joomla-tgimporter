<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('jquery.framework');
HTMLHelper::_('behavior.core');
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card card-info mb-4">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="icon-dashboard" aria-hidden="true"></span>
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD'); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <h4>Добро пожаловать в Telegram Importer DS!</h4>
                        <p>Это панель управления для импорта постов из Telegram каналов в материалы Joomla.</p>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-3">
                            <div class="p-3 border bg-light text-center">
                                <h4><?php echo $this->importStats->total_imported ?? 0; ?></h4>
                                <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TOTAL_IMPORTED'); ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 border bg-light text-center">
                                <h4><?php echo $this->importStats->channels_count ?? 0; ?></h4>
                                <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNELS_COUNT'); ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 border bg-light text-center">
                                <h4><?php echo $this->importStats->last_import ?? Text::_('COM_TELEGRAMIMPORTERDS_NEVER'); ?></h4>
                                <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LAST_IMPORT'); ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="p-3 border bg-light text-center">
                                <h4><?php echo $this->systemInfo['log_entries_count']; ?></h4>
                                <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LOG_ENTRIES'); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Быстрые действия</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=import'); ?>" 
                                           class="btn btn-success btn-lg">
                                            <span class="icon-download" aria-hidden="true"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_MANAGER'); ?>
                                        </a>
                                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=config'); ?>" 
                                           class="btn btn-primary btn-lg">
                                            <span class="icon-cog" aria-hidden="true"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_SETTINGS'); ?>
                                        </a>
                                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=archive'); ?>" 
                                           class="btn btn-info btn-lg">
                                            <span class="icon-archive" aria-hidden="true"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE_MANAGER'); ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Системная информация</h5>
                                </div>
                                <div class="card-body">
                                    <ul class="list-unstyled">
                                        <li><strong>Joomla:</strong> <?php echo $this->systemInfo['joomla_version']; ?></li>
                                        <li><strong>PHP:</strong> <?php echo $this->systemInfo['php_version']; ?></li>
                                        <li><strong>База данных:</strong> <?php echo $this->systemInfo['database_version']; ?></li>
                                        <li><strong>Память:</strong> <?php echo $this->systemInfo['memory_limit']; ?></li>
                                        <li><strong>Время выполнения:</strong> <?php echo $this->systemInfo['max_execution_time']; ?> сек.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function testSystem() {
    if (!confirm('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIRM_TEST_SYSTEM'); ?>')) {
        return;
    }

    const button = event.target;
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="icon-spinner icon-spin" aria-hidden="true"></span> <?php echo Text::_('COM_TELEGRAMIMPORTERDS_TESTING'); ?>';
    button.disabled = true;

    fetch('index.php?option=com_telegramimporterds&task=display.testSystem&format=json&<?php echo JSession::getFormToken(); ?>=1')
        .then(response => response.json())
        .then(data => {
            button.innerHTML = originalText;
            button.disabled = false;

            if (data.success) {
                let message = '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_SUCCESS'); ?>\n\n';
                for (const [test, result] of Object.entries(data.results)) {
                    message += `${test}: ${result.status ? '✅' : '❌'} ${result.message}\n`;
                }
                alert(message);
            } else {
                alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_FAILED'); ?>: ' + data.error);
            }
        })
        .catch(error => {
            button.innerHTML = originalText;
            button.disabled = false;
            alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_TEST_ERROR'); ?>: ' + error);
        });
}
</script>