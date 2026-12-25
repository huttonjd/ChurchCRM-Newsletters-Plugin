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
                <?= htmlspecialchars(gettext('Recipients must belong to every selected group.'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    </div>

    <div class="page-body">
        <div class="card">
            <div class="card-body">
                <div id="newsletter-status" class="alert d-none" role="status" aria-live="polite"></div>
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
                        <?= htmlspecialchars(gettext('Choose one or more groups. Recipients must belong to every selected group. Partner Active and Email Active are selected by default when available.'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                </fieldset>

                <div class="mb-3">
                    <label class="form-label" for="newsletter-template">
                        <?= htmlspecialchars(gettext('Email template'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                    <select class="form-select" id="newsletter-template">
                        <?php foreach ($templates as $template) : ?>
                            <option value="<?= htmlspecialchars($template['id'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-description="<?= htmlspecialchars($template['description'], ENT_QUOTES, 'UTF-8') ?>"
                                <?= $template['id'] === 'simple' ? 'selected' : '' ?>>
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
                        <button class="nav-link" id="newsletter-preview-tab" data-bs-toggle="tab"
                                data-bs-target="#newsletter-preview-pane" type="button" role="tab"
                                aria-controls="newsletter-preview-pane" aria-selected="false">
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
                    <div class="tab-pane fade" id="newsletter-preview-pane" role="tabpanel"
                         aria-labelledby="newsletter-preview-tab" tabindex="0">
                        <p id="newsletter-preview-summary" class="text-secondary">
                            <?= htmlspecialchars(gettext('Preview the sanitized email before queueing.'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <iframe id="newsletter-preview" class="w-100 border rounded" height="480" width="800"
                                title="<?= htmlspecialchars(gettext('Newsletter preview'), ENT_QUOTES, 'UTF-8') ?>" sandbox=""></iframe>
                    </div>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button class="btn btn-outline-primary" id="newsletter-refresh-preview" type="button">
                        <?= htmlspecialchars(gettext('Refresh preview'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button class="btn btn-primary" id="newsletter-send" type="button" disabled>
                        <?= htmlspecialchars(gettext('Queue newsletter'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </div>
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
    const previewFrame = document.getElementById("newsletter-preview");
    const previewSummary = document.getElementById("newsletter-preview-summary");
    const refreshPreview = document.getElementById("newsletter-refresh-preview");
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
            previewFrame.srcdoc = data.previewHtml;
            previewSummary.textContent = `${recipientCount} eligible recipient(s) will receive this sanitized preview.`;
            audienceText.textContent = `${recipientCount} eligible recipient(s).`;
            audienceText.classList.remove("text-danger");
            reviewed = recipientCount > 0;
            sendButton.disabled = !reviewed;
            status.className = "alert d-none";
        } catch (error) {
            if (requestId !== previewRequestId) {
                return;
            }
            previewSummary.textContent = error.message;
            showStatus(error.message, true);
        }
    };

    groupsContainer.addEventListener("change", () => {
        invalidatePreview();
        status.className = "alert d-none";
        loadAudience();
    });

    refreshPreview.addEventListener("click", loadPreview);
    document.getElementById("newsletter-preview-tab").addEventListener("shown.bs.tab", loadPreview);
    templateInput.addEventListener("change", () => {
        invalidatePreview();
        templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";
    });
    templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";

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
