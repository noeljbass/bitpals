# What happens when you drop a file into BitPals?

The browser reads part of the file on your device. The game syncs a short code with your account. The scan action does not include the filename, path, raw file, file size or a preview.

## Follow a scan

1. [The file picker and drop listener](public/play/dive260.js) accept one nonempty file. BitPals does not parse the document, run programs inside it or save a copy of the file.
2. The fingerprint function reads the entire file up to 196,608 bytes. Above that it reads three 65,536-byte slices at the beginning, middle and end. A file chosen through a cloud-backed file picker may be downloaded by the device or storage provider.
3. The browser prefixes those bytes with the format version, account identifier (or local), and size. It calculates SHA-256 and uses the first 16 bytes as 32 hexadecimal characters following the prefix dive1-.
4. [The discovery handler](public/play/game-systems.js) uses this code like a barcode. [The daily log](public/play/daily-discovery.js) detects repeats. Renaming a file will not give another discovery. Files that differ only outside sampled areas can appear identical.
5. [Account sync](public/play/cloud.js) queues the scan action, including its code, until it can submit the action for server verification. The usual authenticated request and gameplay metadata still apply. A new scan day allows another discovery. It does not make past account records disappear.

## What can others learn?

The code is stable for a given account and file. The account identifier is not a secret. Someone with the identifier, a suspected file and a recorded scan code may be able to check for a match. Avoid using sensitive files. Made-up examples work fine.

The live page handles file input directly. There is no separate sandbox or downloadable scanner in this release. Reading this repository shows what this version does. It cannot establish what a different build, a browser extension or a future update will do.

## Check for yourself

Use a disposable file containing a unique phrase. In your browser’s developer tools, open Network and preserve the log. Scan the file, let the game sync and inspect the account requests. Look for dive1- in the scan event. Check that the filename and phrase are absent. Do not publish request headers or saved traffic logs, which may include session information.

To run the fingerprint checks locally, use `node tests/test-scan.cjs`. The test runs the scanner function on generated inputs, including a simulated large file, without opening a network connection.
