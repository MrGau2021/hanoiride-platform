# HanoiRide staging hosting requirements

- PHP 8.2+ with PDO MySQL and ZipArchive
- HTTPS enabled for `quocte.noibainow.com`
- Separate MySQL database/user and separate document root
- Writable `storage/` and `uploads/` directories
- No public access to `app/`, `config/`, `database/`, `storage/`, `vendor/` or `tests/`

Staging must remain `noindex` until the public domain and legal content are approved.
