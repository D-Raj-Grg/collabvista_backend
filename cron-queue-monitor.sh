#!/bin/bash

# Queue Monitor Cron Job
# This script monitors the Laravel queue and sends alerts if queues get too large
# Add to crontab: * * * * * /path/to/laravel/cron-queue-monitor.sh

cd /Users/raj/Local/saas-boilerplate/laravel

# Monitor both emails and default queues
# Alert if either queue has more than 100 jobs
php artisan queue:monitor emails,default --max=100

# Optional: Log the queue status
# echo "$(date): Queue status checked" >> storage/logs/queue-monitor.log
