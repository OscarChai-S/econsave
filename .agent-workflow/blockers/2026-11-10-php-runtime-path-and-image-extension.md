# PHP compiled paths differ from the installed runtime

- Context: reuse the existing TCPDF dependency and validate product uploads.
- Symptom: `PHP_BINDIR` reported a compiled-in location different from the running PHP executable; a PDF dependency probe therefore incorrectly returned false. PHP GD was also disabled, although its DLL exists.
- Impact: naive dependency discovery could disable PDF downloads, and mandatory image reencoding would break working product uploads.
- Investigation: compared `PHP_BINARY`, `PHP_BINDIR` and `php_ini_loaded_file()`; inspected the installed phpMyAdmin TCPDF package, its fonts and existing profile-upload validation.
- Recovery: resolve the default XAMPP TCPDF path relative to the loaded PHP configuration, with an explicit operator override. Reuse the existing upload strategy: uploaded-file validation, file-size and dimension limits, independent MIME/type checks, generated image-only extensions and non-executable product upload storage. GD is not required and no global PHP configuration is changed.
- Prevention: probe actual runtime configuration rather than compiled defaults. Do not introduce an image-processing dependency for basic multi-photo upload.
