---
title: Domain errors go back to the form
globs:
  - app/Exceptions/**
---
Throw `RuleViolationException` or `StaleIssueException` for domain failures. They render as a redirect back with errors, not as an error page.
