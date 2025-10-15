<?php
namespace Joomla\Component\Telegramimporterds\Administrator\View\Archive;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\HTML\HTMLHelper;

class HtmlView extends BaseHtmlView
{
    protected $stats;
    protected $backups;
    protected $diskSpace;

    public function display($tpl = null)
    {
        $this->stats = $this->get('ArchiveStats', 'Archive');
        $this->backups = $this->get('BackupList', 'Archive');
        $this->diskSpace = $this->get('DiskSpace', 'Archive');

        $this->addToolbar();
        $this->addScripts();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        ToolbarHelper::title(Text::_('COM_TELEGRAMIMPORTERDS_ARCHIVE_MANAGER'), 'archive');

        $toolbar = Toolbar::getInstance('toolbar');

        $toolbar->linkButton('primary', 'COM_TELEGRAMIMPORTERDS_CREATE_BACKUP')
            ->url('#')
            ->icon('icon-archive')
            ->onclick('createBackup()');

        $toolbar->linkButton('success', 'COM_TELEGRAMIMPORTERDS_EXPORT_DATA')
            ->url('#')
            ->icon('icon-download')
            ->onclick('exportData()');

        $toolbar->linkButton('info', 'COM_TELEGRAMIMPORTERDS_DASHBOARD')
            ->url('index.php?option=com_telegramimporterds&view=dashboard')
            ->icon('icon-dashboard');
    }

    protected function addScripts()
    {
        HTMLHelper::_('jquery.framework');
        HTMLHelper::_('behavior.core');

        $doc = Factory::getDocument();
        $doc->addScriptDeclaration("
            function createBackup() {
                if (!confirm('" . Text::_('COM_TELEGRAMIMPORTERDS_CONFIRM_CREATE_BACKUP') . "')) {
                    return;
                }

                const format = prompt('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_FORMAT_PROMPT') . "', 'zip');
                if (!format) return;

                const includeImages = confirm('" . Text::_('COM_TELEGRAMIMPORTERDS_INCLUDE_IMAGES_PROMPT') . "');

                const button = event.target;
                const originalText = button.innerHTML;
                button.innerHTML = '<span class=\"icon-spinner icon-spin\"></span> " . Text::_('COM_TELEGRAMIMPORTERDS_CREATING_BACKUP') . "';
                button.disabled = true;

                const formData = new FormData();
                formData.append('format', format);
                formData.append('include_images', includeImages ? 1 : 0);
                formData.append('" . \JSession::getFormToken() . "', 1);

                fetch('index.php?option=com_telegramimporterds&task=archive.create&format=json', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    button.innerHTML = originalText;
                    button.disabled = false;

                    if (data.success) {
                        alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_CREATED') . ": ' + data.filename);
                        location.reload();
                    } else {
                        alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_FAILED') . ": ' + data.error);
                    }
                })
                .catch(error => {
                    button.innerHTML = originalText;
                    button.disabled = false;
                    alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_ERROR') . ": ' + error);
                });
            }

            function exportData() {
                const format = prompt('" . Text::_('COM_TELEGRAMIMPORTERDS_EXPORT_FORMAT_PROMPT') . "', 'json');
                if (!format) return;

                const limit = prompt('" . Text::_('COM_TELEGRAMIMPORTERDS_EXPORT_LIMIT_PROMPT') . "', '0');
                if (limit === null) return;

                window.location.href = 'index.php?option=com_telegramimporterds&task=archive.export&format=' + format + '&limit=' + limit + '&" . \JSession::getFormToken() . "=1';
            }

            function downloadBackup(filename) {
                window.location.href = 'index.php?option=com_telegramimporterds&task=archive.download&file=' + encodeURIComponent(filename) + '&" . \JSession::getFormToken() . "=1';
            }

            function deleteBackup(filename) {
                if (!confirm('" . Text::_('COM_TELEGRAMIMPORTERDS_CONFIRM_DELETE_BACKUP') . "')) {
                    return;
                }

                const formData = new FormData();
                formData.append('file', filename);
                formData.append('" . \JSession::getFormToken() . "', 1);

                fetch('index.php?option=com_telegramimporterds&task=archive.delete&format=json', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_DELETED') . "');
                        location.reload();
                    } else {
                        alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_DELETE_FAILED') . ": ' + data.error);
                    }
                })
                .catch(error => {
                    alert('" . Text::_('COM_TELEGRAMIMPORTERDS_BACKUP_DELETE_ERROR') . ": ' + error);
                });
            }
        ");
    }
}