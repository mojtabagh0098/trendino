# Git Workflow Rules

After every change to theme files (PHP, JS, CSS, templates, `inc/`, `woocommerce/`, `assets/`), commit and push without asking the user for permission or a commit message.

1. Run `git status` and `git diff --ignore-cr-at-eol --stat`. Review the real changes.
2. Run `php -l` on changed PHP files and `node --check` on changed JS files. If a tool is missing, note it in the report.
3. Stage only the files changed for the current task. Do not use `git add -A`. Leave unrelated pre-existing changes unstaged and list them in the report.
4. Never stage secrets (`wp-config*.php`, `.env`, keys, SQL dumps, tokens). If one appears in `git status`, stop and report it.
5. Commit with a Conventional Commit message (`feat:`, `fix:`, `refactor:`, `perf:`, `style:`, `docs:`, `chore:`) that says what changed and why.
6. Push to the current branch's `origin` remote.
7. Verify with `git status` and `git log -1`. Report the commit hash, branch, push result, and files included.

## Limits

- Never force push, amend, rewrite history, reset, or discard user changes.
- If the push fails (auth, non-fast-forward, conflict), do not work around it. Report the exact error.
- Keep the existing line endings (many files are CRLF). Check with `file -b <path>` before editing.

## Development

For PDP, PHP AJAX, auth, and updater work, load the `trendino-theme-dev` skill first.
