<?php
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>
<div class="container-xl">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item">
                <a href="<?= htmlspecialchars(SystemURLs::getRootPath(), ENT_QUOTES, 'UTF-8') ?>/people/dashboard">
                    <?= htmlspecialchars(gettext('Home'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <li class="breadcrumb-item">
                <a href="<?= htmlspecialchars(SystemURLs::getRootPath(), ENT_QUOTES, 'UTF-8') ?>/plugins/newsletters/dashboard">
                    <?= htmlspecialchars(gettext('Newsletters'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <?= htmlspecialchars(gettext('Manage email templates'), ENT_QUOTES, 'UTF-8') ?>
            </li>
        </ol>
    </nav>

    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title"><?= htmlspecialchars($sPageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div id="newsletter-template-status" class="alert d-none" role="status" aria-live="polite"></div>
        <div class="card" id="newsletter-template-manager">
            <div class="card-body">
                <p class="text-secondary">
                    <?= htmlspecialchars(gettext('Template changes are shared with newsletter users. Templates contain HTML; preview changes before sending.'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-edit-select">
                        <?= htmlspecialchars(gettext('Select a template to edit'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <select class="form-select" id="newsletter-template-edit-select">
                        <option value=""><?= htmlspecialchars(gettext('Choose a template…'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php foreach ($templates as $template) : ?>
                            <option value="<?= htmlspecialchars($template['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?>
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
                        <?= htmlspecialchars(gettext('Before body HTML'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea class="form-control font-monospace" id="newsletter-template-before" rows="8" maxlength="100000"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="newsletter-template-after">
                        <?= htmlspecialchars(gettext('After body HTML'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <textarea class="form-control font-monospace" id="newsletter-template-after" rows="8" maxlength="100000"></textarea>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-outline-secondary" id="newsletter-template-new" type="button">
                        <?= htmlspecialchars(gettext('New template'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-primary" id="newsletter-template-save" type="button">
                        <?= htmlspecialchars(gettext('Create template'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-outline-danger" id="newsletter-template-delete" type="button" disabled>
                        <?= htmlspecialchars(gettext('Delete template'), ENT_QUOTES, 'UTF-8') ?>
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
    const newButton = document.getElementById("newsletter-template-new");
    const saveButton = document.getElementById("newsletter-template-save");
    const deleteButton = document.getElementById("newsletter-template-delete");
    let editingTemplateId = null;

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
        deleteButton.disabled = true;
    };

    const refreshTemplateList = (templates) => {
        editSelect.replaceChildren(new Option("Choose a template…", ""));
        for (const template of templates) {
            editSelect.add(new Option(template.name, template.id));
        }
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
            deleteButton.disabled = false;
        } catch (error) {
            showStatus(error.message, true);
        }
    });

    newButton.addEventListener("click", clearTemplateEditor);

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
            deleteButton.disabled = false;
            showStatus(`Template "${template.name}" saved.`);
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
})();
</script>
