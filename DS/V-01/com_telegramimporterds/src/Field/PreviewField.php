<?php
namespace Joomla\Component\Telegramimporterds\Administrator\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\TextareaField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

class PreviewField extends TextareaField
{
    protected $type = 'Preview';

    protected function getInput()
    {
        $html = [];

        $html[] = '<style>
            .preview-field { border: 1px solid #ddd; padding: 10px; max-height: 300px; overflow-y: auto; }
            .preview-post { border-bottom: 1px solid #eee; padding: 8px 0; }
            .preview-post:last-child { border-bottom: none; }
            .preview-meta { font-size: 12px; color: #666; }
            .preview-content { margin: 5px 0; }
            .preview-status { font-size: 11px; padding: 2px 6px; border-radius: 3px; }
            .status-imported { background: #d4edda; color: #155724; }
            .status-new { background: #fff3cd; color: #856404; }
        </style>';

        $html[] = '<div class="preview-field">';
        $html[] = '<div class="alert alert-info">';
        $html[] = Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_FIELD_DESC');
        $html[] = '</div>';
        $html[] = '</div>';

        $html[] = '<script>
            function loadPreview(channelId, limit) {
                if (!channelId) {
                    document.querySelector(".preview-field").innerHTML = "<div class=\"alert alert-warning\">' . Text::_('COM_TELEGRAMIMPORTERDS_SELECT_CHANNEL_FIRST') . '</div>";
                    return;
                }

                const previewField = document.querySelector(".preview-field");
                previewField.innerHTML = "<div class=\"text-center\"><span class=\"icon-spinner icon-spin\"></span> ' . Text::_('COM_TELEGRAMIMPORTERDS_LOADING_PREVIEW') . '</div>";

                const formData = new FormData();
                formData.append("channel_id", channelId);
                formData.append("limit", limit || 5);
                formData.append("' . \JSession::getFormToken() . '", 1);

                fetch("index.php?option=com_telegramimporterds&task=import.preview&format=json", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        renderPreview(data.posts);
                    } else {
                        previewField.innerHTML = "<div class=\"alert alert-danger\">" + data.error + "</div>";
                    }
                })
                .catch(error => {
                    previewField.innerHTML = "<div class=\"alert alert-danger\">' . Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_ERROR') . ': " + error + "</div>";
                });
            }

            function renderPreview(posts) {
                const previewField = document.querySelector(".preview-field");
                
                if (posts.length === 0) {
                    previewField.innerHTML = "<div class=\"alert alert-warning\">' . Text::_('COM_TELEGRAMIMPORTERDS_NO_POSTS_FOUND') . '</div>";
                    return;
                }

                let html = "<h6>' . Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_TITLE') . ' (" + posts.length + ")</h6>";
                
                posts.forEach(post => {
                    html += "<div class=\"preview-post\">";
                    html += "<div class=\"preview-meta\">";
                    html += "<strong>ID:</strong> " + post.id + " | ";
                    html += "<strong>' . Text::_('COM_TELEGRAMIMPORTERDS_DATE') . ':</strong> " + post.date;
                    
                    if (post.is_imported) {
                        html += " | <span class=\"preview-status status-imported\">' . Text::_('COM_TELEGRAMIMPORTERDS_IMPORTED') . '</span>";
                    } else {
                        html += " | <span class=\"preview-status status-new\">' . Text::_('COM_TELEGRAMIMPORTERDS_NEW') . '</span>";
                    }
                    
                    html += "</div>";
                    
                    if (post.message) {
                        const shortMessage = post.message.length > 150 ? post.message.substring(0, 150) + "..." : post.message;
                        html += "<div class=\"preview-content\">" + shortMessage + "</div>";
                    }
                    
                    if (post.media_count > 0) {
                        html += "<div class=\"preview-meta\"><span class=\"icon-image\"></span> ' . Text::_('COM_TELEGRAMIMPORTERDS_MEDIA_FILES') . ': " + post.media_count + "</div>";
                    }
                    
                    html += "</div>";
                });

                previewField.innerHTML = html;
            }
        </script>';

        return implode('', $html);
    }
}