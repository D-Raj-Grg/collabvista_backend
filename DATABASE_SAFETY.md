# Database Safety Guide

## ✅ Data Persistence Guarantee

**All data created through the app WILL persist across restarts!**

### What's Stored Where:

| Data Type | Storage | Persists? |
|-----------|---------|-----------|
| **Users, Creators, Brands** | PostgreSQL | ✅ Yes |
| **Notifications** | PostgreSQL | ✅ Yes |
| **Services, Campaigns** | PostgreSQL | ✅ Yes |
| **Collaborations, Payments** | PostgreSQL | ✅ Yes |
| **Sessions** | Redis | ⚠️ May be lost on crash (need re-login) |
| **Cache** | Redis | ⚠️ Lost on restart (rebuilds automatically) |
| **Queue Jobs** | Redis | ⚠️ Pending jobs may be lost |

### PostgreSQL Data Location
- **Database**: `collabvista_dev`
- **Location**: Managed by PostgreSQL server
- **Survives**: PC restarts, crashes, power loss

---

## 🔒 Safe Commands (Won't Delete Data)

```bash
# Start development servers
composer run dev

# Run specific seeder (adds data)
php artisan db:seed --class=CollabVistaSeeder

# Run database seeders (only adds missing data)
php artisan db:seed

# Start Laravel server
php artisan serve

# Clear cache (safe)
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

---

## ⚠️ DANGEROUS Commands (WILL DELETE ALL DATA)

**NEVER run these unless you want to reset the entire database:**

```bash
# ❌ Drops all tables, recreates them, runs seeders
php artisan migrate:fresh --seed

# ❌ Drops all tables, recreates them (no seeders)
php artisan migrate:fresh

# ❌ Rolls back ALL migrations, then re-runs them
php artisan migrate:refresh

# ❌ Rolls back all migrations (data loss)
php artisan migrate:reset
```

---

## 🧪 Testing Data Management

### Add Test Data (Manual)
```bash
# Add 10 creators, 5 brands, sample collaborations
php artisan db:seed --class=CollabVistaSeeder
```

### Check Current Data
```bash
# View database tables
php artisan tinker
>>> \DB::table('users')->count();
>>> \App\Models\User::where('user_type', 'CREATOR')->count();
>>> \App\Models\Notification::count();
>>> exit
```

### Backup Database (Before Testing)
```bash
# Create backup
pg_dump -U raj collabvista_dev > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore from backup
psql -U raj -d collabvista_dev < backup_20241026_123456.sql
```

---

## 🐛 Troubleshooting

### "My data disappeared!"

**Most likely causes:**
1. ❌ Someone ran `php artisan migrate:fresh` (drops all tables)
2. ✅ Solution: Always backup before testing

### "Notifications page is empty"

**Possible causes:**
1. No notifications created yet (normal for new accounts)
2. Check database: `\DB::table('notifications')->count();` in tinker
3. Notifications are created when:
   - Someone sends collaboration request
   - Payment is received
   - Campaign status changes

### "Only seeing 1-2 creators"

**Possible causes:**
1. CollabVistaSeeder not run (creates 10 test creators)
2. Database was reset without re-seeding
3. Solution: Run `php artisan db:seed --class=CollabVistaSeeder`

---

## 📊 Current Database Status

Check anytime with:
```bash
psql -U raj -d collabvista_dev -c "
SELECT
  'Total Users' as metric, COUNT(*)::text as count FROM users
UNION ALL
SELECT
  'Creators', COUNT(*)::text FROM users WHERE user_type = 'CREATOR'
UNION ALL
SELECT
  'Brands', COUNT(*)::text FROM users WHERE user_type = 'BRAND'
UNION ALL
SELECT
  'Notifications', COUNT(*)::text FROM notifications
UNION ALL
SELECT
  'Services', COUNT(*)::text FROM services
UNION ALL
SELECT
  'Campaigns', COUNT(*)::text FROM campaigns
UNION ALL
SELECT
  'Collaborations', COUNT(*)::text FROM collaborations;
"
```

---

## 🔐 Redis Data (Temporary Storage)

Redis is used for:
- **Sessions**: Users stay logged in (may need re-login after Redis restart)
- **Cache**: Speeds up queries (rebuilds automatically)
- **Queues**: Background jobs (emails, notifications)

**Redis Persistence**:
- Saves snapshots every 1 hour (if 1+ key changed)
- Saves snapshots every 5 min (if 100+ keys changed)
- Saves snapshots every 1 min (if 10,000+ keys changed)

**Check Redis status**:
```bash
redis-cli ping  # Should return PONG
redis-cli INFO persistence
```

---

## 💡 Best Practices

1. **Before Testing Major Features**: Backup your database
2. **Regular Backups**: Run pg_dump weekly if you have important test data
3. **Use Git**: Commit database seeders so you can recreate test scenarios
4. **Never Use migrate:fresh in Production**: Only on local development
5. **Document Test Scenarios**: Keep track of which users/data you created manually

---

## 🆘 Emergency Recovery

If you accidentally ran `migrate:fresh`:

```bash
# 1. Check if you have a backup
ls -lh *.sql

# 2. If yes, restore it
psql -U raj -d collabvista_dev < your_backup.sql

# 3. If no backup, re-seed essential data
php artisan migrate:fresh --seed
php artisan db:seed --class=CollabVistaSeeder

# 4. You'll need to manually recreate any custom test accounts
```

---

**Remember**: Your data is safe in PostgreSQL. Just avoid running `migrate:fresh` and you're good! 🎉
