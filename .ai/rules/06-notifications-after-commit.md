---
title: Send notifications after commit
globs:
  - app/Services/**
  - app/Http/Controllers/Admin/**
---
Send notifications inside `DB::afterCommit()` so they go out only once the change is saved.
