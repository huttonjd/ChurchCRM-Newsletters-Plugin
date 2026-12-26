<?php
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>
<div class="container-xl">    

    <div class="page-body">
        <div id="newsletter-template-status" class="alert d-none" role="status" aria-live="polite"></div>
        <div class="card" id="newsletter-template-manager">
            <div class="card-body">
                <p class="text-secondary">
                    <?= htmlspecialchars(gettext('Template changes are shared with newsletter users. Templates contain HTML; preview changes before sending.'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-edit-select">
                        <?= htmlspecialchars(gettext('Select a Template to Edit'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <select class="form-select" id="newsletter-template-edit-select">
                        <option value=""><?= htmlspecialchars(gettext('Choose a template…'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php foreach ($templates as $template) : ?>
                            <option value="<?= htmlspecialchars($template['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($template['name'] . ($template['isDefault'] ? ' (' . gettext('Default') . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-name">
                        <?= htmlspecialchars(gettext('Template name'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input class="form-control" id="newsletter-template-name" maxlength="100">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-description-edit">
                        <?= htmlspecialchars(gettext('Description'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <input class="form-control" id="newsletter-template-description-edit" maxlength="500">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-before">
                        <?= htmlspecialchars(gettext('Before Body HTML'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea class="form-control font-monospace" id="newsletter-template-before" rows="8" maxlength="100000"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-after">
                        <?= htmlspecialchars(gettext('After Body HTML'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea class="form-control font-monospace" id="newsletter-template-after" rows="8" maxlength="100000"></textarea>
                </div>
                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <h3 class="mb-0"><?= htmlspecialchars(gettext('Template preview'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <button class="btn btn-outline-secondary" id="newsletter-template-preview-refresh" type="button">
                            <?= htmlspecialchars(gettext('Refresh preview'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                    <p class="text-secondary">
                        <?= htmlspecialchars(gettext('Sample newsletter content is shown between the Before Body and After Body HTML.'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <iframe id="newsletter-template-preview"
                            class="w-100 border rounded"
                            height="480"
                            title="<?= htmlspecialchars(gettext('Newsletter Template Preview'), ENT_QUOTES, 'UTF-8') ?>"
                            sandbox=""></iframe>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-secondary" id="newsletter-template-new" type="button">
                        <?= htmlspecialchars(gettext('New Template'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-primary" id="newsletter-template-save" type="button">
                        <?= htmlspecialchars(gettext('Create Template'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-outline-primary" id="newsletter-template-default" type="button" disabled>
                        <?= htmlspecialchars(gettext('Set as Default'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-outline-danger" id="newsletter-template-delete" type="button" disabled>
                        <?= htmlspecialchars(gettext('Delete Template'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="<?= htmlspecialchars(\ChurchCRM\dto\SystemURLs::getCSPNonce(), ENT_QUOTES, 'UTF-8') ?>">
(() => {
    const apiBase = <?= InputUtils::jsonEncodeForScript($apiBase) ?>;
    const status = document.getElementById("newsletter-template-status");
    const editSelect = document.getElementById("newsletter-template-edit-select");
    const nameInput = document.getElementById("newsletter-template-name");
    const descriptionInput = document.getElementById("newsletter-template-description-edit");
    const beforeInput = document.getElementById("newsletter-template-before");
    const afterInput = document.getElementById("newsletter-template-after");
    const previewFrame = document.getElementById("newsletter-template-preview");
    const previewRefreshButton = document.getElementById("newsletter-template-preview-refresh");
    const newButton = document.getElementById("newsletter-template-new");
    const saveButton = document.getElementById("newsletter-template-save");
    const defaultButton = document.getElementById("newsletter-template-default");
    const deleteButton = document.getElementById("newsletter-template-delete");
    let editingTemplateId = null;
    let previewTimer = null;

    const showStatus = (message, isError = false) => {
        status.textContent = message;
        status.className = `alert ${isError ? "alert-danger" : "alert-success"}`;
    };

    const requestJson = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: "same-origin",
            headers: { "Content-Type": "application/json" },
            ...options,
        });
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || data.error || "Request failed.");
        }
        return data;
    };

    const clearTemplateEditor = () => {
        editingTemplateId = null;
        editSelect.value = "";
        nameInput.value = "";
        descriptionInput.value = "";
        beforeInput.value = "";
        afterInput.value = "";
        saveButton.textContent = "Create template";
        defaultButton.disabled = true;
        deleteButton.disabled = true;
        refreshTemplatePreview();
    };

    const refreshTemplateList = (templates) => {
        editSelect.replaceChildren(new Option("Choose a template…", ""));
        for (const template of templates) {
            editSelect.add(new Option(template.isDefault ? `${template.name} (Default)` : template.name, template.id));
        }
    };

    const refreshTemplatePreview = () => {
        const sampleBody = `
            <div style="margin: 24px 0;">
                <h2 style="margin-top: 0;">Newsletter Preview SAMPLE</h2>
                <p>This sample message appears between the Before Body and After Body HTML.</p>
                <p><strong>Example heading</strong></p>
                <p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.</p>
            </div>            
        `;
        previewFrame.srcdoc = `<!doctype html>
<html>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <base target="_blank">
    </head>
    <body>${beforeInput.value}${sampleBody}${afterInput.value}</body>
</html>`;
    };

    const scheduleTemplatePreview = () => {
        if (previewTimer !== null) {
            window.clearTimeout(previewTimer);
        }
        previewTimer = window.setTimeout(refreshTemplatePreview, 300);
    };

    editSelect.addEventListener("change", async () => {
        if (editSelect.value === "") {
            clearTemplateEditor();
            return;
        }
        try {
            const template = await requestJson(`${apiBase}/templates/${encodeURIComponent(editSelect.value)}`);
            editingTemplateId = template.id;
            nameInput.value = template.name;
            descriptionInput.value = template.description;
            beforeInput.value = template.beforeBody;
            afterInput.value = template.afterBody;
            saveButton.textContent = "Save changes";
            defaultButton.disabled = template.isDefault;
            defaultButton.textContent = template.isDefault ? "Default template" : "Set as default";
            deleteButton.disabled = false;
            refreshTemplatePreview();
        } catch (error) {
            showStatus(error.message, true);
        }
    });

    newButton.addEventListener("click", clearTemplateEditor);
    previewRefreshButton.addEventListener("click", refreshTemplatePreview);
    beforeInput.addEventListener("input", scheduleTemplatePreview);
    afterInput.addEventListener("input", scheduleTemplatePreview);

    saveButton.addEventListener("click", async () => {
        const editing = editingTemplateId !== null;
        const url = editing
            ? `${apiBase}/templates/${encodeURIComponent(editingTemplateId)}`
            : `${apiBase}/templates`;
        try {
            const template = await requestJson(url, {
                method: editing ? "PUT" : "POST",
                body: JSON.stringify({
                    name: nameInput.value,
                    description: descriptionInput.value,
                    beforeBody: beforeInput.value,
                    afterBody: afterInput.value,
                }),
            });
            const templates = await requestJson(`${apiBase}/templates`);
            refreshTemplateList(templates);
            editSelect.value = template.id;
            editingTemplateId = template.id;
            saveButton.textContent = "Save changes";
            defaultButton.disabled = template.isDefault;
            defaultButton.textContent = template.isDefault ? "Default template" : "Set as default";
            deleteButton.disabled = false;
            showStatus(`Template "${template.name}" saved.`);
        } catch (error) {
            showStatus(error.message, true);
        }
    });

    defaultButton.addEventListener("click", async () => {
        if (editingTemplateId === null) {
            return;
        }
        try {
            const template = await requestJson(`${apiBase}/templates/${encodeURIComponent(editingTemplateId)}/default`, {
                method: "PUT",
            });
            const templates = await requestJson(`${apiBase}/templates`);
            refreshTemplateList(templates);
            editSelect.value = template.id;
            defaultButton.disabled = true;
            defaultButton.textContent = "Default template";
            showStatus(`Template "${template.name}" is now the default.`);
        } catch (error) {
            showStatus(error.message, true);
        }
    });

    deleteButton.addEventListener("click", async () => {
        if (editingTemplateId === null
            || !window.confirm(`Delete the "${nameInput.value}" template? This cannot be undone.`)
        ) {
            return;
        }
        try {
            await requestJson(`${apiBase}/templates/${encodeURIComponent(editingTemplateId)}`, {
                method: "DELETE",
            });
            clearTemplateEditor();
            refreshTemplateList(await requestJson(`${apiBase}/templates`));
            showStatus("Template deleted.");
        } catch (error) {
            showStatus(error.message, true);
        }
    });

    refreshTemplatePreview();
})();
</script>
