# Production automation

## Trust model
GitHub `main` is the source of truth. Main requires a pull request, successful `source-check` CI and resolved conversations; force pushes and deletion are disabled. The owner can merge a passing PR without requiring a second person. CI executes on GitHub-hosted runners, never a self-hosted production runner. No inbound webhook or server SSH credential is exposed to Actions.

The server polls the public repository. Only main is deployable; PR branches are never deployed. A main author can execute application code on this server, so repository access is production access. Review workflow and Composer dependency changes carefully.

## GitHub to production
A systemd user timer runs `/home/ubuntu/.local/lib/smart-vendor/deploy.py`. Releases live under `/var/www/smart-vendor-releases/`; nginx serves its `current/public` symlink using the resolved release path for PHP. The legacy `/var/www/smart-vendor` directory is retained, including shared private `.env` and storage. Editing that old source after cutover does not edit the current application.

Deployment uses a shared nonblocking lock, immutable commit selection, locked Composer dependencies with plugins/install scripts disabled, private PostgreSQL dump, source-drift detection, origin/public HTTPS login health checks and atomic release switching. Failed post-switch health restores the previous code target; it never automatically restores an older database over newer business data. New pending migrations block automatic deployment and require an operator-approved, backed-up schema change.

Old releases, snapshots and backups are retained, not automatically deleted. Monitor free disk space and establish a separately approved retention/off-site-backup policy. A custom-format dump is inspected with `pg_restore --list`; this is not a full restore rehearsal.

## Server to GitHub
`smart-vendor-source-sync.timer` inspects the deployed manifest. Two observations at least 30 seconds apart must agree. Only application source paths are captured; secrets, runtime files and private data are rejected. Source deletions or symlinks require manual handling. The service compares captured bytes against known production secrets without printing them, then pushes a unique `server-sync/*` branch with a repository-scoped SSH deploy key. A GitHub workflow opens a PR without checking out/executing branch code. Main is never automatically overwritten or merged.

The source detector is defense in depth, not a DLP guarantee: do not put vendor data or secrets inside code. New files are recognized only under allowlisted application directories; root scripts, workflows and operational files need normal GitHub PRs. Runtime changes through the web UI are database data and are not code changes.

Production source drift blocks subsequent deploys rather than silently discarding edits. After merging a captured PR, reconcile the live edit against its reviewed main version through an operator-approved release; don't reset/delete source blindly.

## Operations
```sh
systemctl --user list-timers 'smart-vendor-*'
journalctl --user -u smart-vendor-deploy.service -n 50
journalctl --user -u smart-vendor-source-sync.service -n 50
systemctl --user start smart-vendor-deploy.service
systemctl --user stop smart-vendor-deploy.timer smart-vendor-source-sync.timer
```

Failure units notify the owner's Telegram without raw logs/secrets. Notification delivery itself depends on Hermes credentials and network availability; inspect failed units too. Runtime automation is outside releases so a commit cannot directly replace the deploy orchestrator. Jobs run as the existing `ubuntu` owner with `NoNewPrivileges`/systemd restrictions, not root, but this is not strong isolation from other apps owned by that user. A dedicated Unix account and GitHub App are the next step for multi-tenant or higher-assurance hosting. A repository write deploy key cannot be scoped to one branch; main branch protection provides the branch boundary.
