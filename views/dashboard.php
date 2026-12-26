<?php
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Utils\InputUtils;

require SystemURLs::getDocumentRoot() . '/Include/Header.php';
?>
<style nonce="<?= htmlspecialchars(\ChurchCRM\dto\SystemURLs::getCSPNonce(), ENT_QUOTES, 'UTF-8') ?>">
    #newsletter-sections .step-item {
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
    }

    #newsletter-sections .step-item-button {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        border: 0;
        background: transparent;
        color: inherit;
        padding: 0.75rem 0.5rem;
        text-align: center;
    }

    #newsletter-sections .step-item.active .step-item-button {
        font-weight: 600;
    }
</style>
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
        <ul class="steps steps-counter mb-3" id="newsletter-sections" role="tablist">
            <li class="step-item active" role="presentation">
                <button class="step-item-button nav-link active" id="newsletter-compose-tab" data-bs-toggle="tab"
                        data-bs-target="#newsletter-compose-pane" type="button" role="tab"
                        aria-controls="newsletter-compose-pane" aria-selected="true">
                    <?= htmlspecialchars(gettext('Compose'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </li>
            <li class="step-item" role="presentation">
                <button class="step-item-button nav-link" id="newsletter-send-tab" data-bs-toggle="tab"
                        data-bs-target="#newsletter-send-pane" type="button" role="tab"
                        aria-controls="newsletter-send-pane" aria-selected="false">
                    <?= htmlspecialchars(gettext('Send'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </li>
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
                            <div class="form-hint">
                                <?= htmlspecialchars(gettext('Subject is required.'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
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

                        <div class="mt-4 d-flex justify-content-end">
                            <button class="btn btn-primary newsletter-step-nav" id="newsletter-compose-next" type="button"
                                    disabled
                                    data-newsletter-tab="#newsletter-send-tab">
                                <?= htmlspecialchars(gettext('Next'), ENT_QUOTES, 'UTF-8') ?>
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
                                <?= htmlspecialchars(gettext('Send to Group(s)'), ENT_QUOTES, 'UTF-8') ?>
                            </legend>
                            <select id="newsletter-groups" class="form-select" multiple
                                    aria-label="<?= htmlspecialchars(gettext('Send to Group(s)'), ENT_QUOTES, 'UTF-8') ?>">
                            </select>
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

                        <div class="mt-4 d-flex justify-content-between">
                            <button class="btn btn-outline-secondary newsletter-step-nav" type="button"
                                    data-newsletter-tab="#newsletter-compose-tab">
                                <?= htmlspecialchars(gettext('Previous'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                            <button class="btn btn-primary" id="newsletter-send" type="button" disabled>
                                <?= htmlspecialchars(gettext('Send'), ENT_QUOTES, 'UTF-8') ?><i class="fa-regular fa-paper-plane" ></i>
                            </button>
                        </div>
                    </div>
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
    const composeNextButton = document.getElementById("newsletter-compose-next");
    const previewFrames = [
        document.getElementById("newsletter-compose-preview"),
        document.getElementById("newsletter-send-preview"),
    ];
    const previewSummaries = [
        document.getElementById("newsletter-compose-preview-summary"),
        document.getElementById("newsletter-send-preview-summary"),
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
        groupIds: Array.from(groupsContainer.selectedOptions, (option) => option.value),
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
                groupsContainer.append(new Option("No groups are available.", ""));
                groupsContainer.disabled = true;
                return;
            }

            for (const group of data.groups) {
                const option = new Option(group.name, String(group.id));
                option.selected = defaultSelectedIds.has(String(group.id));
                groupsContainer.append(option);
            }

            if (typeof window.TomSelect !== "undefined" && !groupsContainer.tomselect) {
                new window.TomSelect(groupsContainer, {
                    plugins: ["remove_button"],
                    maxItems: null,
                    create: false,
                    placeholder: "Search and select groups...",
                    onChange: () => {
                        invalidatePreview();
                        status.className = "alert d-none";
                        loadAudience();
                    },
                });
            } else if (!groupsContainer.tomselect) {
                groupsContainer.addEventListener("change", () => {
                    invalidatePreview();
                    status.className = "alert d-none";
                    loadAudience();
                });
            }

            await loadAudience();
        } catch (error) {
            groupsContainer.replaceChildren(new Option(error.message, ""));
            groupsContainer.disabled = true;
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
                summary.textContent = `${recipientCount} eligible recipient(s) will receive this preview.`;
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

    document.querySelectorAll("#newsletter-sections [data-bs-toggle=\"tab\"]").forEach((tab) => {
        tab.addEventListener("shown.bs.tab", () => {
            document.querySelectorAll("#newsletter-sections .step-item").forEach((step) => {
                step.classList.remove("active");
            });
            tab.closest(".step-item").classList.add("active");
        });
    });
    document.querySelectorAll(".newsletter-step-nav").forEach((button) => {
        button.addEventListener("click", () => {
            const tab = document.querySelector(button.dataset.newsletterTab);
            bootstrap.Tab.getOrCreateInstance(tab).show();
        });
    });
    document.getElementById("newsletter-compose-preview-tab").addEventListener("shown.bs.tab", loadPreview);
    document.getElementById("newsletter-send-tab").addEventListener("shown.bs.tab", loadPreview);
    templateInput.addEventListener("change", () => {
        invalidatePreview();
        templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";
        loadPreview();
    });
    templateDescription.textContent = templateInput.selectedOptions[0]?.dataset.description || "";

    for (const field of [subjectInput, bodyInput]) {
        field.addEventListener("input", () => {
            invalidatePreview();
        });
    }
    subjectInput.addEventListener("input", () => {
        composeNextButton.disabled = subjectInput.value.trim() === "";
    });
    composeNextButton.disabled = subjectInput.value.trim() === "";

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
