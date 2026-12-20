# Campus Lost & Found

A multi-user web application for reporting, searching, and claiming lost and found items on campus, equipped with an admin verification workflow.

**Live Demo:** https://lostandfound.kesug.com

## Features
- **Multi-User Authentication:** Separate registration, login, and role-based access for Students (`Mahasiswa`) and Admins.
- **Lost & Found Reporting:** Users can submit reports for lost items (`lapor_hilang.php`) and found items (`lapor_temuan.php`) with photo uploads.
- **Item Search & Claims:** Searchable catalog of reported items (`cari_barang.php`) and a structured item claim submission flow (`klaim_barang.php`).
- **Student History Dashboard:** Tracks each user's submitted reports and claim statuses (`riwayat_mahasiswa.php`).
- **Admin Verification Panel:** Dedicated dashboard (`admin_verifikasi.php`) to review, approve, or reject reports and ownership claims.
- **Automated Deployment:** Continuous deployment from GitHub to InfinityFree via GitHub Actions (FTP).

## Tech Stack
- PHP 8.x & MySQL (`mysqli`)
- HTML5, CSS3, JavaScript
- GitHub Actions (`FTP-Deploy-Action`)
- Hosted on InfinityFree

## Setup (Local / Hosting)
1. Import the MySQL database schema into your database server.
2. Update database credentials in `koneksi.php`:
   ```php
   $host = "YOUR_DB_HOST";
   $user = "YOUR_DB_USERNAME";
   $pass = "YOUR_DB_PASSWORD";
   $db   = "YOUR_DB_NAME";
   $port = "3306";
   ```
3. Ensure the `uploads/` directory is writable for item images.

## Author
**Gideon Boloni Siahaan** Computer Engineering, Politeknik Negeri Medan
