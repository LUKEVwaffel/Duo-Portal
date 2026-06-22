# Duo Client Portal

A WordPress plugin that gives web design agencies a white-labeled client portal — onboarding, milestones, deliverables, file sharing, contracts, reporting, and inbox — all in one place.

---

## Requirements

- WordPress 6.0+
- PHP 7.4+
- MySQL 5.7+ / MariaDB 10.3+

---

## Installation (Awaken Creative)

### 1. Upload the plugin

1. In WordPress admin go to **Plugins → Add New → Upload Plugin**
2. Choose `duo-client-portal.zip` and click **Install Now**
3. Click **Activate Plugin**

The plugin creates all database tables and registers the `/portal` URL automatically on activation.

### 2. Configure settings

Go to **Settings → Duo Portal** and fill in:

| Field | What it does |
|---|---|
| Agency name | Appears as the email sender name (e.g. "Awaken Creative") |
| From email | Reply-to address on all client notification emails |
| Portal name | Text shown in the portal header — default is "Client Portal" |
| Logo URL | URL to your logo image (PNG/SVG, under 120px tall) — replaces the default icon |
| Primary color | Hex color for buttons and accents — set to your brand color |

Click **Save Settings**.

### 3. Verify the portal URL

The portal lives at `https://yoursite.com/portal` by default.

To use a different slug, add this to `wp-config.php` **before** activating the plugin:

```php
define( 'DUO_PORTAL_SLUG', 'client-area' );
```

### 4. Create your first client

1. Open the portal at `/portal`
2. Go to **Clients → + New Client**
3. Enter the client/business name and click **Create**

The portal automatically generates an onboarding checklist and 7 project phases.

### 5. Invite the client

On the client's detail page, click **Invite Client**. Enter their email address and click **Send Invite**. This will:

- Create a WordPress user with the `duo_client` role
- Email them a temporary password and a direct link to their portal
- Link their account to the client record

When they log in they land directly on their overview page with a simplified navigation.

---

## Staff accounts

1. Go to **Users → Add New** and assign the role **Duo Staff**
2. On any client's detail page, use the **Staff** section to assign them
3. Staff see only their assigned clients on the dashboard, client list, and inbox

---

## White-labeling

- **Portal name** and **Logo URL** replace the default "Duo Portal" branding everywhere
- **Primary color** sets the button/accent color to your brand color
- All configured in **Settings → Duo Portal**

---

## Flare — Error Reporting

When something breaks in the portal:

- JS errors are caught automatically and emailed to the admin
- Users can click the **flag (⚑)** button in the header to submit a manual report
- View and resolve events under **Settings → Duo Portal → Flare**

---

## Email automations

Daily cron at 8:00 AM sends:

| Email | Cadence | Controlled by |
|---|---|---|
| Overdue milestones | Daily | Per-client toggle on client detail page |
| Waiting on client | Every 3 days | Per-client toggle |
| Reports due | 48h before due date | Per-client toggle |

---

## Upgrading

Upload and activate the new version. The database schema upgrades automatically — no manual migration needed.

---

## Development

```bash
npm install
npm run start    # Watch mode
npm run build    # Production build
```

---

## Support

Built by Duo Creative Studio. Contact Luke for support.
