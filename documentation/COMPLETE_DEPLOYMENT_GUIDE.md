# Autocare - Complete Deployment & Operations Guide

Complete guide covering **initial deployment**, **manual updates**, and **automated CI/CD** for the Autocare Laravel 11 billing system on cPanel subdomain: **autocare.haitomnsgroups.com**

---

## Table of Contents

### Part 1: Initial Deployment
1. [Prerequisites](#1-prerequisites)
2. [Prepare Project for Production](#2-prepare-project-for-production)
3. [Create Database on cPanel](#3-create-database-on-cpanel)
4. [Create Subdomain on cPanel](#4-create-subdomain-on-cpanel)
5. [Upload Files to cPanel](#5-upload-files-to-cpanel)
6. [Configure Environment](#6-configure-environment)
7. [Run Migrations](#7-run-migrations)
8. [Set Permissions](#8-set-permissions)
9. [Storage Link (Product Images)](#9-storage-link-for-product-images)
10. [SSL Certificate](#10-ssl-certificate)
11. [Final Checklist](#11-final-checklist)

### Part 2: Manual Updates
12. [Before You Update](#12-before-you-update)
13. [Update via Git (Recommended)](#13-update-via-git-recommended)
14. [Update via Manual File Upload (FTP/SFTP)](#14-update-via-manual-file-upload-ftpsftp)
15. [Update via Deployment Script](#15-update-via-deployment-script)
16. [What Gets Updated vs What Stays Safe](#16-what-gets-updated-vs-what-stays-safe)

### Part 3: Automated CI/CD with GitHub Actions
17. [CI/CD Overview](#17-cicd-overview)
18. [Set Up SSH Access on cPanel](#18-set-up-ssh-access-on-cpanel)
19. [Set Up Git Repository on the Server](#19-set-up-git-repository-on-the-server)
20. [Add GitHub Secrets](#20-add-github-secrets)
21. [Create the GitHub Actions Workflow](#21-create-the-github-actions-workflow)
22. [Create Server-Side Deploy Script (Optional)](#22-create-server-side-deploy-script-optional)
23. [Push & Test](#23-push--test)
24. [Alternative: Deploy via FTP (No SSH)](#24-alternative-deploy-via-ftp-no-ssh)

### Part 4: Reference
25. [Rollback Procedures](#25-rollback-procedures)
26. [Maintenance Commands](#26-maintenance-commands)
27. [Troubleshooting](#27-troubleshooting)
28. [Quick Reference](#28-quick-reference)

---

# Part 1: Initial Deployment

---

## 1. Prerequisites

Before deploying, ensure your hosting meets these requirements:

| Requirement | Minimum Version |
|-------------|-----------------|
| PHP | 8.4 |
| MySQL | 5.7 |
| Composer | Available via SSH or locally |


### Check PHP Version on cPanel
1. Go to **cPanel → Select PHP Version**
2. Select PHP 8.2 or 8.4
3. Enable required extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `xml`

---

## 2. Prepare Project for Production

### Step 1: On Your Local Machine

Open PowerShell and run:

```powershell
# Navigate to project folder
cd D:\Autocare

# Install production dependencies only
composer install --optimize-autoloader --no-dev

# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Generate optimized files for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 2: Create Production .env File

Create a new file called `.env.production` with these settings:

```env
APP_NAME="Autocare Billing"
APP_ENV=production
APP_KEY=base64:YOUR_APP_KEY_HERE
APP_DEBUG=false
APP_TIMEZONE=Asia/Kathmandu
APP_URL=https://autocare.haitomnsgroups.com

# Database (update with your cPanel credentials)
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=haitomns_autocare
DB_USERNAME=haitomns_autocare
DB_PASSWORD=YOUR_DATABASE_PASSWORD

# Session & Cache
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

# Logging
LOG_CHANNEL=single
LOG_LEVEL=error

# Mail (configure if needed)
MAIL_MAILER=smtp
MAIL_HOST=mail.haitomnsgroups.com
MAIL_PORT=465
MAIL_USERNAME=noreply@haitomnsgroups.com
MAIL_PASSWORD=your_email_password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@haitomnsgroups.com
MAIL_FROM_NAME="Autocare Billing"
```

### Step 3: Get Your App Key

Run this command and copy the key:

```powershell
php artisan key:generate --show
```

Paste the generated key (e.g., `base64:xxxxx...`) into the `.env.production` file.

---

## 3. Create Database on cPanel

### Step 1: Login to cPanel
Go to: `https://haitomnsgroups.com:2083` (or your cPanel URL)

### Step 2: Create MySQL Database
1. Go to **MySQL® Databases**
2. Under "Create New Database":
   - Enter database name: `autocare`
   - This will become: `haitomns_autocare` (cPanel adds prefix)
   - Click **Create Database**

### Step 3: Create Database User
1. Under "MySQL Users → Add New User":
   - Username: `autocare` (becomes `haitomns_autocare`)
   - Password: Generate a strong password and **SAVE IT**
   - Click **Create User**

### Step 4: Add User to Database
1. Under "Add User To Database":
   - Select user: `haitomns_autocare`
   - Select database: `haitomns_autocare`
   - Click **Add**
2. On privileges page, check **ALL PRIVILEGES**
3. Click **Make Changes**

---

## 4. Create Subdomain on cPanel

1. Go to **cPanel → Domains** (or **Subdomains** in older cPanel)
2. Click **Create A New Domain**
3. Enter: `autocare.haitomnsgroups.com`
4. **Document Root**: `/home/haitomns/autocare.haitomnsgroups.com`
   - Or it may auto-set to `/home/haitomns/public_html/autocare`
5. Click **Submit**

**Note:** Remember the document root path - you'll need it!

---

## 5. Upload Files to cPanel

### File Structure for Subdomain

Your cPanel file structure should look like this:

```
/home/haitomns/
│
├── autocare.haitomnsgroups.com/    ← Subdomain document root (PUBLIC)
│   ├── index.php                     ← Modified Laravel index.php
│   ├── .htaccess                     ← Laravel's public .htaccess
│   ├── favicon.ico
│   ├── robots.txt
│   └── storage/                      ← Symlink to ../autocare-app/storage/app/public
│
└── autocare-app/                   ← Laravel application (PRIVATE - outside subdomain)
    ├── app/
    ├── bootstrap/
    ├── config/
    ├── database/
    ├── resources/
    ├── routes/
    ├── storage/
    ├── vendor/
    ├── .env
    ├── artisan
    └── composer.json
```

### Step-by-Step Upload Process

#### Step 1: Create ZIP of Project Folder

On your local machine, compress the project folder into a ZIP file named `autocare-app.zip`.

**Using Windows:**
1. Right-click on your project folder
2. Select "Send to → Compressed (zipped) folder"
3. Rename to `autocare-app.zip`

#### Step 2: Upload to cPanel

1. Go to **cPanel → File Manager**
2. Navigate to `/home/haitomns/` (your home directory)
3. Click **Upload** in the toolbar
4. Upload `autocare-app.zip`
5. Once uploaded, right-click the ZIP file → **Extract**
6. Rename extracted folder to `autocare-app`

#### Step 3: Create Modified index.php

1. In File Manager, navigate to `/home/haitomns/autocare.haitomnsgroups.com/`
2. Delete any existing files (like default index.html)
3. Click **+ File** → Create new file named `index.php`
4. Right-click `index.php` → **Edit** → Paste this code:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../autocare-app/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../autocare-app/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../autocare-app/bootstrap/app.php')
    ->handleRequest(Request::capture());
```

5. Click **Save Changes**

#### Step 4: Create .htaccess File

1. In the same folder (`autocare.haitomnsgroups.com/`)
2. Click **+ File** → Create `.htaccess`
3. Edit and paste:

```apache
# Force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

4. Click **Save Changes**

---

## 6. Configure Environment

### Upload .env File

1. Go to File Manager → `/home/haitomns/autocare-app/`
2. If `.env` file exists, right-click → **Edit**
3. If not, click **+ File** → Create `.env`
4. Paste your production environment settings:

```env
APP_NAME="Autocare Billing"
APP_ENV=production
APP_KEY=base64:YOUR_KEY_FROM_STEP_3
APP_DEBUG=false
APP_TIMEZONE=Asia/Kathmandu
APP_URL=https://autocare.haitomnsgroups.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=haitomns_autocare
DB_USERNAME=haitomns_autocare
DB_PASSWORD=YOUR_DATABASE_PASSWORD_HERE

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

LOG_CHANNEL=single
LOG_LEVEL=error

MAIL_MAILER=smtp
MAIL_HOST=mail.haitomnsgroups.com
MAIL_PORT=465
MAIL_USERNAME=noreply@haitomnsgroups.com
MAIL_PASSWORD=your_email_password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@haitomnsgroups.com
MAIL_FROM_NAME="Autocare Billing"
```

5. Click **Save Changes**

---

## 7. Run Migrations

### Method 1: Using cPanel Terminal (Recommended)

1. Go to **cPanel → Terminal**
2. Run these commands:

```bash
# Navigate to Laravel folder
cd ~/autocare-app

# Clear all caches
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Generate optimized files for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run migrations
rm -rf public/storage
php artisan storage:link

php artisan migrate --force

# Create storage link (may need manual method below)
php artisan storage:link

# Seed roles and permissions
php artisan db:seed --class=RolesAndPermissionsSeeder
```

## 8. Set Permissions

### Via cPanel Terminal:

```bash
cd ~/autocare-app

# Set directory permissions
find . -type d -exec chmod 755 {} \;

# Set file permissions
find . -type f -exec chmod 644 {} \;

# Make storage and cache writable
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# Ensure storage directories exist
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/framework/cache
mkdir -p storage/logs
mkdir -p storage/app/public
mkdir -p storage/app/public/products
```
---

## 9. Final Checklist

After deployment, verify:

- [ ] Site loads at `https://autocare.haitomnsgroups.com`
- [ ] Login page works
- [ ] Can register a new account
- [ ] Can create bills, quotations, products
- [ ] Product images upload and display correctly
- [ ] PDF download works for bills
- [ ] Dark mode toggle works
- [ ] No errors in `autocare-app/storage/logs/laravel.log`

---

# Part 2: Manual Updates

---

## 12. Before You Update

### ⚠️ Important: Backup First

#### 1. Backup Your Database (Recommended)

#### 2. Backup Uploaded Files

---

## 13. Update via Git (Recommended)

If your server is connected to Git:

### Step 1: SSH into Your Server

```bash
ssh user@your-server-ip
```

### Step 2: Navigate to Your Application Directory

```bash
cd ~/autocare-app
```

### Step 3: Put Application in Maintenance Mode

```bash
php artisan down
```

This shows a "503 Service Unavailable" page to users while you update.

### Step 4: Pull Latest Changes

```bash
git pull origin master
```

### Step 5: Install/Update Dependencies (If composer.json changed)

```bash
composer install --no-dev --optimize-autoloader
```

### Step 6: Run Migrations (If there are new migrations)

```bash
php artisan migrate --force
```

> The `--force` flag is required in production

### Step 7: Clear and Rebuild Caches

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Rebuild caches for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 8: Bring Application Back Online

```bash
php artisan up
```

---

## 14. Update via Manual File Upload (FTP/SFTP)

If you're not using Git:

### Step 1: Identify Changed Files

Only upload files that have changed. Example for a typical update:

```
resources/views/layouts/app.blade.php
resources/views/pdf/bill.blade.php
resources/views/pdf/quotation.blade.php
app/Http/Middleware/PreserveTabParameter.php
bootstrap/app.php
```

### Step 2: Put Application in Maintenance Mode

SSH into server and run:

```bash
php artisan down
```

Or create a file named `down` in `storage/framework/`:

```bash
touch storage/framework/down
```

### Step 3: Upload Changed Files via SFTP

Use an SFTP client (FileZilla, WinSCP, etc.):

1. Connect to your server
2. Navigate to your application directory
3. Upload only the changed files to their respective locations
4. Maintain the same folder structure

### Step 4: Clear Caches on Server

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

### Step 5: Bring Application Back Online

```bash
php artisan up
```

Or remove the down file:

```bash
rm storage/framework/down
```

---

## 15. Update via Deployment Script

Create a deployment script on your server for easy updates:

### Create the Script

```bash
nano ~/deploy.sh
```

Add this content:

```bash
#!/bin/bash

# Configuration
APP_DIR="/home/haitomns/autocare-app"
BRANCH="master"

echo "🚀 Starting deployment..."

cd $APP_DIR

# Maintenance mode
echo "📴 Entering maintenance mode..."
php artisan down

# Pull latest changes
echo "📥 Pulling latest changes..."
git pull origin $BRANCH

# Install dependencies (uncomment if needed)
# echo "📦 Installing dependencies..."
# composer install --no-dev --optimize-autoloader

# Run migrations (uncomment if needed)
# echo "🗃️ Running migrations..."
# php artisan migrate --force

# Clear caches
echo "🧹 Clearing caches..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear

# Rebuild caches
echo "🔧 Rebuilding caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Back online
echo "✅ Bringing application online..."
php artisan up

echo "🎉 Deployment complete!"
```

### Make it Executable & Run

```bash
chmod +x ~/deploy.sh
~/deploy.sh
```

---

## 16. What Gets Updated vs What Stays Safe

### ✅ SAFE - Will NOT be affected:

| Item | Location | Why It's Safe |
|------|----------|---------------|
| Database | MySQL/PostgreSQL | Stored separately, not in code |
| Uploaded files | `storage/app/public/` | Not tracked by Git |
| Environment config | `.env` file | Not tracked by Git |
| User sessions | `storage/framework/sessions/` | Not tracked by Git |
| Logs | `storage/logs/` | Not tracked by Git |

### 🔄 UPDATED - Will be replaced:

| Item | Location |
|------|----------|
| PHP code | `app/` |
| Blade views | `resources/views/` |
| Routes | `routes/` |
| Config files | `config/` |
| Migrations | `database/migrations/` |
| Public assets | `public/` (except uploads) |
| Composer dependencies | `vendor/` |

---

# Part 3: Automated CI/CD with GitHub Actions

---

## 17. CI/CD Overview

**What happens when you `git push origin master`:**

```
You push code → GitHub Actions triggered → SSH into cPanel server → Pull latest code →
Run composer install → Run migrations → Clear all caches → Rebuild caches → Done ✅
```

Your site at `autocare.haitomnsgroups.com` will be updated automatically within ~1-2 minutes.

### Prerequisites for CI/CD

- [x] Your Laravel app is already deployed and running on cPanel
- [x] Your code is pushed to a GitHub repository
- [x] SSH access is enabled on your cPanel hosting
- [x] You know your cPanel credentials

---

## 18. Set Up SSH Access on cPanel

### 18.1 Enable SSH on cPanel

1. Login to cPanel: `https://haitomnsgroups.com:2083`
2. Go to **Security → SSH Access** (or **Terminal**)
3. If SSH is not enabled, contact your hosting provider to enable it

### 18.2 Generate SSH Key Pair (On Your Local Machine)

Open **PowerShell** on your Windows machine and run:

```powershell
# Generate a new SSH key pair specifically for deployment
ssh-keygen -t rsa -b 4096 -f "$HOME\.ssh\autocare_deploy_key" -C "github-actions-deploy"
```

- When asked for a passphrase, **press Enter** (leave it empty — required for automation)
- This creates two files:
  - `C:\Users\YourName\.ssh\autocare_deploy_key` — **Private key** (goes to GitHub)
  - `C:\Users\YourName\.ssh\autocare_deploy_key.pub` — **Public key** (goes to cPanel)

### 18.3 View and Copy Your Keys

```powershell
# Copy the PUBLIC key (this goes to cPanel)
Get-Content "$HOME\.ssh\autocare_deploy_key.pub"

# Copy the PRIVATE key (this goes to GitHub Secrets)
Get-Content "$HOME\.ssh\autocare_deploy_key"
```

### 18.4 Add Public Key to cPanel

1. Login to **cPanel → Security → SSH Access**
2. Click **Manage SSH Keys**
3. Click **Import Key**
4. In the **Public Key** field, paste the contents of `autocare_deploy_key.pub`
5. Leave **Private Key** field empty
6. Give it a name like `github_deploy`
7. Click **Import**
8. Back on the SSH Keys page, click **Manage** next to the imported key
9. Click **Authorize** to activate it

### 18.5 Test SSH Connection

```powershell
ssh -i "$HOME\.ssh\autocare_deploy_key" -p 22 haitomns@haitomnsgroups.com
```

> **Note:** Some cPanel hosts use a non-standard SSH port (like `2222` or `722`). Check your cPanel or ask your host. Replace `22` with the correct port if needed.

If the connection works, you'll see a terminal prompt. Type `exit` to disconnect.

---

## 19. Set Up Git Repository on the Server

### 19.1 SSH into Your Server

```powershell
ssh -i "$HOME\.ssh\autocare_deploy_key" -p 22 haitomns@haitomnsgroups.com
```

### 19.2 Initialize Git in Your App Directory

```bash
cd ~/autocare-app

# Initialize git repo (if not already done)
git init

# Add your GitHub repository as the remote origin
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPO_NAME.git

# Fetch and set up tracking
git fetch origin

# Set the branch to track master
git checkout -B master
git branch --set-upstream-to=origin/master master

# Pull latest code (first time sync)
git pull origin master
```

> **Replace** `YOUR_USERNAME/YOUR_REPO_NAME` with your actual GitHub repository path.

### 19.3 Configure Git to Ignore File Permission Changes

```bash
cd ~/autocare-app
git config core.fileMode false
```

### 19.4 Make Sure .env is in .gitignore

Your `.env` file should **NEVER** be in Git. Verify:

```bash
cat .gitignore | grep .env
```

If `.env` is not listed, add it:

```bash
echo ".env" >> .gitignore
```

---

## 20. Add GitHub Secrets

Go to your GitHub repository → **Settings → Secrets and variables → Actions → New repository secret**

Add these secrets one by one:

| Secret Name | Value | Example |
|-------------|-------|---------|
| `CPANEL_SSH_HOST` | Your server hostname | `haitomnsgroups.com` |
| `CPANEL_SSH_PORT` | SSH port number | `22` (or `2222` depending on host) |
| `CPANEL_SSH_USERNAME` | Your cPanel username | `haitomns` |
| `CPANEL_SSH_KEY` | The **entire** private key content | Contents of `autocare_deploy_key` file |
| `APP_PATH` | Path to your Laravel app on server | `/home/haitomns/autocare-app` |

### How to Add Each Secret:

1. Click **New repository secret**
2. **Name**: Enter the secret name (e.g., `CPANEL_SSH_HOST`)
3. **Secret**: Enter the value
4. Click **Add secret**

### For the SSH Private Key (`CPANEL_SSH_KEY`):

```powershell
# Display private key — copy EVERYTHING including the BEGIN and END lines
Get-Content "$HOME\.ssh\autocare_deploy_key"
```

Copy the **entire output** including:
```
-----BEGIN RSA PRIVATE KEY-----
...all the key content...
-----END RSA PRIVATE KEY-----
```

Paste it as the value for `CPANEL_SSH_KEY`.

---

## 21. Create the GitHub Actions Workflow

### 21.1 Create the Workflow Directory

In your project root (locally), create the directory structure:

```powershell
# Navigate to your project
cd D:\Autocare

# Create the GitHub Actions workflow directory
mkdir -p .github\workflows
```

### 21.2 Create the Workflow File

Create the file `.github/workflows/deploy.yml` with this content:

```yaml
name: 🚀 Deploy to cPanel

on:
  push:
    branches:
      - master

jobs:
  deploy:
    name: Deploy to Production
    runs-on: ubuntu-latest

    steps:
      - name: 📥 Checkout code
        uses: actions/checkout@v4

      - name: 🔑 Setup SSH Key
        run: |
          mkdir -p ~/.ssh
          echo "${{ secrets.CPANEL_SSH_KEY }}" > ~/.ssh/deploy_key
          chmod 600 ~/.ssh/deploy_key
          ssh-keyscan -p ${{ secrets.CPANEL_SSH_PORT }} -H ${{ secrets.CPANEL_SSH_HOST }} >> ~/.ssh/known_hosts 2>/dev/null

      - name: 🚀 Deploy to Server
        run: |
          ssh -i ~/.ssh/deploy_key \
            -p ${{ secrets.CPANEL_SSH_PORT }} \
            -o StrictHostKeyChecking=no \
            ${{ secrets.CPANEL_SSH_USERNAME }}@${{ secrets.CPANEL_SSH_HOST }} << 'DEPLOY_SCRIPT'
          
            echo "========================================="
            echo "  Starting Autocare Deployment"
            echo "========================================="
          
            # Navigate to app directory
            cd ${{ secrets.APP_PATH }}
          
            # Step 1: Put app in maintenance mode
            echo ">>> Entering maintenance mode..."
            php artisan down --retry=60 || true
          
            # Step 2: Pull latest changes from master
            echo ">>> Pulling latest changes from master..."
            git pull origin master
          
            # Step 3: Install/update composer dependencies
            echo ">>> Installing composer dependencies..."
            composer install --no-dev --optimize-autoloader --no-interaction
          
            # Step 4: Run database migrations
            echo ">>> Running database migrations..."
            php artisan migrate --force
          
            # Step 5: Clear all caches
            echo ">>> Clearing all caches..."
            php artisan config:clear
            php artisan cache:clear
            php artisan view:clear
            php artisan route:clear
            php artisan event:clear
          
            # Step 6: Rebuild caches for production
            echo ">>> Rebuilding production caches..."
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
          
            # Step 7: Fix storage permissions
            echo ">>> Fixing permissions..."
            chmod -R 775 storage bootstrap/cache
          
            # Step 8: Bring app back online
            echo ">>> Bringing application online..."
            php artisan up
          
            echo "========================================="
            echo "  Deployment Complete! ✅"
            echo "========================================="
          
          DEPLOY_SCRIPT

      - name: 🧹 Cleanup SSH Key
        if: always()
        run: rm -f ~/.ssh/deploy_key
```

---

## 22. Create Server-Side Deploy Script (Optional)

Instead of running all commands inline in the GitHub Actions workflow, you can create a deploy script on the server.

### 22.1 SSH into Your Server

```powershell
ssh -i "$HOME\.ssh\autocare_deploy_key" -p 22 haitomns@haitomnsgroups.com
```

### 22.2 Create the Script

```bash
nano ~/deploy-autocare.sh
```

Paste this content:

```bash
#!/bin/bash
set -e

APP_DIR="/home/haitomns/autocare-app"
BRANCH="master"
LOG_FILE="/home/haitomns/deploy.log"

# Redirect output to log file and console
exec > >(tee -a "$LOG_FILE") 2>&1

echo ""
echo "========================================="
echo "  Deployment started: $(date)"
echo "========================================="

cd "$APP_DIR"

# Maintenance mode
echo ">>> [1/8] Entering maintenance mode..."
php artisan down --retry=60 || true

# Pull latest code
echo ">>> [2/8] Pulling latest code from $BRANCH..."
git pull origin "$BRANCH"

# Install dependencies
echo ">>> [3/8] Installing composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

# Run migrations
echo ">>> [4/8] Running database migrations..."
php artisan migrate --force

# Clear all caches
echo ">>> [5/8] Clearing all caches..."
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
php artisan event:clear

# Rebuild caches
echo ">>> [6/8] Rebuilding production caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Fix permissions
echo ">>> [7/8] Fixing permissions..."
chmod -R 775 storage bootstrap/cache

# Bring back online
echo ">>> [8/8] Bringing application online..."
php artisan up

echo "========================================="
echo "  Deployment complete: $(date)"
echo "========================================="
```

### 22.3 Make it Executable

```bash
chmod +x ~/deploy-autocare.sh
```

### 22.4 Simplified Workflow File (If Using Deploy Script)

If you created the deploy script above, replace the `Deploy to Server` step in your workflow with:

```yaml
      - name: 🚀 Deploy to Server
        run: |
          ssh -i ~/.ssh/deploy_key \
            -p ${{ secrets.CPANEL_SSH_PORT }} \
            -o StrictHostKeyChecking=no \
            ${{ secrets.CPANEL_SSH_USERNAME }}@${{ secrets.CPANEL_SSH_HOST }} \
            "bash ~/deploy-autocare.sh"
```

---

## 23. Push & Test

### 23.1 Commit and Push the Workflow File

```powershell
cd D:\Autocare

# Add the workflow file
git add .github/workflows/deploy.yml

# Commit
git commit -m "ci: add GitHub Actions auto-deploy workflow"

# Push to master
git push origin master
```

### 23.2 Watch the Deployment

1. Go to your GitHub repository
2. Click the **Actions** tab
3. You'll see the workflow running
4. Click on it to see live logs
5. Green checkmark = deployed successfully ✅

### 23.3 Verify on Your Site

Open `https://autocare.haitomnsgroups.com` and confirm your changes are live.

---

## 24. Alternative: Deploy via FTP (No SSH)

If your cPanel hosting **does NOT support SSH**, use this FTP-based workflow instead.

### Add FTP Secrets to GitHub

| Secret Name | Value |
|-------------|-------|
| `FTP_SERVER` | `haitomnsgroups.com` |
| `FTP_USERNAME` | Your cPanel FTP username |
| `FTP_PASSWORD` | Your cPanel FTP password |

### FTP Workflow File (`.github/workflows/deploy.yml`)

```yaml
name: 🚀 Deploy to cPanel via FTP

on:
  push:
    branches:
      - master

jobs:
  deploy:
    name: FTP Deploy
    runs-on: ubuntu-latest

    steps:
      - name: 📥 Checkout code
        uses: actions/checkout@v4

      - name: 📦 Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'

      - name: 📦 Install Composer Dependencies
        run: composer install --no-dev --optimize-autoloader --no-interaction

      - name: 🚀 Deploy via FTP
        uses: SamKirkland/FTP-Deploy-Action@v4.3.5
        with:
          server: ${{ secrets.FTP_SERVER }}
          username: ${{ secrets.FTP_USERNAME }}
          password: ${{ secrets.FTP_PASSWORD }}
          server-dir: /autocare-app/
          exclude: |
            **/.git*
            **/.git*/**
            **/node_modules/**
            .env
            .env.example
            storage/logs/**
            storage/framework/sessions/**
            storage/framework/cache/**
            tests/**
            phpunit.xml
```

> ⚠️ **FTP Limitation:** With FTP-only deployment, you **cannot run artisan commands** automatically. You'll need to SSH manually or use cPanel's **Terminal** feature to run:
> ```bash
> cd ~/autocare-app
> php artisan migrate --force
> php artisan config:clear && php artisan cache:clear && php artisan view:clear && php artisan route:clear
> php artisan config:cache && php artisan route:cache && php artisan view:cache
> ```

---

# Part 4: Reference

---

## 25. Rollback Procedures

### Restore from Git

```bash
git checkout HEAD~1  # Go back one commit
php artisan cache:clear
php artisan config:clear
```

### Restore Database from Backup

```bash
# MySQL
mysql -u your_username -p your_database_name < backup_file.sql

# PostgreSQL
psql -U your_username your_database_name < backup_file.sql
```

---

## 26. Maintenance Commands

### Clear All Caches

```bash
cd ~/autocare-app
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### Rebuild Caches

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Put Site in Maintenance Mode

```bash
php artisan down --secret="your-secret-key"
# Access via: https://autocare.haitomnsgroups.com/your-secret-key
```

### Bring Site Back Up

```bash
php artisan up
```

### Quick Status Commands

```bash
# Check current status
php artisan about

# View recent logs
tail -f storage/logs/laravel.log

# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();

# List all routes
php artisan route:list

# Check migrations status
php artisan migrate:status
```

---

## 26.5. Task Scheduler (Recurring Invoices & Backups)

Autocare uses Laravel's task scheduler for automated tasks like:
- **Recurring invoice generation** — Automatically creates bills from recurring invoice templates (runs hourly)
- **Database backups** — Creates daily backups at 2:00 AM

### Setting Up the Scheduler on Your Server

To enable automated tasks, you must add a **cron entry** on your server that runs Laravel's scheduler every minute.

#### Option 1: Via cPanel Cron Jobs (Recommended)

1. Login to cPanel → **Cron Jobs**
2. Under "Add New Cron Job":
   - **Common Settings**: Select "Once Per Minute (* * * * *)"
   - **Command**: Enter the following command:

```bash
cd /home/haitomns/autocare-app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1
```

> **Note:** Replace `/usr/local/bin/php` with your server's PHP path. To find it, run `which php` in the cPanel Terminal.

3. Click **Add New Cron Job**

#### Option 2: Via SSH / Terminal

If you have SSH access:

```bash
# Open crontab editor
crontab -e

# Add this line at the end:
* * * * * cd /home/haitomns/autocare-app && /usr/local/bin/php artisan schedule:run >> /dev/null 2>&1

# Save and exit (Ctrl+X, then Y, then Enter for nano)
```

### Verify Scheduler is Working

```bash
# SSH into server
cd ~/autocare-app

# Check scheduled tasks
php artisan schedule:list

# Run scheduler manually to test
php artisan schedule:run
```

Expected output for `schedule:list`:
```
+---------------------------------------------------+-------------+----------------------+
| Command                                           | Interval    | Next Due             |
+---------------------------------------------------+-------------+----------------------+
| backup:create                                     | Daily 02:00 | 2026-03-20 02:00:00  |
| invoices:generate-recurring                       | Hourly      | 2026-03-19 15:00:00  |
+---------------------------------------------------+-------------+----------------------+
```

### Manual Commands (If Needed)

If the scheduler isn't running, you can manually trigger these commands:

```bash
# Generate recurring invoices manually
php artisan invoices:generate-recurring

# Create manual backup
php artisan backup:create
```

---

## 27. Troubleshooting

### General Errors

#### Error: 500 Internal Server Error

1. **Check Laravel logs:** File Manager → `autocare-app/storage/logs/laravel.log`
2. **Enable debug temporarily:** Edit `.env` → Set `APP_DEBUG=true` → Refresh page → **Set back to `false` after fixing!**
3. **Check permissions:**
   ```bash
   chmod -R 775 ~/autocare-app/storage
   chmod -R 775 ~/autocare-app/bootstrap/cache
   ```

#### Error: Class not found

```bash
cd ~/autocare-app
composer dump-autoload
php artisan config:cache
```

#### Error: View not found

```bash
php artisan view:clear
php artisan cache:clear
```

#### Error: Database Connection Refused

1. Verify database credentials in `.env`
2. Check username format: `haitomns_autocare` (with cPanel prefix)
3. Ensure user has privileges on the database

#### Error: Storage Link / Images Not Showing

1. Check if `storage` folder exists in subdomain directory
2. Check if it's a proper symlink:
   ```bash
   ls -la ~/autocare.haitomnsgroups.com/
   ```
3. If not a symlink, manually copy uploaded files periodically

#### Error: CSRF Token Mismatch

1. Clear browser cookies for the domain
2. Verify `SESSION_DRIVER=file` in `.env`
3. Ensure `storage/framework/sessions` is writable

#### Error: Mixed Content (HTTP/HTTPS)

1. Verify `APP_URL=https://autocare.haitomnsgroups.com` in `.env`
2. Clear config cache: `php artisan config:cache`

#### Error: Permission denied

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

#### Application Stuck in Maintenance Mode

```bash
php artisan up
# OR
rm storage/framework/down
```

#### Changes Not Reflecting

```bash
# Clear all caches
php artisan optimize:clear

# If using OPcache, restart PHP
sudo systemctl restart php8.2-fpm
```

### CI/CD Specific Errors

#### "Permission denied (publickey)"

**Issue:** SSH key is not properly set up.

**Fix:**
1. Make sure the public key is **authorized** in cPanel → SSH Access → Manage Keys
2. Check the private key in GitHub Secrets has no extra spaces/newlines
3. Verify the SSH port is correct

```powershell
# Test connection manually
ssh -i "$HOME\.ssh\autocare_deploy_key" -p 22 -v haitomns@haitomnsgroups.com
```

#### "Host key verification failed"

The `ssh-keyscan` step should handle this. If it doesn't, the `-o StrictHostKeyChecking=no` flag is already in the workflow.

#### "composer: command not found"

**Issue:** Composer is not in the server PATH.

**Fix:** Use the full path to composer in the deploy script:

```bash
# Find composer path
which composer
# Usually: /usr/local/bin/composer or ~/bin/composer

# Replace 'composer' with full path in the deploy script
/usr/local/bin/composer install --no-dev --optimize-autoloader --no-interaction
```

#### "php artisan: command not found"

Use full PHP path:

```bash
# Find PHP path
which php
# Usually: /usr/local/bin/php or /usr/local/bin/ea-php82

# Use full path
/usr/local/bin/ea-php82 artisan migrate --force
```

To find the path on cPanel, go to **cPanel → Select PHP Version** and note the PHP version, then:

```bash
ls /usr/local/bin/ea-php*
```

#### "Git pull fails with merge conflicts"

The server should only receive code, never have direct edits. If conflicts exist:

```bash
cd ~/autocare-app
git stash
git pull origin master
git stash drop
```

Or force reset (⚠️ this discards any server-side changes):

```bash
git fetch origin
git reset --hard origin/master
```

#### "Deployment succeeded but site shows 503"

**Issue:** App is stuck in maintenance mode.

```bash
cd ~/autocare-app
php artisan up
# OR
rm storage/framework/down
```

#### "MySQL connection refused during migration"

Make sure your `.env` file on the server has the correct database credentials. The `.env` is NOT pushed via Git.

#### GitHub Actions Workflow Not Triggering

1. Make sure the file is at exactly `.github/workflows/deploy.yml`
2. Make sure you're pushing to the `master` branch
3. Check the repository **Settings → Actions → General** and ensure Actions are enabled

---

## 28. Quick Reference

### Server Info

| Item | Value |
|------|-------|
| **URL** | https://autocare.haitomnsgroups.com |
| **Subdomain Root** | /home/haitomns/autocare.haitomnsgroups.com/ |
| **Laravel App** | /home/haitomns/autocare-app/ |
| **Database** | haitomns_autocare |
| **DB User** | haitomns_autocare |
| **Logs** | /home/haitomns/autocare-app/storage/logs/laravel.log |
| **Uploads** | /home/haitomns/autocare-app/storage/app/public/products/ |

### Project Structure (Local)

```
D:\Autocare\
├── .github/
│   └── workflows/
│       └── deploy.yml          ← GitHub Actions workflow
├── app/
├── bootstrap/
├── config/
├── database/
├── documentation/              ← This guide and other docs
├── resources/
├── routes/
├── storage/
├── vendor/
├── .env                        ← Local dev (NOT pushed)
├── .gitignore
├── artisan
└── composer.json
```

### Quick Update Steps (Manual)

```bash
# 1. SSH into server
ssh user@your-server

# 2. Go to app directory
cd ~/autocare-app

# 3. Maintenance mode
php artisan down

# 4. Pull changes
git pull origin master

# 5. Clear caches
php artisan optimize:clear

# 6. Rebuild caches (optional but recommended)
php artisan config:cache
php artisan route:cache

# 7. Back online
php artisan up
```

### How CI/CD Works (Summary)

```
1. You make code changes locally
2. git add . && git commit -m "your message"
3. git push origin master
4. GitHub Actions automatically:
   a. SSHs into your cPanel server
   b. Puts site in maintenance mode (php artisan down)
   c. Pulls latest code (git pull origin master)
   d. Installs dependencies (composer install)
   e. Runs migrations (php artisan migrate --force)
   f. Clears all caches (config, view, route, cache, event)
   g. Rebuilds production caches
   h. Fixes file permissions
   i. Brings site back online (php artisan up)
5. Your site is updated! 🎉
```

Your database and uploaded files will remain completely untouched!

---

**Guide Version:** 3.0 (Unified)  
**Target Domain:** autocare.haitomnsgroups.com  
**Last Updated:** February 2026  
**Laravel Version:** 11.x  
**PHP Version:** 8.4.x
