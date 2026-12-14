---
title: Put business rules in services
globs:
  - app/Services/**
---
Business rules and multi-step writes live in `App\Services` classes, injected into controllers. Controllers validate, authorize, call the service, and redirect.
