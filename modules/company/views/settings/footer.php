<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $settings */

$this->title = '底部设置';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$footerLinksRaw  = $settings['footer_links'] ?? '[]';
$footerLinksData = json_decode($footerLinksRaw, true);
if (!is_array($footerLinksData)) {
    $footerLinksData = [];
}
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title mb-0">底部设置</h3>
            </div>
            <div class="card-body">
                <form method="post" action="<?= Html::encode(Url::to(['footer'])) ?>">
                    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

                    <div class="form-group">
                        <label for="settings-brand-description">品牌简介</label>
                        <?= Html::textarea('settings[brand_description]', $settings['brand_description'] ?? '', [
                            'class' => 'form-control',
                            'id'    => 'settings-brand-description',
                            'rows'  => 4,
                        ]) ?>
                    </div>

                    <div class="form-group">
                        <label>底部链接（footer_links）</label>
                        <div id="footer-links-container" class="mb-2"></div>
                        <button type="button" id="add-footer-link" class="btn btn-secondary btn-sm">
                            <i class="fas fa-plus mr-1"></i>添加链接
                        </button>
                        <?= Html::hiddenInput('settings[footer_links]', '', ['id' => 'footer-links-input']) ?>
                        <small class="form-text text-muted mt-1">最多 10 条，每条须填写名称和 URL。</small>
                    </div>

                    <div class="form-group">
                        <label for="settings-copyright">版权信息</label>
                        <?= Html::textInput('settings[copyright]', $settings['copyright'] ?? '', [
                            'class'       => 'form-control',
                            'id'          => 'settings-copyright',
                            'placeholder' => '© 2024 Company Name. All rights reserved.',
                        ]) ?>
                    </div>

                    <div class="form-group mb-0">
                        <?= Html::submitButton('保存', ['class' => 'btn btn-primary']) ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var container   = document.getElementById('footer-links-container');
    var hiddenInput = document.getElementById('footer-links-input');
    var addBtn      = document.getElementById('add-footer-link');

    var initialLinks = <?= json_encode($footerLinksData) ?>;

    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function serialize() {
        var rows  = container.querySelectorAll('.footer-link-row');
        var links = [];
        rows.forEach(function (row) {
            var label = row.querySelector('.link-label').value;
            var url   = row.querySelector('.link-url').value;
            links.push({ label: label, url: url });
        });
        hiddenInput.value = JSON.stringify(links);
    }

    function addRow(label, url) {
        var row = document.createElement('div');
        row.className = 'footer-link-row d-flex align-items-center mb-2';
        row.innerHTML =
            '<input type="text" class="form-control link-label mr-2" placeholder="链接名称" value="' + escHtml(label || '') + '">' +
            '<input type="text" class="form-control link-url mr-2" placeholder="URL（https://...）" value="' + escHtml(url || '') + '">' +
            '<button type="button" class="btn btn-danger btn-sm remove-link">删除</button>';

        row.querySelector('.remove-link').addEventListener('click', function () {
            row.parentNode.removeChild(row);
            serialize();
        });
        row.querySelectorAll('input').forEach(function (inp) {
            inp.addEventListener('input', serialize);
        });

        container.appendChild(row);
        serialize();
    }

    addBtn.addEventListener('click', function () {
        addRow('', '');
    });

    document.querySelector('form').addEventListener('submit', function () {
        serialize();
    });

    initialLinks.forEach(function (item) {
        addRow(item.label || '', item.url || '');
    });

    if (initialLinks.length === 0) {
        serialize();
    }
}());
</script>
