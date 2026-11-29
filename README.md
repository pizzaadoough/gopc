# Give Our PHP Coffee

**Coffee in. Plaintext out of sight. ☕**

GOPC is a PHP source-code transformation tool designed to turn ordinary PHP scripts into a less human-readable output format.

Built for developers who love PHP, and probably need another cup of coffee.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-GOPC-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP-GOPC" />
  <img src="https://img.shields.io/badge/Powered%20by-Coffee-brown?style=for-the-badge&logo=buymeacoffee&logoColor=white" alt="Powered by Coffee" />
  <img src="https://img.shields.io/badge/Status-Brewing-orange?style=for-the-badge" alt="Status: Brewing" />
</p>

---

### 🚀 Getting Started

GOPC consists of two components:

- **Encoder** — Transforms your original PHP files into a less human-readable format. Registration and approval are required before encoding.
- **Loader** — A native PHP extension that allows PHP to execute GOPC-encoded files. No separate registration or license key is required for the Loader.

#### 1. Register the Encoder

On Linux, make the supplied Encoder executable and request a registration token:

```sh
chmod +x gopc-encode
./gopc-encode --register
```

Read and accept the license by entering `AGREE` when prompted. Send the complete registration token from your email address to the contact listed below.

Once approved, place the supplied `license.key` beside the Encoder executable. The file must be owned by the user running the Encoder and have permissions set to `0600`.

```sh
chmod 600 license.key
./gopc-encode --license-info
```

Encoder authorization is machine-bound. Moving to another machine or changing the Encoder's PHP version may require a new license.

#### 2. Encode a PHP file

```sh
./gopc-encode -s demo.php -o demo.enc.php
```

- `-s` specifies the original PHP source file.
- `-o` specifies the encoded output file.

Keep a backup of your original PHP files.

#### 3. Install the Loader and run the encoded file

Check the PHP version, thread-safety mode, and active configuration first:

```sh
php -v
php -i | grep -E 'Thread Safety|PHP API|PHP Extension Build'
php --ini
```

Obtain the appropriate `gc_loader.so` for your target PHP runtime from an approved GOPC source. For a quick CLI test, load the extension and execute the encoded file (replace the example path with your actual Loader path):

```sh
php -d extension=/path/to/gc_loader.so -d gopc.enable=1 demo.enc.php
```

For persistent installation, add the following to the PHP configuration used by your application:

```ini
extension=/path/to/gc_loader.so
gopc.enable=1
```

For PHP-FPM, use the configuration loaded by FPM and reload or restart the appropriate PHP-FPM service. CLI and FPM may use different PHP versions or configuration files.

Encoded files can be deployed to other compatible machines without transferring the Encoder or its `license.key`. Valid encoded files remain executable after the Encoder license expires, subject to Loader compatibility.

---

### 🔄 PHP Runtime Compatibility

GOPC is designed for deployment across supported PHP runtime configurations, including Non-Thread-Safe (NTS) and Zend Thread Safe (ZTS) builds, CLI and PHP-FPM, and environments with OPcache enabled or disabled, subject to the compatibility checks below.

> [!IMPORTANT]
> **Check your PHP runtime before choosing a Loader.**
>
> Use a Loader built for the same PHP major/minor version, thread-safety mode (NTS or ZTS), platform, CPU architecture and compatible PHP extension ABI as your deployment runtime. An exact PHP patch-version match is recommended whenever available.

#### Loader and PHP runtime interoperability

The following examples illustrate the native runtime version policy, not a list of certified or available releases. All other compatibility requirements still apply.

| Loader build | Destination PHP runtime | Native version check |
| --- | --- | --- |
| 8.3.36 | 8.3.35 | Rejected (older patch) |
| 8.3.36 | 8.3.36 | Accepted (same patch) |
| 8.3.36 | 8.3.37 | Accepted (newer patch) |
| 8.3.37 | 8.3.36 | Rejected (older patch) |
| 8.3.36 | 8.4.x | Rejected (different minor version) |
| 8.6.0 | 8.6.1 | Accepted (newer patch) |

Encoder-to-Loader compatibility is checked separately. Passing the runtime version check does not establish that an encoded file from a different Encoder build is compatible with the Loader.

Always test your encoded application in the actual deployment environment, especially after a PHP upgrade. Internal validation does not imply that binaries for every listed configuration are publicly available.

---

### 🛡️ Security Disclaimer

Code transformation is not automatically encryption or a guarantee of security.

Do not assume that transformed code cannot be reverse-engineered. Test the generated output in a controlled environment and keep backups of your original source files.

GOPC should only be used on code you own or are authorized to modify.

---

### 📜 License

See the [LICENSE](LICENSE.txt) file for the license applicable to this project.

---

### 📧 Contact

For encoder registration, general inquiries, paid support,
or custom feature requests, contact: [gopbc04@gmail.com](mailto:gopbc04@gmail.com)

Please do not submit private registration information
through public GitHub issues.

---

### ☕ Support the Project

If GOPC makes your workflow better, give the project a ⭐ on GitHub.

And remember:

> ***Give Our PHP Coffee. Protect the code. Respect the beans.***

---

<p align="center">
  Made with ☕, PHP, and a questionable sleep schedule.
</p>
