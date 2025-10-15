<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('formbehavior.chosen', 'select');
?>
<form action="<?php echo Route::_('index.php?option=com_telegramimporterds&view=archive'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div id="j-main-container" class="j-main-container">
                    
                    <!-- Search Tools -->
                    <div class="js-stools clearfix">
                        <div class="js-stools-container-bar">
                            <div class="btn-toolbar" role="toolbar">
                                <!-- Search -->
                                <div class="js-stools-field-filter">
                                    <div class="input-group">
                                        <input type="text" name="filter_search" id="filter_search" 
                                               placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>" 
                                               value="<?php echo $this->escape($this->state->get('filter.search')); ?>" 
                                               class="form-control">
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary hasTooltip" title="<?php echo HTMLHelper::_('tooltipText', 'JSEARCH_FILTER_SUBMIT'); ?>">
                                                <span class="icon-search" aria-hidden="true"></span>
                                            </button>
                                            <button type="button" class="btn btn-secondary hasTooltip" title="<?php echo HTMLHelper::_('tooltipText', 'JSEARCH_FILTER_CLEAR'); ?>" onclick="document.getElementById('filter_search').value='';this.form.submit();">
                                                <span class="icon-remove" aria-hidden="true"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Table -->
                    <table class="table table-striped" id="archiveList">
                        <thead>
                            <tr>
                                <th width="1%" class="text-center">
                                    <?php echo HTMLHelper::_('grid.checkall'); ?>
                                </th>
                                <th>
                                    <?php echo HTMLHelper::_('grid.sort', 'COM_TELEGRAMIMPORTERDS_CHANNEL', 'channel', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
                                </th>
                                <th width="10%" class="text-center">
                                    <?php echo HTMLHelper::_('grid.sort', 'COM_TELEGRAMIMPORTERDS_IMPORTED', 'imported_count', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
                                </th>
                                <th width="10%" class="text-center">
                                    <?php echo HTMLHelper::_('grid.sort', 'COM_TELEGRAMIMPORTERDS_TOTAL', 'total_count', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
                                </th>
                                <th width="15%" class="text-center">
                                    <?php echo HTMLHelper::_('grid.sort', 'COM_TELEGRAMIMPORTERDS_IMPORT_DATE', 'import_date', $this->state->get('list.direction'), $this->state->get('list.ordering')); ?>
                                </th>
                                <th width="10%" class="text-center">
                                    <?php echo Text::_('COM_TELEGRAMIMPORTERDS_STATUS'); ?>
                                </th>
                                <th width="5%" class="text-center">
                                    <?php echo Text::_('JGRID_HEADING_ID'); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($this->items)): ?>
                                <tr>
                                    <td colspan="7" class="text-center">
                                        <div class="alert alert-info">
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_IMPORTS_FOUND'); ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($this->items as $i => $item): ?>
                                    <tr>
                                        <td class="text-center">
                                            <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                                        </td>
                                        <td>
                                            <strong><?php echo $this->escape($item->channel); ?></strong>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-success"><?php echo (int)$item->imported_count; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info"><?php echo (int)$item->total_count; ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php echo HTMLHelper::_('date', $item->import_date, Text::_('DATE_FORMAT_LC4')); ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($item->status == 'completed'): ?>
                                                <span class="badge bg-success"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_STATUS_COMPLETED'); ?></span>
                                            <?php elseif ($item->status == 'error'): ?>
                                                <span class="badge bg-danger"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_STATUS_ERROR'); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-warning"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_STATUS_PENDING'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo (int)$item->id; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">
                                    <?php echo $this->pagination->getListFooter(); ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="task" value="" />
    <input type="hidden" name="boxchecked" value="0" />
    <input type="hidden" name="filter_order" value="<?php echo $this->state->get('list.ordering'); ?>" />
    <input type="hidden" name="filter_order_Dir" value="<?php echo $this->state->get('list.direction'); ?>" />
    <?php echo HTMLHelper::_('form.token'); ?>
</form>