---
title: No repository or action layer
globs:
  - app/Http/Controllers/**
---
Controllers query Eloquent directly. Do not add repository, action, or query-object layers, and do not add events and listeners for side effects. Call services and notifications directly.
