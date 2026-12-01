# CI/CD for mmcityschool.com (cPanel)

Stop uploading zip/files by hand. Pick **one** path below.

| Method | Effort | Auto on `git push`? | Best when |
|---|---|---|---|
| **A. GitHub Actions + SSH** | Medium one-time setup | Yes | You want real CI/CD (recommended) |
| **B. cPanel Git Version Control** | Low | Manual click or webhook | SSH is awkward; you’re OK clicking “Update” |
| **C. FTP deploy action** | Low | Yes | Host has **no SSH** (slow, not recommended) |

This project ignores `vendor/` and `.env` in git — production must run **`composer install`** and keep its own `.env`.

---

## Recommended: A — GitHub Actions + SSH

Push to **`main`** → GitHub SSHs into cPanel → `git pull` → `scripts/cpanel-deploy.sh`.

Workflow file: [`.github/workflows/deploy-cpanel.yml`](../.github/workflows/deploy-cpanel.yml)

### One-time: server

**If `public_html` already has a manual upload** (you see “destination path '.' already exists”):

Do **not** `git clone` into `.`. Back up `.env`, then turn the folder into a git checkout:

```bash
cd ~/public_html
cp .env ~/.env.mmcityschool.backup
# optional: cp -a storage/app/public ~/storage_uploads_backup

git init
git remote add origin git@github.com:Damina-Tech/Multi-School-Management-System.git
git fetch origin main
git reset --hard origin/main

cp ~/.env.mmcityschool.backup .env
cp .htaccess.production .htaccess
chmod +x scripts/cpanel-deploy.sh
bash scripts/cpanel-deploy.sh
```

Set up the **deploy SSH key** below first so `git fetch` works. Use `git@github.com:...` — not HTTPS with your GitHub password.

**Fresh empty folder** (no existing site):

1. **Enable SSH** in cPanel (Terminal or SSH Access).
2. **Clone the repo** into the site folder (same path as document root):

```bash
cd ~
# If the folder already has a manual upload, back up .env first:
# cp public_html/.env ~/env.backup

cd /home/USERNAME/mmcityschool.com   # your document root
git clone git@github.com:Damina-Tech/Multi-School-Management-System.git .
git checkout main
```

3. **Restore production `.env`** (never from git):

```bash
cp ~/env.backup .env   # or create fresh — see MMcityschool_CPANEL_REDEPLOY.md
cp .htaccess.production .htaccess
chmod +x scripts/cpanel-deploy.sh
bash scripts/cpanel-deploy.sh
```

4. **Deploy SSH key** (read-only access to GitHub is enough for pull; deploy key needs read on repo):

```bash
ssh-keygen -t ed25519 -C "mmcityschool-deploy" -f ~/.ssh/github_deploy -N ""
cat ~/.ssh/github_deploy.pub
```

Add the public key in GitHub → repo → **Settings → Deploy keys → Add** (read-only).

Add to `~/.ssh/config`:

```
Host github.com
  IdentityFile ~/.ssh/github_deploy
  IdentitiesOnly yes
```

Test: `git pull origin main`

### One-time: GitHub repository secrets

Repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Secret | Example |
|---|---|
| `CPANEL_HOST` | `mmcityschool.com` or server IP |
| `CPANEL_SSH_USER` | cPanel username |
| `CPANEL_SSH_KEY` | Private key contents (the **Actions** runner key, not the deploy key above — see below) |
| `CPANEL_DEPLOY_PATH` | `/home/USERNAME/mmcityschool.com` |
| `CPANEL_SSH_PORT` | `22` (optional) |

**Two keys:**

1. **Deploy key** on server → lets the server `git pull` from GitHub.
2. **Actions SSH key** → lets GitHub Actions SSH **into** cPanel. Generate on your PC or server, add **public** key to cPanel → **SSH Access → Manage SSH Keys → Authorize**, store **private** key in `CPANEL_SSH_KEY`.

### Day-to-day

```bash
git add .
git commit -m "Your change"
git push origin main
```

GitHub → **Actions** tab → watch **Deploy to cPanel**. Site updates in ~1–2 minutes.

### What the deploy script does

[`scripts/cpanel-deploy.sh`](../scripts/cpanel-deploy.sh):

- Skips composer on this host (uses existing `vendor/`)
- `php artisan migrate --force`
- Clears config/cache/routes/views
- Fixes permissions on `storage` and `bootstrap/cache`
- Applies `.htaccess.production` if docroot still has `/school/` rewrite

It does **not** overwrite `.env`, uploaded files in `storage/app`, or Frontend CMS pagebuilder pages.

**Important:** pagebuilder JSON sync is **off by default**. Never set `CITY_SYNC_PAGEBUILDER=1` unless you intentionally want to replace live layouts. See [`CITY_PAGEBUILDER_DATA_SAFETY.md`](CITY_PAGEBUILDER_DATA_SAFETY.md).

---

## Alternative: B — cPanel Git only (no GitHub Actions)

1. cPanel → **Git Version Control** → **Create** → clone  
   `https://github.com/Damina-Tech/Multi-School-Management-System.git`
2. Repository path: e.g. `/home/USER/repositories/school`
3. Set **Deployment** target to `/home/USER/mmcityschool.com`
4. Edit [`.cpanel.yml`](../.cpanel.yml): replace `USERNAME` and paths.
5. Copy `.env` and `.htaccess.production` → `.htaccess` into deploy path once manually.
6. Each release: **Git Version Control → Pull or Deploy → Deploy HEAD Commit**.

Optional: GitHub **webhook** to cPanel pull URL (Advanced → Webhook URL in cPanel Git UI) for semi-automatic updates.

---

## Alternative: C — FTP (no SSH)

Use only if SSH is disabled. GitHub Action uploads changed files via FTPS; slower, no `composer` on server unless you commit `vendor/` (not recommended).

Not configured in this repo — prefer enabling SSH on the host.

---

## Branch and remotes

Deploy workflow triggers on **`main`**. Your local remotes:

- `origin` → `Damina-Tech/Multi-School-Management-System`
- `master` → `ararso1/School-Management-System`

Push to whichever repo you connected on the server / in GitHub Actions secrets.

---

## Checklist after first CI/CD deploy

- [ ] `https://mmcityschool.com/login` loads
- [ ] City officer login works (`docs/TEST_USERS.md`)
- [ ] `storage/logs/` no new 500 errors
- [ ] Cron still runs `schedule:run` (unchanged by deploy)

---

## Troubleshooting

| Problem | Fix |
|---|---|
| Action fails “permission denied (publickey)” | Authorize Actions public key in cPanel; check `CPANEL_SSH_KEY` |
| `git pull` fails on server | Add deploy key to GitHub; test SSH to github.com from server |
| `destination path '.' already exists` | Use `git init` + `git fetch` + `git reset --hard` (see above); do not clone into non-empty folder |
| `Password authentication is not supported` | Use SSH (`git@github.com:...`) with a deploy key, or HTTPS with a Personal Access Token — not your GitHub password |
| `composer: command not found` | Use full path in script: `/opt/cpanel/composer/bin/composer` or install composer in cPanel |
| Site 500 after deploy | `storage` permissions; missing `.env`; run deploy script manually and read `storage/logs/laravel-*.log` |
| `.htaccess` wrong | Ensure `.htaccess.production` deployed as `.htaccess` |

---

## Related

- [`MMcityschool_CPANEL_REDEPLOY.md`](MMcityschool_CPANEL_REDEPLOY.md) — first install
- [`CITY_CPANEL_DEPLOY.md`](CITY_CPANEL_DEPLOY.md) — subdomains / multi-school
