# Git Workflow Rules

After completing any code changes, ALWAYS follow this workflow automatically without asking the user for permission:

1. Run all relevant tests and verify their results.

2. Inspect all changes using `git diff`, including staged and unstaged changes.

3. Check `git status` to identify all modified, added, deleted, and untracked files.

4. Review ALL pending changes in the repository, regardless of who made them.

5. Generate a concise, meaningful commit message that accurately describes all changes. Use Conventional Commits when applicable:
   - `feat:` for new features
   - `fix:` for bug fixes
   - `refactor:` for code restructuring
   - `perf:` for performance improvements
   - `style:` for formatting or styling changes
   - `docs:` for documentation changes
   - `test:` for tests
   - `chore:` for maintenance and configuration changes

6. Stage ALL changes in the repository, including:
   - Changes made by the user.
   - Changes made by the AI agent.
   - Newly created files and directories.
   - Modified and deleted files.

   Use `git add -A` to stage all changes.

7. Commit all staged changes using the automatically generated commit message.

8. Push the commit to the current branch's configured remote.

9. Verify that the push was successful and check the final Git status.

10. Provide a summary including:
    - All committed files and changes.
    - Tests executed and their results.
    - Generated commit message.
    - Commit hash.
    - Push status and target branch.

## Important Rules

- NEVER ask the user for permission to commit or push.
- NEVER ask the user to provide a commit message.
- ALWAYS commit and push ALL pending repository changes, regardless of who created them.
- NEVER exclude user-created changes or pre-existing modifications.
- NEVER amend previous commits.
- NEVER force push.
- NEVER discard, reset, overwrite, or revert existing user changes.
- If tests fail, investigate and fix the issues before committing.
- If tests cannot be executed, report the reason and proceed with the commit if the changes can otherwise be safely reviewed.
- If there are merge conflicts, authentication issues, or push failures, do not force push or overwrite remote changes. Report the problem.
- If there are no pending changes, skip the commit and push steps.
- Always preserve the existing Git history.