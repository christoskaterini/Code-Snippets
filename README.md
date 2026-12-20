# Code-Snippets

Shared WordPress snippets synced into Fluent Snippets from GitHub.

## Folder layout

```text
Code-Snippets/
├── fluent-github-sync.php   # Paste this once into Fluent Snippets on each site
└── snippets/
    ├── mailrelay/
    ├── rss/
    ├── woocommerce/
    └── wp-admin/
```

Any new folder you add inside `snippets/` shows up automatically in the sync screen on your sites.

## Setup on a WordPress site

1. Open **Fluent Snippets** and create a new PHP snippet.
2. Paste the contents of `fluent-github-sync.php`.
3. Set **Run at** to **Admin Only** and publish it.
4. Go to **Settings > GitHub Snippet Sync**.
5. Check the repo (`christoskaterini/Code-Snippets`), branch (`main`), and folder (`snippets`).
6. If the repo is private, add a GitHub token (see below). If it's public, leave it blank.
7. Click **Save Settings**, then **Check for Updates / Fetch Folders**.
8. Check any folders you want to exclude on that site (for example `woocommerce` on a non-shop site) and save again.
9. Select the snippets you want and click **Sync Selected Snippets**.

Synced files are saved as `lib-*.php` inside `wp-content/fluent-snippet-storage/`. Your local snippets aren't touched, new synced snippets start as **Draft**, and updating an existing snippet keeps its current **Published/Draft** status.

## GitHub token (private repos only)

GitHub doesn't create one automatically — you generate it once:

1. On GitHub, click your profile picture (top right) > **Settings**.
2. Scroll down the left menu to **Developer settings**.
3. Go to **Personal access tokens > Fine-grained tokens**.
4. Click **Generate new token**.
5. Give it a name (e.g. `wp-snippet-sync`) and pick an expiration.
6. Under **Repository access**, choose **Only select repositories** and pick `Code-Snippets`.
7. Under **Permissions > Repository permissions**, set **Contents** to **Read-only**.
8. Click **Generate token** and copy it right away (GitHub only shows it once).
9. Paste it into **Settings > GitHub Snippet Sync > GitHub Token** and save.

If you prefer not to store the token in the database, you can put it in `wp-config.php` instead:

```php
define( 'CK_FS_SYNC_TOKEN', 'github_pat_...' );
```

## Notes

- To add a new snippet, drop a `.php` file inside any subfolder under `snippets/` and push to GitHub.
- After syncing, open **Fluent Snippets** once so it refreshes its index.
- The sync snippet won't overwrite itself (`fluent-github-sync.php`). If you update the sync snippet itself, update it manually in Fluent Snippets.
