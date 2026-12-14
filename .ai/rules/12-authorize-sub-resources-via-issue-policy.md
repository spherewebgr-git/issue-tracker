---
title: Authorize sub-resources through IssuePolicy
globs:
  - app/Policies/**
  - app/Http/Controllers/**
---
Authorize comments, time entries, and attachments through `IssuePolicy` methods named for the action. Do not add separate policy classes.
