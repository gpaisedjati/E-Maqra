---
name: PHP binary on Replit
description: PHP installed via nix-env loses its path after environment resets; how to handle this in start scripts.
---

PHP installed with `nix-env -iA nixpkgs.php80` places binary at `~/.nix-profile/bin/php`. After a Replit environment reset/reboot, `~/.nix-profile/` may disappear entirely, causing "No such file or directory" errors.

**Rule:** Never hardcode `~/.nix-profile/bin/php` in startup scripts. Always search dynamically:

```bash
PHP_BIN="$(command -v php 2>/dev/null \
  || ls ~/.nix-profile/bin/php 2>/dev/null \
  || find /nix/store -maxdepth 4 -name 'php' -type f 2>/dev/null | grep -v phar | head -1)"
```

**Why:** Replit sandbox can wipe the user nix profile on cold starts. The nix store itself (`/nix/store/...`) persists longer but path hashes change with reinstalls.

**How to apply:** Any E-Maqra start script or PHP-dependent script must use the dynamic search above, and give a clear error message instructing `nix-env -iA nixpkgs.php80` if PHP is still not found.
