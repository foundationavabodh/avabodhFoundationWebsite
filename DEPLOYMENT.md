# Deploying avabodhfoundation.org on cPanel shared hosting

Target: `https://www.avabodhfoundation.org` · Laravel 13 + Filament 5 · MySQL · PHP 8.4+

Layout on the server (the app stays **outside** the public web folder, so `.env` and code are never downloadable):

```
/home/<cpuser>/avabodh/        <- Laravel app (app/, vendor/, storage/, .env ...)
/home/<cpuser>/public_html/    <- contents of public/ (index.php, assets/, .htaccess)
```

## 1. Before you start (in cPanel)

1. **PHP version**: *Select PHP Version* (or *MultiPHP Manager*) -> set the domain to **PHP 8.4 or newer**.
   In the extensions list make sure these are ticked: `mbstring, openssl, pdo_mysql, tokenizer, xml, ctype, json, fileinfo, bcmath, intl, zip, gd, curl`.
2. **SSL**: *SSL/TLS Status* -> run **AutoSSL** for `avabodhfoundation.org` and `www.avabodhfoundation.org`.
3. **Database**: *MySQL Database Wizard* -> create a database (e.g. `cpuser_avabodh`), a user with a strong password, and give it **ALL PRIVILEGES**. Write down the three names.
4. **Email**: *Email Accounts* -> create `info@avabodhfoundation.org` (used for contact / NGO-registration mails).

## 2. Point the domain at the hosting

Where the domain is registered (or its current DNS), set the nameservers to the ones your host gave you,
**or** keep your DNS and add an `A` record for `@` and `www` pointing to the hosting server IP (shown in cPanel sidebar).
DNS can take from minutes to a few hours.

## 3. Export your local database (on your Mac)

Your local site uses MySQL database `avabodh_foundation`, so the schema, content and admin login all come along:

```bash
mysqldump -u root -p --no-tablespaces --single-transaction avabodh_foundation > avabodh.sql
```

## 4. Build the upload zips (on your Mac)

```bash
cd "/Users/advyaan/Desktop/Avbodh Foundation Website/avabodhFoundationWebsite"
bash scripts/make-deploy-zip.sh
```

This creates `build/avabodh-app.zip` and `build/avabodh-public.zip` (production-only Composer packages, no demo `.html` pages, https/www redirect included). Your local project is left untouched.

## 5. Upload and extract (cPanel File Manager)

1. In `/home/<cpuser>/`, create folder **`avabodh`**, upload `avabodh-app.zip` into it, **Extract**, delete the zip.
2. Open `/home/<cpuser>/public_html/` (remove the default `index.html` / `cgi-bin` placeholder if any), upload `avabodh-public.zip`, **Extract**, delete the zip.
3. In `/home/<cpuser>/avabodh/` click **+ File**, name it `.env`, and paste the contents of `.env.production.example`, filling in:
   `APP_KEY` (copy from your local `.env`), the three `DB_*` values, and `MAIL_PASSWORD`.
4. Set folder permissions: `storage` and `bootstrap/cache` -> **775** (recursive).

## 6. Import the database

cPanel -> **phpMyAdmin** -> select your new database -> **Import** -> choose `avabodh.sql` -> Go.
(If the file is too big, zip it - phpMyAdmin accepts `.zip`.) No `php artisan migrate` needed, because the dump already contains every table and the `migrations` history.

## 7. Link uploaded images (`/storage`)

Uploaded photos (sliders, NGO logos...) are served from `public_html/storage`. Create that link once, using
*cPanel -> Terminal* if you have it:

```bash
ln -s /home/<cpuser>/avabodh/storage/app/public /home/<cpuser>/public_html/storage
```

No Terminal? Use *Cron Jobs*: add a job (any time), command as above, wait for it to run once, then delete the job.

## 8. Optimise (once)

With Terminal:

```bash
cd ~/avabodh && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Without Terminal: skip it, the site works without caches.
**Note:** after any later change to `.env`, run `php artisan config:clear` (or delete `bootstrap/cache/config.php`).

## 9. Final checks

- `https://www.avabodhfoundation.org` loads (and `http://` / non-www redirect to it).
- `https://www.avabodhfoundation.org/admin` -> log in with your existing admin account.
- *Website Settings* in admin: set **header email** to `info@avabodhfoundation.org` (receives contact & NGO-registration mails), and check phone/address.
- Submit the Contact form and the NGO registration form once to confirm mail arrives; approve the test NGO in admin and delete it.
- Admin -> upload a test image, confirm it displays (proves the `/storage` link).

## Updating the live site later

Re-run `bash scripts/make-deploy-zip.sh`, upload and extract **only the changed zip over the existing folders**
(never overwrite `.env`; the zips don't contain one). If you added migrations, run `php artisan migrate --force` in Terminal (or import the changes via phpMyAdmin).

## Backups

cPanel -> *Backup* -> download a full backup monthly, plus a phpMyAdmin **Export** before each update.

## Troubleshooting

| Symptom | Fix |
|---|---|
| 500 error, blank page | Check `avabodh/storage/logs/laravel.log`; usually wrong `.env` DB values or storage permissions |
| "Class not found" / vendor errors | PHP version below 8.4, or the app zip was not fully extracted |
| Images missing | `/storage` link not created (step 7) |
| Mails not arriving | Check `MAIL_*` values; confirm the mailbox exists; look in spam |
| Old settings after editing `.env` | Clear the config cache (step 8 note) |
