# ChurchCRM Newsletters

The Newsletters community plugin provides a guided workflow for composing and
queueing HTML email newsletters for ChurchCRM groups.

## Features

- Compose an email with a subject and an HTML message body
- Preview the complete message in the selected layout
- Choose from Simple, Announcement, or Church Newsletter layouts
- Select multiple groups from the Send step
- Display the eligible recipient count and skipped-recipient reasons
- Require a final preview and explicit confirmation before queueing
- Queue mail through ChurchCRM's existing email service and delivery process
- Let administrators create, edit, delete, and set a default template

The HTML body is sanitized with `InputUtils::sanitizeHTML()` before preview and
queueing. Unsupported tags and attributes are removed according to
ChurchCRM's HTML Purifier configuration.

## Requirements

- ChurchCRM 7.1.0 or newer
- The ChurchCRM email feature enabled and configured
- Access through the ChurchCRM email permission
- Administrator access for template management

Without outgoing email configuration, the plugin will not queue newsletters.

## Installation

1. Copy the plugin directory to `src/plugins/community/newsletters/`.
2. Open **Admin → Plugins** in ChurchCRM.
3. Enable **Newsletters**.

For the URL installer or release distribution, the plugin must be approved and
listed in the ChurchCRM plugin registry. A release ZIP must contain one
top-level directory named `newsletters`.

## Using the plugin

Open **Communication → Newsletters → Send Newsletter**.

1. Choose an email template.
2. Enter a subject.
3. Enter the HTML message body.
4. Open the Preview tab to review the rendered email.
5. Open the Send tab and select one or more groups.
6. Review the eligible recipient count and final preview.
7. Select **Send** and confirm the recipient count.

The plugin creates an email batch and records the send history through
ChurchCRM. Delivery is handled by ChurchCRM's bounded background email process,
not by an external mailing service.

## Recipient rules

When more than one group is selected, recipients must belong to all selected
groups.

ChurchCRM's recipient resolver:

- Excludes deceased and inactive people
- Honors do-not-email settings
- Requires a usable email address
- Deduplicates recipients by email address
- Reports skipped people and reasons during the audience preview

The group list selects the ChurchCRM group named `Test` by default when exactly
one group has that name. The audience preview and send confirmation are both
required so that a changed recipient count cannot be sent without review.

## Managing templates

Open **Communication → Newsletters → Manage Templates**. This page is available
only to ChurchCRM administrators.

Built-in templates are stored under `templates/`:

- `simple`
- `announcement`
- `newsletter`

Each template directory contains:

- `template.json`: template ID, name, description, and default status
- `beforebody.html`: HTML placed before the newsletter body
- `afterbody.html`: HTML placed after the newsletter body

Administrators can add custom templates, edit any template, set a default
layout, and delete custom or built-in templates. Template names are limited to
100 characters, descriptions to 500 characters, and each HTML section to 100 KB.

The template preview uses sample newsletter content between the Before and
After Body HTML sections. Preview custom layouts before sending them to your
groups.

## Permissions and data access

Sending requires the ChurchCRM email permission (`bEmailMailto`). Template
management requires the ChurchCRM administrator role.

The plugin reads group memberships and person email information, queues email
through ChurchCRM's mailer, and writes template HTML and JSON files only inside
its own `templates/` directory. It does not contact an external mailing service.

A plugin registry submission should declare:

- `db.read`
- `email.send`
- `network.inbound`
- `fs.write`
