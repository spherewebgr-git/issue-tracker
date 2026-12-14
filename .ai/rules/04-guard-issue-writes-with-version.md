---
title: Guard issue writes with the version
globs:
  - app/Services/**
---
User-initiated writes to an issue pass the version the user saw. The service checks it against `lock_version` under `lockForUpdate` and throws `StaleIssueException` on a mismatch.
