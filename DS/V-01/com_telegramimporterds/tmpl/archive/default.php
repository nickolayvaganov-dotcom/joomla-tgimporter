<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Date\Date;

HTMLHelper::_('behavior.core');
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="icon-archive" aria-hidden="true"></span>
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE_MANAGER'); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Статистика -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h4><?php echo $this->stats['total_articles'] ?? 0; ?></h4>
                                    <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TOTAL_ARTICLES'); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h4><?php echo $this->stats['images_count'] ?? 0; ?></h4>
                                    <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMAGES_COUNT'); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h4><?php echo $this->stats['images_size_formatted'] ?? '0 B'; ?></h4>
                                    <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMAGES_SIZE'); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-center">
                                <div class="card-body">
                                    <h4><?php echo $this->diskSpace['used_percent'] ?? 0; ?>%</h4>
                                    <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_DISK_USAGE'); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Резервные копии -->
                    <div class="card">
                        <div class="card-header">
                            <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_BACKUPS'); ?></h4>
                        </div>
                        <div class="card-body">
                            <?php if (empty($this->backups)): ?>
                                <div class="alert alert-info">
                                    <?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_BACKUPS'); ?>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th><?php echo Text::_('COM_TELEGRAMIMPORTERDS_FILENAME'); ?></th>
                                                <th><?php echo Text::_('COM_TELEGRAMIMPORTERDS_SIZE'); ?></th>
                                                <th><?php echo Text::_('COM_TELEGRAMIMPORTERDS_MODIFIED'); ?></th>
                                                <th><?php echo Text::_('COM_TELEGRAMIMPORTERDS_ACTIONS'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($this->backups as $backup): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($backup['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($backup['size_formatted']); ?></td>
                                                    <td><?php echo HTMLHelper::_('date', $backup['modified'], Text::_('DATE_FORMAT_LC4')); ?></td>
                                                    <td>
                                                        <button type="button" class="btn btn-sm btn-success" 
                                                                onclick="downloadBackup('<?php echo $backup['name']; ?>')">
                                                            <span class="icon-download"></span>
                                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_DOWNLOAD'); ?>
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="deleteBackup('<?php echo $backup['name']; ?>')">
                                                            <span class="icon-delete"></span>
                                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_DELETE'); ?>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Информация о диске -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_DISK_SPACE'); ?></h4>
                        </div>
                        <div class="card-body">
                            <div class="progress mb-3">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: <?php echo $this->diskSpace['used_percent'] ?? 0; ?>%"
                                     aria-valuenow="<?php echo $this->diskSpace['used_percent'] ?? 0; ?>" 
                                     aria-valuemin="0" aria-valuemax="100">
                                    <?php echo $this->diskSpace['used_percent'] ?? 0; ?>%
                                </div>
                            </div>
                            <p>
                                <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_TOTAL_SPACE'); ?>:</strong> 
                                <?php echo $this->diskSpace['total'] ?? '0 B'; ?>
                            </p>
                            <p>
                                <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_USED_SPACE'); ?>:</strong> 
                                <?php echo $this->diskSpace['used'] ?? '0 B'; ?>
                            </p>
                            <p>
                                <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_FREE_SPACE'); ?>:</strong> 
                                <?php echo $this->diskSpace['free'] ?? '0 B'; ?>
                            </p>
                        </div>
                    </div>

                    <!-- Информация о импорте -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_INFO'); ?></h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p>
                                        <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_FIRST_IMPORT'); ?>:</strong>
                                        <?php echo $this->stats['first_import'] ? HTMLHelper::_('date', $this->stats['first_import'], Text::_('DATE_FORMAT_LC4')) : Text::_('COM_TELEGRAMIMPORTERDS_NEVER'); ?>
                                    </p>
                                    <p>
                                        <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_LAST_IMPORT'); ?>:</strong>
                                        <?php echo $this->stats['last_import'] ? HTMLHelper::_('date', $this->stats['last_import'], Text::_('DATE_FORMAT_LC4')) : Text::_('COM_TELEGRAMIMPORTERDS_NEVER'); ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p>
                                        <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMAGES_DIRECTORY'); ?>:</strong>
                                        <?php echo JPATH_ROOT . '/images/telegram_import'; ?>
                                    </p>
                                    <p>
                                        <strong><?php echo Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_DIRECTORY'); ?>:</strong>
                                        <?php echo JPATH_ROOT . '/tmp'; ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>