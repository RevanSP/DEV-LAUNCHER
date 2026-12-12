# Dev Launcher

A lightweight local web-based control panel for managing Apache and MySQL services on Windows.

Dev Launcher allows you to start, stop, and monitor your local development services from a simple browser interface. It can also be installed as a Progressive Web App (PWA).

This guide covers a **manual installation from scratch**. You will install only the components required for a local PHP development environment.

No XAMPP, Laragon, WAMP, or bundled development stack is required.

---

## Table of Contents

1. [Features](#features)
2. [Requirements](#requirements)
3. [Installation Overview](#installation-overview)
4. [Step 1: Install PHP](#step-1-install-php)
5. [Step 2: Install Apache](#step-2-install-apache)
6. [Step 3: Connect PHP to Apache](#step-3-connect-php-to-apache)
7. [Step 4: Install MySQL](#step-4-install-mysql)
8. [Step 5: Install phpMyAdmin](#step-5-install-phpmyadmin)
9. [Step 6: Install Dev Launcher](#step-6-install-dev-launcher)
10. [Step 7: Configure the Windows Scheduled Task](#step-7-configure-the-windows-scheduled-task)
11. [Step 8: Verify the Installation](#step-8-verify-the-installation)
12. [Configuration](#configuration)
13. [API Reference](#api-reference)
14. [Security](#security)
15. [Troubleshooting](#troubleshooting)
16. [Uninstallation](#uninstallation)

---

## Features

- Start and stop Apache and MySQL services.
- Monitor service status in real time.
- Start all development services with one action.
- Stop all development services with one action.
- Automatic service startup when Windows starts.
- Lightweight local PHP backend.
- Installable Progressive Web App.
- Responsive interface for desktop and mobile browsers.
- Dark and light themes.
- No external server or cloud connection required for service management.

## Requirements

- Windows 10 or Windows 11 (64-bit).
- PHP 8.2 or newer recommended.
- Apache HTTP Server 2.4 (64-bit).
- MySQL Community Server.
- phpMyAdmin.
- Microsoft Visual C++ Redistributable (if required by the downloaded binaries).
- Administrator privileges for service installation and Scheduled Task configuration.

### Default Directory Structure

This guide uses the following installation directories:

| Component | Directory |
|---|---|
| PHP | `C:\php` |
| Apache | `C:\Apache24` |
| MySQL | `C:\MySQL` |
| phpMyAdmin | `C:\Apache24\htdocs\phpmyadmin` |
| Dev Launcher | `C:\dev-launcher` |

You can use different directories, but you must update the corresponding configuration paths.

### Default Ports

| Service | Port |
|---|---:|
| Apache | 80 |
| MySQL | 3306 |
| Dev Launcher | 8765 |

---

## Installation Overview

The installation order is important because Apache needs PHP configured before it can execute PHP applications.

1. Install PHP.
2. Install Apache HTTP Server.
3. Configure PHP FastCGI integration with Apache.
4. Install MySQL Community Server.
5. Install phpMyAdmin.
6. Install Dev Launcher.
7. Configure the Windows Scheduled Task.
8. Verify all services.

---

## Step 1: Install PHP

PHP is required for Laravel, phpMyAdmin, and the Dev Launcher backend.

### 1.1 Download PHP

Download PHP for Windows from:

- [PHP for Windows](https://windows.php.net/download/)

For this setup, select:

- Architecture: x64
- Build: Non Thread Safe (NTS)
- Package: ZIP

Use a PHP version compatible with your Laravel project. PHP 8.3 x64 NTS is a suitable choice for many Laravel 12 development environments.

### 1.2 Extract PHP

Extract the downloaded archive into:

```text
C:\php
```

The directory should contain files such as:

```text
C:\php
├── php.exe
├── php-cgi.exe
├── php.ini-development
├── php.ini-production
├── ext
└── ...
```

### 1.3 Create php.ini

Copy:

```text
C:\php\php.ini-development
```

Rename the copy to:

```text
C:\php\php.ini
```

Open `php.ini` and configure the following settings:

```ini
extension_dir = "C:\php\ext"

extension=curl
extension=fileinfo
extension=gd
extension=mbstring
extension=mysqli
extension=openssl
extension=pdo_mysql
extension=zip

date.timezone = Asia/Jakarta

upload_max_filesize = 40M
post_max_size = 40M
memory_limit = 256M
max_execution_time = 120
```

Make sure the extensions are not commented out with a semicolon.

Some extensions are enabled by default or bundled with PHP. If an extension is unavailable in your downloaded build, check the PHP extension directory and the PHP version compatibility before enabling it.

### 1.4 Add PHP to PATH

Add the following directory to your Windows Environment Variables:

```text
C:\php
```

Steps:

1. Open Windows Search.
2. Search for `Environment Variables`.
3. Select **Edit the system environment variables**.
4. Click **Environment Variables**.
5. Under System variables, select `Path`.
6. Click **Edit**.
7. Add `C:\php`.
8. Save the changes.

Open a new terminal and verify:

```powershell
php -v
```

Check the enabled extensions:

```powershell
php -m
```

Verify the PHP executable location:

```powershell
where.exe php
```

The expected executable should be:

```text
C:\php\php.exe
```

---

## Step 2: Install Apache

Apache HTTP Server handles local HTTP requests and serves your PHP applications.

### 2.1 Download Apache

The Apache HTTP Server project does not provide official Windows binary installers. A commonly used Windows binary distribution is Apache Lounge.

Download Apache from:

- [Apache Lounge](https://www.apachelounge.com/download/)

Select a 64-bit Apache 2.4 build.

Make sure the downloaded Apache build and additional modules use compatible architectures and compiler builds.

### 2.2 Extract Apache

Extract Apache into:

```text
C:\Apache24
```

The directory should look similar to:

```text
C:\Apache24
├── bin
├── cgi-bin
├── conf
├── error
├── htdocs
├── icons
├── logs
└── modules
```

### 2.3 Configure Apache

Open:

```text
C:\Apache24\conf\httpd.conf
```

Check the following settings:

```apache
Define SRVROOT "C:/Apache24"

ServerRoot "${SRVROOT}"

Listen 80

ServerName localhost:80

DocumentRoot "${SRVROOT}/htdocs"

<Directory "${SRVROOT}/htdocs">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

DirectoryIndex index.php index.html
```

Make sure the paths match your actual installation directory.

### 2.4 Test Apache Configuration

Open PowerShell as Administrator:

```powershell
cd C:\Apache24\bin
.\httpd.exe -t
```

Expected result:

```text
Syntax OK
```

### 2.5 Install Apache as a Windows Service

Run:

```powershell
.\httpd.exe -k install -n "Apache2.4"
```

Start Apache:

```powershell
Start-Service Apache2.4
```

Open your browser:

```text
http://localhost/
```

You should see the Apache default page or the contents of your document root.

---

## Step 3: Connect PHP to Apache

This step is essential. Installing PHP and Apache separately does not automatically allow Apache to execute PHP files.

This guide uses **FastCGI with `mod_fcgid`**.

### 3.1 Download mod_fcgid

Download a Windows-compatible `mod_fcgid` module from:

- [Apache Lounge](https://www.apachelounge.com/download/)

Choose a module compatible with your Apache version, architecture, and build.

Follow the module package's installation instructions. The module file should be installed in:

```text
C:\Apache24\modules\mod_fcgid.so
```

Do not use a module built for a different Apache build.

### 3.2 Configure PHP FastCGI

Open:

```text
C:\Apache24\conf\httpd.conf
```

Add the following configuration:

```apache
# PHP FastCGI
LoadModule fcgid_module modules/mod_fcgid.so

FcgidInitialEnv PHPRC "C:/php"

<FilesMatch \.php$>
    SetHandler fcgid-script
</FilesMatch>

FcgidWrapper "C:/php/php-cgi.exe" .php
```

The paths must point to your actual PHP installation.

This configuration tells Apache to execute PHP files through `php-cgi.exe` using FastCGI.

### 3.3 Restart Apache

Test the configuration first:

```powershell
C:\Apache24\bin\httpd.exe -t
```

If the result is `Syntax OK`, restart Apache:

```powershell
Restart-Service Apache2.4
```

If Apache does not start, check the Apache error log:

```text
C:\Apache24\logs\error.log
```

### 3.4 Test PHP Execution

Create a file:

```text
C:\Apache24\htdocs\info.php
```

Add:

```php
<?php
phpinfo();
```

Open:

```text
http://localhost/info.php
```

If the PHP information page appears, Apache is successfully executing PHP.

**Important:** Delete `info.php` after testing. It exposes detailed information about your PHP configuration.

### 3.5 Verify PHP Extensions in Apache

The PHP configuration used by Apache may differ from the one used by the command line.

On the `phpinfo()` page, verify:

- Loaded Configuration File points to `C:\php\php.ini`.
- `mysqli` is enabled.
- `mbstring` is enabled.
- `openssl` is enabled.
- `pdo_mysql` is enabled.
- `zip` is enabled.

If you change `php.ini`, restart Apache.

---

## Step 4: Install MySQL

MySQL is the database server used by Laravel and other PHP applications.

### 4.1 Download MySQL Community Server

Download MySQL from:

- [MySQL Community Server](https://dev.mysql.com/downloads/mysql/)

You can use the Windows ZIP Archive for a manual installation.

For a stable development environment, choose a supported MySQL release compatible with your application.

### 4.2 Extract MySQL

Extract the archive into:

```text
C:\MySQL
```

The directory should contain:

```text
C:\MySQL
├── bin
├── docs
├── include
├── lib
└── share
```

Create a data directory:

```powershell
New-Item -ItemType Directory -Force C:\MySQL\data
```

### 4.3 Create my.ini

Create:

```text
C:\MySQL\my.ini
```

Add:

```ini
[mysqld]
basedir=C:/MySQL
datadir=C:/MySQL/data

port=3306
bind-address=127.0.0.1

character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci

[client]
port=3306
default-character-set=utf8mb4
```

This configuration keeps MySQL listening on the local machine rather than exposing it to your local network.

### 4.4 Initialize MySQL

Open PowerShell as Administrator:

```powershell
C:\MySQL\bin\mysqld.exe --defaults-file=C:\MySQL\my.ini --initialize --console
```

MySQL will initialize its data directory and generate a temporary password for the initial `root` account.

**Save the temporary password.** You will need it for the first login.

If initialization fails, inspect the error output and verify that the data directory is empty and writable.

### 4.5 Install MySQL as a Windows Service

Run:

```powershell
C:\MySQL\bin\mysqld.exe --install MySQL --defaults-file=C:\MySQL\my.ini
```

Start the service:

```powershell
Start-Service MySQL
```

Check its status:

```powershell
Get-Service MySQL
```

### 4.6 Change the Root Password

Connect to MySQL:

```powershell
C:\MySQL\bin\mysql.exe -u root -p
```

Enter the temporary password.

Then execute:

```sql
ALTER USER 'root'@'localhost'
IDENTIFIED BY 'YourStrongPasswordHere';
```

Replace the example password with your own strong password.

Exit:

```sql
EXIT;
```

Test the new password:

```powershell
C:\MySQL\bin\mysql.exe -u root -p
```

### 4.7 Optional: Add MySQL to PATH

Add:

```text
C:\MySQL\bin
```

to your Windows Environment Variables.

You can then run:

```powershell
mysql -u root -p
```

---

## Step 5: Install phpMyAdmin

phpMyAdmin provides a browser-based interface for managing MySQL databases.

### 5.1 Download phpMyAdmin

Download the latest stable compatible release from:

- [phpMyAdmin Downloads](https://www.phpmyadmin.net/downloads/)

Extract the archive into:

```text
C:\Apache24\htdocs\phpmyadmin
```

Make sure the directory contains:

```text
C:\Apache24\htdocs\phpmyadmin
├── index.php
├── config.sample.inc.php
├── libraries
├── templates
└── ...
```

### 5.2 Create the Configuration File

Copy:

```text
config.sample.inc.php
```

Rename the copy to:

```text
config.inc.php
```

Open the new file.

Find:

```php
$cfg['blowfish_secret'] = '';
```

Set a random secret string:

```php
$cfg['blowfish_secret'] = 'replace-this-with-a-long-random-secret-string';
```

Use a unique random value rather than the example above.

Find the server configuration and make sure it uses the local MySQL server:

```php
$i = 1;

$cfg['Servers'][$i]['auth_type'] = 'cookie';
$cfg['Servers'][$i]['host'] = '127.0.0.1';
$cfg['Servers'][$i]['connect_type'] = 'tcp';
$cfg['Servers'][$i]['AllowNoPassword'] = false;
```

Cookie authentication allows you to log in using your MySQL username and password.

### 5.3 Check PHP Extensions

phpMyAdmin requires PHP support for database connectivity and other features.

At minimum, verify:

- `mysqli`
- `ctype`
- `json`
- `session`
- `mbstring`

Also enable `openssl` for cookie authentication and `zip` if you need ZIP upload support.

The PHP configuration used by Apache must have the required extensions enabled.

### 5.4 Restart Apache

Run:

```powershell
Restart-Service Apache2.4
```

Open:

```text
http://localhost/phpmyadmin/
```

Log in using:

```text
Username: root
Password: YourMySQLRootPassword
```

Your phpMyAdmin installation is ready.

---

## Step 6: Install Dev Launcher

Dev Launcher uses PHP's built-in development server as its local backend.

It does not require a separate Apache virtual host or an additional database.

### 6.1 Download the Project

Clone the repository or download its source code.

Example:

```powershell
git clone https://github.com/RevanSP/DEV-LAUNCHER.git
```

Alternatively, extract the project into:

```text
C:\dev-launcher
```

The project structure should look similar to:

```text
C:\dev-launcher
├── public
│   ├── index.html
│   ├── api.php
│   ├── manifest.json
│   ├── sw.js
│   └── ...
├── run-hidden.vbs
├── setup-launcher.bat
├── setup-launcher.ps1
├── uninstall-launcher.bat
└── README.md
```

### 6.2 Configure PHP Path

The launcher uses PHP CLI to start its local server.

The default PHP executable path is:

```text
C:\php\php.exe
```

If your PHP installation is located elsewhere, update the PHP path in the launcher scripts.

You can also use PHP from the Windows PATH environment variable.

Verify PHP:

```powershell
C:\php\php.exe -v
```

### 6.3 Configure Windows Service Names

Open:

```text
C:\dev-launcher\public\api.php
```

Find the service configuration:

```php
const SERVICES = [
    'mysql' => 'MySQL',
    'apache' => 'Apache2.4',
];
```

Make sure the service names match the services installed on your computer.

You can check service names using:

```powershell
Get-Service
```

### 6.4 Configure the Launcher Port

The default launcher port is:

```text
8765
```

The launcher uses:

```text
http://127.0.0.1:8765
```

If you need to change the port, update the corresponding configuration in:

- `public/api.php`
- `run-hidden.vbs`
- `setup-launcher.ps1`

All three locations must use the same port.

---

## Step 7: Configure the Windows Scheduled Task

Dev Launcher can automatically start its local PHP server when you sign in to Windows.

### 7.1 Run the Installer

Open:

```text
C:\dev-launcher
```

Right-click:

```text
setup-launcher.bat
```

Select:

**Run as administrator**

Approve the UAC prompt.

The installation script creates a Windows Scheduled Task named:

```text
DevLauncherServer
```

The task is configured to:

- Run when you sign in to Windows.
- Start the launcher PHP server in the background.
- Run with the required privileges.
- Avoid opening a visible terminal window.

### 7.2 Verify the Scheduled Task

Open PowerShell:

```powershell
Get-ScheduledTask -TaskName "DevLauncherServer"
```

You can also open Windows Task Scheduler and look for:

```text
Task Scheduler Library
└── DevLauncherServer
```

### 7.3 Open Dev Launcher

Open your browser:

```text
http://127.0.0.1:8765
```

You should now see the Dev Launcher interface.

---

## Step 8: Verify the Installation

Use the following checklist to verify that all components are working.

### PHP

```powershell
php -v
```

### Apache

```powershell
Get-Service Apache2.4
```

Open:

```text
http://localhost/
```

### PHP Through Apache

Open:

```text
http://localhost/phpmyadmin/
```

If phpMyAdmin loads, Apache and PHP are communicating correctly.

### MySQL

```powershell
Get-Service MySQL
```

Test the database connection:

```powershell
mysql -u root -p
```

### Dev Launcher

Open:

```text
http://127.0.0.1:8765
```

Test the following actions:

- Start MySQL.
- Start Apache.
- Stop Apache.
- Stop MySQL.
- Start all services.
- Stop all services.

---

## Configuration

### Service Names

Dev Launcher identifies Windows services using their service names.

Default configuration:

```php
const SERVICES = [
    'mysql' => 'MySQL',
    'apache' => 'Apache2.4',
];
```

If your Windows service names are different, update this configuration.

### Service Startup Order

When starting all services:

1. MySQL starts first.
2. Apache starts second.

When stopping all services:

1. Apache stops first.
2. MySQL stops second.

This order helps prevent applications from losing database connectivity while Apache is still running.

### Status Monitoring

The frontend periodically checks service status while the interface is visible.

Default polling interval:

```text
4 seconds
```

The API response is not cached. The service worker caches the frontend interface using a stale-while-revalidate strategy.

### PHP Server

The Dev Launcher backend runs using:

```powershell
php -S 127.0.0.1:8765 -t public
```

The server is bound to the loopback address, so it is intended for local access only.

---

## API Reference

Dev Launcher exposes a small local API for checking and controlling Windows services.

All requests must include:

```http
X-Launcher: 1
```

### Check Service Status

```http
GET http://127.0.0.1:8765/api.php?action=status
```

### Start All Services

```http
POST http://127.0.0.1:8765/api.php
Content-Type: application/x-www-form-urlencoded
X-Launcher: 1

action=start&service=all
```

### Stop Apache

```http
POST http://127.0.0.1:8765/api.php
Content-Type: application/x-www-form-urlencoded
X-Launcher: 1

action=stop&service=apache
```

### Supported Service States

| State | Description |
|---|---|
| RUNNING | The service is running. |
| STOPPED | The service is stopped. |
| START_PENDING | The service is starting. |
| STOP_PENDING | The service is stopping. |
| NOT_INSTALLED | The service is not installed. |
| UNKNOWN | The service state could not be determined. |

### HTTP Error Codes

| Code | Description |
|---|---|
| 400 | Invalid action or service. |
| 403 | Host, header, or origin validation failed. |
| 405 | Unsupported HTTP method. |

---

## Security

Dev Launcher is designed for local development environments.

The backend includes several checks:

- Binds the PHP server to `127.0.0.1`.
- Validates the request Host.
- Requires the `X-Launcher: 1` header.
- Validates the Origin header when present.
- Uses POST requests for service start and stop actions.
- Restricts service operations to configured service names.

**Important security considerations:**

These checks are safeguards, not strong authentication against arbitrary programs running on the same Windows account.

For safer usage:

- Keep Dev Launcher accessible only through `127.0.0.1`.
- Do not bind the launcher to `0.0.0.0`.
- Do not expose it to your LAN or the public internet.
- Do not use a public tunnel to expose the launcher.
- Keep the project directory writable only by trusted users.
- Do not run unrelated or untrusted PHP projects with unnecessary privileges.

The launcher requires PHP's `exec()` functionality for Windows service management. Do not disable it in the PHP configuration used by the launcher.

---

## Troubleshooting

### Apache Does Not Start

Check the configuration:

```powershell
C:\Apache24\bin\httpd.exe -t
```

Check the error log:

```text
C:\Apache24\logs\error.log
```

Common causes:

- Port 80 is already in use.
- An Apache module is missing.
- A module is incompatible with the installed Apache build.
- `httpd.conf` contains an invalid directive.

### PHP Files Download Instead of Executing

Check that:

- `mod_fcgid` is installed.
- `mod_fcgid.so` exists in the Apache modules directory.
- The FastCGI configuration is present in `httpd.conf`.
- `php-cgi.exe` exists in `C:\php`.
- Apache has been restarted after configuration changes.

### phpMyAdmin Cannot Connect to MySQL

Check MySQL:

```powershell
Get-Service MySQL
```

Check the PHP extensions used by Apache:

```text
mysqli
```

Also verify the MySQL host and port in `config.inc.php`.

### MySQL Does Not Start

Check that:

- `C:\MySQL\data` exists.
- `my.ini` contains valid paths.
- The MySQL service uses the correct configuration file.
- Port 3306 is not already in use.

### Dev Launcher Cannot Start PHP

Check the PHP executable:

```powershell
C:\php\php.exe -v
```

Check whether the launcher port is already in use:

```powershell
netstat -ano | findstr :8765
```

If the port is occupied, identify the process before changing the launcher port.

### Dev Launcher Cannot Control Services

Check the Windows service names:

```powershell
Get-Service
```

Compare them with the configuration in:

```text
public/api.php
```

Also verify that the launcher is running with the required permissions.

---

## Uninstallation

Run:

```text
uninstall-launcher.bat
```

The uninstaller stops the launcher process using port 8765 and removes the `DevLauncherServer` Scheduled Task.

The uninstaller does not remove PHP, Apache, MySQL, or phpMyAdmin.

To remove those components, stop and uninstall their Windows services first, then remove their installation directories after backing up your databases and projects.

---

## Useful Links

| Component | Official / Download Page |
|---|---|
| PHP | https://windows.php.net/download/ |
| Apache Lounge | https://www.apachelounge.com/ |
| Apache Documentation | https://httpd.apache.org/docs/2.4/ |
| MySQL Community Server | https://dev.mysql.com/downloads/mysql/ |
| MySQL Documentation | https://dev.mysql.com/doc/ |
| phpMyAdmin | https://www.phpmyadmin.net/downloads/ |
| phpMyAdmin Documentation | https://docs.phpmyadmin.net/ |

---
