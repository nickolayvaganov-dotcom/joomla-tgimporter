<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;

HTMLHelper::_('jquery.framework');
HTMLHelper::_('behavior.core');
HTMLHelper::_('formbehavior.chosen', 'select');
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title">
                        <span class="icon-download" aria-hidden="true"></span>
                        <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_MANAGER'); ?>
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($this->channels)): ?>
                        <div class="alert alert-warning">
                            <h4><?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNELS'); ?></h4>
                            <p><?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_CHANNELS_DESC'); ?></p>
                            <a href="<?php echo Route::_('index.php?option=com_telegramimporterds&view=config'); ?>" 
                               class="btn btn-primary">
                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIGURE_CHANNELS'); ?>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_SELECT_CHANNEL'); ?></h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="channel_select" class="form-label">
                                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_CHANNEL'); ?>
                                            </label>
                                            <select id="channel_select" class="form-select">
                                                <option value=""><?php echo Text::_('JSELECT'); ?></option>
                                                <?php foreach ($this->channels as $channel): ?>
                                                    <option value="<?php echo htmlspecialchars($channel['channel_id']); ?>" 
                                                            data-category="<?php echo $channel['category_id']; ?>">
                                                        <?php echo htmlspecialchars($channel['channel_name'] ?: $channel['channel_id']); ?>
                                                        (<?php echo htmlspecialchars($channel['category_title']); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label for="post_limit" class="form-label">
                                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_POST_LIMIT'); ?>
                                            </label>
                                            <input type="number" id="post_limit" class="form-control" 
                                                   value="10" min="1" max="100">
                                        </div>

                                        <button type="button" class="btn btn-primary w-100" 
                                                onclick="previewPosts()" id="preview_btn">
                                            <span class="icon-eye" aria-hidden="true"></span>
                                            <?php echo Text::_('COM_TELEGRAMIMPORTERDS_PREVIEW_POSTS'); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><?php echo Text::_('COM_TELEGRAMIMPORTERDS_POSTS_PREVIEW'); ?></h5>
                                    </div>
                                    <div class="card-body">
                                        <div id="preview_results" style="min-height: 200px;">
                                            <div class="alert alert-info">
                                                <?php echo Text::_('COM_TELEGRAMIMPORTERDS_SELECT_CHANNEL_FIRST'); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let selectedPosts = [];

function previewPosts() {
    const channelId = document.getElementById('channel_select').value;
    const limit = document.getElementById('post_limit').value;
    const previewResults = document.getElementById('preview_results');
    const previewBtn = document.getElementById('preview_btn');

    if (!channelId) {
        alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_SELECT_CHANNEL_FIRST'); ?>');
        return;
    }

    const originalText = previewBtn.innerHTML;
    previewBtn.innerHTML = '<span class="icon-spinner icon-spin" aria-hidden="true"></span> <?php echo Text::_('COM_TELEGRAMIMPORTERDS_LOADING'); ?>';
    previewBtn.disabled = true;

    fetch('index.php?option=com_telegramimporterds&task=import.preview&format=json&<?php echo JSession::getFormToken(); ?>=1', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'channel_id=' + encodeURIComponent(channelId) + '&limit=' + encodeURIComponent(limit)
    })
    .then(response => response.json())
    .then(data => {
        previewBtn.innerHTML = originalText;
        previewBtn.disabled = false;

        if (data.success) {
            displayPreviewResults(data.posts, channelId);
        } else {
            previewResults.innerHTML = '<div class="alert alert-danger">' + data.error + '</div>';
        }
    })
    .catch(error => {
        previewBtn.innerHTML = originalText;
        previewBtn.disabled = false;
        previewResults.innerHTML = '<div class="alert alert-danger">Ошибка: ' + error + '</div>';
    });
}

function displayPreviewResults(posts, channelId) {
    const previewResults = document.getElementById('preview_results');
    
    if (posts.length === 0) {
        previewResults.innerHTML = '<div class="alert alert-warning"><?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_POSTS_FOUND'); ?></div>';
        return;
    }

    let html = '<div class="posts-list">';
    
    posts.forEach(post => {
        const isImported = post.is_imported;
        const isService = post.is_service;
        const isSelected = selectedPosts.includes(post.id);
        
        html += '<div class="card mb-3 post-item ' + (isImported ? 'border-warning' : '') + '">';
        html += '<div class="card-body">';
        html += '<div class="form-check">';
        
        if (!isImported && !isService) {
            html += '<input class="form-check-input post-checkbox" type="checkbox" value="' + post.id + '" ' + 
                   (isSelected ? 'checked' : '') + ' onchange="togglePostSelection(' + post.id + ', this.checked)">';
        }
        
        html += '<label class="form-check-label w-100">';
        html += '<h6 class="card-title">';
        
        if (isImported) {
            html += '<span class="icon-check text-success" aria-hidden="true" title="<?php echo Text::_('COM_TELEGRAMIMPORTERDS_ALREADY_IMPORTED'); ?>"></span> ';
        } else if (isService) {
            html += '<span class="icon-info text-info" aria-hidden="true" title="<?php echo Text::_('COM_TELEGRAMIMPORTERDS_SERVICE_MESSAGE'); ?>"></span> ';
        }
        
        html += 'Post ID: ' + post.id + ' - ' + new Date(post.date).toLocaleString();
        html += '</h6>';
        
        if (post.message) {
            const shortMessage = post.message.length > 200 ? post.message.substring(0, 200) + '...' : post.message;
            html += '<p class="card-text">' + shortMessage + '</p>';
        }
        
        if (post.media_count > 0) {
            html += '<small class="text-muted">';
            html += '<span class="icon-image" aria-hidden="true"></span> ' + post.media_count + ' media files';
            html += '</small>';
        }
        
        html += '</label>';
        html += '</div>';
        html += '</div>';
        html += '</div>';
    });
    
    html += '</div>';
    
    if (selectedPosts.length > 0) {
        html += '<div class="mt-3">';
        html += '<button type="button" class="btn btn-success btn-lg" onclick="importSelectedPosts()">';
        html += '<span class="icon-download" aria-hidden="true"></span> ';
        html += '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_SELECTED'); ?> (' + selectedPosts.length + ')';
        html += '</button>';
        html += '</div>';
    }
    
    previewResults.innerHTML = html;
}

function togglePostSelection(postId, isSelected) {
    if (isSelected) {
        if (!selectedPosts.includes(postId)) {
            selectedPosts.push(postId);
        }
    } else {
        selectedPosts = selectedPosts.filter(id => id !== postId);
    }
    
    // Обновляем отображение
    const channelId = document.getElementById('channel_select').value;
    const limit = document.getElementById('post_limit').value;
    // Повторно вызываем preview для обновления интерфейса
    if (channelId && limit) {
        // Мы можем оптимизировать, чтобы не делать повторный запрос, но для простоты оставим так
        previewPosts();
    }
}

function importSelectedPosts() {
    if (selectedPosts.length === 0) {
        alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_NO_POSTS_SELECTED'); ?>');
        return;
    }

    if (!confirm('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_CONFIRM_IMPORT'); ?>')) {
        return;
    }

    const channelId = document.getElementById('channel_select').value;
    const categoryId = document.getElementById('channel_select').selectedOptions[0].dataset.category;
    const authorId = <?php echo Factory::getUser()->id; ?>;

    const importBtn = event.target;
    const originalText = importBtn.innerHTML;
    importBtn.innerHTML = '<span class="icon-spinner icon-spin" aria-hidden="true"></span> <?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORTING'); ?>';
    importBtn.disabled = true;

    fetch('index.php?option=com_telegramimporterds&task=import.importPosts&format=json&<?php echo JSession::getFormToken(); ?>=1', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'channel_id=' + encodeURIComponent(channelId) + 
              '&post_ids=' + encodeURIComponent(JSON.stringify(selectedPosts)) +
              '&category_id=' + encodeURIComponent(categoryId) +
              '&author_id=' + encodeURIComponent(authorId)
    })
    .then(response => response.json())
    .then(data => {
        importBtn.innerHTML = originalText;
        importBtn.disabled = false;

        if (data.success) {
            let message = '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_COMPLETED'); ?>\n\n';
            message += '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_SUCCESS'); ?>: ' + data.results.success + '\n';
            message += '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_FAILED'); ?>: ' + data.results.failed + '\n';
            message += '<?php echo Text::_('COM_TELEGRAMIMPORTERDS_SKIPPED'); ?>: ' + data.results.skipped + '\n';
            
            alert(message);
            selectedPosts = [];
            previewPosts(); // Обновляем превью
        } else {
            alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_FAILED'); ?>: ' + data.error);
        }
    })
    .catch(error => {
        importBtn.innerHTML = originalText;
        importBtn.disabled = false;
        alert('<?php echo Text::_('COM_TELEGRAMIMPORTERDS_IMPORT_ERROR'); ?>: ' + error);
    });
}
</script>