---
title: Store enum values as strings
globs:
  - database/migrations/**
  - app/Models/**
---
Store status-like values as string columns and cast them to backed PHP enums in `casts()`. Do not use database enum columns.
