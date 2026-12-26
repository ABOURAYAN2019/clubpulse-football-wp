# Contributing to ClubPulse Football

Thank you for helping make **ClubPulse Football** better for football communities worldwide!

## Ways to Contribute
- **Report bugs** using the Bug Report issue template (include PHP version, WordPress version, active theme, and language).
- **Suggest new leagues or features** (cup brackets, top scorers, Elementor widgets, new translations).
- **Submit translations** for additional languages alongside Arabic (`ar`), French (`fr`), and English (`en`).
- **Open Pull Requests** with clean, tested WordPress PHP code.

## Local Development & Tests
1. Clone the repository:
   ```bash
   git clone https://github.com/ABOURAYAN2019/clubpulse-football-wp.git
   cd clubpulse-football-wp
   ```
2. Lint all PHP files:
   ```bash
   find clubpulse-football tests -name '*.php' -exec php -l {} +
   ```
3. Run the standalone test suite (no WordPress install required):
   ```bash
   php tests/test-clubpulse.php
   ```
4. Build a Linux-safe POSIX ZIP package:
   - Windows PowerShell: `.\scripts\build-zip.ps1`
   - Linux/macOS: `bash scripts/build-zip.sh`

## Coding Standards
- Follow WordPress PHP escaping (`esc_html`, `esc_attr`, `esc_url`) and sanitization (`absint`, `sanitize_text_field`, `sanitize_key`, `sanitize_hex_color`).
- Keep front-end CSS strictly scoped under `.cp-wrap` using CSS logical properties (`margin-inline-start`, `border-inline-start`, `text-align: start`) for RTL/LTR parity.
- Preserve non-destructive MySQL writes: never wipe existing rows if an external API call fails.
- All contributions are licensed under **Apache License 2.0**.
