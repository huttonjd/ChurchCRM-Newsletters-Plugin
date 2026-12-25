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
                <a href="<?= htmlspecialchars(SystemURLs::getRootPath(), ENT_QUOTES, 'UTF-8') ?>/plugins/management">
                    <?= htmlspecialchars(gettext('Plugins'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <?= htmlspecialchars(gettext('Newsletters'), ENT_QUOTES, 'UTF-8') ?>
            </li>
        </ol>
    </nav>

    <div class="page-header d-print-none">
        <div class="row align-items-center">
            <div class="col">
                <h2 class="page-title"><?= htmlspecialchars($sPageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="text-secondary mt-1">
                <?= htmlspecialchars(gettext('Recipients come from a selected group in Send tab.'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div id="newsletter-status" class="alert d-none" role="status" aria-live="polite"></div>
        <ul class="nav nav-tabs mb-3 bg-white" id="newsletter-sections" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="newsletter-compose-tab" data-bs-toggle="tab"
                        data-bs-target="#newsletter-compose-pane" type="button" role="tab"
                        aria-controls="newsletter-compose-pane" aria-selected="true">
                    <?= htmlspecialchars(gettext('Compose newsletter'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="newsletter-send-tab" data-bs-toggle="tab"
                        data-bs-target="#newsletter-send-pane" type="button" role="tab"
                        aria-controls="newsletter-send-pane" aria-selected="false">
                    <?= htmlspecialchars(gettext('Send'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </li>
            <?php if ($canManageTemplates) : ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="newsletter-templates-tab" data-bs-toggle="tab"
                            data-bs-target="#newsletter-templates-pane" type="button" role="tab"
                            aria-controls="newsletter-templates-pane" aria-selected="false">
                        <?= htmlspecialchars(gettext('Manage email templates'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </li>
            <?php endif; ?>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="newsletter-compose-pane" role="tabpanel"
                 aria-labelledby="newsletter-compose-tab" tabindex="0">
                <div class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label" for="newsletter-template">
                                <?= htmlspecialchars(gettext('Email template'), ENT_QUOTES, 'UTF-8') ?>
                            </label>
                            <select class="form-select" id="newsletter-template">
                                <?php foreach ($templates as $template) : ?>
                                    <option value="<?= htmlspecialchars($template['id'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-description="<?= htmlspecialchars($template['description'], ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $template['id'] === 'jicnewsletter' ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($template['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-hint" id="newsletter-template-description">
                                <?= htmlspecialchars(gettext('Choose a layout. Your HTML message body will be placed inside it.'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="newsletter-subject">
                                <?= htmlspecialchars(gettext('Subject'), ENT_QUOTES, 'UTF-8') ?>
                            </label>
                            <input class="form-control" id="newsletter-subject" type="text" maxlength="255" required>
                        </div>

                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="newsletter-html-tab" data-bs-toggle="tab"
                                        data-bs-target="#newsletter-html-pane" type="button" role="tab"
                                        aria-controls="newsletter-html-pane" aria-selected="true">
                                    <?= htmlspecialchars(gettext('HTML'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="newsletter-compose-preview-tab" data-bs-toggle="tab"
                                        data-bs-target="#newsletter-compose-preview-pane" type="button" role="tab"
                                        aria-controls="newsletter-compose-preview-pane" aria-selected="false">
                                    <?= htmlspecialchars(gettext('Preview'), ENT_QUOTES, 'UTF-8') ?>
                                </button>
                            </li>
                        </ul>
                        <div class="tab-content border border-top-0 p-3">
                            <div class="tab-pane fade show active" id="newsletter-html-pane" role="tabpanel"
                                 aria-labelledby="newsletter-html-tab" tabindex="0">
                                <label class="form-label" for="newsletter-body">
                                    <?= htmlspecialchars(gettext('HTML message body'), ENT_QUOTES, 'UTF-8') ?>
                                </label>
                                <textarea class="form-control font-monospace" id="newsletter-body" rows="16"
                                          maxlength="100000" required></textarea>
                                <div class="form-hint">
                                    <?= htmlspecialchars(gettext('This message is placed inside the selected email template. Unsafe tags and attributes are removed before preview and queueing.'), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="newsletter-compose-preview-pane" role="tabpanel"
                                 aria-labelledby="newsletter-compose-preview-tab" tabindex="0">
                                <p id="newsletter-compose-preview-summary" class="text-secondary">
                                    <?= htmlspecialchars(gettext('Preview the sanitized email before queueing.'), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <iframe id="newsletter-compose-preview" class="w-100 border rounded" height="480" width="800"
                                        title="<?= htmlspecialchars(gettext('Newsletter preview'), ENT_QUOTES, 'UTF-8') ?>" sandbox=""></iframe>
                            </div>
                        </div>

                        <div class="mt-3">
                            <button class="btn btn-outline-primary" id="newsletter-refresh-compose-preview" type="button">
                                <?= htmlspecialchars(gettext('Refresh preview'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="newsletter-send-pane" role="tabpanel"
                 aria-labelledby="newsletter-send-tab" tabindex="0">
                <div class="card">
                    <div class="card-body">
                        <p id="newsletter-audience" class="text-secondary" aria-live="polite">
                            <?= htmlspecialchars(gettext('Loading eligible recipient count…'), ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <fieldset class="mb-3">
                            <legend class="form-label">
                                <?= htmlspecialchars(gettext('Send to groups'), ENT_QUOTES, 'UTF-8') ?>
                            </legend>
                            <div id="newsletter-groups" class="border rounded p-3" aria-live="polite">
                                <span class="text-secondary"><?= htmlspecialchars(gettext('Loading groups…'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="form-hint">
                                <?= htmlspecialchars(gettext('Choose one or more groups. Recipients come from a selected group. Test is selected by default when available.'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </fieldset>

                        <h3><?= htmlspecialchars(gettext('Email preview'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p id="newsletter-send-preview-summary" class="text-secondary">
                            <?= htmlspecialchars(gettext('Review the final email before queueing.'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <iframe id="newsletter-send-preview" class="w-100 border rounded" height="480" width="800"
                                title="<?= htmlspecialchars(gettext('Read-only newsletter preview'), ENT_QUOTES, 'UTF-8') ?>" sandbox=""></iframe>

                        <div class="mt-3 d-flex gap-2">
                            <button class="btn btn-outline-primary" id="newsletter-refresh-send-preview" type="button">
                                <?= htmlspecialchars(gettext('Refresh preview'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button class="btn btn-primary" id="newsletter-send" type="button" disabled>
                                <?= htmlspecialchars(gettext('Queue newsletter'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($canManageTemplates) : ?>
                <div class="tab-pane fade" id="newsletter-templates-pane" role="tabpanel"
                     aria-labelledby="newsletter-templates-tab" tabindex="0">
                    <div class="card" id="newsletter-template-manager">
                        <div class="card-header">
                            <h3 class="card-title"><?= htmlspecialchars(gettext('Manage email templates'), ENT_QUOTES, 'UTF-8') ?></h3>
                        </div>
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
            <?php endif; ?>
        </div>
    </div>
</div>

<script nonce="<?= htmlspecialchars(\ChurchCRM\dto\SystemURLs::getCSPNonce(), ENT_QUOTES, 'UTF-8') ?>">
(() => {
    const apiBase = <?= InputUtils::jsonEncodeForScript($apiBase) ?>;
    const subjectInput = document.getElementById("newsletter-subject");
    const bodyInput = document.getElementById("newsletter-body");
    const templateInput = document.getElementById("newsletter-template");
    const templateDescription = document.getElementById("newsletter-template-description");
    const audienceText = document.getElementById("newsletter-audience");
    const groupsContainer = document.getElementById("newsletter-groups");
    const status = document.getElementById("newsletter-status");
    const previewFrames = [
        document.getElementById("newsletter-compose-preview"),
        document.getElementById("newsletter-send-preview"),
    ];
    const previewSummaries = [
        document.getElementById("newsletter-compose-preview-summary"),
        document.getElementById("newsletter-send-preview-summary"),
    ];
    const refreshPreviewButtons = [
        document.getElementById("newsletter-refresh-compose-preview"),
        document.getElementById("newsletter-refresh-send-preview"),
    ];
    const sendButton = document.getElementById("newsletter-send");
    let recipientCount = 0;
    let reviewed = false;
    let previewRequestId = 0;
    let audienceRequestId = 0;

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

    const getNewsletterInput = () => ({
        subject: subjectInput.value,
        bodyHtml: bodyInput.value,
        templateId: templateInput.value,
        groupIds: Array.from(groupsContainer.querySelectorAll("input:checked"), (input) => input.value),
    });

    const invalidatePreview = () => {
        previewRequestId++;
        reviewed = false;
        sendButton.disabled = true;
    };

    const loadAudience = async () => {
        const requestId = ++audienceRequestId;
        const groupIds = getNewsletterInput().groupIds;
        if (groupIds.length === 0) {
            recipientCount = 0;
            audienceText.textContent = "Select at least one group.";
            audienceText.classList.add("text-danger");
            return;
        }

        try {
            const params = new URLSearchParams();
            groupIds.forEach((id) => params.append("groupIds[]", id));
            const data = await requestJson(`${apiBase}/audience?${params.toString()}`);
            if (requestId !== audienceRequestId) {
                return;
            }
            recipientCount = data.recipientCount;
            audienceText.textContent = `${recipientCount} eligible recipient(s).`;
            audienceText.classList.remove("text-danger");
        } catch (error) {
            if (requestId !== audienceRequestId) {
                return;
            }
            audienceText.textContent = error.message;
            audienceText.classList.add("text-danger");
        }
    };

    const loadGroups = async () => {
        try {
            const data = await requestJson(`${apiBase}/groups`);
            const defaultSelectedIds = new Set(data.defaultSelectedIds.map(String));
            groupsContainer.replaceChildren();
            if (data.groups.length === 0) {
                groupsContainer.textContent = "No groups are available.";
                return;
            }

            for (const group of data.groups) {
                const wrapper = document.createElement("div");
                wrapper.className = "form-check";
                const input = document.createElement("input");
                input.className = "form-check-input";
                input.type = "checkbox";
                input.id = `newsletter-group-${group.id}`;
                input.value = group.id;
                input.checked = defaultSelectedIds.has(String(group.id));
                const label = document.createElement("label");
                label.className = "form-check-label";
                label.htmlFor = input.id;
                label.textContent = group.name;
                wrapper.append(input, label);
                groupsContainer.append(wrapper);
            }

            await loadAudience();
        } catch (error) {
            groupsContainer.textContent = error.message;
            audienceText.textContent = error.message;
            audienceText.classList.add("text-danger");
        }
    };

    const loadPreview = async () => {
        invalidatePreview();
        const requestId = previewRequestId;
        try {
            const data = await requestJson(`${apiBase}/preview`, {
                method: "POST",
                body: JSON.stringify(getNewsletterInput()),
            });
            if (requestId !== previewRequestId) {
                return;
            }
            recipientCount = data.recipientCount;
            previewFrames.forEach((frame) => {
                frame.srcdoc = data.previewHtml;
            });
            previewSummaries.forEach((summary) => {
                summary.textContent = `${recipientCount} eligible recipient(s) will receive this sanitized preview.`;
            });
            audienceText.textContent = `${recipientCount} eligible recipient(s).`;
            audienceText.classList.remove("text-danger");
            reviewed = recipientCount > 0;
            sendButton.disabled = !reviewed;
            status.className = "alert d-none";
        } catch (error) {
            if (requestId !== previewRequestId) {
                return;
            }
            previewSummaries.forEach((summary) => {
                summary.textContent = error.message;
            });
            showStatus(error.message, true);
        }
    };

    groupsContainer.addEventListener("change", () => {
        invalidatePreview();
        status.className = "alert d-none";
        loadAudience();
    });

    refreshPreviewButtons.forEach((button) => {
        button.addEventListener("click", loadPreview);
    });
    document.getElementById("newsletter-compose-preview-tab").addEventListener("shown.bs.tab", loadPreview);
    document.getElementById("newsletter-send-tab").addEventListener("shown.bs.tab", loadPreview);
    templateInput.addEventListener("change", () => {
        invalidatePreview();
        templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";
    });
    templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";

    const templateManager = document.getElementById("newsletter-template-manager");
    if (templateManager) {
        const editSelect = document.getElementById("newsletter-template-edit-select");
        const nameInput = document.getElementById("newsletter-template-name");
        const descriptionInput = document.getElementById("newsletter-template-description-edit");
        const beforeInput = document.getElementById("newsletter-template-before");
        const afterInput = document.getElementById("newsletter-template-after");
        const newButton = document.getElementById("newsletter-template-new");
        const saveButton = document.getElementById("newsletter-template-save");
        const deleteButton = document.getElementById("newsletter-template-delete");
        let editingTemplateId = null;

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

        const loadTemplateForEditing = async (templateId) => {
            const template = await requestJson(`${apiBase}/templates/${encodeURIComponent(templateId)}`);
            editingTemplateId = template.id;
            editSelect.value = template.id;
            nameInput.value = template.name;
            descriptionInput.value = template.description;
            beforeInput.value = template.beforeBody;
            afterInput.value = template.afterBody;
            saveButton.textContent = "Save changes";
            deleteButton.disabled = false;
        };

        const refreshTemplateLists = async (preferredId = "") => {
            const templates = await requestJson(`${apiBase}/templates`);
            const previousTemplateId = preferredId || templateInput.value;
            templateInput.replaceChildren();
            editSelect.replaceChildren(new Option("Choose a template…", ""));
            for (const template of templates) {
                const emailOption = new Option(template.name, template.id);
                emailOption.dataset.description = template.description;
                templateInput.add(emailOption);
                editSelect.add(new Option(template.name, template.id));
            }

            const preferred = templates.find((template) => template.id === preferredId)
                || templates.find((template) => template.id === previousTemplateId)
                || templates.find((template) => template.id === "jicnewsletter")
                || templates[0];
            if (preferred) {
                templateInput.value = preferred.id;
                templateDescription.textContent = preferred.description;
            }
            if (templates.some((template) => template.id === editingTemplateId)) {
                editSelect.value = editingTemplateId;
            } else {
                clearTemplateEditor();
            }
            invalidatePreview();
        };

        editSelect.addEventListener("change", async () => {
            if (editSelect.value === "") {
                clearTemplateEditor();
                return;
            }
            try {
                await loadTemplateForEditing(editSelect.value);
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
                await refreshTemplateLists(template.id);
                await loadTemplateForEditing(template.id);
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
                await refreshTemplateLists();
                showStatus("Template deleted.");
            } catch (error) {
                showStatus(error.message, true);
            }
        });

        refreshTemplateLists().catch((error) => showStatus(error.message, true));
    }

    for (const field of [subjectInput, bodyInput]) {
        field.addEventListener("input", () => {
            invalidatePreview();
        });
    }

    sendButton.addEventListener("click", async () => {
        if (!reviewed || !window.confirm(`Queue this newsletter for ${recipientCount} eligible recipient(s)?`)) {
            return;
        }

        sendButton.disabled = true;
        try {
            const data = await requestJson(`${apiBase}/send`, {
                method: "POST",
                body: JSON.stringify({
                    ...getNewsletterInput(),
                    confirmed: true,
                    previewedRecipientCount: recipientCount,
                }),
            });
            showStatus(`Newsletter queued for ${data.queued} recipient(s). ChurchCRM will deliver it through the outgoing email queue.`);
            reviewed = false;
        } catch (error) {
            showStatus(error.message, true);
            sendButton.disabled = false;
        }
    });

    loadGroups();
})();
</script>
<?php require SystemURLs::getDocumentRoot() . '/Include/Footer.php'; ?>
