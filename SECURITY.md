# Security Notice - APP_KEY Exposure

## If Your APP_KEY Has Been Exposed

If your Laravel `APP_KEY` has been exposed (committed to git, shared publicly, etc.), you must:

### 1. Generate a New APP_KEY

```bash
php artisan key:generate --force
```

This will generate a new encryption key and update your `.env` file.

### 2. Rotate All Encrypted Data

After changing the APP_KEY, you need to re-encrypt:
- **Sessions**: Clear all user sessions (users will need to log in again)
- **Cookies**: Clear all encrypted cookies
- **Database encrypted fields**: If you have any encrypted columns, decrypt with old key and re-encrypt with new key

### 3. Clear Application Cache

```bash
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

### 4. Verify .env is Not Tracked

```bash
# Check if .env is tracked
git ls-files | grep .env

# If .env appears, remove it from git (but keep the file locally)
git rm --cached .env
git commit -m "Remove .env from version control"
```

### 5. Check Git History

If `.env` was committed to git history:

```bash
# Check if .env exists in git history
git log --all --full-history -- .env

# If found, consider using git-filter-repo or BFG Repo-Cleaner to remove it
# This is important if the repository is public or shared
```

### 6. Update All Environments

Make sure to update the APP_KEY in:
- Production server
- Staging server
- Development environments
- Any other environments

### 7. Force User Re-authentication

After changing the APP_KEY, all encrypted sessions become invalid. Users will need to log in again.

## Prevention

✅ `.env` is now in `.gitignore`  
✅ Never commit `.env` to version control  
✅ Use `.env.example` for template (without sensitive values)  
✅ Rotate keys periodically  
✅ Use different keys for each environment  

