# Queue & Email Setup Guide

This document explains the queue system setup for CollabVista's email functionality.

## Overview

The application uses **two separate queues**:
- **`emails`** - All email-related jobs (verification, welcome, notifications)
- **`default`** - General background jobs (billing sync, analytics)

**CRITICAL**: Both queues need active workers, or emails won't be sent!

## Quick Start

### Development

**Option 1: Use composer script (Recommended)**
```bash
composer run dev
```
This automatically starts queue workers for both queues.

**Option 2: Manual worker**
```bash
php artisan queue:work --queue=emails,default --tries=3 --timeout=90
```

### Check if it's working
```bash
# Monitor queue status
php artisan queue:monitor emails,default

# Should show:
# [redis] emails ......... [0-5] OK
# [redis] default ........ [0] OK
```

## Production Setup

### Using Supervisor (Recommended)

**Step 1: Install Supervisor**
```bash
# Ubuntu/Debian
sudo apt-get install supervisor

# macOS
brew install supervisor
brew services start supervisor
```

**Step 2: Configure Supervisor**
```bash
# Copy the config file
sudo cp supervisor-laravel-worker.conf /etc/supervisor/conf.d/collabvista-worker.conf

# Edit the file and update:
# - command path: /Users/raj/Local/saas-boilerplate/laravel/artisan → YOUR_PATH
# - user: raj → YOUR_USERNAME
sudo nano /etc/supervisor/conf.d/collabvista-worker.conf
```

**Step 3: Start Workers**
```bash
# Reload supervisor
sudo supervisorctl reread
sudo supervisorctl update

# Start the workers
sudo supervisorctl start collabvista-worker:*

# Check status
sudo supervisorctl status
```

**Step 4: Monitor Logs**
```bash
tail -f storage/logs/worker.log
```

### Common Supervisor Commands
```bash
# Status
sudo supervisorctl status

# Restart workers (after code changes)
sudo supervisorctl restart collabvista-worker:*

# Stop workers
sudo supervisorctl stop collabvista-worker:*

# View logs
sudo supervisorctl tail collabvista-worker:collabvista-worker_00 stdout
```

## Email Configuration

### Development (.env)

**Option 1: Log Driver (Recommended - No rate limits)**
```env
MAIL_MAILER=log
```
Emails are logged to `storage/logs/laravel.log`

**Option 2: Mailtrap (Testing)**
```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
```
⚠️ **Note**: Mailtrap free plan limits to 1-2 emails/second

### Production (.env)

Use a production email service:

**SendGrid:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.sendgrid.net
MAIL_PORT=587
MAIL_USERNAME=apikey
MAIL_PASSWORD=YOUR_SENDGRID_API_KEY
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@collabvista.com
MAIL_FROM_NAME="CollabVista"
```

**Mailgun:**
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailgun.org
MAIL_PORT=587
MAIL_USERNAME=your_mailgun_username
MAIL_PASSWORD=your_mailgun_password
MAIL_ENCRYPTION=tls
```

**AWS SES:**
```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=your_key
AWS_SECRET_ACCESS_KEY=your_secret
AWS_DEFAULT_REGION=us-east-1
```

## Monitoring

### Queue Health Check (Cron)
Add to crontab:
```bash
crontab -e

# Add this line:
* * * * * /path/to/laravel/cron-queue-monitor.sh
```

### Manual Monitoring
```bash
# Check queue size
php artisan queue:monitor emails,default --max=100

# List failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Clear failed jobs
php artisan queue:flush
```

## Troubleshooting

### Emails Not Sending

**Check 1: Queue workers running?**
```bash
ps aux | grep "queue:work"
```
Should show at least one process with `--queue=emails,default`

**Check 2: Jobs in queue?**
```bash
php artisan queue:monitor emails,default
```

**Check 3: Redis running?**
```bash
redis-cli ping
# Should return: PONG
```

**Check 4: Check logs**
```bash
tail -f storage/logs/laravel.log
```

### Mailtrap "Too Many Requests" Error

**Solution 1**: Switch to log driver
```bash
# In .env
MAIL_MAILER=log
```

**Solution 2**: Upgrade Mailtrap plan

**Solution 3**: Use production email service

### Jobs Stuck in Queue

**Restart workers:**
```bash
# Kill all queue workers
pkill -f "queue:work"

# Start fresh worker
php artisan queue:work --queue=emails,default --tries=3 --timeout=90
```

**Or with Supervisor:**
```bash
sudo supervisorctl restart collabvista-worker:*
```

## After Code Changes

When you deploy new code or make changes to job classes:

**Development:**
```bash
# Ctrl+C to stop the worker
# Restart it
php artisan queue:work --queue=emails,default --tries=3
```

**Production with Supervisor:**
```bash
sudo supervisorctl restart collabvista-worker:*
```

## Additional Resources

- [Laravel Queues Documentation](https://laravel.com/docs/queues)
- [Supervisor Documentation](http://supervisord.org/)
- See `CLAUDE.md` for full project documentation
