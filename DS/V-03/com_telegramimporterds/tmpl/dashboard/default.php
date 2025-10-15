<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="card-body">
                    <h2><?php echo Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD_WELCOME'); ?></h2>
                    <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_DASHBOARD_DESCRIPTION'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">
            <div class="card text-white bg-primary mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $this->stats->total_imports ?? 0; ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TOTAL_IMPORTS'); ?></p>
                        </div>
                        <div class="align-self-center">
                            <span class="fa fa-upload fa-2x"></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=import'); ?>" class="text-white">
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_NEW_IMPORT'); ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-success mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $this->stats->total_articles ?? 0; ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TOTAL_ARTICLES'); ?></p>
                        </div>
                        <div class="align-self-center">
                            <span class="fa fa-file-text fa-2x"></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo Route::_('index.php?option=com_content'); ?>" class="text-white">
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_VIEW_ARTICLES'); ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-info mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $this->get('ActiveChannels'); ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_ACTIVE_CHANNELS'); ?></p>
                        </div>
                        <div class="align-self-center">
                            <span class="fa fa-telegram fa-2x"></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=archive'); ?>" class="text-white">
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_VIEW_ARCHIVE'); ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-white bg-warning mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4><?php echo $this->get('LastImport'); ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LAST_IMPORT'); ?></p>
                        </div>
                        <div class="align-self-center">
                            <span class="fa fa-clock-o fa-2x"></span>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=config'); ?>" class="text-white">
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIGURATION'); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_QUICK_ACTIONS'); ?></h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=import'); ?>" class="btn btn-primary btn-lg">
                            <span class="fa fa-upload"></span>
                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_START_IMPORT'); ?>
                        </a>
                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=config'); ?>" class="btn btn-outline-secondary">
                            <span class="fa fa-cog"></span>
                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIGURATION'); ?>
                        </a>
                        <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=archive'); ?>" class="btn btn-outline-info">
                            <span class="fa fa-archive"></span>
                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_ARCHIVE'); ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_RECENT_IMPORTS'); ?></h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($this->recentImports)): ?>
                        <div class="list-group">
                            <?php foreach ($this->recentImports as $import): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo $import->channel; ?></h6>
                                        <small><?php echo JHtml::_('date', $import->import_date, 'Y-m-d H:i'); ?></small>
                                    </div>
                                    <p class="mb-1"><?php echo Text::sprintf('COM_TELEGRAMIMPORTERDS_IMPORTED_COUNT', $import->imported_count, $import->total_count); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_IMPORTS_YET'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>