# GSCDorm — Git automation

Never leave work uncommitted or unpushed again.

## 1. Auto-push (installed ✅)

Every commit is pushed to `origin/<branch>` automatically by a
`post-commit` git hook. You never have to type `git push`.

```powershell
# (re)install the hook — run once per machine / after a fresh clone
powershell -ExecutionPolicy Bypass -File scripts/install-hooks.ps1

# remove it
Remove-Item .git/hooks/post-commit
```

The hook **always exits 0**, so a failed push (offline, no permission)
never breaks your commit — it just warns you and you push later.

## 2. Auto-commit watcher (optional)

Runs in the background and commits any change that has been quiet for a
while; the hook above then pushes it.

```powershell
# start watching (Ctrl+C to stop)
powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1

# emit one commit for whatever is pending right now, then exit
powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -Once

# tune the timings
powershell -ExecutionPolicy Bypass -File scripts/autocommit.ps1 -IntervalSeconds 10 -QuietSeconds 30
```

| Parameter | Default | Meaning |
|---|---|---|
| `-IntervalSeconds` | `5` | how often the repo is checked |
| `-QuietSeconds` | `15` | how long changes must be idle before committing |
| `-MessagePrefix` | `chore(auto)` | prefix for the generated commit message |
| `-Once` | off | do a single pass, then exit |

Commit messages look like:

```
chore(auto) : 3 file(s) changed
```

Activity is logged to `scripts/autocommit.log` (git-ignored).

## 3. Docker helper

`scripts/docker.ps1` is the short form of the Docker commands in the main
[README's 🐳 Docker chapter](../README.md#-docker):

```powershell
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 up
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 artisan "migrate:fresh --seed"
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 logs app
powershell -ExecutionPolicy Bypass -File scripts/docker.ps1 down -Volumes
```

Nothing handed to `artisan` / `composer` goes in unquoted - PowerShell would read
`--seed` as one of the script's own parameters.

## Tips

- Run the watcher in a **separate terminal** so it doesn't block your work.
- If the repo lives inside **OneDrive**, pause syncing while working —
  OneDrive has silently reverted source files in this project before.
- `backend/.gitignore` already excludes `node_modules/`, `vendor/`,
  `.env` and `public/build`, so `git add -A` never picks up junk.
