<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $contactSettings */
/** @var array $footerSettings */

$this->title = 'Contact & Footer Settings';

$success = Yii::$app->session->getFlash('success');
$error   = Yii::$app->session->getFlash('error');

$c = $contactSettings;
$f = $footerSettings;

$footerLinksJson = $f['footer_links'] ?? '';
$footerLinks     = [];
if ($footerLinksJson !== '') {
    $decoded = json_decode($footerLinksJson, true);
    if (is_array($decoded)) {
        $footerLinks = $decoded;
    }
}
?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= Html::encode($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger"><?= Html::encode($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= Html::encode(Url::to(['contact-footer'])) ?>">
    <?= Html::hiddenInput(Yii::$app->request->csrfParam, Yii::$app->request->csrfToken) ?>

    <div class="row">
        <!-- 左：联系方式 -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Contact Info</h3>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Phone</label>
                            <?= Html::textInput('contact[phone]', $c['phone'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => '+86 183 1200 6779',
                            ]) ?>
                        </div>
                        <div class="form-group col-6">
                            <label>WhatsApp</label>
                            <?= Html::textInput('contact[whatsapp]', $c['whatsapp'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => '+86 183 1200 6779',
                            ]) ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Email</label>
                            <?= Html::textInput('contact[email]', $c['email'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'info@example.com',
                            ]) ?>
                        </div>
                        <div class="form-group col-6">
                            <label>WeChat</label>
                            <?= Html::textInput('contact[wechat]', $c['wechat'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'WeChat ID',
                            ]) ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <?= Html::textInput('contact[address]', $c['address'] ?? '', [
                            'class'       => 'form-control',
                            'placeholder' => 'Company address',
                        ]) ?>
                    </div>
                    <div class="form-group">
                        <label>Map Link</label>
                        <?= Html::textInput('contact[map_link]', $c['map_link'] ?? '', [
                            'class'       => 'form-control',
                            'placeholder' => 'https://maps.google.com/...',
                        ]) ?>
                    </div>

                    <hr class="my-3">
                    <p class="text-muted mb-2" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Social Media</p>

                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Facebook</label>
                            <?= Html::textInput('contact[social_facebook]', $c['social_facebook'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'https://facebook.com/...',
                            ]) ?>
                        </div>
                        <div class="form-group col-6">
                            <label>Instagram</label>
                            <?= Html::textInput('contact[social_instagram]', $c['social_instagram'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'https://instagram.com/...',
                            ]) ?>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>YouTube</label>
                            <?= Html::textInput('contact[social_youtube]', $c['social_youtube'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'https://youtube.com/...',
                            ]) ?>
                        </div>
                        <div class="form-group col-6 mb-0">
                            <label>LinkedIn</label>
                            <?= Html::textInput('contact[social_linkedin]', $c['social_linkedin'] ?? '', [
                                'class'       => 'form-control',
                                'placeholder' => 'https://linkedin.com/...',
                            ]) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 右：页脚设置 -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">Footer Settings</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label>Copyright</label>
                        <?= Html::textInput('footer[copyright]', $f['copyright'] ?? '', [
                            'class'       => 'form-control',
                            'placeholder' => '© 2026 BAFULL Home Building Materials Co., Ltd. All rights reserved.',
                        ]) ?>
                        <small class="form-text text-muted">Copyright text displayed at the bottom of the footer.</small>
                    </div>
                    <div class="form-group">
                        <label>ICP Filing No.</label>
                        <?= Html::textInput('footer[icp]', $f['icp'] ?? '', [
                            'class'       => 'form-control',
                            'placeholder' => '粤ICP备XXXXXXXX号',
                        ]) ?>
                    </div>

                    <hr class="my-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <p class="text-muted mb-0" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.04em;">Quick Links</p>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="fl-add-btn">
                            <i class="fas fa-plus mr-1"></i>Add
                        </button>
                    </div>
                    <div id="fl-empty" class="text-muted text-center py-2" style="font-size:.85rem;<?= empty($footerLinks) ? '' : 'display:none;' ?>">
                        No quick links yet.
                    </div>
                    <table class="table table-sm table-bordered mb-2" id="fl-table" style="<?= empty($footerLinks) ? 'display:none;' : '' ?>">
                        <thead>
                        <tr>
                            <th>Label</th>
                            <th>URL</th>
                            <th style="width:40px;"></th>
                        </tr>
                        </thead>
                        <tbody id="fl-tbody">
                        <?php foreach ($footerLinks as $link): ?>
                            <tr>
                                <td><input type="text" class="form-control form-control-sm fl-label"
                                           value="<?= Html::encode((string)($link['label'] ?? '')) ?>"
                                           placeholder="Label"></td>
                                <td><input type="text" class="form-control form-control-sm fl-url"
                                           value="<?= Html::encode((string)($link['url'] ?? '')) ?>"
                                           placeholder="https://..."></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-danger fl-del-btn"
                                            title="Remove">&times;</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <input type="hidden" id="fl-json" name="footer[footer_links]"
                           value="<?= Html::encode($footerLinksJson) ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="mt-1 mb-4">
        <?= Html::submitButton('Save Settings', ['class' => 'btn btn-primary px-4']) ?>
    </div>
</form>

<?php
$this->registerJs(<<<JS
(function () {
    var tbody   = document.getElementById('fl-tbody');
    var table   = document.getElementById('fl-table');
    var empty   = document.getElementById('fl-empty');
    var jsonInp = document.getElementById('fl-json');

    function sync() {
        var rows = tbody.querySelectorAll('tr');
        var data = [];
        rows.forEach(function (row) {
            var label = row.querySelector('.fl-label').value.trim();
            var url   = row.querySelector('.fl-url').value.trim();
            if (label || url) { data.push({ label: label, url: url }); }
        });
        jsonInp.value = JSON.stringify(data);
        var hasRows = rows.length > 0;
        table.style.display = hasRows ? '' : 'none';
        empty.style.display = hasRows ? 'none' : '';
    }

    function addRow(label, url) {
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" class="form-control form-control-sm fl-label" value="" placeholder="Label"></td>' +
            '<td><input type="text" class="form-control form-control-sm fl-url" value="" placeholder="https://..."></td>' +
            '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger fl-del-btn" title="Remove">&times;</button></td>';
        tr.querySelector('.fl-label').value = label || '';
        tr.querySelector('.fl-url').value   = url   || '';
        tbody.appendChild(tr);
        table.style.display = '';
        empty.style.display = 'none';
        tr.querySelector('.fl-label').focus();
    }

    document.getElementById('fl-add-btn').addEventListener('click', function () {
        addRow('', '');
        sync();
    });

    tbody.addEventListener('click', function (e) {
        var btn = e.target.closest('.fl-del-btn');
        if (!btn) { return; }
        btn.closest('tr').remove();
        sync();
    });

    tbody.addEventListener('input', sync);

    document.querySelector('form').addEventListener('submit', sync);
})();
JS);
?>
