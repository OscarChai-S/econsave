# Private application storage

Profile photos are saved in `profile-photos/` with random filenames. PHP needs write access to this directory and creates it on the first upload. Keep `storage/` outside the web server document root; only `econsave/public/` should be served.

The authenticated `/account/photo/<user id>` endpoint serves JPG, PNG and WebP photos to their owner and administrators. Uploads are limited to 2 MB, 4,096 pixels per side and 16 megapixels, with image-header and MIME validation. Images are served with a fixed image content type and `nosniff`, never executed as PHP. Replacing or removing a photo updates the database before deleting the old file; a database failure removes the newly uploaded file and preserves the old reference. Back up this directory together with the database.

Runtime photos are ignored by Git. Do not store reset emails, tokens or credentials here.
