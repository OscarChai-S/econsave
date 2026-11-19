# Private application storage

Profile photos are saved in `profile-photos/` with random filenames. PHP needs write access to this directory and creates it on the first upload. Keep `storage/` outside the web server document root; only `econsave/public/` should be served.

The authenticated `/account/photo/<user id>` endpoint serves JPG, PNG and WebP photos to their owner and administrators. Uploads are limited to 2 MB, 4,096 pixels per side and 16 megapixels, with image-header and MIME validation. Images are served with a fixed image content type and `nosniff`, never executed as PHP. Replacing or removing a photo updates the database before deleting the old file; a database failure removes the newly uploaded file and preserves the old reference. Back up this directory together with the database.

Runtime files are ignored by Git. Signup temporarily stages unconfirmed details, password hashes and token hashes in `pending-registrations/`; no user is inserted into the database until a valid email link is confirmed. Keep this directory private and writable by PHP. Drafts expire after one hour and are pruned on the next staging operation; successful verification removes matching drafts immediately.

Explicit development email capture uses the private `mail-outbox/` directory described in [customer feature setup](../docs/customer-features.md). Captured links are sensitive and are accessible only through the administrator outbox. Keep local configuration and provider credentials out of tracked files.

The [Gmail setup helper](../docs/gmail-email.md) saves the sending account and Google App Password in ignored `gmail-config.json`. Keep this file private and readable only by the application operator and PHP runtime. It selects Gmail on the next request without an Apache restart. Environment overrides take precedence; preserve or reconfigure private settings when moving the application.
