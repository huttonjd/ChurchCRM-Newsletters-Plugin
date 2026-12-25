# ChurchCRM Newsletters

This community plugin lets a user with email permissions compose an HTML
newsletter and queue it for people who belong to selected ChurchCRM groups.
Recipients come from a selected group. `Partner Active` and
`Email Active` are selected by default when available.

## Features

- HTML source and preview tabs
- Subject field
- Selectable Simple, Announcement, and Church Newsletter layouts that wrap the
  message body
- Admin-only tools to add, edit, and delete templates, including built-in ones
- Group selection with recipient matching across every selected group
- Recipient count and preview before sending
- Explicit confirmation before queueing
- Uses ChurchCRM's recipient resolver and email queue, which honor do-not-email
  settings, skip deceased or inactive people, deduplicate addresses, and record
  email history
- Queues newsletters for ChurchCRM's bounded background delivery process

The HTML body is sanitized by ChurchCRM's HTML Purifier configuration. Only the
tags and attributes allowed by `InputUtils::sanitizeHTML()` are retained.

The `jic2017newsletter` template reads `beforebody.html` and `afterbody.html`
from `templates/JIC 2017 Newletter/`. Those files provide the email layout,
banner, brochure link, and footer; the sanitized message body is placed between
them and appears in both preview and the queued email.

Template management is restricted to ChurchCRM administrators. Templates are
stored as HTML and JSON files inside the plugin's `templates/` directory.

## Install

Copy this plugin directory into `src/plugins/community/newsletters/`, then
enable **Newsletters** from **Admin → Plugins**. The ChurchCRM email service
must be configured and enabled for queued newsletters to be delivered.

The URL installer also requires this plugin to be reviewed and listed in the
ChurchCRM approved-plugin registry. A release ZIP must have a single top-level
directory named `newsletters`.

## Capabilities

The plugin reads ChurchCRM group memberships, queues email through ChurchCRM's
mailer, and lets administrators write template files inside the plugin's
`templates/` directory. A registry submission should declare `db.read`,
`email.send`, `network.inbound`, and `fs.write`; it does not send to external
services or write outside its own directory.
