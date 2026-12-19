# lambdatt-php/iam

A SplitPHP Framework plugin for an Identity and Access Management system.

---

## Installation

Install via Composer:

```bash
composer require lambdatt-php/iam
```

Run the Migrations:
```bash
php console migrations:apply --module=iam
```

**PS: this can only be installed on a SplitPHP Framework project. For more information refer to: https://github.com/splitphp/core**

## Usage:

### Setup command

The `iam:setup` command seeds permissions, teams, access profiles and users from a
JSON settings file. Point the `IAM_SETTINGS_FILEPATH` environment variable at the file
(resolved relative to the project `ROOT_PATH`), then run:

```bash
php console iam:setup
```

The command is **idempotent** — it can be re-run safely. See
[`iam.settings.example.json`](./iam.settings.example.json) for a complete example.

#### Permission domain

Permissions are identified by a unique `tag` and have a human-readable `title` (table
`IAM_PERMISSION`). A permission may also declare one or more `parents`: all listed parent
permissions are required dependencies of that permission. For example, an export permission
may depend on both a read permission and a reporting permission.

Parent tags must identify existing permissions. In a setup file, declare parent permissions
before the permissions that depend on them. Repeated parent tags are deduplicated, while
self-references and parent links that would create a cycle are silently omitted. Permission
records returned by the service expose their parents in a `parents` list.

Access profiles are associated with permissions (table `IAM_ACCESSPROFILE_PERMISSION`), and
users are associated with profiles (table `IAM_ACCESSPROFILE_USER`). Use
`iam/permission->requireAny('<tag>')` when any one of the requested permissions is sufficient,
or `iam/permission->requireAll([...])` when every requested permission is required. Users
assigned to an administrative access profile (`do_is_admin = 'Y'`) are treated as admins and
bypass permission checks; super-admins continue to have this behavior as well. The
`iam:setup` JSON schema does not currently expose the administrative-profile flag.

`attachPermissions()` and the setup command both expand requested permissions to include all
their ancestors. `detachPermissions()` removes the requested permissions and their dependent
descendants. Since all parents are required, a descendant is removed when any of its required
parent permissions is detached.

For setup, the profile `permissions` list remains declarative: the resulting associations match
the requested tags plus their graph ancestors exactly. Parent tags do not need to be repeated
in the profile's list.

#### Settings file schema

```jsonc
{
  // 1. Permission catalog — upserted into IAM_PERMISSION, keyed by "tag".
  "permissions": [
    { "tag": "orders.read", "title": "Read Orders" },
    { "tag": "reports.export", "title": "Export Reports" },
    {
      "tag": "orders.export",
      "title": "Export Orders",
      "parents": ["orders.read", "reports.export"]
    }
  ],

  // 2. Teams — upserted into IAM_USERTEAM, keyed by "tag".
  "teams": [
    { "tag": "sales", "name": "Sales", "description": "Sales team." }
  ],

  // 3. Access profiles — upserted by "tag" (then "name").
  "accessprofiles": [
    {
      "tag": "manager",
      "name": "Manager",
      "description": "...",
      // Desired-state list of permission tags, or "*" for every known permission.
      "permissions": ["orders.export"]
    }
  ],

  // 4. Users — upserted by "username" (then "email").
  "users": [
    {
      "username": "root",
      "email": "root@example.com",
      "first_name": "Root",
      "last_name": "Admin",
      // "generate(<algo>, uniqid)" hashes a random uniqid; any other string is the raw password.
      "password": "generate(sha256, uniqid)",
      "hidden": "N",
      "multi_session": "Y",
      "session_timeout": 3600,
      "accessprofile_tags": ["manager"],
      "team_tags": ["sales"]
    }
  ]
}
```

| Key | Matched/keyed by | Notes |
|-----|------------------|-------|
| `permissions[]` | `tag` | `title` defaults to `tag`; title is kept in sync on re-run. |
| `teams[]` | `tag` | `name`/`description` updated on re-run. |
| `accessprofiles[]` | `tag`, then `name` | `permissions` is a **declarative desired-state**. |
| `users[]` | `username`, then `email` | Profiles/teams linked by their `tag`. Existing users keep their data (only `multi_session` is re-synced). |

> **Declarative permission sync:** when an access profile declares `permissions`, setup expands
> the list with all graph ancestors, then makes its associations match that resolved set
> *exactly* — other permissions are **detached**, including any attached out-of-band via the
> API/UI. Omit the `permissions` key to leave existing associations untouched. `"*"` resolves
> to every permission present in `IAM_PERMISSION` at that point in the run (which is why the
> catalog is processed first).