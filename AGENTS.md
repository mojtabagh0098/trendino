# Git Workflow Rules

- Never push directly to `main`. Put changes on a feature branch and report the branch name; the owner merges.
- Never commit secrets (wp-config, .env, keys, database dumps, API tokens). If one shows up in `git status`, stop and report it.
- Review `git diff` and `git status` before committing. Stage only files related to the requested change; do not use `git add -A`.
- Use Conventional Commits (`feat:`, `fix:`, `refactor:`, `perf:`, `style:`, `docs:`, `test:`, `chore:`).
- Never force push, amend published commits, or rewrite history.
- Never discard, reset, or overwrite existing user changes.
- Do not commit or push unless the user asks for it.
- If tests cannot run, say so in the report.
