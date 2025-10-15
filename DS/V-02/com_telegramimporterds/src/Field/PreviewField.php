<?php
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

class JFormFieldPreviewField extends FormField
{
    protected $type = 'PreviewField';

    protected function getInput()
    {
        $html = [];
        $html[] = '<div class="d-grid gap-2">';
        $html[] = '<button type="button" class="btn btn-outline-primary" id="preview-channel">';
        $html[] = '<span class="icon-eye"></span> ' . Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_BUTTON');
        $html[] = '</button>';
        $html[] = '</div>';
        $html[] = '<div id="preview-results" class="mt-3" style="display:none;"></div>';

        // JavaScript для превью
        $html[] = '<script>
        document.getElementById("preview-channel").addEventListener("click", function() {
            var channel = document.getElementById("jform_channel").value;
            var limit = document.getElementById("jform_preview_limit").value;
            
            if (!channel) {
                alert("' . Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNEL_ERROR') . '");
                return;
            }
            
            var results = document.getElementById("preview-results");
            results.style.display = "block";
            results.innerHTML = "<div class=\"alert alert-info\">Загрузка...</div>";
            
            fetch("index.php?option=com_telegramimporterds&task=import.preview&format=json", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded",
                },
                body: "channel=" + encodeURIComponent(channel) + "&limit=" + encodeURIComponent(limit)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    var html = "<h5>Предпросмотр сообщений:</h5>";
                    data.messages.forEach(function(message, index) {
                        html += "<div class=\"card mb-2\"><div class=\"card-body\"><h6 class=\"card-title\">Сообщение " + (index + 1) + "</h6><p class=\"card-text\">" + message.text + "</p><small class=\"text-muted\">Дата: " + message.date + "</small></div></div>";
                    });
                    results.innerHTML = html;
                } else {
                    results.innerHTML = "<div class=\"alert alert-danger\">" + data.error + "</div>";
                }
            })
            .catch(error => {
                results.innerHTML = "<div class=\"alert alert-danger\">Ошибка: " + error + "</div>";
            });
        });
        </script>';

        return implode('', $html);
    }
}