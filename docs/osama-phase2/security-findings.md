# Security findings

Date: 12 December 2026

## What happened

The security gate of the CI pipeline (Trivy) failed: it found **5 CRITICAL vulnerabilities**
that already had a fix. All of them were in Debian packages that come with the base image
`php:8.2-apache`, not in our PHP code.

## The 5 CRITICAL findings

| CVE ID | Package | Installed version | Fixed version | Problem | How it was handled |
|---|---|---|---|---|---|
| CVE-2026-137827 | apache2 | 2.4.71-1~deb13u1 | 2.4.72-1~deb13u1 | Apache mod_http2: possible remote code execution | Updated by `apt-get upgrade` |
| CVE-2026-137827 | apache2-bin | 2.4.71-1~deb13u1 | 2.4.72-1~deb13u1 | Same as above | Updated by `apt-get upgrade` |
| CVE-2026-137827 | apache2-data | 2.4.71-1~deb13u1 | 2.4.72-1~deb13u1 | Same as above | Updated by `apt-get upgrade` |
| CVE-2026-137827 | apache2-utils | 2.4.71-1~deb13u1 | 2.4.72-1~deb13u1 | Same as above | Updated by `apt-get upgrade` |
| CVE-2026-139281 | linux-libc-dev | 6.12.118-1 | 6.12.121-1 | Linux kernel: firewall bypass with IPv6 fragments | Updated by `apt-get upgrade` |

There are 5 findings but only 2 different CVEs: one Apache problem appears in 4 packages.

## The fix

Two changes in the `Dockerfile` (base stage):

1. Added `apt-get upgrade -y` after `apt-get update`, so the image gets Debian's latest security fixes.
2. Removed `libzip-dev`. We never install the PHP zip extension, so the package was not used.

## Before and after

Scanned locally with Trivy. Only vulnerabilities **that have a fix** are counted, and the same
CVE is counted once for every package it affects.

| Severity | Before | After |
|---|---|---|
| CRITICAL | 5 | 0 |
| HIGH | 190 | 0 |
| MEDIUM | 891 | 0 |

New vulnerabilities are published all the time, so a later scan can show different numbers.

## Our policy

- The pipeline **fails** on CRITICAL vulnerabilities that have a fix.
- HIGH and MEDIUM vulnerabilities are **reported** in the Trivy tab of the pipeline run and reviewed.
  They do not fail the pipeline.
- Vulnerabilities without a fix are ignored by both scans (`ignoreUnfixed: true`), because there
  is no update to install yet.
- PHP dependencies are checked with `composer audit`. It found **no vulnerabilities**.
